# RETO IGUANA – MISIÓN INSTINTO
## Documento Maestro de Desarrollo Guiado por Especificaciones (SDD)

**Código:** RI-SDD-001  
**Versión:** 1.0  
**Estado:** Línea base documental propuesta; requiere ratificación de los bloqueos P0  
**Fecha de corte:** 12 de noviembre de 2026  
**Institución:** Instituto Tecnológico del Norte de Nayarit (ITNN)  
**Dominio previsto:** `retoiguana.nortenayarit.tecnm.mx`  
**Documento rector:** Constitución Técnica RI-CONST v1.0  
**Fuente interna:** Reto iguana mision instinto.pdf (340 páginas)

> **Regla de lectura.** Este documento consolida decisiones expresadas en la fuente interna. Distingue entre: **Línea base documentada** (aparece expresamente en el material), **Propuesta técnica** (opción sugerida pero no validada) y **Pendiente de aprobación** (contradicción o dato incompleto). No debe interpretarse que todos los diseños ya fueron implementados o aprobados formalmente.

---

# 0. Control documental

| Campo | Valor |
|---|---|
| Identificador | RI-SDD-001 |
| Versión | 1.0 |
| Estado | Borrador de línea base |
| Responsable institucional | ITNN / Subdirección Académica (operación del evento) |
| Aprobación institucional | Pendiente de acta |
| Aprobación técnica | Pendiente de revisión del repositorio y ambiente real |
| Responsable de privacidad | Por designar/confirmar |
| Responsable psicométrico | Especialista por designar/confirmar |
| Revisión | Ante cambios relevantes y antes de cada liberación mayor |

## 0.1 Historial de versiones

| Versión | Fecha | Cambio |
|---|---|---|
| 0.1 | 12-11-2026 | Primera consolidación SDD del PDF fuente y decisiones conocidas |
| 1.0 | 12-11-2026 | Línea base estructurada para revisión y ratificación; no implica aprobación formal |

---

# 1. Resumen ejecutivo

Reto Iguana – Misión Instinto es un ecosistema digital institucional del ITNN para operar una convocatoria/concurso académico dirigido a estudiantes de Educación Media Superior, desarrollar una experiencia gamificada con Tekí, capturar señales de habilidades y preferencias, apoyar la orientación educativa y producir información agregada útil para planteles, subsistemas y planeación regional.

La solución reúne tres flujos de información:

- **A. Juego – Tekí:** decisiones, exploración, adaptación, microjuegos y señales de fortalezas.
- **B. Evento – Olimpiada:** reactivos, evidencias, exámenes, evaluación, arbitraje, resultados y reconocimientos.
- **C. Trayectoria:** historial de alumno, cambios de plantel, egreso y seguimiento posterior para estudiar trayectorias y validar a largo plazo las señales de orientación.

La arquitectura debe impedir que el contenido académico distinto de los subsistemas se confunda con una escala común de orientación. Para ello, el PDF plantea un segundo instrumento o entorno común, neutral respecto al subsistema, y reglas de normalización e invariancia de medición.

La plataforma integra gobernanza ITNN/EMS, RBAC, convocatorias versionadas, banco de reactivos, evidencias, cinco niveles de Tekí, rondas progresivas, microjuegos, telemetría, procesamiento psicométrico, paneles, comunicación pública, documentos oficiales con firma/QR/hash, seguimiento longitudinal y continuidad operativa.

**Principio rector:** no comenzar por el código ni por la red neuronal. Primero se ratifica la especificación, se resuelven contradicciones, se inspecciona el repositorio y se valida la arquitectura actual. Cada funcionalidad pasa por Specify → Clarify → Plan → Checklist → Tasks → Analyze → Implement → Converge.

---

# 2. Fuente de verdad y método de consolidación

## 2.1 Fuentes consideradas

1. Documento PDF de 340 páginas aportado para el proyecto.
2. Correcciones explícitas posteriores del responsable del proyecto, especialmente Apache como servidor web y el Director del ITNN como firmante de los documentos oficiales.
3. Referencias públicas actuales sobre Spec-Driven Development y protección de datos, incorporadas únicamente como contexto externo.

## 2.2 Clasificación de la información

- **LD – Línea base documentada:** requisito o decisión que aparece expresamente en el PDF o en una corrección explícita.
- **PT – Propuesta técnica:** arquitectura, algoritmo, parámetro o mecanismo sugerido que requiere validación técnica/científica.
- **PA – Pendiente de aprobación:** contradicción, regla incompleta, parámetro sin responsable o decisión de gobierno no cerrada.

La etiqueta se utiliza para evitar que un prototipo, ejemplo SQL o hiperparámetro ilustrativo se convierta accidentalmente en compromiso de producción.

## 2.3 Control de contradicciones

El registro de decisiones pendientes de la sección 21 es parte obligatoria de esta línea base. Los bloqueos P0 impiden implementar el flujo afectado, no necesariamente todos los dominios independientes.

---

# 3. Visión, propósito y objetivos

## 3.1 Propósito institucional

- Aportar a los planteles EMS información agregada sobre habilidades, competencias y necesidades de aprendizaje.
- Identificar fortalezas y patrones de resolución, evitando encasillar al estudiante.
- Apoyar campañas de oferta educativa con narrativas que amplíen opciones.
- Relacionar la formación EMS con oportunidades de educación superior y sectores productivos regionales.
- Mantener seguimiento histórico de los estudiantes a través de planteles, subsistemas, convocatorias y egreso, conforme a reglas de privacidad.

## 3.2 Objetivos funcionales

1. Administrar usuarios institucionales y EMS con autenticación y permisos diferenciados.
2. Administrar planteles, subsistemas, ejes temáticos, usuarios locales y alumnos.
3. Publicar y versionar convocatorias reproducibles en el portal.
4. Operar concursos, reactivos, exámenes, evidencias, arbitrajes, rankings y reconocimientos.
5. Proporcionar la aventura de Tekí en cinco niveles y rondas progresivas.
6. Registrar telemetría y elaborar indicadores de orientación.
7. Validar los instrumentos y modelos antes de presentar resultados como confiables.
8. Producir reportes individuales y agregados con restricciones apropiadas.
9. Emitir documentos oficiales verificables.
10. Disponer de continuidad y protocolos de contingencia.

## 3.3 No objetivos / límites de uso

- No emitir diagnósticos clínicos ni coeficiente intelectual clínico a partir del juego.
- No usar la orientación como filtro de admisión, disciplina o exclusión.
- No comparar directamente puntuaciones crudas de instrumentos curriculares distintos.
- No entrenar una red neuronal definitiva sin datos de referencia, tamaño de muestra suficiente y validación externa.
- No automatizar decisiones institucionales de alto impacto sin revisión y aprobación humana.

---

# 4. Modelo lógico de tres flujos

## 4.1 Flujo A – Juego/Tekí

Captura el proceso de resolución, las decisiones, preferencias situacionales, persistencia, exploración, reacción a cambios, uso de herramientas, adaptación a imprevistos y señales de habilidades. Incluye los cinco niveles, microjuegos, narrativa, rondas y telemetría.

## 4.2 Flujo B – Evento/Olimpiada

Captura conocimiento académico duro y desempeño en los ejes definidos por cada subsistema. Debe respetar banco de reactivos, convocatoria, calendario, fases, evidencias, evaluación colegiada y reglas de desempate vigentes.

## 4.3 Flujo C – Trayectoria

Mantiene la historia del alumno y, con la base jurídica y autorizaciones correspondientes, registra transición, egreso, estudios posteriores y empleo. El propósito es evaluar a largo plazo si las señales del juego tienen relación con las trayectorias reales y orientar la planeación institucional.

## 4.4 Separación técnica

- Mantener identificadores propios por flujo y un mecanismo explícito de vínculo cuando proceda.
- Separar identidad directa de telemetría seudonimizada.
- No incorporar la etiqueta de subsistema como predictor directo del modelo común de perfilado, según la propuesta de neutralidad del documento.
- Usar las métricas académicas solo como contexto o comparación intragrupo cuando la especificación validada así lo permita.
- Registrar por separado consentimientos y finalidades.

---

# 5. Actores, gobernanza y responsabilidades

## 5.1 Autoridades y roles institucionales

| Actor | Responsabilidad documentada | Límite que debe preservar el sistema |
|---|---|---|
| Director del ITNN | Autoridad institucional y firmante oficial de documentos del evento | Firma y aprobaciones institucionales; no asumir operación diaria de todos los módulos |
| Subdirector Académico | Dueño operativo del evento; agenda, comités, liberación de resultados y reprogramación | Sus acciones operativas deben quedar auditadas; es el autorizador único de reprogramaciones según el protocolo fuente |
| Superadministrador técnico | Infraestructura, servidores, respaldos y soporte técnico | Separar operación técnica de evaluación académica y firma oficial |
| Vinculación | Relación y seguimiento con planteles EMS | Solo datos necesarios para vinculación y dentro de ámbito autorizado |
| Planeación | Reportes de planeación | Priorizar agregados y datos mínimos |
| Desarrollo Académico | Apoyo académico y de mejora | Facultades concretas por definir |

