"""
Generador de Actas Oficiales de Finalistas y Constancias de Participación con Código QR (Python 3.11+)
Reto Iguana - Instituto Tecnológico del Norte de Nayarit (TecNM)
"""

import base64
import hashlib
import hmac
import io
import json
import os
import time
from typing import Any, Dict, List, Optional
import qrcode


class GeneradorActasConstancias:
    """
    Genera actas oficiales con desempate jerárquico y constancias con códigos QR verificables.
    """

    def __init__(self, clave_secreta_institucional: Optional[str] = None):
        secreto = (clave_secreta_institucional if clave_secreta_institucional is not None else os.environ.get("RETO_IGUANA_ACTAS_SECRET", "")).strip()
        if not secreto:
            raise ValueError(
                "Falta configurar la variable de entorno RETO_IGUANA_ACTAS_SECRET o pasar clave_secreta_institucional explícitamente."
            )
        self.clave_secreta = secreto.encode("utf-8")

    def generar_token_verificacion(self, curp: str, folio_examen: str, codigo_eje: str) -> str:
        """
        Genera un token criptográfico firmado para la validación pública de constancias.
        """
        payload = {
            "curp": curp,
            "folio": folio_examen,
            "eje": codigo_eje,
            "ts": int(time.time()),
        }
        payload_bytes = json.dumps(payload, separators=(",", ":")).encode("utf-8")
        firma = hmac.new(self.clave_secreta, payload_bytes, hashlib.sha256).hexdigest()

        token_compuesto = f"{base64.urlsafe_b64encode(payload_bytes).decode('utf-8')}.{firma[:16]}"
        return token_compuesto

    def generar_qr_base64(self, url_verificacion: str) -> str:
        """
        Genera una imagen PNG en Base64 con el código QR apuntando a la URL de verificación.
        """
        qr = qrcode.QRCode(
            version=1,
            error_correction=qrcode.constants.ERROR_CORRECT_M,
            box_size=6,
            border=2,
        )
        qr.add_data(url_verificacion)
        qr.make(fit=True)

        img = qr.make_image(fill_color="#0F766E", back_color="white")  # Verde Teal Institucional ITNN
        buffer = io.BytesIO()
        img.save(buffer, format="PNG")
        buffer.seek(0)
        return base64.b64encode(buffer.getvalue()).decode("utf-8")

    def dictaminar_finalistas(
        self,
        participantes: List[Dict[str, Any]],
        codigo_eje: str,
        nombre_eje: str,
    ) -> Dict[str, Any]:
        """
        Aplica los criterios oficiales de desempate académico:
        1. Mayor puntaje final / calificación (calificacion_obtenida DESC).
        2. Menor duración / tiempo empleado en segundos (duracion_segundos ASC).
        3. Mayor número de aciertos en reactivos de máxima dificultad (aciertos_nivel_3 DESC).
        """
        # Filtrar por eje si viene mezclado
        filtrados = [p for p in participantes if p.get("codigo_eje") == codigo_eje]

        def criterio_ordenamiento(p: Dict[str, Any]):
            calif = float(p.get("calificacion_obtenida", 0.0))
            duracion = int(p.get("duracion_segundos", 999999))
            nivel3 = int(p.get("aciertos_nivel_3", 0))
            # Tuple de orden: (-calif, duracion, -nivel3)
            return (-calif, duracion, -nivel3)

        ordenados = sorted(filtrados, key=criterio_ordenamiento)

        tabla_posiciones = []
        lugares_texto = {1: "Primer Lugar (Campeón)", 2: "Segundo Lugar", 3: "Tercer Lugar"}

        for idx, p in enumerate(ordenados):
            pos = idx + 1
            tabla_posiciones.append({
                "posicion": pos,
                "lugar_texto": lugares_texto.get(pos, f"{pos}° Lugar"),
                "curp": p.get("curp"),
                "nombre_completo": p.get("nombre_completo"),
                "plantel": p.get("plantel"),
                "subsistema": p.get("subsistema"),
                "calificacion_final": float(p.get("calificacion_obtenida", 0.0)),
                "duracion_segundos": int(p.get("duracion_segundos", 0)),
                "aciertos_nivel_3": int(p.get("aciertos_nivel_3", 0)),
                "es_finalista": pos <= 3,
            })

        acta = {
            "folio_acta": f"ACTA-{codigo_eje}-{int(time.time())}",
            "codigo_eje": codigo_eje,
            "nombre_eje": nombre_eje,
            "total_participantes": len(ordenados),
            "ganadores": tabla_posiciones[:3],
            "tabla_completa": tabla_posiciones,
            "sello_digital": hashlib.sha256(json.dumps(tabla_posiciones[:3]).encode()).hexdigest()[:24],
            "fecha_dictamen": time.strftime("%Y-%m-%d %H:%M:%S"),
        }

        return acta

    def generar_constancia_participacion(
        self,
        alumno: Dict[str, Any],
        url_base_verificacion: str = "http://localhost/ciencias-basicas/api/public/verificar",
    ) -> Dict[str, Any]:
        """
        Genera el paquete oficial de la constancia digital con QR de validación criptográfica.
        """
        curp = alumno["curp"]
        folio_examen = alumno["folio_examen"]
        codigo_eje = alumno["codigo_eje"]

        token = self.generar_token_verificacion(curp, folio_examen, codigo_eje)
        url_completa = f"{url_base_verificacion}/{token}"
        qr_b64 = self.generar_qr_base64(url_completa)

        return {
            "folio_examen": folio_examen,
            "curp_alumno": curp,
            "nombre_alumno": alumno.get("nombre_completo"),
            "plantel_alumno": alumno.get("plantel"),
            "subsistema_alumno": alumno.get("subsistema"),
            "codigo_eje": codigo_eje,
            "nombre_eje": alumno.get("nombre_eje", "Ciencias Básicas"),
            "token_criptografico": token,
            "url_verificacion": url_completa,
            "qr_imagen_base64": qr_b64,
            "emisor": "Instituto Tecnológico del Norte de Nayarit (TecNM)",
            "fecha_emision": time.strftime("%d de %B de %Y"),
        }
