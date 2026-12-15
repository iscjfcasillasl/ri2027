import sys
import fitz

def main():
    doc = fitz.open('docs/Catalogo_Escuelas_MediaSuperior.pdf')
    total_pages = len(doc)
    print(f"Abriendo PDF con {total_pages} páginas...", flush=True)

    max_len_nombre = 0
    longest_nombre = ""
    max_len_loc = 0
    longest_loc = ""
    count = 0

    for p_no in range(total_pages):
        page = doc[p_no]
        tabs = page.find_tables()
        for tab in tabs.tables:
            rows = tab.extract()
            for r in rows:
                if not r or len(r) < 6:
                    continue
                cct = (r[5] or '').strip()
                if cct == 'CCT' or not cct:
                    continue
                count += 1
                nom = (r[3] or '').strip().replace('\n', ' ')
                loc = (r[2] or '').strip().replace('\n', ' ')
                if len(nom) > max_len_nombre:
                    max_len_nombre = len(nom)
                    longest_nombre = nom
                if len(loc) > max_len_loc:
                    max_len_loc = len(loc)
                    longest_loc = loc

        if (p_no + 1) % 25 == 0 or (p_no + 1) == total_pages:
            print(f"Página {p_no + 1}/{total_pages} - Escuelas procesadas: {count} - Max nombre: {max_len_nombre} - Max localidad: {max_len_loc}", flush=True)

    print("\n--- RESULTADOS FINALES ---", flush=True)
    print(f"Total escuelas extraídas: {count}", flush=True)
    print(f"Longitud máxima de nombre: {max_len_nombre}", flush=True)
    print(f"Nombre más largo: {longest_nombre}", flush=True)
    print(f"Longitud máxima de localidad: {max_len_loc}", flush=True)
    print(f"Localidad más larga: {longest_loc}", flush=True)

if __name__ == '__main__':
    main()