## 5.2 Roles de plantel EMS

| Actor | Funciones documentadas |
|---|---|
| Director EMS | Confirma participación, designa roles locales, carga logo y administra contexto institucional del plantel |
| Coordinador local | Carga alumnos mediante CSV, configura fechas diferidas autorizadas y monitorea avances |
| Docente generador | Crea reactivos dentro de los ejes asignados |
| Docente evaluador | Valida evidencias o califica conforme a rúbricas |
| Árbitro | Participa en resolución de discrepancias cuando se asigna formalmente |
| Alumno | Participa, consulta sus datos y resultados propios según permisos |

## 5.3 Comités

- **Directivo:** presupuesto y decisiones macro.
- **Académico:** homologación de ejes, pesos, reglas de evaluación y anulación de reactivos.
- **Ética e Integridad:** colusión, sesgos, quejas, integridad y revisión ética.
- **Técnico:** validación del funcionamiento de scripts, modelo, seguridad y operación.

## 5.4 Reglas de gobernanza relevantes

- El Subdirector Académico es el dueño operativo del evento.
- El Director del ITNN es el firmante oficial de los documentos institucionales del evento.
- La firma del Director debe estar cargada y aprobada antes de emitir documentos sujetos a esta regla.
- En ciertos documentos puede existir firma secundaria del Director EMS o Subdirector, según tipo documental aprobado.
- El Subdirector Académico es el único autorizador de reprogramaciones del protocolo ordinario por contingencia de plantel.

## 5.5 Autenticación por tipo de usuario

- Cuentas ITNN: OAuth/Google Workspace y MFA de acuerdo con la configuración aprobada.
- Cuentas EMS: autenticación local con correo y contraseña, conforme al documento.
- Alumnos: activación mediante enlace y credenciales locales.
- Deben existir recuperación de contraseña, control de sesión, revocación y procedimientos para rotación de responsables institucionales.

La versión y configuración exacta de OAuth/MFA se verifica en el repositorio y en Google Workspace antes de implementarse.

---

# 6. Arquitectura funcional por dominios

Los identificadores RI-01 a RI-12 son el catálogo maestro de funcionalidades para generar las especificaciones independientes.

| ID | Dominio | Alcance principal | Dependencias principales |
|---|---|---|---|
| RI-01 | Identidad y autenticación | Cuentas, login, OAuth, MFA, activación, recuperación | Infraestructura, correo, usuarios |
| RI-02 | RBAC y administración | Roles, perfiles, permisos, ámbitos, auditoría de accesos | RI-01, modelo institucional |
| RI-03 | Planteles y subsistemas | Catálogos, planteles, personas, alumnos, docentes, ejes, historial | RI-01, RI-02 |
| RI-04 | Convocatorias y eventos | Convocatorias, fases, calendario, comités, participantes, publicaciones | RI-02, RI-03 |
| RI-05 | Banco de reactivos y evaluación | Reactivos, exámenes, evidencias, rúbricas, arbitraje, resultados | RI-03, RI-04 |
| RI-06 | Misión Instinto N1–N5 | Narrativa, nodos, decisiones, niveles, microjuegos y progreso | RI-01, RI-03, RI-08 |
| RI-07 | Rejugabilidad | Rondas, progresión, selección de escenarios, dificultad e insignias | RI-06, RI-08 |
| RI-08 | Telemetría | Eventos, sesiones, indicadores y trazabilidad de comportamiento | RI-06, RI-07, consentimiento |
| RI-09 | Modelo IA/psicométrico | Preparación de datos, entrenamiento, inferencia, validación y versiones | RI-08, validación psicométrica |
| RI-10 | Orientación e informes | Dashboard, perfiles, reportes agregados y campañas | RI-09, RI-03 |
| RI-11 | Portal y comunicaciones | Convocatoria pública, noticias, comunicados, correo y notificaciones | RI-04, RI-10 |
| RI-12 | Documentos oficiales | Plantillas, firmas, PDFs, folios, QR, hash y validador | RI-04, RI-05, RI-11 |

Cada dominio tendrá `spec.md`, `plan.md`, `tasks.md`, `checklist.md`, `test-plan.md` y una matriz de trazabilidad.

---

# 7. Requisitos funcionales de línea base

Los siguientes requisitos son un catálogo inicial. Deben convertirse en historias y escenarios verificables dentro de cada especificación.

## 7.1 RI-01 Identidad y autenticación

- RI-REQ-AUTH-001: Registrar y autenticar usuarios según el tipo de cuenta y proveedor autorizado.
- RI-REQ-AUTH-002: Aplicar MFA a cuentas institucionales cuando la política ITNN lo requiera.
- RI-REQ-AUTH-003: Activar cuentas de alumnos mediante enlace de activación.
- RI-REQ-AUTH-004: Implementar recuperación de contraseña y política de no reutilización conforme a la política institucional aprobada.
- RI-REQ-AUTH-005: Registrar eventos de acceso, fallos y cambios de credenciales sin exponer secretos.

## 7.2 RI-02 RBAC

- RI-REQ-RBAC-001: Asignar roles y permisos a usuarios conforme a la matriz aprobada.
- RI-REQ-RBAC-002: Aplicar ámbito de plantel, convocatoria, eje o función según corresponda.
- RI-REQ-RBAC-003: Permitir administrar perfiles institucionales y roles sin conceder privilegios por defecto.
- RI-REQ-RBAC-004: Permitir al Director EMS asignar roles locales dentro de sus facultades.
- RI-REQ-RBAC-005: Registrar altas, modificaciones, bajas y cambios de permisos.
- RI-REQ-RBAC-006: Impedir que la UI sustituya controles de autorización de backend.

## 7.3 RI-03 Planteles y trayectoria

- RI-REQ-PLANT-001: Mantener catálogo de subsistemas y planteles.
- RI-REQ-PLANT-002: Registrar datos geográficos del plantel mediante código postal y clave de asentamiento vinculados al catálogo correspondiente, cuando se ratifique el modelo de ubicación.
- RI-REQ-PLANT-003: Administrar alumnos, docentes, coordinadores y evaluadores vinculados a plantel y eje.
- RI-REQ-PLANT-004: Permitir carga masiva de alumnos por CSV con validación, previsualización, reporte de errores e idempotencia.
- RI-REQ-PLANT-005: Conservar historia de cambios de plantel, subsistema, grado, egreso y baja, sin sobrescribir registros históricos.
- RI-REQ-PLANT-006: Permitir que el alumno participe en convocatorias futuras conforme a las reglas de vigencia y condición escolar aprobadas.

## 7.4 RI-04 Convocatorias y eventos

- RI-REQ-CONV-001: Administrar metadatos, año, versión, estado y vigencia de cada convocatoria.
- RI-REQ-CONV-002: Descomponer convocatoria en secciones y bloques estructurados.
- RI-REQ-CONV-003: Administrar fases, fechas, sedes, comités, premios, criterios y contactos.
- RI-REQ-CONV-004: Reproducir la convocatoria íntegramente en el portal público.
- RI-REQ-CONV-005: Mantener inmutabilidad de versión publicada; los cambios posteriores producen nueva versión.
- RI-REQ-CONV-006: Sellar la versión publicada mediante hash de contenido y registrar aprobación.

## 7.5 RI-05 Banco de reactivos y evaluación

- RI-REQ-EVAL-001: Administrar reactivos por eje, subsistema, dificultad, versión y estado de validación.
- RI-REQ-EVAL-002: Asignar reactivos según reglas académicas de convocatoria y fase.
- RI-REQ-EVAL-003: Registrar respuestas, latencias, estado y evidencias requeridas.
- RI-REQ-EVAL-004: Invalidar una respuesta que carezca de evidencia cuando esta sea obligatoria conforme al tipo de reactivo.
- RI-REQ-EVAL-005: Permitir evaluación ciega por dos docentes y activar tercer árbitro cuando la diferencia alcance el umbral definido en la convocatoria (el PDF propone diferencia mayor o igual a 2 puntos).
- RI-REQ-EVAL-006: Aplicar rúbrica de contenido, procedimiento y claridad para preguntas abiertas, conforme a la convocatoria (el PDF propone 3, 3 y 2 puntos).
- RI-REQ-EVAL-007: Registrar anulaciones y recalcular resultados de forma auditable.
- RI-REQ-EVAL-008: Impedir alteraciones no autorizadas de respuestas y evaluaciones una vez cerradas; cualquier corrección debe quedar justificada y versionada.

## 7.6 RI-06 Misión Instinto

- RI-REQ-GAME-001: Implementar los cinco niveles N1–N5 con narrativas, nodos, opciones, consecuencias y estados persistentes.
- RI-REQ-GAME-002: Registrar la secuencia de decisiones entre niveles.
- RI-REQ-GAME-003: Incorporar microjuegos y eventos imprevistos conforme al diseño aprobado.
- RI-REQ-GAME-004: Mostrar diálogo y provocaciones de Tekí al concluir niveles y rondas, con variantes según progreso.
- RI-REQ-GAME-005: Guardar progreso ante abandono o interrupción y permitir reanudación conforme a las reglas aprobadas.
- RI-REQ-GAME-006: No comunicar resultados como etiquetas deterministas.

