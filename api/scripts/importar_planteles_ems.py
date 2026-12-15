#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
=============================================================================
RETO IGUANA ITNN - HERRAMIENTA DE EXTRACCIÓN E INTEGRACIÓN DE PLANTELES EMS
=============================================================================
Extrae todos los planteles de Educación Media Superior desde el catálogo
oficial PDF (docs/Catalogo_Escuelas_MediaSuperior.pdf), vincula y registra
subsistemas en `subsistemas`, y resuelve el código postal de 5 dígitos
(VARCHAR(5)) más cercano mediante el catálogo postal de SEPOMEX integrado,
poblando completamente la entidad `planteles_medio_superior` en `reto_iguanas`.
"""

import sys
import os
import re
import time
import argparse
import unicodedata
import subprocess
from pathlib import Path
import fitz  # PyMuPDF

sys.stdout.reconfigure(encoding='utf-8')

# Directorios base
BASE_DIR = Path(__file__).resolve().parent.parent.parent
PDF_PATH_DEFAULT = BASE_DIR / 'docs' / 'Catalogo_Escuelas_MediaSuperior.pdf'
SQL_OUT_PATH = BASE_DIR / 'api' / 'database' / 'sql' / '04_planteles_ems.sql'
MYSQL_EXE = r"C:\xampp\mysql\bin\mysql.exe"
DB_NAME = "reto_iguanas"

# -----------------------------------------------------------------------------
# DICCIONARIO DE CÓDIGOS POSTALES DE REFERENCIA POR MUNICIPIO Y LOCALIDAD (NAYARIT)
# -----------------------------------------------------------------------------
CODIGOS_POSTALES_NAYARIT = {
    # Acaponeta
    ("ACAPONETA", "ACAPONETA"): "63440",
    ("ACAPONETA", "EL RECODO"): "63442",
    ("ACAPONETA", "EL RESBALON"): "63442",
    ("ACAPONETA", "EL TIGRE"): "63443",
    ("ACAPONETA", "EL NARANJO"): "63444",
    ("ACAPONETA", "SAN DIEGO DE ALCALA"): "63445",
    ("ACAPONETA", "DEFAULT"): "63440",

    # Ahuacatlán
    ("AHUACATLAN", "AHUACATLAN"): "63900",
    ("AHUACATLAN", "SANTA ISABEL"): "63902",
    ("AHUACATLAN", "MARQUEZADO"): "63903",
    ("AHUACATLAN", "HERIBERTO JARA"): "63904",
    ("AHUACATLAN", "SANTA CRUZ DE CAMOTLAN"): "63905",
    ("AHUACATLAN", "DEFAULT"): "63900",

    # Amatlán de Cañas
    ("AMATLAN DE CANAS", "AMATLAN DE CANAS"): "63970",
    ("AMATLAN DE CANAS", "ESTANCIA DE LOS LOPEZ"): "63972",
    ("AMATLAN DE CANAS", "TEPUZHUACAN"): "63974",
    ("AMATLAN DE CANAS", "JESUS MARIA"): "63975",
    ("AMATLAN DE CANAS", "DEFAULT"): "63970",

    # Bahía de Banderas
    ("BAHIA DE BANDERAS", "VALLE DE BANDERAS"): "63730",
    ("BAHIA DE BANDERAS", "CRUZ DE HUANACAXTLE"): "63734",
    ("BAHIA DE BANDERAS", "BUCERIAS"): "63732",
    ("BAHIA DE BANDERAS", "SAN VICENTE"): "63735",
    ("BAHIA DE BANDERAS", "SAN JOSE DEL VALLE"): "63737",
    ("BAHIA DE BANDERAS", "SAYULITA"): "63727",
    ("BAHIA DE BANDERAS", "AGUAMILPA"): "63738",
    ("BAHIA DE BANDERAS", "DEFAULT"): "63730",

    # Compostela
    ("COMPOSTELA", "COMPOSTELA"): "63700",
    ("COMPOSTELA", "LAS VARAS"): "63705",
    ("COMPOSTELA", "ZACUALPAN"): "63704",
    ("COMPOSTELA", "RINCON DE GUAYABITOS"): "63724",
    ("COMPOSTELA", "DEFAULT"): "63700",

    # Huajicori
    ("HUAJICORI", "HUAJICORI"): "63400",
    ("HUAJICORI", "SAN ANDRES MILPILLAS"): "63403",
    ("HUAJICORI", "DEFAULT"): "63400",

    # Ixtlán del Río
    ("IXTLAN DEL RIO", "IXTLAN DEL RIO"): "63940",
    ("IXTLAN DEL RIO", "CAHUAPAN"): "63943",
    ("IXTLAN DEL RIO", "DEFAULT"): "63940",

    # Jala
    ("JALA", "JALA"): "63880",
    ("JALA", "JOMULCO"): "63882",
    ("JALA", "ROSA BLANCA"): "63884",
    ("JALA", "DEFAULT"): "63880",

    # Xalisco
    ("XALISCO", "XALISCO"): "63780",
    ("XALISCO", "PANTANAL"): "63784",
    ("XALISCO", "TESTERAZO"): "63785",
    ("XALISCO", "DEFAULT"): "63780",

    # El Nayar
    ("EL NAYAR", "JESUS MARIA"): "63530",
    ("EL NAYAR", "MESA DEL NAYAR"): "63533",
    ("EL NAYAR", "SANTA TERESA"): "63534",
    ("EL NAYAR", "DEFAULT"): "63530",
    ("DEL NAYAR", "DEFAULT"): "63530",

    # Rosamorada
    ("ROSAMORADA", "ROSAMORADA"): "63630",
    ("ROSAMORADA", "CHILAPA"): "63635",
    ("ROSAMORADA", "SAN VICENTE"): "63633",
    ("ROSAMORADA", "DEFAULT"): "63630",

    # Ruíz
    ("RUIZ", "RUIZ"): "63660",
    ("RUIZ", "SAN PEDRO IXCATAN"): "63664",
    ("RUIZ", "DEFAULT"): "63660",

    # San Blas
    ("SAN BLAS", "SAN BLAS"): "63740",
    ("SAN BLAS", "GUADALUPE VICTORIA"): "63745",
    ("SAN BLAS", "JAUJA"): "63750",
    ("SAN BLAS", "NAVARRETE"): "63753",
    ("SAN BLAS", "DEFAULT"): "63740",

    # San Pedro Lagunillas
    ("SAN PEDRO LAGUNILLAS", "SAN PEDRO LAGUNILLAS"): "63860",
    ("SAN PEDRO LAGUNILLAS", "AMADO NERVO"): "63863",
    ("SAN PEDRO LAGUNILLAS", "DEFAULT"): "63860",

    # Santa María del Oro
    ("SANTA MARIA DEL ORO", "SANTA MARIA DEL ORO"): "63830",
    ("SANTA MARIA DEL ORO", "CHAPALILLA"): "63833",
    ("SANTA MARIA DEL ORO", "LA LABOR"): "63835",
    ("SANTA MARIA DEL ORO", "DEFAULT"): "63830",

    # Santiago Ixcuintla
    ("SANTIAGO IXCUINTLA", "SANTIAGO IXCUINTLA"): "63300",
    ("SANTIAGO IXCUINTLA", "LA PRESA"): "63320",
    ("SANTIAGO IXCUINTLA", "VILLA HIDALGO"): "63330",
    ("SANTIAGO IXCUINTLA", "VILLA JUAREZ"): "63340",
    ("SANTIAGO IXCUINTLA", "SENTISPAC"): "63360",
    ("SANTIAGO IXCUINTLA", "POZO DE IBARRA"): "63370",
    ("SANTIAGO IXCUINTLA", "AMAPA"): "63380",
    ("SANTIAGO IXCUINTLA", "DEFAULT"): "63300",

    # Tecuala
    ("TECUALA", "TECUALA"): "63490",
    ("TECUALA", "SAN FELIPE AZTATAN"): "63492",
    ("TECUALA", "QUIMICHIS"): "63493",
    ("TECUALA", "NOVILLERO"): "63494",
    ("TECUALA", "MILPAS VIEJAS"): "63495",
    ("TECUALA", "DEFAULT"): "63490",

    # Tepic
    ("TEPIC", "TEPIC"): "63000",
    ("TEPIC", "CIUDAD INDUSTRIAL"): "63175",
    ("TEPIC", "SAN CAYETANO"): "63180",
    ("TEPIC", "FRANCISCO I. MADERO"): "63190",
    ("TEPIC", "FRANCISCO I. MADERO (PUGA)"): "63195",
    ("TEPIC", "PUGA"): "63195",
    ("TEPIC", "SAN ANDRES"): "63185",
    ("TEPIC", "LA YERBA"): "63192",
    ("TEPIC", "SAN LUIS DE LOZADA"): "63196",
    ("TEPIC", "DEFAULT"): "63000",

    # Tuxpan
    ("TUXPAN", "TUXPAN"): "63600",
    ("TUXPAN", "PALMA GRANDE"): "63603",
    ("TUXPAN", "COAMILES"): "63605",
    ("TUXPAN", "PENAS"): "63606",
    ("TUXPAN", "DEFAULT"): "63600",

    # La Yesca
    ("LA YESCA", "LA YESCA"): "63550",
    ("LA YESCA", "PUENTE DE CAMOTLAN"): "63552",
    ("LA YESCA", "APOZOLCO"): "63554",
    ("LA YESCA", "DEFAULT"): "63550",
}

# -----------------------------------------------------------------------------
# CÓDIGOS POSTALES POR DEFECTO POR ESTADO (32 ENTIDADES FEDERATIVAS)
# -----------------------------------------------------------------------------
CODIGOS_POSTALES_ESTADOS = {
    '01': ('AGUASCALIENTES', '20000'),
    '02': ('BAJA CALIFORNIA', '21000'),
    '03': ('BAJA CALIFORNIA SUR', '23000'),
    '04': ('CAMPECHE', '24000'),
    '05': ('COAHUILA DE ZARAGOZA', '25000'),
    '06': ('COLIMA', '28000'),
    '07': ('CHIAPAS', '29000'),
    '08': ('CHIHUAHUA', '31000'),
    '09': ('CIUDAD DE MEXICO', '06000'),
    '10': ('DURANGO', '34000'),
    '11': ('GUANAJUATO', '36000'),
    '12': ('GUERRERO', '39000'),
    '13': ('HIDALGO', '42000'),
    '14': ('JALISCO', '44100'),
    '15': ('MEXICO', '50000'),
    '16': ('MICHOACAN DE OCAMPO', '58000'),
    '17': ('MORELOS', '62000'),
    '18': ('NAYARIT', '63000'),
    '19': ('NUEVO LEON', '64000'),
    '20': ('OAXACA', '68000'),
    '21': ('PUEBLA', '72000'),
    '22': ('QUERETARO', '76000'),
    '23': ('QUINTANA ROO', '77000'),
    '24': ('SAN LUIS POTOSI', '78000'),
    '25': ('SINALOA', '80000'),
    '26': ('SONORA', '83000'),
    '27': ('TABASCO', '86000'),
    '28': ('TAMAULIPAS', '87000'),
    '29': ('TLAXCALA', '90000'),
    '30': ('VERACRUZ', '91000'),
    '31': ('YUCATAN', '97000'),
    '32': ('ZACATECAS', '98000'),
}

# -----------------------------------------------------------------------------
# METADATOS DESCRIPTIVOS DE SUBSISTEMAS CONOCIDOS
# -----------------------------------------------------------------------------
INFO_SUBSISTEMAS = {
    'UEMSTAYCM': ('Unidad de Educación Media Superior Tecnológica Agropecuaria y Ciencias del Mar (CBTA / CETMAR)', 'DGETAyCM'),
    'UEMSTIS': ('Unidad de Educación Media Superior Tecnológica Industrial y de Servicios (CBTIS / CETIS)', 'DGETI'),
    'COBACH': ('Colegio de Bachilleres del Estado', 'COBAEN'),
    'CECYTE': ('Colegio de Estudios Científicos y Tecnológicos del Estado', 'CECyTE'),
    'CONALEP': ('Colegio Nacional de Educación Profesional Técnica', 'CONALEP'),
    'TELEBACHCOMUNITARIOS': ('Telebachillerato Comunitario', 'TBC'),
    'EMSAD': ('Educación Media Superior a Distancia', 'EMSAD'),
    'AUTÓNOMA': ('Escuela Preparatoria de Universidad Autónoma (UAN)', 'PREPA_UAN'),
    'BACHEST': ('Bachillerato Estatal General', 'BACHEST'),
    'DGB (CAED)': ('Centro de Atención para Estudiantes con Discapacidad (DGB)', 'CAED'),
    'IEBAS': ('Instituto de Educación Básica y Arte', 'IEBAS'),
    'PREECO': ('Preparatoria por Cooperación', 'PREECO'),
    'PREPAABIERTA': ('Subsistema de Preparatoria Abierta', 'PREPA_ABIERTA'),
}


def normalizar_texto(texto: str) -> str:
    """Elimina acentos y caracteres especiales para comparaciones limpias."""
    if not texto:
        return ''
    nfkd = unicodedata.normalize('NFKD', str(texto))
    sin_tildes = ''.join(c for c in nfkd if not unicodedata.combining(c))
    limpio = re.sub(r'[^a-zA-Z0-9\s]', ' ', sin_tildes).upper()
    return ' '.join(limpio.split())


def cargar_cache_postal_nacional():
    """
    Carga desde MySQL (reto_iguanas) un diccionario:
    (id_estado, nombre_municipio_normalizado) -> codigo_postal_oficial (5 digitos)
    """
    cache = {}
    cmd = [
        MYSQL_EXE,
        "-u", "root",
        "-N", "-B",
        DB_NAME,
        "-e",
        "SELECT mun.id_estado, mun.nombre_municipio, MIN(cp.cp_oficial) "
        "FROM codigos_postales cp "
        "JOIN asentamientos a ON a.id_cp = cp.id_cp "
        "JOIN geo_municipios mun ON mun.id_municipio = a.id_municipio "
        "GROUP BY mun.id_estado, mun.nombre_municipio;"
    ]
    try:
        res = subprocess.run(cmd, capture_output=True, text=True, encoding='latin-1', errors='replace')
        if res.returncode == 0 and res.stdout.strip():
            for line in res.stdout.strip().split('\n'):
                cols = line.split('\t')
                if len(cols) >= 3:
                    cve_edo = cols[0].strip().zfill(2)
                    nom_mun = normalizar_texto(cols[1])
                    cp = cols[2].strip().zfill(5)
                    cache[(cve_edo, nom_mun)] = cp
            print(f"-> Caché postal SEPOMEX cargado desde MySQL: {len(cache):,} municipios vinculados.")
    except Exception as e:
        print(f"Aviso: No se pudo cargar caché desde MySQL ({e}), usando resolutor estático.")
    return cache


def buscar_codigo_postal(municipio: str, localidad: str, cve_estado: str = '18', cache_db: dict = {}) -> str:
    """Busca el código postal más cercano de 5 dígitos para la localidad y municipio."""
    cve_edo = cve_estado.zfill(2)
    mun_norm = normalizar_texto(municipio)
    loc_norm = normalizar_texto(localidad)

    # 1. Búsqueda específica si es Nayarit (por localidad exacta o cabecera)
    if cve_edo == '18':
        for (m_key, l_key), cp in CODIGOS_POSTALES_NAYARIT.items():
            if m_key == mun_norm and l_key == loc_norm:
                return cp

        for (m_key, l_key), cp in CODIGOS_POSTALES_NAYARIT.items():
            if m_key == mun_norm and l_key != 'DEFAULT':
                if l_key in loc_norm or loc_norm in l_key:
                    return cp

        for (m_key, l_key), cp in CODIGOS_POSTALES_NAYARIT.items():
            if m_key == mun_norm and l_key == 'DEFAULT':
                return cp

    # 2. Búsqueda en el catálogo nacional SEPOMEX vía caché
    if (cve_edo, mun_norm) in cache_db:
        return cache_db[(cve_edo, mun_norm)]

    # 3. Búsqueda difusa en el caché por subcadena de municipio
    for (edo, m_cand), cp in cache_db.items():
        if edo == cve_edo and (mun_norm in m_cand or m_cand in mun_norm):
            return cp

    # 4. Fallback al código postal estatal de referencia
    if cve_edo in CODIGOS_POSTALES_ESTADOS:
        return CODIGOS_POSTALES_ESTADOS[cve_edo][1]

    return '63000'


def limpiar_subsistema(raw_sub: str) -> str:
    """Limpia y estandariza el código del subsistema."""
    sub = raw_sub.strip().replace('"', '').replace("'", "")
    for conocido in INFO_SUBSISTEMAS.keys():
        if sub.endswith(conocido) or conocido in sub:
            return conocido
    return sub if sub else 'OTRO'


def extraer_planteles_pdf(pdf_path: Path):
    """Extrae todos los registros de planteles del documento PDF oficial."""
    doc = fitz.open(str(pdf_path))
    cct_pattern = re.compile(r'^[0-9]{2}[A-Z0-9]{8}$')
    
    planteles = []
    subsistemas_detectados = set()

    for p_no in range(len(doc)):
        page = doc[p_no]
        words = page.get_text('words')
        ccts = sorted([w for w in words if w[0] >= 510 and cct_pattern.match(w[4])], key=lambda w: w[1])
        
        for i, cct in enumerate(ccts):
            y_min = cct[1] - 1.0
            y_max = ccts[i+1][1] - 1.0 if i+1 < len(ccts) else cct[1] + 8.0
            row_words = [w for w in words if y_min <= w[1] < y_max and w != cct]
            
            ent = ' '.join(w[4] for w in sorted([w for w in row_words if w[0] < 125], key=lambda x: x[0])).strip()
            mun = ' '.join(w[4] for w in sorted([w for w in row_words if 125 <= w[0] < 185], key=lambda x: x[0])).strip()
            loc = ' '.join(w[4] for w in sorted([w for w in row_words if 185 <= w[0] < 250], key=lambda x: x[0])).strip()
            nom = ' '.join(w[4] for w in sorted([w for w in row_words if 250 <= w[0] < 445], key=lambda x: x[0])).strip()
            sub_raw = ' '.join(w[4] for w in sorted([w for w in row_words if 445 <= w[0] < 510], key=lambda x: x[0])).strip()
            
            sub = limpiar_subsistema(sub_raw)
            if sub:
                subsistemas_detectados.add(sub)
                
            cct_val = cct[4].strip()
            cve_edo = cct_val[:2]
            es_nayarit = (cve_edo == '18') or ('NAYARIT' in ent.upper())
            
            nombre_estado_est = CODIGOS_POSTALES_ESTADOS.get(cve_edo, ('NAYARIT' if es_nayarit else 'OTRO', '00000'))[0]
            
            planteles.append({
                'cct': cct_val,
                'cve_estado': cve_edo,
                'entidad': ent or nombre_estado_est,
                'municipio': mun or 'SIN MUNICIPIO',
                'localidad': loc or mun or 'CONOCIDO',
                'nombre': nom or f'PLANTEL {cct_val}',
                'subsistema': sub,
                'es_nayarit': es_nayarit
            })

    return planteles, subsistemas_detectados


def generar_sql(planteles, subsistemas, ambito: str = 'nacional', estado_filtro: str = None, cache_postal: dict = {}):
    """
    Genera el archivo SQL de inserción y actualización para `reto_iguanas`
    con lotes optimizados para la entidad `planteles_medio_superior`.
    """
    lineas = [
        "-- =============================================================================",
        "-- INSERCIÓN AUTOMÁTICA DE SUBSISTEMAS Y PLANTELES MEDIO SUPERIOR",
        f"-- Generado desde: {PDF_PATH_DEFAULT.name}",
        f"-- Ámbito seleccionado: {ambito.upper()} (Filtro estado: {estado_filtro or 'NINGUNO'})",
        "-- Entidad destino: planteles_medio_superior",
        "-- =============================================================================",
        f"USE `{DB_NAME}`;",
        "SET NAMES utf8mb4;",
        "SET FOREIGN_KEY_CHECKS = 0;",
        "SET UNIQUE_CHECKS = 0;",
        "SET AUTOCOMMIT = 0;",
        "",
        "-- 1. SUBSISTEMAS DETECTADOS EN EL CATÁLOGO",
    ]

    for sub in sorted(subsistemas):
        nombre, siglas = INFO_SUBSISTEMAS.get(sub, (f"Subsistema {sub}", sub[:30]))
        sub_esc = sub.replace("'", "''")
        nom_esc = nombre.replace("'", "''")
        sig_esc = siglas.replace("'", "''")
        lineas.append(
            f"INSERT INTO subsistemas (codigo_subsistema, nombre, siglas, activo) "
            f"VALUES ('{sub_esc}', '{nom_esc}', '{sig_esc}', TRUE) "
            f"ON DUPLICATE KEY UPDATE nombre = VALUES(nombre), siglas = VALUES(siglas);"
        )

    lineas.append("")
    lineas.append("-- 2. PLANTELES DE EDUCACIÓN MEDIA SUPERIOR (planteles_medio_superior)")

    # Filtrar según ámbito
    if estado_filtro:
        filtro_norm = normalizar_texto(estado_filtro)
        planteles_filtrados = [
            p for p in planteles 
            if p['cve_estado'] == estado_filtro or filtro_norm in normalizar_texto(p['entidad'])
        ]
    elif ambito in ('todos', 'nacional', 'all'):
        planteles_filtrados = planteles
    else:  # 'nayarit'
        planteles_filtrados = [p for p in planteles if p['es_nayarit']]

    # Generar inserción por lotes de 500 registros para alta velocidad
    total_filtrados = len(planteles_filtrados)
    for i in range(0, total_filtrados, 500):
        bloque = planteles_filtrados[i:i+500]
        vals = []
        for p in bloque:
            cct = p['cct'].replace("'", "''")
            sub = p['subsistema'].replace("'", "''")
            nom = p['nombre'].replace("'", "''")
            mun = p['municipio'].replace("'", "''")
            loc = p['localidad'].replace("'", "''")
            ent = p['entidad'].replace("'", "''")
            cp = buscar_codigo_postal(p['municipio'], p['localidad'], p['cve_estado'], cache_postal)
            vals.append(f"('{cct}', '{sub}', '{nom}', '{mun}', '{loc}', '{ent}', '{cp}', TRUE)")

        lineas.append(
            "INSERT INTO planteles_medio_superior (clave_plantel, codigo_subsistema, nombre, municipio, localidad, entidad, codigo_postal, activo) VALUES\n" +
            ",\n".join(vals) +
            "\nON DUPLICATE KEY UPDATE "
            "codigo_subsistema = VALUES(codigo_subsistema), "
            "nombre = VALUES(nombre), "
            "municipio = VALUES(municipio), "
            "localidad = VALUES(localidad), "
            "entidad = VALUES(entidad), "
            "codigo_postal = VALUES(codigo_postal);"
        )

    lineas.append("")
    lineas.append("COMMIT;")
    lineas.append("SET FOREIGN_KEY_CHECKS = 1;")
    lineas.append("SET UNIQUE_CHECKS = 1;")
    lineas.append("")

    return '\n'.join(lineas), total_filtrados


def ejecutar_en_mysql(sql_path: Path):
    """Ejecuta el script SQL en la base de datos MySQL local reto_iguanas."""
    cmd = [
        MYSQL_EXE,
        "--default-character-set=utf8mb4",
        "-u", "root",
        DB_NAME,
        "-e", f"source {str(sql_path).replace(os.sep, '/')}"
    ]
    print(f"Ejecutando script SQL en MySQL `{DB_NAME}`...")
    t0 = time.time()
    res = subprocess.run(cmd, capture_output=True, text=True, encoding='latin-1', errors='replace')
    t1 = time.time()
    if res.returncode != 0:
        print("Error en MySQL:", res.stderr)
        return False
    print(f"-> Ejecución en MySQL completada con éxito en {t1 - t0:.2f} s.")
    return True


def main():
    parser = argparse.ArgumentParser(
        description="Extrae planteles EMS desde PDF oficial e integra a reto_iguanas con códigos postales."
    )
    parser.add_argument(
        '--ambito',
        choices=['nayarit', 'nacional', 'todos'],
        default='nacional',
        help="Ámbito de importación: 'nacional'/'todos' (13,636 planteles) o 'nayarit' (189 planteles sede)"
    )
    parser.add_argument(
        '--estado',
        type=str,
        default=None,
        help="Filtrar por clave o nombre de estado específico (ej. '18' o 'Nayarit')"
    )
    parser.add_argument(
        '--pdf',
        type=str,
        default=str(PDF_PATH_DEFAULT),
        help="Ruta al archivo PDF del catálogo oficial"
    )
    parser.add_argument(
        '--sql-only',
        action='store_true',
        help="Solo genera el archivo SQL sin ejecutarlo en MySQL"
    )

    args = parser.parse_args()
    pdf_path = Path(args.pdf)

    if not pdf_path.exists():
        print(f"Error: No se encontró el catálogo PDF en: {pdf_path}")
        sys.exit(1)

    print("=" * 70)
    print("RETO IGUANA ITNN - INTEGRACIÓN COMPLETA DE PLANTELES MEDIO SUPERIOR")
    print(f"Catálogo fuente: {pdf_path.name}")
    print(f"Ámbito: {args.ambito.upper()} (Filtro: {args.estado or 'TODOS'})")
    print("Entidad: planteles_medio_superior | Codigo Postal: VARCHAR(5)")
    print("=" * 70)

    # 1. Cargar caché postal de la base de datos
    print("\n[1/4] Consultando códigos postales SEPOMEX desde MySQL...")
    cache_postal = cargar_cache_postal_nacional()

    # 2. Extraer registros del PDF
    print("\n[2/4] Analizando catálogo PDF oficial (PyMuPDF)...")
    t0 = time.time()
    planteles, subsistemas = extraer_planteles_pdf(pdf_path)
    t1 = time.time()
    print(f"-> Extracción completada en {t1 - t0:.2f} s: {len(planteles):,} planteles extraídos.")
    print(f"-> Subsistemas detectados: {len(subsistemas)} ({', '.join(sorted(subsistemas)[:8])}...)")

    # 3. Generar archivo SQL
    print(f"\n[3/4] Generando sentencias SQL para `planteles_medio_superior`...")
    sql_content, cant_filtrados = generar_sql(planteles, subsistemas, args.ambito, args.estado, cache_postal)
    
    SQL_OUT_PATH.parent.mkdir(parents=True, exist_ok=True)
    SQL_OUT_PATH.write_text(sql_content, encoding='utf-8')
    print(f"-> Archivo SQL guardado en: {SQL_OUT_PATH} ({cant_filtrados:,} planteles incluidos)")

    # 4. Ingestar en MySQL
    if not args.sql_only:
        print("\n[4/4] Ingestando planteles en base de datos `reto_iguanas`...")
        exito = ejecutar_en_mysql(SQL_OUT_PATH)
        if exito:
            print("\n" + "=" * 70)
            print("INTEGRACIÓN DE PLANTELES MEDIO SUPERIOR EXITOSA")
            print(f"Los {cant_filtrados:,} planteles quedaron registrados en `reto_iguanas.planteles_medio_superior`.")
            print("=" * 70)
        else:
            print("\nError al ejecutar la sentencia en MySQL.")
            sys.exit(1)


if __name__ == '__main__':
    main()
