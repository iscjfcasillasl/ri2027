# Reto Iguana – Paquete SDD v1.1

**Institución:** Instituto Tecnológico del Norte de Nayarit (ITNN)  
**Fecha de corte:** 12 de noviembre de 2026  
**Estado:** Línea base ampliada propuesta para revisión y ratificación. No constituye aprobación institucional ni certificación técnica, jurídica o psicométrica.

## 1. Qué contiene

| Archivo | Propósito |
|---|---|
| `01_Constitucion_Tecnica_Reto_Iguana_v1.0.docx` | Principios permanentes, límites tecnológicos, gobernanza, privacidad, calidad y protocolo para agentes. |
| `01_constitucion_tecnica.md` | Fuente Markdown de la Constitución. |
| `02_Documento_Maestro_SDD_Reto_Iguana_v1.0.docx` | Documento rector de alcance, dominios, arquitectura, flujos, roadmap, riesgos y decisiones. |
| `02_documento_maestro_sdd.md` | Fuente Markdown del Documento Maestro. |
| `03_Catalogo_Integral_Requisitos_Reto_Iguana_v1.1.docx` | Catálogo ampliado de 297 requisitos con criterios de aceptación, 26 dominios, reglas, decisiones, riesgos y correspondencia con sprints. |
| `03_catalogo_completo_requisitos.md` | Fuente Markdown del catálogo integral. |
| `04_matriz_trazabilidad_requisitos_v1.1.csv` | Matriz operativa con 297 requisitos, criterio de aceptación y campos para especificación, tarea, prueba, responsable y evidencia. |
| `05_registro_decisiones_v1.1.csv` | Registro de 26 decisiones pendientes con prioridad, recomendación no aprobada y responsable sugerido. |
| `templates/` | Plantillas para spec, plan, tareas, checklist, test plan y ADR. |

## 2. Qué se completó en v1.1

- 297 requisitos identificados, únicos y con criterio de aceptación no vacío.
- 26 dominios funcionales cubiertos: identidad, RBAC, institución, planteles, trayectoria, convocatorias, ejes, reactivos, exámenes, evidencias, evaluación, resultados, Tekí, rondas, perfilado, telemetría, psicometría, orientación, analítica, portal, documentos, notificaciones, privacidad, auditoría, infraestructura y continuidad.
- 26 decisiones pendientes registradas, con prioridad y responsable sugerido.
- Catálogo de 15 macroáreas, niveles N1–N5 y rondas de dificultad preservados.
- Roadmap original de 10 sprints y plan separado MVP/expansión/consolidación preservados.
- Reglas de integridad de respuestas/evidencias, asignación de evaluadores, exclusión interplanteles, expediente longitudinal y límites de acceso psicométrico ampliados.

## 3. Cómo leer el catálogo

- **LB:** línea base documentada o instrucción explícita.
- **DR:** derivado técnico necesario para hacer verificable una regla de base.
- **PT:** propuesta técnica que requiere aprobación.
- **BLQ:** requisito bloqueado por contradicción o decisión pendiente.

Prioridad P0 = bloqueante del flujo afectado; P1 = necesario para liberar el módulo; P2 = evolutivo. Los estados no convierten una propuesta en una decisión institucional.

## 4. Orden de trabajo

1. Incorporar Markdown, CSV y plantillas al repositorio privado bajo `docs/`.
2. Realizar Discovery del repositorio y base de datos reales antes de crear migraciones.
3. Comparar los 297 requisitos con código, rutas, modelos, tablas, SP, triggers y permisos existentes.
4. Registrar para cada requisito si está EXISTE, PARCIAL, FALTANTE, DUPLICADO, CONFLICTO o NO VERIFICABLE.
5. Resolver bloqueos P0 que afectan el módulo a implementar.
6. Crear una especificación independiente por funcionalidad utilizando `templates/`.
7. Ejecutar Specify → Clarify → Plan → Checklist → Tasks → Analyze → Implement → Converge.
8. Actualizar la matriz CSV con tareas, pruebas, resultados y evidencias.

## 5. Precauciones obligatorias

- No reemplazar ni reconstruir el repositorio completo para añadir funcionalidades.
- No ejecutar migraciones destructivas sobre producción.
- No duplicar usuarios canónicos ITNN, catálogos o entidades existentes.
- No modificar respuestas ni evidencias selladas.
- No aplicar consultas directas para eludir SP-Only.
- No asumir que SUPER_ADMIN tiene acceso nominal irrestricto a expedientes psicométricos.
- No utilizar IQ/vocación/resiliencia para ganadores o decisiones académicas mientras estén vigentes los bloqueos correspondientes.
- No entrenar un modelo psicométrico definitivo sin validación externa y especialista responsable.

## 6. Temas críticos por resolver

Los primeros bloqueos de mayor impacto incluyen:

- `RI-DEC-001`: N1 obligatorio frente a perfilado voluntario.
- `RI-DEC-002`: instrumento común independiente o integrado en N1–N5.
- `RI-DEC-003`: uso del índice de resiliencia para desempates académicos.
- `RI-DEC-004`: alcance de evidencia obligatoria por tipo de reactivo.
- `RI-DEC-005/006`: custodio, privacidad, consentimiento y asentimiento.
- `RI-DEC-013`: conservación y eliminación por categoría de dato.
- `RI-DEC-014/015`: alcance offline, RPO/RTO y concurrencia.
- `RI-DEC-016`: reconocimiento jurídico de firma/QR/HMAC.
- `RI-DEC-024/025`: versiones reales del entorno y excepciones SP-Only.

Resolver solo las decisiones que bloqueen el módulo que se vaya a especificar; no detener dominios independientes que puedan avanzar de forma segura.

## 7. Legal y metodología

La referencia jurídica estatal debe actualizarse contra el Periódico Oficial de Nayarit, fuente oficial de publicación. El Congreso informa la aprobación de la nueva Ley estatal de protección de datos personales el 21 de mayo de 2026; un repositorio jurídico secundario registra publicación en el Periódico Oficial el 1 de junio de 2026. El área jurídica debe cotejar el decreto y sus transitorios directamente con el Periódico Oficial antes de aprobar avisos, consentimientos, transferencias o retención.

- Congreso de Nayarit – legislación estatal: https://congresonayarit.gob.mx/legislacion-estatal/
- Congreso de Nayarit – aprobación de nueva ley: https://congresonayarit.gob.mx/aprueba-congreso-nueva-ley-de-proteccion-de-datos-personales-en-nayarit/
- Periódico Oficial de Nayarit: https://periodicooficial.nayarit.gob.mx/
- GitHub Spec Kit: https://github.github.com/spec-kit/

## 8. Límites de esta entrega

Este paquete completa y estructura requisitos documentales. No ha inspeccionado el repositorio de código ni la base de datos de producción, no crea migraciones, no implementa funcionalidades, no despliega servicios y no certifica validez jurídica o psicométrica. La aceptación requiere Discovery, ratificación institucional y pruebas del sistema real.