## 7.7 RI-07 Rejugabilidad

- RI-REQ-ROUND-001: Una ronda representa un ciclo completo N1→N5.
- RI-REQ-ROUND-002: El incremento de dificultad ocurre solo después de terminar N5 y comenzar el siguiente ciclo.
- RI-REQ-ROUND-003: Las rondas posteriores deben usar escenarios diferentes y más complejos, manteniendo los constructos y planos de medición definidos.
- RI-REQ-ROUND-004: Los microjuegos deben escalar junto con el ciclo completo, no por repetir un nivel individual.
- RI-REQ-ROUND-005: Registrar fallos controlados, respuesta al error, solicitud de ayuda, cambio de estrategia, abandono y recuperación sin convertir el juego en una penalización académica.
- RI-REQ-ROUND-006: Otorgar insignias según reglas versionadas de ronda y logros.

## 7.8 RI-08 Telemetría

- RI-REQ-TELEM-001: Generar un evento por acción relevante con identificador seudonimizado de sesión.
- RI-REQ-TELEM-002: Registrar tipo de evento, timestamp relativo, módulo, ensayo, escenario, acción, latencia, resultado y contexto permitido.
- RI-REQ-TELEM-003: Registrar timeouts como eventos propios.
- RI-REQ-TELEM-004: Mantener los identificadores directos fuera de la telemetría de análisis.
- RI-REQ-TELEM-005: Mantener trazabilidad de versión de escenario, semilla y versión del instrumento.
- RI-REQ-TELEM-006: Impedir duplicados por reintentos de red mediante claves de idempotencia.

## 7.9 RI-09 Modelo psicométrico e IA

- RI-REQ-ML-001: Construir un pipeline versionado de limpieza, derivación de features y entrenamiento.
- RI-REQ-ML-002: Separar features del evento, del instrumento común y de secuencia.
- RI-REQ-ML-003: Excluir como predictores directos las variables que faciliten al modelo identificar el subsistema en vez de medir la habilidad, conforme a la validación.
- RI-REQ-ML-004: Publicar un perfil de fortalezas, un índice práctico solo cuando tenga validación suficiente y arquetipos probabilísticos cuando sean estables.
- RI-REQ-ML-005: Registrar población, versión, métricas, sesgos, incertidumbre y fecha de entrenamiento.
- RI-REQ-ML-006: Permitir retirar o sustituir versiones de modelo y recalcular resultados con trazabilidad cuando sea procedente.

## 7.10 RI-10 Orientación e informes

- RI-REQ-ORI-001: Entregar al estudiante una explicación formativa de fortalezas observadas y rutas posibles.
- RI-REQ-ORI-002: Proporcionar al orientador información para sostener una conversación, no emitir un veredicto.
- RI-REQ-ORI-003: Generar informes agregados por plantel, subsistema, convocatoria y periodo.
- RI-REQ-ORI-004: Vincular macroáreas con programas educativos mediante catálogo administrable y actualizado.
- RI-REQ-ORI-005: Evaluar campañas mediante métricas de exploración diversa, consultas y solicitudes de información, no solo clics.

## 7.11 RI-11 Portal y comunicaciones

- RI-REQ-PORTAL-001: Publicar convocatoria, bases, reglas, calendario y comunicados.
- RI-REQ-PORTAL-002: Mostrar resultados públicos únicamente conforme a la regla de publicación autorizada; el PDF propone Top 10 por categoría y liberación por Subdirección Académica.
- RI-REQ-PORTAL-003: Permitir consulta privada del desglose individual al alumno autenticado.
- RI-REQ-PORTAL-004: Enviar notificaciones por correo en oleadas y registrar resultados de entrega.
- RI-REQ-PORTAL-005: Mantener contenido institucional legible y accesible, con el diseño gráfico de Tekí.

## 7.12 RI-12 Documentos oficiales

- RI-REQ-DOC-001: Generar constancias, diplomas, reconocimientos y oficios mediante plantillas institucionales.
- RI-REQ-DOC-002: Estructurar la plantilla en encabezado, fondo y pie institucional.
- RI-REQ-DOC-003: Permitir de una a tres imágenes de encabezado (TecNM, ITNN y evento) según configuración aprobada.
- RI-REQ-DOC-004: Permitir JSON únicamente en la configuración autorizada de plantilla documental.
- RI-REQ-DOC-005: Exigir firma aprobada del Director del ITNN antes de emitir los documentos cubiertos.
- RI-REQ-DOC-006: Incluir folio único, QR con identidad TecNM y ruta de validación en el dominio oficial.
- RI-REQ-DOC-007: Verificar integridad del documento mediante mecanismo criptográfico aprobado.
- RI-REQ-DOC-008: Mantener una copia y metadatos verificables del documento emitido.

---

# 8. Requisitos no funcionales

| ID | Requisito | Evidencia de aceptación |
|---|---|---|
| RI-NFR-SEC-001 | HTTPS en producción | Certificado válido, redirección HTTP→HTTPS y comprobación automatizada |
| RI-NFR-SEC-002 | RBAC en backend | Pruebas positivas y negativas por rol/ámbito |
| RI-NFR-SEC-003 | Secretos fuera del repositorio | Revisión de configuración y escaneo de secretos |
| RI-NFR-DATA-001 | SP-Only | Permisos de runtime inspeccionados y pruebas que demuestren ausencia de DML directo en tablas de negocio |
| RI-NFR-DATA-002 | Integridad referencial | Restricciones, transacciones y pruebas de consistencia |
| RI-NFR-AUD-001 | Auditoría | Registro de actor, acción, entidad, timestamp, resultado y correlación |
| RI-NFR-PERF-001 | Capacidad concurrente | Prueba de carga con perfiles realistas antes de convocatoria |
| RI-NFR-AVL-001 | Continuidad | Monitoreo, backups, restauración de prueba y runbooks |
| RI-NFR-UX-001 | Diseño adaptable | Pruebas móvil/desktop y dispositivos de gama baja |
| RI-NFR-ACC-001 | Accesibilidad | Contraste, navegación, forma/color redundante, texto alternativo y pruebas con usuarios |
| RI-NFR-ML-001 | Equidad del modelo | Métricas y revisión por subgrupo y subsistema |
| RI-NFR-ML-002 | Reproducibilidad | Versiones de datos, código, features, semilla y modelo |
| RI-NFR-PRIV-001 | Minimización | Inventario y justificación de cada dato recogido |
| RI-NFR-PORTAL-001 | Publicación controlada | Estado de publicación y permisos validados desde backend |

Los umbrales numéricos de concurrencia, latencia, disponibilidad y recuperación no están cerrados en la fuente; deben aprobarse con pruebas y presupuesto.

---

# 9. Especificación funcional de Misión Instinto

## 9.1 Personaje y tono de Tekí

- Iguana antropomórfica adolescente, con identidad visual del evento: sudadera azul, pants verdes y tenis; crestas naranjas.
- Personalidad: carismático, seguro, cercano, ligeramente presumido y retador, sin humillar.
- Tekí acompaña, reta, celebra y provoca a seguir.
- Sus mensajes cambian según nivel y ronda.
- En niveles avanzados cambia vestuario y tono narrativo según el diseño (por ejemplo, N4 con bata y tableta; N5 con equipo de supervivencia).

## 9.2 Niveles

| Nivel | Nombre | Función narrativa y psicométrica documentada | Duración/condición |
|---|---|---|---|
| N1 | El Patrón Oculto | Introducción al árbol de decisiones; patrones, flexibilidad y respuesta a cambios | Aproximadamente 10–12 min en el diseño inicial; el requisito de obligatoriedad está en conflicto con el consentimiento opcional |
| N2 | El Taller / Misiones Semilla | Problemas cotidianos o comunitarios; intervención y solución práctica | Requiere completar N1 |
| N3 | El Equipo | Dilemas sociales, mediación, ética y coordinación | Requiere completar N2 |
| N4 | La Creación / Laboratorio Vivo | Creatividad, combinación de macroáreas y visión sistémica | Requiere completar N3; 10–12 min en el diseño detallado |
| N5 | El Imprevisto | Crisis vinculada a N4, improvisación, priorización y respuesta al fracaso controlado | Requiere completar N4; 8–10 min en el diseño detallado |

Los tiempos son los que aparecen en el diseño; deben verificarse mediante pruebas con estudiantes.

## 9.3 N1 – El Patrón Oculto

- Es la puerta de entrada de la experiencia.
- El documento lo describe como obligatorio para inscribirse a la Olimpiada; esa regla está en conflicto con el carácter opcional del módulo de perfiles y necesita decisión P0.
- Utiliza un árbol de decisiones con un escenario cotidiano y múltiples enfoques.
- Captura latencias, elecciones, cambios de estrategia y uso de herramientas.
- No debe haber penalización por una respuesta preferida distinta.
- La primera propuesta incluye dos microjuegos aleatorios y una transición celebratoria.
- Se propone que el pase de participación se genere al completar el nivel; la firma que debe aparecer se actualizará a la regla vigente del Director ITNN cuando se formalice el tipo de documento.

## 9.4 N2 – El Taller

