import os
from PIL import Image, ImageDraw, ImageFont, ImageFilter

def create_banner():
    banner_w = 2200
    banner_h = 700

    # 1. Lienzo base con gradiente institucional Reto Iguana
    base = Image.new('RGBA', (banner_w, banner_h), (0, 20, 45, 255))
    draw = ImageDraw.Draw(base)

    for y in range(banner_h):
        ratio = y / banner_h
        r = int(0 * (1 - ratio) + 10 * ratio)
        g = int(28 * (1 - ratio) + 48 * ratio)
        b = int(58 * (1 - ratio) + 85 * ratio)
        draw.line([(0, y), (banner_w, y)], fill=(r, g, b, 255))

    # Acentos de resplandor con la paleta de Reto Iguana
    glow = Image.new('RGBA', (banner_w, banner_h), (0, 0, 0, 0))
    glow_draw = ImageDraw.Draw(glow)
    
    glow_draw.ellipse([20, 40, 680, 660], fill=(132, 204, 22, 50))    # Verde lima
    glow_draw.ellipse([80, 100, 580, 600], fill=(6, 182, 212, 40))   # Cian
    glow_draw.ellipse([800, -50, 1500, 450], fill=(15, 118, 110, 35)) # Deep Teal
    glow_draw.ellipse([1600, -80, 2250, 650], fill=(250, 204, 21, 30))# Amarillo oro
    glow = glow.filter(ImageFilter.GaussianBlur(60))
    base = Image.alpha_composite(base, glow)
    draw = ImageDraw.Draw(base)

    # 2. Cargar el logotipo oficial de Reto Iguana
    logo_path = 'docs/Reto Iguana_ Descubre tu talento.png'
    if os.path.exists(logo_path):
        logo_img = Image.open(logo_path).convert('RGBA')
        
        logo_h = 600
        aspect = logo_img.width / logo_img.height
        logo_w = int(logo_h * aspect)
        logo_resized = logo_img.resize((logo_w, logo_h), Image.Resampling.LANCZOS)
        
        card_x = 35
        card_y = 35
        card_w = logo_w + 16
        card_h = logo_h + 10
        
        # Tarjeta blanca con borde verde lima y resplandor
        draw.rounded_rectangle(
            [card_x, card_y, card_x + card_w, card_y + card_h],
            radius=26,
            fill=(255, 255, 255, 252),
            outline=(132, 204, 22, 255),
            width=5
        )
        base.paste(logo_resized, (card_x + 8, card_y + 5), logo_resized)
        logo_end_x = card_x + card_w + 40
    else:
        logo_end_x = 80

    # 3. Tipografías
    try:
        font_header = ImageFont.truetype("arialbd.ttf", 16)
        font_title_main = ImageFont.truetype("arialbd.ttf", 40)
        font_subtitle = ImageFont.truetype("arialbi.ttf", 26)
        font_box_title = ImageFont.truetype("arialbd.ttf", 19)
        font_item_bold = ImageFont.truetype("arialbd.ttf", 16)
        font_item_regular = ImageFont.truetype("arial.ttf", 15)
        font_badge = ImageFont.truetype("arialbd.ttf", 15)
    except:
        font_header = ImageFont.load_default()
        font_title_main = font_header
        font_subtitle = font_header
        font_box_title = font_header
        font_item_bold = font_header
        font_item_regular = font_header
        font_badge = font_header

    # 4. Columna Central: Título y Categorías
    col_mid_x = logo_end_x
    col_mid_w = 780

    # Header institucional ajustado
    draw.rounded_rectangle([col_mid_x, 35, col_mid_x + col_mid_w, 75], radius=10, fill=(15, 118, 110, 240), outline=(6, 182, 212, 200), width=2)
    draw.text((col_mid_x + 18, 45), "TECNOLÓGICO NACIONAL DE MÉXICO • INSTITUTO TECNOLÓGICO DEL NORTE DE NAYARIT", font=font_header, fill=(204, 251, 241))

    # Título Principal
    draw.text((col_mid_x, 90), "CONVOCATORIA OFICIAL 2027", font=ImageFont.truetype("arialbd.ttf", 26), fill=(250, 204, 21))
    draw.text((col_mid_x, 125), "OLIMPIADA REGIONAL", font=font_title_main, fill=(255, 255, 255))
    draw.text((col_mid_x, 170), "DEL CONOCIMIENTO", font=font_title_main, fill=(255, 255, 255))
    draw.text((col_mid_x, 222), '"Descubre tu talento, impulsa tu futuro"', font=font_subtitle, fill=(163, 230, 53))

    # Badges Periodo e Inscripción Gratuita
    draw.rounded_rectangle([col_mid_x, 268, col_mid_x + 320, 308], radius=8, fill=(0, 43, 102, 240), outline=(250, 204, 21, 220), width=2)
    draw.text((col_mid_x + 15, 276), "PERIODO: ENERO - JUNIO 2027", font=font_badge, fill=(250, 204, 21))

    draw.rounded_rectangle([col_mid_x + 335, 268, col_mid_x + 650, 308], radius=8, fill=(21, 128, 61, 240), outline=(132, 204, 22, 220), width=2)
    draw.text((col_mid_x + 355, 276), "INSCRIPCIÓN 100% GRATUITA", font=font_badge, fill=(255, 255, 255))

    # Tarjetas de las 3 Categorías alineadas al ITNN
    tracks_start_y = 328
    tracks = [
        ("TRACK 1: LÓGICA Y CIENCIAS EXACTAS", "Alineado a: Ing. en Tecnologías de la Información y Comunicaciones (ITIC)", (15, 118, 110), (132, 204, 22)),
        ("TRACK 2: ECONÓMICO-ADMINISTRATIVO", "Alineado a: Ing. en Gestión Empresarial (IGE)", (217, 119, 6), (250, 204, 21)),
        ("TRACK 3: CIENCIAS NATURALES Y ENTORNO", "Alineado a: Ing. en Desarrollo Comunitario (IDC)", (22, 101, 52), (74, 222, 128)),
    ]

    for i, (name, align, bg_c, border_c) in enumerate(tracks):
        y = tracks_start_y + (i * 64)
        draw.rounded_rectangle([col_mid_x, y, col_mid_x + col_mid_w, y + 54], radius=10, fill=(bg_c[0], bg_c[1], bg_c[2], 230), outline=border_c, width=2)
        draw.text((col_mid_x + 16, y + 7), name, font=font_box_title, fill=(255, 255, 255))
        draw.text((col_mid_x + 16, y + 29), align, font=font_item_regular, fill=(254, 240, 138))

    draw.rounded_rectangle([col_mid_x, 530, col_mid_x + col_mid_w, 615], radius=12, fill=(0, 20, 45, 230), outline=(6, 182, 212, 180), width=2)
    draw.text((col_mid_x + 16, 538), "SEDE GRAN FINAL PRESENCIAL: CAMPUS RUIZ NAYARIT", font=font_box_title, fill=(6, 182, 212))
    draw.text((col_mid_x + 16, 563), "Participan estudiantes de 2º, 4º y 6º semestre (CBTA, CECyTE, COBAEN, CETIS, CBTIS, Prepas UAN)", font=font_item_regular, fill=(226, 232, 240))
    draw.text((col_mid_x + 16, 586), "Regla de Exclusión por Plantel: ningún alumno recibe reactivos elaborados por docentes de su escuela.", font=font_item_regular, fill=(250, 204, 21))

    # 5. Columna Derecha: Premiación y Pre-Registro
    right_x = col_mid_x + col_mid_w + 35
    right_w = banner_w - right_x - 35

    # Cuadro Premiación
    draw.rounded_rectangle([right_x, 35, right_x + right_w, 310], radius=16, fill=(5, 30, 65, 240), outline=(250, 204, 21, 230), width=2)
    
    # Barra naranja superior
    draw.rounded_rectangle([right_x, 35, right_x + right_w, 82], radius=16, fill=(234, 88, 12, 255))
    draw.text((right_x + 20, 48), "PREMIOS Y RECONOCIMIENTOS ITNN", font=font_box_title, fill=(255, 255, 255))

    draw.text((right_x + 20, 96), "• ALUMNOS DE 6º SEMESTRE:", font=font_item_bold, fill=(250, 204, 21))
    draw.text((right_x + 35, 120), "> Pase Directo a Ingenierías ITNN (sin examen de admisión)", font=font_item_regular, fill=(255, 255, 255))
    draw.text((right_x + 35, 144), "> Beca del 100% en Cuota de Inscripción al 1er Semestre", font=font_item_bold, fill=(163, 230, 53))
    draw.text((right_x + 35, 168), "> Medalla Oficial de Honor y Diploma de Excelencia", font=font_item_regular, fill=(255, 255, 255))

    draw.text((right_x + 20, 200), "• 2º Y 4º SEMESTRE / SECUNDARIAS:", font=font_item_bold, fill=(250, 204, 21))
    draw.text((right_x + 35, 224), "> Constancia de Mérito Académico con Valor Curricular", font=font_item_regular, fill=(255, 255, 255))
    draw.text((right_x + 35, 248), "> Pase Anticipado al Expediente de Talento STEM ITNN", font=font_item_regular, fill=(255, 255, 255))
    draw.text((right_x + 35, 272), "> Trofeo 'Garra Iguana' para el Plantel Campeón", font=font_item_bold, fill=(254, 240, 138))

    # Cuadro Pre-Registro CTA
    draw.rounded_rectangle([right_x, 328, right_x + right_w, 615], radius=16, fill=(15, 118, 110, 240), outline=(132, 204, 22, 255), width=2)
    draw.text((right_x + 20, 344), "¡PRE-REGISTRO EN LÍNEA ABIERTO!", font=ImageFont.truetype("arialbd.ttf", 22), fill=(250, 204, 21))
    draw.text((right_x + 20, 378), "Inscríbete de forma gratuita en el portal oficial:", font=font_item_bold, fill=(255, 255, 255))
    draw.text((right_x + 20, 402), "retoiguana.nortenayarit.tecnm.mx", font=ImageFont.truetype("arialbd.ttf", 18), fill=(204, 251, 241))
    
    draw.text((right_x + 20, 436), "Requisitos:", font=font_item_bold, fill=(250, 204, 21))
    draw.text((right_x + 20, 458), "1. Estar inscrito en el ciclo Enero - Junio 2027.", font=font_item_regular, fill=(255, 255, 255))
    draw.text((right_x + 20, 480), "2. CURP oficial (18 caracteres).", font=font_item_regular, fill=(255, 255, 255))
    draw.text((right_x + 20, 502), "3. Correo electrónico activo y teléfono de contacto.", font=font_item_regular, fill=(255, 255, 255))
    
    # Botón dorado llamativo
    draw.rounded_rectangle([right_x + 20, 540, right_x + right_w - 20, 595], radius=10, fill=(250, 204, 21, 255))
    draw.text((right_x + 40, 554), "COMENZAR PRE-REGISTRO CON TU CURP", font=ImageFont.truetype("arialbd.ttf", 17), fill=(0, 31, 63))

    # 6. Barra Inferior Institucional
    bar_y = 650
    draw.rectangle([0, bar_y, banner_w, banner_h], fill=(0, 15, 32, 255))
    draw.line([(0, bar_y), (banner_w, bar_y)], fill=(132, 204, 22, 255), width=3)
    
    lema_footer = "Ciencia, Tecnología e Innovación para el Desarrollo • ¡Somos Iguanas, Somos Tec! • Instituto Tecnológico del Norte de Nayarit"
    draw.text((45, bar_y + 14), lema_footer, font=font_item_bold, fill=(226, 232, 240))
    draw.text((banner_w - 420, bar_y + 14), "RETO IGUANA ITNN • EDICIÓN OFICIAL 2027", font=font_item_bold, fill=(250, 204, 21))

    # Guardar en public/img y en docs
    os.makedirs('api/public/img', exist_ok=True)
    os.makedirs('docs', exist_ok=True)
    
    out_public = 'api/public/img/banner_convocatoria_reto_iguana_2027.png'
    out_docs = 'docs/banner_convocatoria_reto_iguana_2027.png'
    
    base.save(out_public, 'PNG')
    base.save(out_docs, 'PNG')
    print("Banner final generado sin errores.")

if __name__ == '__main__':
    create_banner()
