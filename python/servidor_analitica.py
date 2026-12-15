"""
Servidor Microservicio FastAPI para Analítica Psicométrica, Actas y Constancias (Python 3.11+)
Plataforma Reto Iguana - ITNN
"""

import os
from typing import Any, Dict, List, Optional
from fastapi import FastAPI, HTTPException
from pydantic import BaseModel, Field

from analitica_psicometrica import AnalizadorPsicometrico
from generador_actas_constancias import GeneradorActasConstancias

app = FastAPI(
    title="Microservicio de Analítica Psicométrica Reto Iguana",
    description="Servicios de analítica psicométrica avanzada, detección de reactivos críticos, actas de finalistas y constancias oficiales con QR.",
    version="1.0.0",
)

analizador = AnalizadorPsicometrico()
generador = GeneradorActasConstancias()


class PeticionMetricasReactivo(BaseModel):
    clave_reactivo: str
    respuestas: List[Dict[str, Any]]
    puntajes_totales: List[float]
    subsistemas: Optional[List[str]] = None


class PeticionActaFinalistas(BaseModel):
    codigo_eje: str
    nombre_eje: str
    participantes: List[Dict[str, Any]]


class PeticionConstancia(BaseModel):
    alumno: Dict[str, Any]
    url_base_verificacion: Optional[str] = os.getenv(
        "APP_VERIFY_BASE_URL",
        "http://localhost/retoiguana/api/public/verificar",
    )


class PeticionPerfilVocacional(BaseModel):
    scores_macro_areas: Dict[str, float]
    latencias_ms: Optional[List[int]] = None
    rondas_completadas: int = Field(default=1, ge=1, le=20)
    eventos_resiliencia: int = Field(default=0, ge=0)
    cohorte_subsistema: Optional[List[float]] = None


@app.get("/health")
def health_check():
    return {
        "estado": "activo",
        "servicio": "Reto Iguana Analítica e IA",
        "version": "1.0.0",
        "python": "3.11+",
    }


@app.post("/analitica/reactivo")
def calcular_metricas_reactivo(peticion: PeticionMetricasReactivo):
    try:
        resultado = analizador.calcular_metricas_reactivo(
            clave_reactivo=peticion.clave_reactivo,
            respuestas=peticion.respuestas,
            puntajes_totales=peticion.puntajes_totales,
            subsistemas=peticion.subsistemas,
        )
        return resultado
    except Exception as e:
        raise HTTPException(status_code=400, detail=f"Error en cálculo psicométrico: {str(e)}")


@app.post("/actas/finalistas")
def generar_acta_finalistas(peticion: PeticionActaFinalistas):
    try:
        acta = generador.dictaminar_finalistas(
            participantes=peticion.participantes,
            codigo_eje=peticion.codigo_eje,
            nombre_eje=peticion.nombre_eje,
        )
        return acta
    except Exception as e:
        raise HTTPException(status_code=400, detail=f"Error al dictaminar acta: {str(e)}")


@app.post("/constancias/generar")
def generar_constancia(peticion: PeticionConstancia):
    try:
        constancia = generador.generar_constancia_participacion(
            alumno=peticion.alumno,
            url_base_verificacion=peticion.url_base_verificacion,
        )
        return constancia
    except Exception as e:
        raise HTTPException(status_code=400, detail=f"Error al generar constancia: {str(e)}")


@app.post("/analitica/perfil-vocacional")
def inferir_perfil_vocacional(peticion: PeticionPerfilVocacional):
    try:
        return analizador.inferir_perfil_vocacional_arquetipos(
            scores_macro_areas=peticion.scores_macro_areas,
            latencias_ms=peticion.latencias_ms,
            rondas_completadas=peticion.rondas_completadas,
            eventos_resiliencia=peticion.eventos_resiliencia,
            cohorte_subsistema=peticion.cohorte_subsistema,
        )
    except Exception as e:
        raise HTTPException(status_code=400, detail=f"Error al calcular perfil vocacional: {str(e)}")


if __name__ == "__main__":
    import uvicorn
    uvicorn.run("servidor_analitica:app", host="127.0.0.1", port=8005, reload=False)