- Misiones de problemas de vida diaria o comunitaria.
- Registrar herramientas consideradas, estrategia, secuencia de decisiones, latencias, errores, persistencia y cambios de enfoque.
- El contenido debe ser culturalmente pertinente y no depender de conocimientos de un subsistema particular.
- Definir árboles de nodos, escenarios y microjuegos en especificación RI-06-N2.

## 9.5 N3 – El Equipo

- Dilemas de convivencia, colaboración, mediación y ética.
- Las opciones deben evitar asumir una única solución social correcta cuando no exista una respuesta validada.
- Registrar decisiones, cambios, priorización y señales de colaboración.
- Definir rúbricas situacionales con panel experto si se pretende obtener puntuaciones de criterio.

## 9.6 N4 – La Creación

- Reto de creación híbrida basado en las dos macroáreas más fuertes observadas en N1–N3.
- El estudiante selecciona y combina módulos (el documento propone 3–4 piezas y un tablero de 12–28 tarjetas, según versión del diseño).
- Se integran recursos reales del ITNN: invernadero aeropónico/vertical, geotermia, IoT, acuaponía proyectada, multifrutal, gallinas de libre pastoreo, barrera tres bolillo, drones, laboratorio de química, taller, cómputo, biblioteca y sala magna.
- Estos recursos se presentan junto con opciones genéricas de otras áreas (salud, derecho, arte, negocios, ciencias y otros ámbitos) con atractivo, longitud y complejidad equivalentes.
- No premiar automáticamente el uso de recursos del ITNN. La medición se enfoca en coherencia, originalidad, orden de combinación y visión sistémica.
- Registrar módulos vistos, selección, orden, tiempo, exploración, cambios y reacción a imprevistos.
- Crear catálogo de retos híbridos validado por psicometrista.

## 9.7 N5 – El Imprevisto

- La crisis se genera usando el proyecto construido por el participante en N4.
- Ejemplos del documento: apagón/fallo IoT para proyectos tecnológicos o agro; emergencia sanitaria para proyecto social/salud; retiro de financiamiento para negocio; otras crisis coherentes con el plan creado.
- Mecánica propuesta: bloquear las dos macroáreas más fuertes y obligar a explorar alternativas; en rondas avanzadas aparece una propuesta de bloquear tres.
- Incluir microjuegos aleatorios y glitches controlados.
- No existe Game Over: todas las rutas alcanzan un cierre, pero se registra parálisis, evitación, adaptación, solicitud de ayuda, recuperación y cambios de estrategia.
- El cierre actualiza los indicadores de resiliencia y la trazabilidad N1→N5.
- El índice de resiliencia se considera de orientación, salvo que se apruebe otra finalidad. Su uso como desempate del concurso está bloqueado por conflicto ético/funcional.

## 9.8 Rejugabilidad y rondas

Una ronda se define como completar N1, N2, N3, N4 y N5. Repetir un nivel dentro del mismo ciclo no aumenta la dificultad. La dificultad sube cuando el participante completa N5 y comienza un nuevo ciclo.

| Ronda | Nombre narrativo | Escalado descrito |
|---|---|---|
| 1 | La Cría | Base de aprendizaje; sin presión estricta de tiempo en el diseño inicial |
| 2 | El Escamoso | Más escenarios y menor tiempo; nueva selección de problemas |
| 3 | Cresta de Fuego | Más opciones y condiciones más complejas |
| 4 | Dragón de Nayarit | Dificultad alta; mayor presión y cambios de contexto |
| 5 | Iguana Alfa | Dificultad máxima; mayor complejidad y glitches más frecuentes |

El PDF propone valores de tiempo de 15, 10, 7 y 5 segundos en niveles de complejidad posteriores, más escenarios (de 4 a 8), más opciones (5–6) y aumento de glitches de 20% a 50%. Son parámetros provisionales, configurables y sujetos a pilotaje, no constantes ya validadas.

El motor de escenarios debe:

1. Registrar qué escenario/variante ya recibió cada participante.
2. Evitar repeticiones dentro del alcance definido.
3. Mantener un blueprint estable de constructos e indicadores.
4. Cambiar la temática sin cambiar arbitrariamente lo que se mide.
5. Guardar semilla, versión de plantilla y parámetros de dificultad.
6. Proporcionar mecanismo de fallback cuando el catálogo no tenga variantes suficientes.

## 9.9 Provocaciones, insignias y abandono

- Diálogos intra-nivel N1→N2, N2→N3, N3→N4 y N4→N5.
- Mensajes inter-ronda al completar ciclos.
- Mensajes de regreso/abandono con tono retador, nunca humillante.
- Guardar progreso al abandonar.
- El documento propone cinco insignias de ronda: Explorador, Persistente, Analítico, Estratega y Maestro Iguana; y logros especiales como Velocista, Imperturbable, Híbrido y Perfeccionista.
- Las reglas y condiciones exactas de cada insignia deben quedar en catálogo versionado.

---

# 10. Instrumento común de perfilado y microjuegos

## 10.1 Separación respecto al concurso

El documento establece que el concurso se diseña por subsistema y que la adquisición de perfiles debe realizarse en un entorno distinto, común y neutral. Este principio es obligatorio para el diseño de medición. Falta precisar si el instrumento de cuatro minijuegos es un componente independiente de Misión Instinto o se integra a los cinco niveles; hasta resolverlo no se debe fusionar la telemetría ni compartir nombres de módulo sin versionado.

## 10.2 Sesión propuesta

Duración aproximada: 12–13 minutos.

- Onboarding: 90 segundos.
- Calibración: tres ensayos triviales no puntuados.
- M1 El Patrón Oculto: 3 min.
- M2 Decisiones bajo Incertidumbre: 3 min.
- M3 El Explorador: 2 min.
- M4 Reglas que Cambian: 2 min.
- Cierre: 30 segundos.

La fuente propone orden fijo para hacer comparables efectos de fatiga y aleatorización controlada de parámetros dentro de los ensayos. Se debe probar si duración y orden funcionan en el contexto de estudiantes reales.

## 10.3 Minijuegos

### M1 – El Patrón Oculto

Tarjetas/símbolos con una regla inicial de coincidencia y un cambio sutil de regla (por ejemplo, inversión). Captura acierto temprano, latencia de primeras decisiones, adaptación al cambio y consistencia entre decisión rápida y resultado.

### M2 – Decisiones bajo Incertidumbre

Viñetas visuales breves sobre situaciones cotidianas o laborales. El participante estima si una solución funcionaría o qué falta. La puntuación debe basarse en escenarios validados por panel experto y consenso, no en preferencias arbitrarias del diseñador.

### M3 – El Explorador

Mapa con recursos ocultos y movimientos limitados. El participante decide entre explorar opciones nuevas o aprovechar información ya obtenida. Captura exploración, explotación y cambios de estrategia.

### M4 – Reglas que Cambian

Tarea de clasificación donde la regla cambia cada cierto número de ensayos. Captura adaptación, persistencia y curva de mejora.

## 10.4 Telemetría mínima propuesta

Campos de evento documentados:

- `session_id` seudonimizado.
- `student_token` de vínculo opcional y separado de identidad directa.
- `timestamp_ms` relativo a la sesión.
- `module_id`, `trial_id`, `scenario_id`.
- `event_type`, `action_type`, `action_value`.
- `latency_ms`, `outcome`.
- `context` validado y limitado.
- `seed` y versión de escenario para reproducibilidad.

Tipos de evento propuestos: `session_start`, `module_start`, `trial_start`, `action`, `feedback_shown`, `timeout`, `trial_end`, `module_end`, `session_end`.

No incluir nombre, CURP, correo, IP, geolocalización ni dispositivo en el conjunto analítico de telemetría, de acuerdo con la propuesta del documento. La unión con identidad debe guardarse separadamente y estar restringida.

## 10.5 Variables derivadas iniciales

| Feature | Significado propuesto |
|---|---|
| `lat_med_z` | Mediana de latencia normalizada dentro del subsistema para datos del evento |
| `lat_var_z` | Variabilidad de latencia |
| `cambio_estrategia` | Cambios de patrón tras fallo |
| `entropia_opcion` | Exploración frente a explotación |
| `persistencia` | Desempeño después de fallos previos |
| `precision_ultimo_tercio` | Sostén de desempeño al final |
| `delta_mejora` | Pendiente de aprendizaje |
| `lat_primera_decision` | Latencia de primeras decisiones del instrumento común |
| `acierto_temprano` | Desempeño en ensayos iniciales con regla no explícita |
| `adaptacion_cambio_regla` | Ensayos necesarios para recuperar desempeño |
| `consistencia_intuitiva` | Relación entre latencia y resultado |
| `juicio_viabilidad` | Alineación con consenso experto en viñetas validadas |
| `exploracion_modulo` | Acciones exploratorias antes de decidir |

La definición matemática, dirección de puntuación, tratamiento de valores extremos, faltantes y fiabilidad de cada feature se especificará y aprobará antes de entrenamiento.

---

# 11. Macroáreas, dimensiones y modelo psicométrico

## 11.1 Catálogo de 15 macroáreas

