#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
=============================================================================
RETO IGUANA ITNN - HERRAMIENTA DE EXTRACCIÓN Y POBLACIÓN POSTAL NACIONAL
=============================================================================
Extrae el catálogo postal nacional oficial desde CPdescarga.txt / CPdescarga.xls
(SEPOMEX / Correos de México), genera claves alfanuméricas consecutivas
[00001 - ZZZZZ] para id_asentamiento, respeta tipos VARCHAR(5) para id_cp,
cp_oficial, id_municipio, id_ciudad e id_asentamiento, y VARCHAR(2) para
id_estado e id_tipo_asenta, integrando la información en las bases de datos
`reto_iguanas` y `cod_post`.
"""

import sys
import os
import re
import time
import argparse
import unicodedata
import subprocess
from pathlib import Path

sys.stdout.reconfigure(encoding='utf-8')

# Rutas base
BASE_DIR = Path(__file__).resolve().parent.parent.parent
DOCS_DIR = BASE_DIR / 'docs'
TXT_PATH_DEFAULT = DOCS_DIR / 'CPdescargatxt' / 'CPdescarga.txt'
XLS_PATH_DEFAULT = DOCS_DIR / 'CPdescargaxls' / 'CPdescarga.xls'
SQL_DIR = BASE_DIR / 'api' / 'database' / 'sql'

MYSQL_EXE = r"C:\xampp\mysql\bin\mysql.exe"

# Siglas de los 32 estados de la República Mexicana
SIGLAS_ESTADOS = {
    1: 'AGS', 2: 'BC', 3: 'BCS', 4: 'CAMP', 5: 'COAH', 6: 'COL', 7: 'CHIS', 8: 'CHIH',
    9: 'CDMX', 10: 'DGO', 11: 'GTO', 12: 'GRO', 13: 'HGO', 14: 'JAL', 15: 'MEX', 16: 'MICH',
    17: 'MOR', 18: 'NAY', 19: 'NL', 20: 'OAX', 21: 'PUE', 22: 'QRO', 23: 'QROO', 24: 'SLP',
    25: 'SIN', 26: 'SON', 27: 'TAB', 28: 'TAMPS', 29: 'TLAX', 30: 'VER', 31: 'YUC', 32: 'ZAC'
}


def normalizar_texto(texto: str) -> str:
    """Elimina acentos y caracteres especiales para comparaciones limpias."""
    if not texto:
        return ''
    nfkd = unicodedata.normalize('NFKD', str(texto))
    sin_tildes = ''.join(c for c in nfkd if not unicodedata.combining(c))
    limpio = re.sub(r'[^a-zA-Z0-9\s]', ' ', sin_tildes).upper()
    return ' '.join(limpio.split())


def int_to_base36(n: int, length: int = 5) -> str:
    """
    Convierte un entero a una cadena alfanumérica en base 36 en orden consecutivo ascendente.
    Ejemplos: 1 -> '00001', 35 -> '0000Z', 36 -> '00010', 159363 -> '03EYR'.
    """
    alphabet = "0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ"
    digits = []
    while n > 0:
        digits.append(alphabet[n % 36])
        n //= 36
    result = ''.join(reversed(digits)) if digits else '0'
    return result.rjust(length, '0')


def cargar_catalogos_existentes(db_name: str, es_reto_iguanas: bool = True):
    """
    Carga los catálogos existentes desde MySQL para reutilizar sus claves primarias.
    """
    prefix = 'geo_' if es_reto_iguanas else ''
    tbl_estados = f"{prefix}estados"
    tbl_municipios = f"{prefix}municipios"
    tbl_ciudades = f"{prefix}ciudades"
    tbl_tipos = f"{prefix}tipos_asentamiento"

    estados = {}
    municipios = {}
    ciudades = {}
    tipos = {}
    cps = set()

    def ejecutar_consulta(sql):
        c = [MYSQL_EXE, "-u", "root", "-N", "-B", db_name, "-e", sql]
        p = subprocess.run(c, capture_output=True, text=True, encoding='latin-1', errors='replace')
        return p.stdout.strip().split('\n') if p.returncode == 0 and p.stdout.strip() else []

    # 1. Estados
    for line in ejecutar_consulta(f"SELECT id_estado, nombre_estado FROM {tbl_estados}"):
        cols = line.split('\t')
        if len(cols) >= 2:
            estados[normalizar_texto(cols[1])] = cols[0].strip().zfill(2)

    # 2. Municipios
    for line in ejecutar_consulta(f"SELECT id_municipio, id_estado, nombre_municipio FROM {tbl_municipios}"):
        cols = line.split('\t')
        if len(cols) >= 3:
            municipios[(cols[1].strip().zfill(2), normalizar_texto(cols[2]))] = cols[0].strip().zfill(5)

    # 3. Ciudades
    for line in ejecutar_consulta(f"SELECT id_ciudad, id_estado, nombre_ciudad FROM {tbl_ciudades}"):
        cols = line.split('\t')
        if len(cols) >= 3:
            ciudades[(cols[1].strip().zfill(2), normalizar_texto(cols[2]))] = cols[0].strip().zfill(5)

    # 4. Tipos
    for line in ejecutar_consulta(f"SELECT id_tipo_asenta, nombre_tipo_asenta FROM {tbl_tipos}"):
        cols = line.split('\t')
        if len(cols) >= 2:
            tipos[normalizar_texto(cols[1])] = cols[0].strip().zfill(2)

    # 5. CPs
    for line in ejecutar_consulta("SELECT id_cp FROM codigos_postales"):
        if line.strip():
            cps.add(line.strip().zfill(5))

    return estados, municipios, ciudades, tipos, cps


def iterar_filas_catalogo(ruta_archivo: Path, limite: int = None):
    """
    Generador que itera sobre CPdescarga.txt o CPdescarga.xls.
    Retorna un diccionario por fila con las columnas canónicas de SEPOMEX.
    """
    # 1. Si es archivo de texto (ultra rápido)
    if ruta_archivo.suffix.lower() == '.txt':
        with open(ruta_archivo, 'r', encoding='latin-1') as f:
            f.readline()  # Copyright
            header = [h.strip() for h in f.readline().strip().split('|')]
            idx = 0
            for line in f:
                parts = line.strip().split('|')
                if len(parts) < 15:
                    continue
                idx += 1
                yield {header[i]: parts[i] for i in range(len(header))}
                if limite and idx >= limite:
                    break

    # 2. Si es archivo Excel .xls
    elif ruta_archivo.suffix.lower() == '.xls':
        import xlrd
        book = xlrd.open_workbook(str(ruta_archivo), on_demand=True)
        idx = 0
        for sheet_name in book.sheet_names():
            if sheet_name.lower() == 'nota':
                continue
            sheet = book.sheet_by_name(sheet_name)
            headers = [str(sheet.cell_value(0, col)).strip() for col in range(sheet.ncols)]
            for r in range(1, sheet.nrows):
                row_vals = [str(sheet.cell_value(r, c)).strip() for c in range(sheet.ncols)]
                cleaned_vals = []
                for val in row_vals:
                    if val.endswith('.0') and val[:-2].isdigit():
                        cleaned_vals.append(val[:-2])
                    else:
                        cleaned_vals.append(val)
                idx += 1
                yield {headers[i]: cleaned_vals[i] for i in range(len(headers))}
                if limite and idx >= limite:
                    break
            book.unload_sheet(sheet_name)
            if limite and idx >= limite:
                break


def extraer_y_mapear_datos(ruta_archivo: Path, limite: int = None, estados_exist={}, municipios_exist={}, ciudades_exist={}, tipos_exist={}, cps_exist=set()):
    """
    Procesa todas las filas del catálogo, reutiliza claves existentes y asigna
    claves alfanuméricas consecutivas [00001 - ZZZZZ] para asentamientos.
    Respeta tipos:
    - id_estado: VARCHAR(2)
    - id_municipio: VARCHAR(5)
    - id_ciudad: VARCHAR(5)
    - id_tipo_asenta: VARCHAR(2)
    - id_cp / cp_oficial: VARCHAR(5)
    - id_asentamiento: VARCHAR(5)
    """
    estados_map = dict(estados_exist)
    municipios_map = dict(municipios_exist)
    ciudades_map = dict(ciudades_exist)
    tipos_map = dict(tipos_exist)
    cps_map = {}

    asentamientos_lista = []
    nuevos_estados = {}
    nuevos_municipios = {}
    nuevas_ciudades = {}
    nuevos_tipos = {}

    max_mun_by_state = {}
    for (s_id, _), m_id in municipios_map.items():
        if m_id.isdigit():
            max_mun_by_state[s_id] = max(max_mun_by_state.get(s_id, 0), int(m_id[2:]))

    max_ciu_by_state = {}
    for (s_id, _), c_id in ciudades_map.items():
        if c_id.isdigit():
            max_ciu_by_state[s_id] = max(max_ciu_by_state.get(s_id, 0), int(c_id[2:]))

    max_tipo_id = 0
    for t_id in tipos_map.values():
        if t_id.isdigit():
            max_tipo_id = max(max_tipo_id, int(t_id))

    asenta_idx = 0
    t0 = time.time()

    for fila in iterar_filas_catalogo(ruta_archivo, limite):
        asenta_idx += 1

        d_codigo = fila.get('d_codigo', '').strip()
        d_asenta = fila.get('d_asenta', '').strip()
        d_tipo_asenta = fila.get('d_tipo_asenta', '').strip()
        d_mnpio = fila.get('D_mnpio', '').strip()
        d_estado = fila.get('d_estado', '').strip()
        d_ciudad = fila.get('d_ciudad', '').strip()
        c_estado = fila.get('c_estado', '').strip()
        c_oficina = fila.get('c_oficina', '').strip()
        c_tipo_asenta = fila.get('c_tipo_asenta', '').strip()
        c_mnpio = fila.get('c_mnpio', '').strip()
        d_zona = fila.get('d_zona', 'Urbano').strip()
        c_cve_ciudad = fila.get('c_cve_ciudad', '').strip()

        # 1. ESTADO (VARCHAR 2)
        e_norm = normalizar_texto(d_estado)
        if e_norm in estados_map:
            id_estado = estados_map[e_norm]
        else:
            id_estado = c_estado.zfill(2) if c_estado.isdigit() else str(len(estados_map) + 1).zfill(2)
            estados_map[e_norm] = id_estado
            num_est_int = int(id_estado) if id_estado.isdigit() else 0
            nuevos_estados[id_estado] = (d_estado, SIGLAS_ESTADOS.get(num_est_int, ''))

        # 2. MUNICIPIO (VARCHAR 5: 2 digitos estado + 3 digitos municipio)
        m_norm = normalizar_texto(d_mnpio)
        m_key = (id_estado, m_norm)
        if m_key in municipios_map:
            id_municipio = municipios_map[m_key]
        else:
            if c_mnpio.isdigit():
                sub_num = int(c_mnpio)
            else:
                sub_num = max_mun_by_state.get(id_estado, 0) + 1
            max_mun_by_state[id_estado] = max(max_mun_by_state.get(id_estado, 0), sub_num)
            id_municipio = f"{id_estado}{str(sub_num).zfill(3)}"
            municipios_map[m_key] = id_municipio
            nuevos_municipios[id_municipio] = (id_estado, d_mnpio)

        # 3. CIUDAD (VARCHAR 5: 2 digitos estado + 3 digitos ciudad)
        id_ciudad = None
        if d_ciudad:
            c_norm = normalizar_texto(d_ciudad)
            c_key = (id_estado, c_norm)
            if c_key in ciudades_map:
                id_ciudad = ciudades_map[c_key]
            else:
                if c_cve_ciudad.isdigit():
                    sub_c = int(c_cve_ciudad)
                else:
                    sub_c = max_ciu_by_state.get(id_estado, 0) + 1
                max_ciu_by_state[id_estado] = max(max_ciu_by_state.get(id_estado, 0), sub_c)
                id_ciudad = f"{id_estado}{str(sub_c).zfill(3)}"
                ciudades_map[c_key] = id_ciudad
                nuevas_ciudades[id_ciudad] = (id_estado, d_ciudad)

        # 4. TIPO ASENTAMIENTO (VARCHAR 2)
        t_norm = normalizar_texto(d_tipo_asenta)
        if t_norm in tipos_map:
            id_tipo_asenta = tipos_map[t_norm]
        else:
            if c_tipo_asenta.isdigit():
                id_tipo_asenta = c_tipo_asenta.zfill(2)
            else:
                max_tipo_id += 1
                id_tipo_asenta = str(max_tipo_id).zfill(2)
            tipos_map[t_norm] = id_tipo_asenta
            nuevos_tipos[id_tipo_asenta] = d_tipo_asenta

        # 5. CÓDIGO POSTAL (VARCHAR 5)
        id_cp = d_codigo.zfill(5)
        cp_oficial = id_cp
        if id_cp not in cps_map:
            oficina_num = int(c_oficina) if c_oficina.isdigit() else int(id_cp)
            cps_map[id_cp] = (id_cp, cp_oficial, oficina_num, d_zona or 'Urbano')

        # 6. ASENTAMIENTO (Clave consecutiva alfanumérica [00001 - ZZZZZ])
        id_asentamiento = int_to_base36(asenta_idx, 5)
        asentamientos_lista.append((
            id_asentamiento,
            id_cp,
            id_municipio,
            id_ciudad,
            id_tipo_asenta,
            d_asenta
        ))

    t1 = time.time()
    print(f"-> Extracción completada en {t1 - t0:.2f} s: {asenta_idx} asentamientos procesados.")
    return nuevos_estados, nuevos_municipios, nuevas_ciudades, nuevos_tipos, cps_map, asentamientos_lista


def generar_archivo_sql(db_name: str, es_reto_iguanas: bool, estados, municipios, ciudades, tipos, cps, asentamientos, sql_path: Path):
    """
    Genera un archivo SQL altamente optimizado con transacciones y lotes de inserción.
    """
    prefix = 'geo_' if es_reto_iguanas else ''
    tbl_estados = f"{prefix}estados"
    tbl_municipios = f"{prefix}municipios"
    tbl_ciudades = f"{prefix}ciudades"
    tbl_tipos = f"{prefix}tipos_asentamiento"

    lineas = [
        f"-- =============================================================================",
        f"-- POBLACIÓN MASIVA DE CATÁLOGO POSTAL NACIONAL ({db_name})",
        f"-- Total asentamientos: {len(asentamientos)} | Total CPs: {len(cps)}",
        f"-- Clave asentamiento: Alfanumérico consecutivo [00001 - ZZZZZ]",
        f"-- Tipos: id_cp, cp_oficial, id_municipio, id_ciudad VARCHAR(5) | id_estado, id_tipo_asenta VARCHAR(2)",
        f"-- =============================================================================",
        f"USE `{db_name}`;",
        "SET NAMES utf8mb4;",
        "SET FOREIGN_KEY_CHECKS = 0;",
        "SET UNIQUE_CHECKS = 0;",
        "SET AUTOCOMMIT = 0;",
        "",
        "-- 1. ESTADOS",
    ]

    # Estados
    for id_est, (nom_est, siglas) in sorted(estados.items()):
        nom_esc = nom_est.replace("'", "''")
        if es_reto_iguanas:
            sig_esc = siglas.replace("'", "''") if siglas else 'NULL'
            val_sig = f"'{sig_esc}'" if siglas else 'NULL'
            lineas.append(
                f"INSERT INTO {tbl_estados} (id_estado, nombre_estado, siglas) VALUES ('{id_est}', '{nom_esc}', {val_sig}) "
                f"ON DUPLICATE KEY UPDATE nombre_estado = VALUES(nombre_estado);"
            )
        else:
            lineas.append(
                f"INSERT INTO {tbl_estados} (id_estado, nombre_estado) VALUES ('{id_est}', '{nom_esc}') "
                f"ON DUPLICATE KEY UPDATE nombre_estado = VALUES(nombre_estado);"
            )

    lineas.append("")
    lineas.append("-- 2. MUNICIPIOS")
    mun_items = list(municipios.items())
    for i in range(0, len(mun_items), 500):
        bloque = mun_items[i:i+500]
        vals = []
        for id_mun, (id_est, nom_mun) in bloque:
            nom_esc = nom_mun.replace("'", "''")
            vals.append(f"('{id_mun}', '{id_est}', '{nom_esc}')")
        lineas.append(
            f"INSERT INTO {tbl_municipios} (id_municipio, id_estado, nombre_municipio) VALUES\n" +
            ",\n".join(vals) +
            "\nON DUPLICATE KEY UPDATE nombre_municipio = VALUES(nombre_municipio);"
        )

    lineas.append("")
    lineas.append("-- 3. CIUDADES")
    ciu_items = list(ciudades.items())
    for i in range(0, len(ciu_items), 500):
        bloque = ciu_items[i:i+500]
        vals = []
        for id_ciu, (id_est, nom_ciu) in bloque:
            nom_esc = nom_ciu.replace("'", "''")
            vals.append(f"('{id_ciu}', '{id_est}', '{nom_esc}')")
        lineas.append(
            f"INSERT INTO {tbl_ciudades} (id_ciudad, id_estado, nombre_ciudad) VALUES\n" +
            ",\n".join(vals) +
            "\nON DUPLICATE KEY UPDATE nombre_ciudad = VALUES(nombre_ciudad);"
        )

    lineas.append("")
    lineas.append("-- 4. TIPOS DE ASENTAMIENTO")
    for id_tipo, nom_tipo in sorted(tipos.items()):
        nom_esc = nom_tipo.replace("'", "''")
        lineas.append(
            f"INSERT INTO {tbl_tipos} (id_tipo_asenta, nombre_tipo_asenta) VALUES ('{id_tipo}', '{nom_esc}') "
            f"ON DUPLICATE KEY UPDATE nombre_tipo_asenta = VALUES(nombre_tipo_asenta);"
        )

    lineas.append("")
    lineas.append("-- 5. CÓDIGOS POSTALES (34,000+ CPs)")
    cp_items = list(cps.values())
    for i in range(0, len(cp_items), 2000):
        bloque = cp_items[i:i+2000]
        vals = []
        for (id_cp, cp_of, ofic, zona) in bloque:
            ofic_val = ofic if ofic is not None else 'NULL'
            zona_esc = zona.replace("'", "''") if zona else 'Urbano'
            vals.append(f"('{id_cp}', '{cp_of}', {ofic_val}, '{zona_esc}')")
        lineas.append(
            f"INSERT INTO codigos_postales (id_cp, cp_oficial, oficina_cp, zona) VALUES\n" +
            ",\n".join(vals) +
            "\nON DUPLICATE KEY UPDATE cp_oficial = VALUES(cp_oficial), zona = VALUES(zona);"
        )

    lineas.append("")
    lineas.append("-- 6. ASENTAMIENTOS CON CLAVE ALFANUMÉRICA ASCENDENTE [00001 - ZZZZZ]")
    lineas.append("TRUNCATE TABLE asentamientos;")
    for i in range(0, len(asentamientos), 2500):
        bloque = asentamientos[i:i+2500]
        vals = []
        for (b36_id, id_cp, id_mun, id_ciu, id_tipo, nom_ase) in bloque:
            ciu_val = f"'{id_ciu}'" if id_ciu is not None else 'NULL'
            nom_esc = nom_ase.replace("'", "''")
            vals.append(f"('{b36_id}', '{id_cp}', '{id_mun}', {ciu_val}, '{id_tipo}', '{nom_esc}')")
        lineas.append(
            f"INSERT INTO asentamientos (id_asentamiento, id_cp, id_municipio, id_ciudad, id_tipo_asenta, nombre_asentamiento) VALUES\n" +
            ",\n".join(vals) + ";"
        )
        if (i // 2500) % 4 == 0:
            lineas.append("COMMIT;")

    lineas.append("")
    lineas.append("COMMIT;")
    lineas.append("SET FOREIGN_KEY_CHECKS = 1;")
    lineas.append("SET UNIQUE_CHECKS = 1;")
    lineas.append("")

    sql_path.parent.mkdir(parents=True, exist_ok=True)
    sql_path.write_text("\n".join(lineas), encoding='utf-8')
    print(f"-> Archivo SQL generado en: {sql_path} ({sql_path.stat().st_size / (1024*1024):.2f} MB)")


def ejecutar_script_mysql(db_name: str, sql_path: Path):
    """Ejecuta el script SQL en MySQL."""
    cmd = [
        MYSQL_EXE,
        "--default-character-set=utf8mb4",
        "-u", "root",
        db_name,
        "-e", f"source {str(sql_path).replace(os.sep, '/')}"
    ]
    print(f"Ejecutando importación en `{db_name}`...")
    t0 = time.time()
    res = subprocess.run(cmd, capture_output=True, text=True, encoding='latin-1', errors='replace')
    t1 = time.time()
    if res.returncode != 0:
        print(f"Error en MySQL ({db_name}):", res.stderr)
        return False
    print(f"-> Ingesta en `{db_name}` completada con éxito en {t1 - t0:.2f} s.")
    return True


def recrear_vistas(db_name: str, es_reto_iguanas: bool):
    """Recrea y actualiza la vista de consulta de código postal."""
    if es_reto_iguanas:
        sql_view = """
        SET NAMES utf8mb4;
        SET collation_connection = 'utf8mb4_unicode_ci';
        CREATE OR REPLACE VIEW vista_consulta_codigo_postal AS
        SELECT 
            CAST(LPAD(cp.cp_oficial, 5, '0') AS CHAR(5)) COLLATE utf8mb4_unicode_ci AS codigo_postal,
            ase.id_asentamiento,
            ase.nombre_asentamiento AS asentamiento,
            ta.nombre_tipo_asenta AS tipo_asentamiento,
            mun.nombre_municipio AS municipio,
            est.nombre_estado AS estado,
            COALESCE(ciu.nombre_ciudad, mun.nombre_municipio) AS ciudad,
            COALESCE(cp.zona, 'Urbano') AS zona,
            mun.id_municipio AS clave_municipio,
            est.id_estado AS clave_estado
        FROM codigos_postales cp
        JOIN asentamientos ase ON ase.id_cp = cp.id_cp
        JOIN geo_municipios mun ON mun.id_municipio = ase.id_municipio
        JOIN geo_estados est ON est.id_estado = mun.id_estado
        LEFT JOIN geo_ciudades ciu ON ciu.id_ciudad = ase.id_ciudad
        JOIN geo_tipos_asentamiento ta ON ta.id_tipo_asenta = ase.id_tipo_asenta;
        """
    else:
        sql_view = """
        SET NAMES utf8mb4;
        SET collation_connection = 'utf8mb4_unicode_ci';
        CREATE OR REPLACE VIEW vista_consulta_codigo_postal AS
        SELECT 
            CAST(LPAD(cp.cp_oficial, 5, '0') AS CHAR(5)) COLLATE utf8mb4_unicode_ci AS codigo_postal,
            ase.id_asentamiento,
            ase.nombre_asentamiento AS asentamiento,
            ta.nombre_tipo_asenta AS tipo_asentamiento,
            mun.nombre_municipio AS municipio,
            est.nombre_estado AS estado,
            COALESCE(ciu.nombre_ciudad, mun.nombre_municipio) AS ciudad,
            COALESCE(cp.zona, 'Urbano') AS zona,
            mun.id_municipio AS clave_municipio,
            est.id_estado AS clave_estado
        FROM codigos_postales cp
        JOIN asentamientos ase ON ase.id_cp = cp.id_cp
        JOIN municipios mun ON mun.id_municipio = ase.id_municipio
        JOIN estados est ON est.id_estado = mun.id_estado
        LEFT JOIN ciudades ciu ON ciu.id_ciudad = ase.id_ciudad
        JOIN tipos_asentamiento ta ON ta.id_tipo_asenta = ase.id_tipo_asenta;

        CREATE OR REPLACE VIEW vista_sepomex AS
        SELECT 
            cp.id_cp AS codigo_postal,
            cp.cp_oficial,
            cp.zona,
            est.id_estado,
            est.nombre_estado AS estado,
            mun.id_municipio,
            mun.nombre_municipio AS municipio,
            ciu.id_ciudad,
            ciu.nombre_ciudad AS ciudad,
            ase.id_asentamiento,
            ase.nombre_asentamiento AS asentamiento,
            ta.nombre_tipo_asenta AS tipo_asentamiento
        FROM codigos_postales cp
        JOIN asentamientos ase ON cp.id_cp = ase.id_cp
        JOIN municipios mun ON ase.id_municipio = mun.id_municipio
        JOIN estados est ON mun.id_estado = est.id_estado
        LEFT JOIN ciudades ciu ON ase.id_ciudad = ciu.id_ciudad
        JOIN tipos_asentamiento ta ON ase.id_tipo_asenta = ta.id_tipo_asenta;
        """

    cmd = [MYSQL_EXE, "--default-character-set=utf8mb4", "-u", "root", db_name, "-e", sql_view]
    subprocess.run(cmd, capture_output=True, text=True, encoding='latin-1', errors='replace')
    print(f"-> Vistas de consulta postal actualizadas en `{db_name}`.")


def main():
    parser = argparse.ArgumentParser(
        description="Poblar el catálogo postal nacional en MySQL (reto_iguanas y cod_post) con claves [00001 - ZZZZZ]."
    )
    parser.add_argument(
        '--archivo',
        type=str,
        default=str(TXT_PATH_DEFAULT if TXT_PATH_DEFAULT.exists() else XLS_PATH_DEFAULT),
        help="Ruta al archivo CPdescarga.txt o CPdescarga.xls"
    )
    parser.add_argument(
        '--db',
        choices=['reto_iguanas', 'cod_post', 'ambas'],
        default='ambas',
        help="Base de datos destino ('reto_iguanas', 'cod_post' o 'ambas')"
    )
    parser.add_argument(
        '--limite',
        type=int,
        default=None,
        help="Límite opcional de filas para pruebas rápidas"
    )

    args = parser.parse_args()
    ruta_cat = Path(args.archivo)

    if not ruta_cat.exists():
        print(f"Error: No se encontró el archivo de catálogo postal en: {ruta_cat}")
        sys.exit(1)

    print("=" * 70)
    print("RETO IGUANA ITNN - POBLACIÓN DE CATÁLOGO POSTAL NACIONAL OFICIAL")
    print(f"Origen de datos: {ruta_cat.name}")
    print(f"Destino: {args.db}")
    print("Tipos: id_cp, cp_oficial, id_municipio, id_ciudad VARCHAR(5) | id_estado, id_tipo_asenta VARCHAR(2)")
    print("=" * 70)

    # 1. Cargar catálogos existentes para reutilizar
    print("\n[1/4] Consultando catálogos existentes en MySQL...")
    est_ex, mun_ex, ciu_ex, tip_ex, cps_ex = cargar_catalogos_existentes(
        'reto_iguanas' if args.db in ('reto_iguanas', 'ambas') else 'cod_post',
        es_reto_iguanas=(args.db != 'cod_post')
    )
    print(f"-> Estados existentes: {len(est_ex)} | Municipios: {len(mun_ex)} | Tipos: {len(tip_ex)}")

    # 2. Extracción y mapeo completo con base 36
    print("\n[2/4] Extrayendo y asignando identificadores...")
    estados, municipios, ciudades, tipos, cps, asentamientos = extraer_y_mapear_datos(
        ruta_cat, args.limite, est_ex, mun_ex, ciu_ex, tip_ex, cps_ex
    )

    # 3. Generación y ejecución SQL
    dbs_a_procesar = ['reto_iguanas', 'cod_post'] if args.db == 'ambas' else [args.db]

    for db_target in dbs_a_procesar:
        es_reto = (db_target == 'reto_iguanas')
        sql_out = SQL_DIR / f"05_poblacion_postal_{db_target}.sql"
        print(f"\n[3/4] Generando SQL masivo para `{db_target}`...")
        generar_archivo_sql(db_target, es_reto, estados, municipios, ciudades, tipos, cps, asentamientos, sql_out)

        print(f"[4/4] Ingestando datos en MySQL `{db_target}`...")
        exito = ejecutar_script_mysql(db_target, sql_out)
        if exito:
            recrear_vistas(db_target, es_reto)

    print("\n" + "=" * 70)
    print("POBLAMIENTO POSTAL NACIONAL COMPLETADO CON ÉXITO")
    print(f"Total Asentamientos: {len(asentamientos):,}")
    print(f"Rango Claves Asentamiento: '00001' a '{asentamientos[-1][0]}'")
    print(f"Total Códigos Postales: {len(cps):,}")
    print(f"Total Municipios: {len(municipios):,}")
    print("=" * 70)


if __name__ == '__main__':
    main()
