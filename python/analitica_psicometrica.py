"""
Módulo de Analítica Psicométrica Avanzada para Reto Iguana ITNN (Python 3.11+)
Calcula:
1. Tasa de error y clasificación de reactivos críticos (error >= 75%).
2. Índice de discriminación psicométrica (D = P_superior - P_inferior).
3. Correlación biserial puntual (r_pbi).
4. Detección de sesgo diferencial de ítems (DIF) por subsistema o plantel.
"""

import math
import statistics
from typing import Any, Dict, List, Optional

try:
    import numpy as np  # type: ignore
except ImportError:
    class _NumpyFallback:
        @staticmethod
        def array(seq, dtype=float):
            cast = bool if dtype is bool else (int if dtype is int else float)
            return [cast(x) for x in seq]

        @staticmethod
        def sum(seq):
            return sum(seq)

        @staticmethod
        def mean(seq):
            vals = list(seq)
            return float(statistics.fmean(vals)) if vals else 0.0

        @staticmethod
        def std(seq, ddof: int = 0):
            vals = [float(x) for x in seq]
            if len(vals) <= ddof:
                return 0.0
            return float(statistics.pstdev(vals) if ddof == 0 else statistics.stdev(vals))

        @staticmethod
        def sqrt(x: float):
            return math.sqrt(max(0.0, float(x)))

        @staticmethod
        def argsort(seq):
            return [i for i, _ in sorted(enumerate(seq), key=lambda p: p[1])]

        @staticmethod
        def round(x: float):
            return round(x)

    np = _NumpyFallback()  # type: ignore