El catálogo ampliado recogido en el PDF sustituye la agrupación previa de nueve áreas como propuesta vigente de trabajo:

1. Medicina y Salud Humana (`MED`).
2. Biología y Ciencias de la Vida (`BIO`).
3. Ciencias de la Tierra y Ambiente (`TIERRA`).
4. Medicina Veterinaria y Zootecnia (`VET`).
5. Agro y Producción Rural (`AGRO`).
6. Derecho y Ciencias Sociales (`DER`).
7. Arte, Diseño y Humanidades (`ARTE`).
8. Ingeniería y Tecnología (`ING`).
9. Ciencias Exactas y Física (`CIENCIA`).
10. Economía y Negocios (`NEG`).
11. Educación y Pedagogía (`EDU`).
12. Industria y Producción (`IND`).
13. Psicología y Comportamiento (`PSI`).
14. Salud Pública y Epidemiología (`SALUD_PUB`).
15. Comunicación y Medios (`COM`).

El catálogo debe versionarse, permitir sinónimos y relaciones con programas educativos y mantener trazabilidad histórica si cambia una categoría.

## 11.2 Ejes teóricos propuestos

- RIASEC: Realista, Investigador, Artístico, Social, Emprendedor y Convencional.
- Big Five: Apertura, Responsabilidad, Extraversión, Amabilidad y Estabilidad Emocional.
- Habilidades cognitivas: comprensión/velocidad lectora, lógica, memoria, rotación espacial y otros indicadores validados.
- Adaptabilidad práctica: respuesta a cambios, resolución de problemas no estructurados, persistencia y recuperación.

No asumir que cualquier juego mide automáticamente una dimensión psicológica. Cada constructo necesita mapa de evidencia y revisión psicométrica.

## 11.3 Arquitectura candidata del modelo

La fuente propone una arquitectura híbrida:

- Rama estática MLP para features agregadas.
- Rama secuencial LSTM (32 unidades) o Transformer pequeño para secuencias.
- Extractor compartido.
- Cabezas multi-tarea para RIASEC, índice práctico, arquetipos y clasificación adversarial de subsistema (DANN/GRL).

Diagrama conceptual:

```text
Features de evento normalizadas ─┐
                                  ├─ MLP ───────────────┐
Features del instrumento común ──┘                      │
                                                         ├─ Representación compartida
Secuencia de acciones ─────────────── LSTM/Transformer ──┘
                                                         ├─ Perfil RIASEC
                                                         ├─ Índice práctico validado
                                                         ├─ Probabilidades de arquetipo
                                                         └─ Auditoría adversarial de dominio
```

Como punto de partida ilustrativo se propuso MLP 13→64→32→16, LSTM 32, capa compartida de 32 y DANN con Gradient Reversal Layer. También se propusieron pérdidas multi-tarea y pesos iniciales. Todo ello es **PT – propuesta técnica**, no especificación cerrada. El equipo de ciencia de datos y psicometría debe comparar con modelos más sencillos, estudiar tamaño de muestra, calibración, sesgos, interpretabilidad y coste operacional.

## 11.4 MVP del modelo

La versión inicial debe priorizar calidad de datos y validación. El PDF propone empezar con una rama estática sencilla y producir perfiles/arquetipos solo si existe señal reproducible. No debe presentarse un índice de inteligencia práctica antes de disponer de referencia externa adecuada.

## 11.5 Validación y control de equidad

La propuesta del documento contempla:

- Subgrupo piloto con instrumentos psicométricos externos y consentimiento.
- Muestra de 150–200 estudiantes como idea inicial para calibración externa.
- Objetivo de 800–1000 estudiantes con datos completos para una versión completa con más capacidad y análisis de dominio.
- Comparación de perfiles RIASEC contra instrumentos validados.
- Comparación del índice práctico con una medida de referencia de inteligencia práctica/tácita.
- Invarianza de medición o pruebas multigrupo por subsistema.
- Revisión de calibración, errores, tasas de asignación y estabilidad por subgrupo.

Las cantidades son orientativas y deben sustituirse por un cálculo de potencia, diseño de muestreo y plan psicométrico formal. Los umbrales propuestos en el PDF (AUC, MAE, correlaciones, accuracy adversaria) no constituyen criterios clínicos ni garantías de validez; deben aprobarse después del protocolo de validación.

---

# 12. Evento académico y evaluación

## 12.1 Estructura de fases documentada

- Fase 1: eliminatoria local en línea, por plantel/subsistema/grado/eje conforme a convocatoria.
- Fase 2: examen selectivo en sede ITNN, con reactivos de alta dificultad (el PDF propone 20).
- Evaluación colegiada para reactivos abiertos: doble árbitro ciego; un tercer árbitro entra cuando la diferencia alcance el umbral propuesto de 2 puntos.

Fechas exactas, reglas de participación, ejes, pesos y sedes deben derivarse de la versión publicada de la convocatoria, no codificarse como constantes.

## 12.2 Evidencias y rúbricas

- La evidencia se exige cuando la naturaleza del reactivo o convocatoria la declara obligatoria.
- La respuesta sin evidencia requerida se invalida conforme a regla publicada.
- El evaluador puede invalidar evidencia existente si el procedimiento/solución no cumple criterios.
- La rúbrica sugerida para abiertas es Contenido (3), Procedimiento (3), Claridad (2), pendiente de confirmación por el Comité Académico.
- Las decisiones de anulación deben recalcular puntajes y conservar versión y motivo.

## 12.3 Homologación de subsistemas

El documento propone Z-score/percentiles intragrupo para comparar señales de desempeño entre subsistemas. No comparar puntuaciones brutas de instrumentos con dificultad, currículos y condiciones diferentes. La homologación requiere blueprint, muestreo, revisión de dificultad, funcionamiento diferencial y aprobación académica.

## 12.4 Ranking y desempate

El PDF incluye una secuencia de desempate: puntaje de Fase 2, puntaje del eje de mayor peso, menor tiempo, índice de resiliencia N5, rúbrica de evidencias y sorteo público como último recurso.

**Bloqueo P0:** el índice de resiliencia se plantea en otros apartados como dato de orientación que no debe intervenir en decisiones académicas. Hasta resolver la contradicción, no implementar ni aplicar resiliencia como criterio de desempate.

## 12.5 Transparencia

- No publicar Fase 1 antes de la liberación del Subdirector Académico.
- Mostrar públicamente solo el Top 10 por categoría, conforme a la política propuesta.
- Mostrar al alumno autenticado su desglose individual.
- Publicar reglas, bases, comunicados y versiones de convocatoria.
- Someter resultados públicos a revisión de privacidad y riesgo de reidentificación.

---

# 13. Arquitectura de datos y política SP-Only

## 13.1 Principios de modelo

- Relacional para entidades de negocio.
- UUID como clave donde se haya definido.
- Integridad referencial y constraints.
- Sin `ENUM`.
- Sin JSON en datos de negocio ordinarios.
- JSON permitido únicamente en la configuración de plantillas documentales.
- Historial temporal y auditoría para relaciones que cambian.

## 13.2 Acceso a base de datos

**SP-Only** significa que el runtime de Laravel ejecuta procedimientos almacenados autorizados para operaciones de negocio, en lugar de ejecutar SQL genérico de lectura/escritura sobre tablas. Se requieren:

1. Cuenta administrativa para DDL/migraciones.
2. Cuenta runtime con privilegios mínimos.
3. `EXECUTE` explícito en procedimientos aprobados.
4. Revisión de objetos auxiliares necesarios por Laravel (sesiones, colas, caché) antes de conceder permisos.
5. Pruebas que verifiquen que el runtime no puede leer/escribir directamente tablas de negocio.
6. Versionado de procedimientos almacenados junto al repositorio.

## 13.3 Convocatoria: almacenamiento versionado

Modelo de tres capas:

- `convocatoria`: metadatos, año, versión, estado, hash y datos de aprobación.
- `convocatoria_seccion`: secciones en orden.
- `convocatoria_bloque`: contenidos de texto, listas, tablas, fechas y enlaces.

Entidades relacionadas propuestas: fases, sesiones de comité, criterios de desempate, premios, contactos, archivos PDF, publicaciones e historial de versiones.

La convocatoria debe ser contenido vivo, consultable y reproducible en el portal. La versión publicada queda inmutable; la corrección crea nueva versión con motivo, hashes y aprobación.

## 13.4 Plantillas documentales

Tabla prevista: `plantilla_documento`, con configuración JSON dedicada. La configuración debe incluir:

- Encabezado: una o hasta tres imágenes según plantilla.
- Fondo: asset oficial aprobado, no imagen arbitraria.
- Pie: datos e identidad gráfica institucional.
- Bloques de firma y QR con ubicaciones y tamaños validados.
- Versión de plantilla, estado y responsable de edición.

Solo roles expresamente autorizados editan el JSON. El contenido se escapa y se valida; nunca se ejecuta como código.

## 13.5 Evidencias y archivos

El documento menciona almacenamiento separado para evidencias y documentos históricos. Antes de decidir Google Drive, S3 u otro proveedor, realizar inventario de volumen, cuotas, residencia, costo, permisos, recuperación, retención y tiempos de descarga. El almacenamiento externo no reemplaza el inventario y los metadatos de integridad en la base institucional.

