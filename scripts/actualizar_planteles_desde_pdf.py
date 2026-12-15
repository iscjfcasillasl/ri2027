import sys
import time
import re
import fitz
import pymysql

def normalizar_texto(txt):
    if not txt:
        return ""
    txt = txt.strip().lower()
    txt = re.sub(r'[áàäâ]', 'a', txt)
    txt = re.sub(r'[éèëê]', 'e', txt)
    txt = re.sub(r'[íìïî]', 'i', txt)
    txt = re.sub(r'[óòöô]', 'o', txt)
    txt = re.sub(r'[úùüû]', 'u', txt)
    txt = re.sub(r'[ñ]', 'n', txt)
    txt = re.sub(r'[^a-z0-9 ]', ' ', txt)
    return ' '.join(txt.split())

def main():
    t0 = time.time()
    print("=== ACTUALIZACIÓN DE PLANTELES EMS DESDE CATÁLOGO OFICIAL PDF ===", flush=True)

    # 1. Conexión a Base de Datos MySQL
    conn = pymysql.connect(
        host='127.0.0.1',
        user='root',
        password='',
        database='reto_iguanas',
        charset='utf8mb4',
        autocommit=False
    )
    cursor = conn.cursor()

    # 2. Cargar Asentamientos y Códigos Postales de la Vista SEPOMEX
    print("Cargando catálogo geográfico SEPOMEX (asentamientos y CPs)...", flush=True)
    cursor.execute("""
        SELECT id_asentamiento, codigo_postal, asentamiento, municipio, estado 
        FROM vista_consulta_codigo_postal
    """)
    asenta_rows = cursor.fetchall()
    print(f"Total registros geográficos cargados: {len(asenta_rows)}", flush=True)

    # Indexar asentamientos por (municipio_norm, estado_norm) y por municipio_norm
    por_mun_edo = {}
    por_mun = {}
    
    for row in asenta_rows:
        id_asenta, cp, nom_asenta, mun, edo = row
        mun_norm = normalizar_texto(mun)
        edo_norm = normalizar_texto(edo)
        asenta_norm = normalizar_texto(nom_asenta)

        key_me = (mun_norm, edo_norm)
        if key_me not in por_mun_edo:
            por_mun_edo[key_me] = []
        por_mun_edo[key_me].append((id_asenta, cp, asenta_norm))

        if mun_norm not in por_mun:
            por_mun[mun_norm] = []
        por_mun[mun_norm].append((id_asenta, cp, asenta_norm))

    # 3. Extraer Escuelas del PDF
    pdf_path = 'docs/Catalogo_Escuelas_MediaSuperior.pdf'
    print(f"Extrayendo datos desde {pdf_path}...", flush=True)
    doc = fitz.open(pdf_path)
    total_pages = len(doc)
    
    escuelas = []
    cct_vistos = set()

    for pno in range(total_pages):
        page = doc[pno]
        tabs = page.find_tables()
        for tab in tabs.tables:
            rows = tab.extract()
            for r in rows:
                if not r or len(r) < 6:
                    continue
                cct = (r[5] or '').strip().upper()
                if cct == 'CCT' or not cct or len(cct) < 8:
                    continue
                if cct in cct_vistos:
                    continue
                cct_vistos.add(cct)

                entidad = (r[0] or '').strip()
                municipio = (r[1] or '').strip()
                localidad = (r[2] or '').strip()
                nombre = (r[3] or '').strip().replace('\n', ' ')
                subsistema = (r[4] or '').strip().upper()

                escuelas.append({
                    'cct': cct,
                    'entidad': entidad,
                    'municipio': municipio,
                    'localidad': localidad,
                    'nombre': nombre,
                    'subsistema': subsistema
                })

    print(f"Total escuelas únicas extraídas del PDF: {len(escuelas)}", flush=True)

    # 4. Cruzar con el Asentamiento y Código Postal más cercano según localidad
    print("Determinando clave de asentamiento y código postal más cercano por localidad...", flush=True)
    
    match_exacto = 0
    match_parcial = 0
    match_municipio = 0
    sin_match = 0

    datos_actualizar = []

    for esc in escuelas:
        loc_norm = normalizar_texto(esc['localidad'])
        mun_norm = normalizar_texto(esc['municipio'])
        edo_norm = normalizar_texto(esc['entidad'])

        candidatos = por_mun_edo.get((mun_norm, edo_norm))
        if not candidatos:
            candidatos = por_mun.get(mun_norm, [])

        id_asenta_sel = None
        cp_sel = None

        if candidatos:
            # 1. Búsqueda exacta de asentamiento == localidad
            for id_a, cp, a_norm in candidatos:
                if a_norm == loc_norm:
                    id_asenta_sel = id_a
                    cp_sel = cp
                    match_exacto += 1
                    break

            # 2. Búsqueda parcial (contiene o contenido)
            if not id_asenta_sel:
                for id_a, cp, a_norm in candidatos:
                    if loc_norm and (loc_norm in a_norm or a_norm in loc_norm):
                        id_asenta_sel = id_a
                        cp_sel = cp
                        match_parcial += 1
                        break

            # 3. Asentamiento cabecera o primer asentamiento del municipio
            if not id_asenta_sel and candidatos:
                id_asenta_sel = candidatos[0][0]
                cp_sel = candidatos[0][1]
                match_municipio += 1
        else:
            sin_match += 1

        datos_actualizar.append((
            esc['nombre'][:350],
            esc['localidad'][:255],
            esc['municipio'][:150],
            esc['entidad'][:50],
            cp_sel,
            id_asenta_sel,
            esc['cct']
        ))

    print(f"Resultados de vinculación geográfica:", flush=True)
    print(f" - Coincidencia exacta de localidad: {match_exacto}", flush=True)
    print(f" - Coincidencia parcial / vecindad: {match_parcial}", flush=True)
    print(f" - Asignación por cabecera de municipio: {match_municipio}", flush=True)
    print(f" - Sin coincidencia (municipio no localizado): {sin_match}", flush=True)

    # 5. Ejecutar actualizaciones en Lotes en MySQL
    print("Aplicando actualizaciones en planteles_medio_superior...", flush=True)
    
    update_sql = """
        UPDATE planteles_medio_superior 
        SET nombre = %s,
            localidad = %s,
            municipio = %s,
            entidad = %s,
            codigo_postal = COALESCE(%s, codigo_postal),
            id_asentamiento = COALESCE(%s, id_asentamiento)
        WHERE clave_plantel = %s
    """
    
    batch_size = 500
    actualizados = 0
    for i in range(0, len(datos_actualizar), batch_size):
        lote = datos_actualizar[i:i+batch_size]
        cursor.executemany(update_sql, lote)
        actualizados += len(lote)
        if actualizados % 2500 == 0 or actualizados == len(datos_actualizar):
            print(f"Progreso actualización: {actualizados}/{len(datos_actualizar)} planteles procesados...", flush=True)

    conn.commit()
    conn.close()

    print(f"\nProceso concluido exitosamente en {time.time() - t0:.2f} segundos.", flush=True)

if __name__ == '__main__':
    main()