class AnalizadorPsicometrico:
    """
    Motor psicométrico para la evaluación de reactivos en olimpiadas del conocimiento.
    """

    UMBRAL_REACTIVO_CRITICO = 75.0  # Porcentaje de error mínimo para clasificar como crítico
    PORCENTAJE_GRUPO_EXTREMO = 0.27  # Proporción de Kelly para grupos superior e inferior

    @staticmethod
    def clasificar_discriminacion(indice_d: float) -> str:
        """
        Interpreta cualitativamente el índice de discriminación de Ebel.
        """
        if indice_d >= 0.40:
            return "Excelente discriminación (reactivo de alta calidad)"
        elif indice_d >= 0.30:
            return "Buena discriminación (reactivo adecuado)"
        elif indice_d >= 0.20:
            return "Discriminación regular (sujeto a revisión por el comité)"
        else:
            return "Discriminación deficiente (posible ambigüedad o reactivo defectuoso)"

    def calcular_metricas_reactivo(
        self,
        clave_reactivo: str,
        respuestas: List[Dict[str, Any]],
        puntajes_totales: List[float],
        subsistemas: Optional[List[str]] = None,
    ) -> Dict[str, Any]:
        """
        Calcula las métricas psicométricas integrales de un reactivo.

        :param clave_reactivo: Clave alfanumérica única del reactivo.
        :param respuestas: Lista de diccionarios con 'es_correcta' (bool) y 'tiempo_segundos' (opcional).
        :param puntajes_totales: Puntaje total obtenido en el examen por cada alumno correspondiente.
        :param subsistemas: Lista del subsistema escolar del alumno para análisis de sesgo (DIF).
        :return: Diccionario con métricas psicométricas y banderas de advertencia.
        """
        n = len(respuestas)
        if n == 0:
            return {
                "clave_reactivo": clave_reactivo,
                "total_aplicaciones": 0,
                "total_aciertos": 0,
                "total_errores": 0,
                "tasa_error": 0.0,
                "indice_dificultad_p": 0.0,
                "es_critico": False,
                "indice_discriminacion_d": 0.0,
                "correlacion_biserial_rpbi": 0.0,
                "interpretacion_discriminacion": "Sin aplicaciones suficientes",
                "alerta_sesgo_dif": False,
                "sesgo_subsistemas": {},
            }

        valores_correctos = np.array([1 if r.get("es_correcta") else 0 for r in respuestas], dtype=int)
        puntajes = np.array(puntajes_totales, dtype=float)

        total_aciertos = int(np.sum(valores_correctos))
        total_errores = n - total_aciertos

        # 1. Dificultad (p) y Tasa de Error
        indice_p = round(float(total_aciertos / n), 4)
        tasa_error = round(float((total_errores / n) * 100), 2)
        es_critico = tasa_error >= self.UMBRAL_REACTIVO_CRITICO

        # 2. Índice de Discriminación (D) de Kelly (27% superior vs 27% inferior)
        indice_d = 0.0
        if n >= 4:
            orden = np.argsort(puntajes)
            tamano_extremo = max(1, int(np.round(n * self.PORCENTAJE_GRUPO_EXTREMO)))

            indices_inferiores = orden[:tamano_extremo]
            indices_superiores = orden[-tamano_extremo:]

            aciertos_sup = np.sum(valores_correctos[indices_superiores])
            aciertos_inf = np.sum(valores_correctos[indices_inferiores])

            p_sup = aciertos_sup / tamano_extremo
            p_inf = aciertos_inf / tamano_extremo
            indice_d = round(float(p_sup - p_inf), 4)

        # 3. Correlación Biserial Puntual (r_pbi)
        r_pbi = 0.0
        desv_est = float(np.std(puntajes, ddof=0))
        if desv_est > 1e-6 and 0 < total_aciertos < n:
            media_aciertos = float(np.mean(puntajes[valores_correctos == 1]))
            media_errores = float(np.mean(puntajes[valores_correctos == 0]))
            p = total_aciertos / n
            q = 1.0 - p
            r_pbi = round(float(((media_aciertos - media_errores) / desv_est) * np.sqrt(p * q)), 4)

        # 4. Detección de Sesgo (DIF - Differential Item Functioning) por Subsistema
        alerta_sesgo = False
        sesgo_por_subsistema: Dict[str, Dict[str, Any]] = {}

        if subsistemas and len(subsistemas) == n:
            subs_unicos = list(set(subsistemas))
            if len(subs_unicos) > 1:
                tasas_error_sub: Dict[str, float] = {}
                for sub in subs_unicos:
                    sub_mask = np.array([s == sub for s in subsistemas])
                    n_sub = int(np.sum(sub_mask))
                    if n_sub > 0:
                        aciertos_sub = int(np.sum(valores_correctos[sub_mask]))
                        tasa_err_sub = round(float(((n_sub - aciertos_sub) / n_sub) * 100), 2)
                        tasas_error_sub[sub] = tasa_err_sub
                        sesgo_por_subsistema[sub] = {
                            "n": n_sub,
                            "tasa_error": tasa_err_sub,
                            "aciertos": aciertos_sub,
                        }

                # Si la brecha máxima de tasa de error entre subsistemas supera el 25%, se alerta sesgo
                if len(tasas_error_sub) >= 2:
                    brecha = max(tasas_error_sub.values()) - min(tasas_error_sub.values())
                    if brecha >= 25.0:
                        alerta_sesgo = True

        return {
            "clave_reactivo": clave_reactivo,
            "total_aplicaciones": n,
            "total_aciertos": total_aciertos,
            "total_errores": total_errores,
            "tasa_error": tasa_error,
            "indice_dificultad_p": indice_p,
            "es_critico": es_critico,
            "indice_discriminacion_d": indice_d,
            "correlacion_biserial_rpbi": r_pbi,
            "interpretacion_discriminacion": self.clasificar_discriminacion(indice_d),
            "alerta_sesgo_dif": alerta_sesgo,
            "sesgo_subsistemas": sesgo_por_subsistema,
        }

    @staticmethod
    def factor_latencia_decision(tiempo_ms: int) -> float:
        """
        Regla de ponderación temporal del documento Misión Instinto:
        < 4000 ms => 1.5x (convicción rápida)
        4000..10000 ms => 1.0x (reflexión normal)
        > 10000 ms => 0.5x (duda prolongada)
        """
        if tiempo_ms > 0 and tiempo_ms < 4000:
            return 1.5
        if tiempo_ms > 10000:
            return 0.5
        return 1.0

    def inferir_perfil_vocacional_arquetipos(
        self,
        scores_macro_areas: Dict[str, float],
        latencias_ms: Optional[List[int]] = None,
        rondas_completadas: int = 1,
        eventos_resiliencia: int = 0,
        cohorte_subsistema: Optional[List[float]] = None,
    ) -> Dict[str, Any]:
        """
        Infiere distribución bayesiana sobre los 5 arquetipos conductuales y calcula Z-score intra-subsistema.
        """
        latencias = [int(x) for x in (latencias_ms or [5000]) if x >= 0] or [5000]
        lat_media = float(np.mean(latencias))
        multiplicador_promedio = float(np.mean([self.factor_latencia_decision(ms) for ms in latencias]))

        ponderado: Dict[str, float] = {
            k: round(float(v) * multiplicador_promedio, 2)
            for k, v in scores_macro_areas.items()
        }

        valores = list(ponderado.values()) or [10.0]
        puntaje_total = float(np.sum(valores))
        z_sub = 0.0
        if cohorte_subsistema and len(cohorte_subsistema) >= 2:
            arr_coh = np.array(cohorte_subsistema, dtype=float)
            sd_coh = float(np.std(arr_coh, ddof=0))
            if sd_coh > 1e-6:
                z_sub = round((puntaje_total - float(np.mean(arr_coh))) / sd_coh, 3)

        arquetipos_raw = {
            "Iterador rápido": 20.0 + (35.0 if lat_media < 4000 else 12.0) + min(24.0, eventos_resiliencia * 7.0),
            "Explorador sistemático": 22.0 + (30.0 if 4000 <= lat_media <= 9500 else 14.0) + min(18.0, len(latencias) * 1.5),
            "Preciso bajo presión": 18.0 + (28.0 if puntaje_total >= 180 else 14.0) + min(18.0, float(rondas_completadas) * 4.0),
            "Intuitivo calibrado": 20.0 + (28.0 if lat_media < 4500 else 11.0) + min(14.0, multiplicador_promedio * 8.0),
            "Adaptador flexible": 20.0 + min(28.0, float(rondas_completadas) * 7.0) + min(24.0, eventos_resiliencia * 8.0),
        }

        suma_arq = max(1.0, sum(arquetipos_raw.values()))
        ordenados = sorted(arquetipos_raw.items(), key=lambda x: x[1], reverse=True)
        top3 = [
            {"nombre": nombre, "probabilidad": round((val / suma_arq) * 100.0, 2)}
            for nombre, val in ordenados[:3]
        ]

        confianza = "ALTO" if rondas_completadas >= 4 else ("MEDIO" if rondas_completadas >= 2 else "BAJO")

        return {
            "scores_ponderados": ponderado,
            "latencia_promedio_ms": round(lat_media, 1),
            "multiplicador_latencia_promedio": round(multiplicador_promedio, 2),
            "z_score_subsistema": z_sub,
            "arquetipos_top3": top3,
            "arquetipo_principal": top3[0]["nombre"],
            "nivel_confianza": confianza,
        }