---

# 14. Seguridad, auditoría y privacidad

## 14.1 Controles mínimos

- Autenticación y autorización en servidor.
- MFA para cuentas institucionales cuando lo defina ITNN.
- Separación de credenciales runtime y administrativas.
- CSRF, validación de entrada, protección XSS e inyección.
- Rate limiting y protección antiabuso.
- Gestión de secretos y rotación.
- Registro de eventos de administración y cambios críticos.
- Antivirus/validación para archivos subidos, límites de tamaño y formatos.
- Cifrado en tránsito; protección de respaldos y archivos almacenados.
- Monitoreo de acceso y alertas.
- Procedimiento de respuesta a incidentes.

## 14.2 Auditoría

Registrar, como mínimo, actor, rol/ámbito, acción, entidad, identificador, timestamp, resultado, motivo, origen de la solicitud/correlación y versión afectada. No almacenar secretos ni contenido excesivo en bitácoras.

## 14.3 Consentimiento y menores

El PDF propone:

- Aviso simplificado e integral.
- Consentimiento de padre/madre/tutor cuando proceda.
- Asentimiento del estudiante.
- Autorizaciones diferenciadas para concurso, módulo de perfiles, vínculo de datos, contacto educativo y uso agregado/investigación.
- Mecanismo de revocación y ejercicio de derechos.

Los textos son borradores de diseño. El custodio y la base jurídica deben confirmarse legalmente. Para Nayarit, la revisión debe tomar en cuenta la Ley General y la nueva legislación estatal publicada en 2026; el Congreso estatal indica que el Periódico Oficial es la fuente oficial para la publicación de ordenamientos vigentes. Ver referencias externas al final.

## 14.4 Retención

Pendiente: plazo exacto por categoría de dato, conservación del historial escolar, conservación de evidencias, telemetría bruta, resultados de modelo, consentimientos, respaldos y documentos oficiales. No codificar una fecha de eliminación hasta aprobación del calendario.

---

# 15. Convocatorias, portal y comunicaciones

## 15.1 Portal público

Debe mostrar convocatoria completa, secciones, calendario, publicaciones, comunicados, noticias y versiones autorizadas. Contenido aprobado y datos públicos deben estar separados del panel de administración.

## 15.2 Publicaciones

El documento contempla que Director ITNN y/o usuarios de plantel autorizados puedan publicar contenido dentro de su ámbito, con portada/visualización coherente, carruseles y comentarios o reacciones cuando se apruebe la funcionalidad. Se requiere moderación, control de abuso y permisos de publicación.

## 15.3 Comunicaciones

- Envío escalonado por plantel para no exceder límites del proveedor.
- SPF, DKIM y DMARC configurados en el dominio.
- Proveedor de respaldo y procedimiento de contingencia.
- Registro de entregas, rebotes y bajas.
- Evitar que comunicaciones de marketing se mezclen con avisos operativos o académicos.

## 15.4 Resultados y transparencia

La consulta pública debe limitar los datos publicados al contenido autorizado. Los detalles de evaluación individual requieren autenticación. Los informes de orientación deben ser agregados para áreas directivas y proteger grupos pequeños.

---

# 16. Documentos, firmas y validación pública

## 16.1 Tipos documentales

- Constancia de participación.
- Reconocimiento de alumno.
- Diploma de ganador.
- Constancia de docente evaluador/generador.
- Reconocimiento de plantel.
- Oficio de comisión/invitación.

## 16.2 Firma

Regla vigente documentada por corrección posterior: el Director del ITNN es el firmante oficial de todos los documentos institucionales cubiertos. El Subdirector Académico sigue siendo dueño operativo del evento. Firmas secundarias pueden agregarse según tipo documental y política aprobada.

## 16.3 Plantilla

- Encabezado con logos oficiales autorizados (TecNM, ITNN y evento según configuración).
- Fondo oficial del evento o identidad institucional aplicable.
- Pie oficial del ITNN con contacto e identificación.
- Bloque principal de firma del Director ITNN.
- QR y folio único.

## 16.4 Seguridad de documento

- El QR apunta estrictamente al dominio oficial.
- El QR incluye imagen/identidad central TecNM de acuerdo con el estándar gráfico autorizado.
- Validación en URL pública por folio.
- Hash criptográfico del archivo y/o contenido con política técnica definida.
- HMAC solo cuando el secreto se custodie correctamente y la verificación esté especificada; no tratar una imagen de firma como firma criptográfica.
- Un documento emitido no se edita; se revoca o se emite versión sustitutiva con rastro.

**Validación legal pendiente:** el área jurídica debe definir el valor institucional de la imagen de firma autógrafa, QR y HMAC, así como si se requiere firma electrónica avanzada o algún otro mecanismo para determinados usos.

---

# 17. Infraestructura y despliegue

## 17.1 Base declarada

- Apache como servidor web.
- Laravel como aplicación backend.
- MySQL 8.0 como base de datos.
- Docker/Compose para servicios, si se mantiene en el entorno real.
- Redis como componente contemplado para colas/caché.
- HTTPS en el dominio oficial.
- Git privado con ramas y revisiones.

## 17.2 Discovery obligatorio antes de desplegar

El agente debe inventariar:

- Versión efectiva de Laravel/PHP/MySQL.
- Apache, módulos y VirtualHost.
- Sistema operativo y recursos del VPS.
- Dominio, DNS, certificado SSL y renovación.
- Servicios Redis, queue workers, scheduler y almacenamiento.
- Migraciones aplicadas y pendientes.
- Usuario/roles de MySQL y permisos.
- Variables de entorno sin revelar secretos.
- Backups y fecha de última restauración comprobada.

## 17.3 Despliegue seguro

- Staging antes de producción.
- Backup antes de cambios de esquema.
- Migraciones backward-compatible cuando sea posible.
- Mantenimiento y rollback documentados.
- No reemplazar el directorio completo de producción.
- No borrar ni recrear la base de datos productiva.

---

# 18. Continuidad operativa y contingencias

El PDF contempla riesgos técnicos, de datos, operativos, éticos, académicos, reputacionales, financieros y de fuerza mayor.

| Riesgo | Detección/contención base documentada | Responsable propuesto en el documento |
|---|---|---|
| Caída del VPS/servidor | Monitoreo, pantalla de mantenimiento, snapshot/recuperación, comunicación y reprogramación | DevOps + Superadmin |
| Corrupción de MySQL | Comprobación, congelar escrituras, restaurar backup y compensar sesiones afectadas | DevOps + DBA |
| SSL/DNS | Alertas de expiración, renovación y validación del dominio | DevOps |
| Ataque/filtración | Contención, investigación, notificación según obligación y plan de recuperación | DevOps + responsable de privacidad |
| Pérdida de evidencias | Backup, verificación de enlaces, plazo de reposición cuando proceda | DevOps + Coordinador EMS |
| Coordinador no carga alumnos | Alertas 10/5/2 días, sustitución autorizada, seguimiento de Vinculación | Vinculación + Director EMS |
| Docente no sube reactivos | Dashboard de banco y reasignación autorizada | Director EMS + Subdirector |
| Falla de internet/luz del plantel | Protocolo de llamada y reprogramación autorizada | Subdirector Académico |
| Reactivo ambiguo | Tasa anómala, revisión del Comité Académico y anulación/recalculo | Comité Académico |
| Colusión/copia | Asignación aleatoria, revisión de integridad y comité | Comité de Integridad |
| Sesgo de evaluación | Detección estadística, revisión y reasignación | Subdirector + Árbitro |
| Sesgo del modelo | Auditoría por subsistema y grupo; suspender modelo | Ciencia de datos + Ética |
| Queja de padres | Canal formal, respuesta y trazabilidad | Orientación + Subdirección |
| Falta de presupuesto | Priorización de alcance y plan de sostenibilidad | Dirección ITNN |
| Desastre natural/salud pública | Suspensión o reprogramación coordinada | Subdirección + Dirección |

## 18.1 Reprogramación por falla de plantel

Reglas descritas:

- Solicitud por vía telefónica al Subdirector Académico.
- Llamada dentro de los tres días hábiles posteriores a la fecha programada.
- Solo el Subdirector Académico autoriza y ejecuta la reprogramación ordinaria.
- Registro de llamada, solicitante, motivo, fecha propuesta y autorización.
- La fecha debe estar dentro de la ventana global, salvo extensión excepcional con aprobación del Comité Directivo.
- Notificación a participantes afectados y actualización del calendario público.

**Conflicto pendiente:** otro apartado propone reprogramación automática ante caída del servidor sin llamada. Definir protocolo separado de incidente sistémico versus falla local de plantel.

## 18.2 Modo offline/PWA

El documento propone autoguardado local para tolerar cortes de red. Antes de implementarlo se debe definir cifrado local, caducidad, límite de almacenamiento, duplicados, sincronización, integridad, operación en dispositivos compartidos y borrado tras sincronización. No almacenar datos sensibles en texto claro en el navegador.

## 18.3 Parámetros de continuidad pendientes

- RTO por servicio.
- RPO por tipo de dato.
- Frecuencia y retención de backups.
- Restauración de prueba y responsable.
- Capacidad concurrente objetivo.
- Criterios para activar modo contingencia.
- Cadena de comunicación y comité de crisis.

---

# 19. Roadmap de diez sprints técnicos documentado

Esta tabla conserva el orden general del roadmap del PDF; no representa una estimación de duración aprobada.

| Sprint | Alcance documentado | Entregable verificable propuesto |
|---|---|---|
| 1 | Docker/Apache, GitHub, MySQL/UUID, OAuth ITNN y login local EMS | Ambiente reproducible, repo, migraciones iniciales, usuarios semilla y autenticación probada |
| 2 | Vinculación, alta de planteles, CSV y correos Google Workspace | Planteles, carga CSV validada, activación y notificaciones |
| 3 | Universo Tekí N1 y N2, árbol de decisiones y telemetría de latencias | N1/N2 jugables, progreso persistente y eventos verificables |
| 4 | Motor psicométrico Python, macroáreas, Big Five y configuración | Pipeline reproducible, catálogo versionado y pruebas de cálculo |
| 5 | Microjuegos (el roadmap menciona 15), glitches y piloto beta | Biblioteca de microjuegos, parámetros versionados, telemetría y acta de piloto |
| 6 | Banco de reactivos, asignación Round-Robin y código hexadecimal | Banco de reactivos, asignación auditable y folios de examen |
| 7 | Hash de evidencias, doble árbitro, rúbricas y evaluación ciega | Flujo de evidencia, arbitraje y auditoría académica |
| 8 | Homologación de ejes mediante Z-score, rankings multinivel y desempates | Reporte de homologación validado y ranking autorizado |
| 9 | PDFs masivos, firmas autógrafas, QR y portal de transparencia | Documentos firmados, validador QR y portal público controlado |
| 10 | Cierre de convocatoria con SHA-256, dashboard de egresados y auditoría final | Versión sellada, seguimiento de egresados y acta de auditoría |

## 19.1 Ampliaciones a especificar

El roadmap sintetizado no detalla por separado todos los entregables profundos de N3, N4, N5, el módulo común neutral, los paneles de orientación, consentimiento, modelo DANN y los controles de privacidad. Deben añadirse paquetes de trabajo con dependencias sin asumir que se encuentran completamente cubiertos por el sprint donde el nombre parece relacionado.

---

# 20. Roadmap por fases MVP / expansión / consolidación

El PDF contiene además una estrategia por fases, que debe mantenerse separada del número de sprints:

## Fase 1 – MVP (el documento estima 3 meses)

- N1 de Tekí.
- Examen básico de opción múltiple con tres ejes.
- Evaluación automática para reactivos cerrados.
- Portal público con bases y resultados generales.
- Correo escalonado.
- El MVP no incluiría inicialmente evaluación abierta con evidencias ni arbitraje, según el esquema propuesto.

## Fase 2 – Expansión (el documento estima 6 meses)

- N2–N5.
- Evidencias y rúbricas.
- Evaluación colegiada.
- Firma documental.
- Buscador por plantel y subsistema.

## Fase 3 – Consolidación (el documento estima 12 meses)

- Perfil integral de juego + evento, si existe consentimiento y validación.
- Seguimiento de egresados.
- Dashboard de transparencia.
- Validación psicométrica externa.
- Escalamiento territorial.

**Importante:** las duraciones son estimaciones que aparecen en el documento fuente, no compromisos actuales de calendario. El plan de 10 sprints y la estrategia de fases se deben reconciliar en una línea base de proyecto después de estimar equipo, presupuesto, disponibilidad y riesgos.

---

# 21. Registro de decisiones pendientes y bloqueos

| ID | Prioridad | Tema | Dónde aparece la tensión | Decisión requerida | Recomendación de análisis |
|---|---|---|---|---|---|
| RI-DEC-001 | P0 | N1 obligatorio vs perfilado opcional | N1 es gate para Olimpiada; consentimiento dice que módulo de perfiles es opcional y no afecta concurso | Separar acceso al evento de autorización del perfilado o aprobar expresamente otro modelo | No condicionar concurso a la autorización de perfilado sin revisión jurídica/ética |
| RI-DEC-002 | P0 | Segundo instrumento común vs cinco niveles | Se diseñó un módulo común independiente y además N1–N5 como experiencia principal | Definir si es instrumento independiente, microcapa de niveles o componente opcional | Mantener separado para comparabilidad hasta decisión formal |
| RI-DEC-003 | P0 | Índice de resiliencia como desempate | Se incluye como criterio de desempate, pero se afirma que perfilado no se usa en decisiones académicas | Aprobar o eliminar su uso en rankings | Excluirlo del desempate hasta que exista aprobación jurídica y científica explícita |
| RI-DEC-004 | P1 | Nombre duplicado “El Patrón Oculto” | Nombre de N1 y de M1 del instrumento común | Diferenciar identificadores y nombre público | Mantener IDs independientes y renombrar uno si la UX lo exige |
| RI-DEC-005 | P1 | 9 macroáreas vs 15 macroáreas | Diseños tempranos usan 9; actualización amplía a 15 | Ratificar catálogo 15 como vigente y versionar | Mantener catálogo de 15 como línea base de trabajo, sujeto a comité |
| RI-DEC-006 | P1 | Bloquear 2 vs 3 macroáreas en N5 | Regla base bloquea dos; dificultad avanzada propone tres | Formalizar regla por ronda | Parametrizar en catálogo de dificultad, validar experimentalmente |
| RI-DEC-007 | P1 | Sin Game Over vs fracaso controlado | Algunas secciones dicen sin Game Over; otras buscan inducir fallo | Definir fallo como resultado conductual sin expulsión | Mantener cierre garantizado; medir recuperación, no castigo |
| RI-DEC-008 | P1 | Firma oficial y documentos antiguos | Primer pase de N1 menciona Subdirector; corrección posterior asigna firma al Director ITNN | Actualizar todos los tipos documentales | Director ITNN obligatorio; firmas secundarias según plantilla autorizada |
| RI-DEC-009 | P1 | Protocolo de reprogramación local vs caída global | Plantel llama al Subdirector; caída de servidor puede reprogramar automáticamente | Crear dos runbooks distintos | Definir incidente local, incidente sistémico y contingencia masiva por separado |
| RI-DEC-010 | P1 | Umbrales psicométricos e hiperparámetros | Valores sugeridos en arquitectura, pesos, muestras y métricas | Aprobar protocolo científico y plan de muestreo | No congelar hasta piloto y revisión de psicometrista/científico de datos |
| RI-DEC-011 | P1 | Modelo DANN y neutralidad | La etiqueta de subsistema se usa como variable adversaria de control | Definir auditoría de invariancia y límites | No asumir que accuracy azar demuestra por sí sola validez de constructo |
| RI-DEC-012 | P1 | Conservación y derechos | Se usa placeholder [X tiempo] y correo/oficina no definidos | Designar custodio, plazos y canales ARCO/revocación | Bloqueo antes de datos reales |
| RI-DEC-013 | P1 | Producción Apache/Docker | PDF tiene indicaciones antiguas de Nginx; corrección posterior indica Apache | Inspeccionar host real y ajustar documentación | Apache es requisito del diseño, pero el despliegue real debe verificarse |
| RI-DEC-014 | P1 | SP-Only vs tablas técnicas Laravel | La app puede requerir sesiones, colas o caché | Aprobar lista de tablas/servicios permitidos | Mantener SP-Only en tablas de negocio; allowlist explícita para soporte técnico |
| RI-DEC-015 | P1 | Offline/PWA y protección de datos | Se propone autoguardado local sin detalle criptográfico | Diseñar cifrado, retención, sincronización y dispositivos compartidos | No guardar datos sensibles en claro en navegador |
| RI-DEC-016 | P2 | RPO/RTO, concurrencia y presupuesto | Hay recomendaciones de backups y capacidad, sin SLO aprobados | Definir objetivo por servicio y presupuesto | Probar restauración y carga antes de convocatoria |
| RI-DEC-017 | P2 | Uso de proveedores externos | Google Drive, S3, SMTP de respaldo se mencionan como opciones | Decidir proveedor, costos, región, contrato y privacidad | Evaluar portabilidad, cuotas, acceso y salida de proveedor |
| RI-DEC-018 | P2 | Seguimiento de egresados | Se contempla carrera/empleo, sin detalle de voluntariedad/retención | Definir modelo de contacto y consentimiento | Separar encuesta voluntaria y registro administrativo |
| RI-DEC-019 | P2 | Arquitectura actual del repositorio | El PDF propone Laravel y versiones variables | Confirmar rama, versión, módulos y datos existentes | Discovery técnico obligatorio antes de planificar migraciones |
| RI-DEC-020 | P2 | Rondas, pesos y actualización incremental | Se propone media ponderada exponencial sin pesos fijados | Aprobar fórmula y pruebas de estabilidad | Evitar sobreponderar sesiones recientes sin justificación |

## 21.1 Regla de bloqueo

- **P0:** no implementar la funcionalidad afectada hasta decisión formal.
- **P1:** puede avanzarse en componentes independientes, pero no liberar el flujo que depende de la regla pendiente.
- **P2:** se puede preparar diseño, pero el entregable de producción debe conservar el campo como configurable o pendiente.

---

# 22. Criterios de aceptación transversales

## CA-01 Autorización

Un Director EMS no puede consultar registros de otros planteles si su permiso está limitado al propio plantel. La prueba debe ejecutarse contra endpoints y procedimientos, no solo contra menús.

## CA-02 Rondas

Si el participante abandona durante N3 y reanuda, continúa en la misma ronda y dificultad. Solo después de terminar N5 y comenzar una nueva ronda se eleva la dificultad.

## CA-03 Neutralidad N4

La selección de recursos ITNN no añade bonificación por su origen. Las tarjetas ITNN y genéricas tienen paridad de presentación y complejidad.

## CA-04 Instrumento común

Dos participantes de distintos subsistemas reciben formas comparables del instrumento común, con versión, orden, semilla y reglas de scoring registradas.

## CA-05 Consentimiento

La vinculación de datos de concurso y perfilado no sucede si falta autorización válida para la finalidad correspondiente, una vez que el proceso legal esté aprobado.

## CA-06 Evidencia

Cuando el reactivo exige evidencia, la ausencia produce el estado definido de inválido/sin evidencia, con traza de regla y evento.

## CA-07 Publicación

Una convocatoria publicada no se edita. Se crea nueva versión; la versión anterior conserva hash y fecha.

## CA-08 Documentos

Si falta o se rechaza la firma oficial requerida del Director ITNN, el sistema bloquea la emisión del documento afectado y registra el motivo.

## CA-09 SP-Only

El usuario runtime no puede ejecutar SELECT/INSERT/UPDATE/DELETE genéricos sobre tablas de negocio; las operaciones autorizadas se realizan por SP.

## CA-10 Convergencia

Cada release demuestra trazabilidad requisito→tarea→prueba y presenta resultados ejecutados, no supuestos.

---

# 23. Proceso operativo SDD por funcionalidad

Adoptar el ciclo de producción recomendado por Spec Kit:

1. **Constitution:** mantener y consultar RI-CONST.
2. **Specify:** crear `spec.md` con historias, reglas, casos normales, alternos y excepciones.
3. **Clarify:** resolver vacíos y ambigüedades; documentar respuestas y bloqueos.
4. **Plan:** crear `plan.md` con arquitectura, datos, APIs, seguridad y pruebas.
5. **Checklist:** crear listas de calidad de requisitos, accesibilidad, seguridad y datos.
6. **Tasks:** descomponer en tareas pequeñas y ordenadas por dependencia.
7. **Analyze:** revisar coherencia entre spec, plan, tasks, Constitución y demás módulos.
8. **Implement:** ejecutar tareas aprobadas con pruebas.
9. **Converge:** comparar lo construido contra especificación, registrar brechas y repetir implement/converge.

No continuar de forma automática si una checklist de control tiene elementos no aprobados o si existe un bloqueo P0.

## 23.1 Artefactos mínimos por feature

- `spec.md` – contrato funcional.
- `clarifications.md` – preguntas, decisiones y pendientes.
- `plan.md` – arquitectura e implementación.
- `checklist.md` – calidad y seguridad.
- `tasks.md` – trabajo ejecutable.
- `test-plan.md` – pruebas y datos de prueba.
- `traceability.csv` o equivalente – requisito→tarea→prueba.
- ADR cuando exista cambio arquitectónico.

---

# 24. Organización propuesta del repositorio documental

```text
docs/
  constitution.md
  master-sdd.md
  vision.md
  glossary.md
  governance/
    roles-permissions.md
    raci.md
    committees.md
  requirements/
    requirements-register.md
    business-rules.md
    open-decisions.md
  architecture/
    system-context.md
    architecture.md
    data-model.md
    sp-only-policy.md
    integrations.md
    deployment.md
  specifications/
    RI-01-auth/
    RI-02-rbac/
    RI-03-planteles/
    RI-04-convocatorias/
    RI-05-evaluacion/
    RI-06-mision-instinto/
    RI-07-rejugabilidad/
    RI-08-telemetria/
    RI-09-modelo-ia/
    RI-10-orientacion/
    RI-11-portal-comunicaciones/
    RI-12-documentos/
  decisions/
    ADR-001.md
  testing/
    strategy.md
    acceptance-tests.md
    security-tests.md
  operations/
    contingency-plan.md
    backup-recovery.md
    incident-runbooks/
  traceability/
    requirements-to-tests.csv
    releases.md
```

La estructura se debe adaptar al repositorio existente; no reemplazar carpetas ni mover código hasta inspeccionar sus referencias y automatizaciones.

---

# 25. Primer paquete de trabajo: Discovery y constitución del baseline

Antes de comenzar Sprint 1 o modificar infraestructura, ejecutar un paquete inicial de descubrimiento:

### RI-TASK-DISC-001 – Inventario del repositorio

- Identificar versión real de Laravel, PHP, MySQL, Apache y paquetes.
- Identificar rutas, dominios, módulos, jobs, middleware, tablas, procedimientos y pruebas.
- Registrar estado Git, ramas y cambios pendientes.
- Resultado: `docs/discovery/repository-inventory.md`.

### RI-TASK-DISC-002 – Inventario de base de datos

- Listar esquemas, tablas, columnas, llaves, índices, triggers, procedimientos y usuarios.
- Identificar migraciones aplicadas y pendientes.
- Verificar permisos de runtime vs administración.
- No mostrar contraseñas ni datos personales en el reporte.
- Resultado: `docs/discovery/database-inventory.md`.

### RI-TASK-DISC-003 – Inventario de seguridad y producción

- Revisar dominio, HTTPS, Apache, firewall, backups, almacenamiento, monitoreo y tareas programadas.
- Verificar fecha y resultado de la última restauración probada.
- Resultado: `docs/discovery/production-readiness.md`.

### RI-TASK-DISC-004 – Ratificación de decisiones P0

- Preparar acta con RI-DEC-001, 002 y 003 y cualquier otra decisión que bloquee arquitectura.
- Resultado: `docs/requirements/open-decisions.md` aprobado.

### RI-TASK-DISC-005 – Mapa de dependencias y MVP

- Conciliar roadmap de 10 sprints y plan de fases.
- Identificar la primera funcionalidad ejecutable sin bloqueos P0.
- Resultado: `docs/architecture/dependency-map.md` y backlog inicial.

No iniciar cambios de producción hasta aprobar los entregables de discovery y sus planes de reversión.

---

# 26. Entregables del paquete SDD

1. Constitución Técnica RI-CONST v1.0.
2. Documento Maestro RI-SDD-001 v1.0.
3. Registro de decisiones pendientes RI-DEC-001 a RI-DEC-020.
4. Catálogo de dominios RI-01 a RI-12.
5. Roadmap de 10 sprints preservado.
6. Plan MVP/expansión/consolidación preservado.
7. Plantilla de carpetas de especificaciones.
8. Primer paquete de tareas de Discovery.

---

# 27. Referencias

## Fuente interna

- **Reto iguana mision instinto.pdf**, documento de trabajo de 340 páginas proporcionado por el responsable del proyecto. Este documento es la fuente de la visión, flujos A/B/C, gobernanza, Tekí, cinco niveles, rondas, macroáreas, psicometría, evaluación académica, convocatoria, SP-Only, documentos, contingencias y roadmap.

## SDD

- GitHub Spec Kit, documentación oficial: <https://github.github.com/spec-kit/>.
- GitHub Spec Kit, Quickstart: <https://github.github.com/spec-kit/quickstart.html>.
- GitHub Spec Kit, Agentic SDD: <https://github.com/github/spec-kit/blob/main/docs/reference/agentic-sdd.md>.
- GitHub Spec Kit, evolución de especificaciones: <https://github.github.com/spec-kit/how-to/evolving-specs.html>.

## Protección de datos y marco jurídico de referencia

- Congreso del Estado de Nayarit, Legislación Estatal, última actualización indicada al 11-11-2026; la propia página advierte que el Periódico Oficial es la fuente oficial de publicación de ordenamientos: <https://congresonayarit.gob.mx/legislacion-estatal/>.
- Congreso del Estado de Nayarit, aprobación de la nueva Ley de Protección de Datos Personales en Posesión de Sujetos Obligados del Estado de Nayarit, 20/21-05-2026: <https://congresonayarit.gob.mx/aprueba-congreso-nueva-ley-de-proteccion-de-datos-personales-en-nayarit/>.
- Cámara de Diputados, Ley General de Protección de Datos Personales en Posesión de Sujetos Obligados, texto vigente con reforma publicada DOF 14-11-2025: <https://www.diputados.gob.mx/LeyesBiblio/pdf/LGPDPPSO.pdf>.

**Nota:** las referencias legales son un punto de partida de revisión y no constituyen dictamen. El área jurídica debe confirmar régimen aplicable, publicación oficial, responsabilidades, avisos, consentimiento/asentimiento, derechos, transferencias y plazos.

---

**Fin del Documento Maestro SDD RI-SDD-001 v1.0 – Línea base propuesta para ratificación.**
