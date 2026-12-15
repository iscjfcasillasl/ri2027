# RETO IGUANA – MISIÓN INSTINTO
## Constitución Técnica del Proyecto

**Código:** RI-CONST  
**Versión:** 1.0  
**Estado:** Borrador de línea base para ratificación institucional  
**Fecha de corte:** 12 de noviembre de 2026  
**Institución líder:** Instituto Tecnológico del Norte de Nayarit (ITNN)  
**Dominio previsto:** `retoiguana.nortenayarit.tecnm.mx`  
**Documento relacionado:** Documento Maestro SDD RI-SDD-001, versión 1.0

> **Naturaleza del documento.** Esta Constitución traduce decisiones expresadas en el PDF fuente y en las instrucciones posteriores en principios permanentes de ingeniería. No sustituye aprobaciones institucionales, jurídicas, psicométricas ni de seguridad. Los asuntos aún contradictorios se registran como bloqueos de especificación y no se resuelven por inferencia del agente.

---

# 1. Propósito y autoridad

## 1.1 Propósito

Establecer las reglas no negociables que gobiernan el análisis, diseño, construcción, prueba, despliegue, operación y evolución de Reto Iguana – Misión Instinto.

La plataforma se concibe como un ecosistema institucional que integra tres flujos relacionados, pero conceptualmente distintos:

1. **Flujo A – Juego/Tekí:** experiencias de juego y observación de procesos para explorar fortalezas, estrategias de resolución, habilidades y afinidades.
2. **Flujo B – Evento/Olimpiada:** evaluación de conocimientos académicos dentro del marco de cada subsistema educativo.
3. **Flujo C – Trayectoria:** seguimiento longitudinal de la trayectoria educativa y, cuando exista autorización y base jurídica, de la transición a educación superior o empleo.

La implementación debe mantener la separación de propósito, datos, permisos y validez entre estos flujos. Su vinculación solo se realizará bajo reglas explícitas y autorizaciones válidas.

## 1.2 Jerarquía de autoridad de requisitos

Cuando dos fuentes discrepen, el agente debe aplicar esta jerarquía y dejar evidencia de la decisión:

1. Instrucción explícita posterior del responsable institucional del proyecto, siempre que no contradiga una obligación legal o un acuerdo formal aprobado.
2. Requisito formal aprobado y versionado.
3. Decisión arquitectónica aprobada (ADR).
4. Documento maestro y especificaciones fuente vigentes.
5. Propuesta técnica, ejemplo de código o hipótesis todavía no aprobada.

Una idea sugerida por el agente, un ejemplo de código o un valor experimental no adquiere carácter obligatorio por aparecer en una respuesta anterior.

## 1.3 Principio de no invención

El agente no debe inventar reglas institucionales, permisos, fórmulas, datos, endpoints, estados, periodos de conservación, criterios de calificación ni aprobaciones. Si un dato necesario no existe, debe declararse como pendiente y proponerse una alternativa para decisión humana.

---

# 2. Misión y resultados esperados

Reto Iguana busca fortalecer la identificación y desarrollo del talento de estudiantes de Educación Media Superior, aportar información útil para los planteles y subsistemas, apoyar la planeación educativa regional y acercar a los jóvenes a opciones de formación pertinentes.

El sistema no debe reducir a una persona a una carrera, macroárea, puntuación o arquetipo. Los resultados de orientación serán señales descriptivas, abiertas y revisables, no diagnósticos ni destinos educativos.

Los resultados institucionales esperados son:

- Operar convocatorias y concursos con trazabilidad, control de versiones y transparencia.
- Gestionar planteles, usuarios, roles, ejes temáticos, reactivos, evidencias, exámenes y evaluaciones.
- Ofrecer la experiencia narrativa de Tekí a través de cinco niveles y rondas progresivas.
- Obtener señales comparables de habilidades mediante un instrumento común, separado del contenido académico propio de cada subsistema.
- Producir perfiles orientativos con incertidumbre y advertencias de interpretación.
- Entregar información agregada para apoyar decisiones de oferta educativa y desarrollo regional.
- Conservar la historia del participante, incluso ante cambios de plantel, subsistema o condición de egreso, conforme a reglas de privacidad y retención.
- Emitir documentos institucionales verificables y mantener continuidad operativa ante contingencias.

---

# 3. Principios permanentes de ingeniería

## P-01. Especificación antes del código

Toda funcionalidad nueva, cambio relevante o corrección con impacto de negocio debe tener especificación, criterios de aceptación, plan técnico, tareas y pruebas antes de implementarse.

## P-02. Requisitos trazables

Todo requisito debe tener identificador único y relacionarse con reglas, componentes, tareas y pruebas. No se aceptan funcionalidades sin origen identificable ni pruebas sin requisito o riesgo asociado.

## P-03. Separación de dominios

La plataforma se organiza por dominios funcionales. La interfaz no debe ser la única barrera entre funciones. Las reglas críticas viven en servicios del dominio y se hacen cumplir en backend y base de datos.

## P-04. Separación de los tres flujos de datos

Los datos del juego, del concurso académico y de la trayectoria se deben distinguir en finalidad, esquema, permisos y análisis. El contenido académico específico de un subsistema no es una medida universal de orientación vocacional.

## P-05. Neutralidad entre subsistemas

Los instrumentos comunes deben evitar ventajas curriculares por subsistema. Las métricas del evento académico deben compararse en contexto y homologarse únicamente mediante procedimientos aprobados y validados.

## P-06. Validez psicométrica antes del uso decisorio

Toda dimensión, escala, índice, arquetipo o modelo debe contar con definición del constructo, evidencia de validez, confiabilidad, análisis de sesgo, documentación de población y revisión de un especialista competente. Los valores de arquitectura, hiperparámetros y umbrales del PDF son propuestas iniciales hasta su ratificación científica.

## P-07. No etiquetado determinista

Los perfiles deben comunicar tendencias, fortalezas observadas, límites e invitaciones a explorar. No deben afirmar que una persona “es” un arquetipo de manera fija ni restringir su acceso a carreras o programas.

## P-08. Consentimiento y autonomía

La participación en el concurso, la participación en el instrumento de perfilado, la vinculación entre flujos, el envío de comunicaciones educativas y el uso secundario de datos deben tratarse como finalidades diferenciadas. El retiro de una autorización aplicable no debe producir represalias académicas.

## P-09. Minimización y seudonimización

Recopilar únicamente datos necesarios para cada finalidad. Separar identificadores directos de telemetría y conjuntos de análisis. No incorporar IP, geolocalización o identificadores de dispositivo a la telemetría psicométrica salvo justificación, aprobación y aviso correspondientes.

## P-10. Acceso por rol y ámbito

RBAC debe combinar rol, permiso, contexto y ámbito institucional. Un usuario de plantel no obtiene acceso global por el solo hecho de tener un rol local. Los permisos deben validarse en backend y no únicamente ocultando botones.

## P-11. Mínimo privilegio y separación de funciones

Las facultades técnicas, administrativas, académicas, de evaluación, publicación y firma deben mantenerse separadas. Las operaciones críticas requieren autorización y registro.

## P-12. Integridad y trazabilidad

Los registros importantes, decisiones, evaluaciones, cambios de perfil, publicaciones, reprogramaciones y emisiones documentales deben poder reconstruirse. Las convocatorias publicadas y documentos emitidos deben conservar versiones y evidencias criptográficas de integridad.

## P-13. Política SP-Only

El usuario de ejecución de la aplicación no debe tener acceso genérico de lectura/escritura sobre las tablas de negocio. Las operaciones de negocio se exponen por procedimientos almacenados autorizados. Las cuentas de migración/administración se separan de la cuenta runtime. Cualquier excepción técnica debe estar documentada, justificada y aprobada.

## P-14. Modelo de datos relacional

El modelo de negocio será relacional, con claves primarias, foráneas, restricciones e índices adecuados. No se utilizarán tipos `ENUM`. JSON se reserva exclusivamente para la configuración de plantillas documentales en el alcance especificado, salvo una ADR posterior aprobada.

## P-15. Seguridad por diseño

Aplicar autenticación robusta, MFA donde corresponda, HTTPS, validación de entradas, protección CSRF/XSS/SQL injection, gestión segura de secretos, almacenamiento controlado de archivos, auditoría, respaldos y pruebas de seguridad.

## P-16. Accesibilidad y equidad de experiencia

Las experiencias deben funcionar en dispositivos modestos y conexiones variables. Evitar depender exclusivamente del color, audio, reflejos rápidos, lectura extensa o destreza motriz. Probar con diversidad de dispositivos y capacidades.

## P-17. Resiliencia operacional

El sistema debe tener monitoreo, respaldos, recuperación probada, manejo de idempotencia, degradación controlada y protocolos documentados de contingencia. Los objetivos RTO/RPO deberán ser aprobados antes de producción.

## P-18. Cambios controlados

Toda modificación de una regla, modelo, esquema de datos, permiso, contrato API o flujo debe registrarse con motivo, impacto, versión, responsable, aprobador, migración y pruebas de regresión.

---

# 4. Línea base tecnológica y límites de cambio

## 4.1 Tecnologías establecidas en el documento fuente

- Backend: Laravel.
- Base de datos: MySQL 8.0.
- Servidor web: Apache.
- Infraestructura descrita: Docker/Compose, con Redis considerado para tareas y caché.
- Control de versiones: Git y repositorio privado.
- Identidad institucional: OAuth/Google Workspace y MFA para cuentas ITNN, según configuración aprobada.
- Acceso EMS y alumnos: autenticación local/activación por enlace, según las reglas de cuenta aprobadas.
- Dominio previsto: `retoiguana.nortenayarit.tecnm.mx`.
- Documentos: renderizado PDF, QR verificable y firma institucional.

La versión efectiva de Laravel, PHP, paquetes y servicios se determina mediante inspección del repositorio y del ambiente desplegado. No se debe instalar una versión mayor ni reemplazar infraestructura sin un plan de compatibilidad.

## 4.2 Restricciones de base de datos

1. MySQL 8.0 como línea base declarada.
2. Modelo relacional para las entidades de negocio.
3. Claves primarias UUID donde esté definido en el modelo aprobado.
4. No utilizar `ENUM`.
5. No usar JSON en contenido de negocio ordinario.
6. JSON permitido en la configuración autorizada de `plantilla_documento`.
7. SP-Only para operaciones de negocio desde la aplicación.
8. Migraciones y despliegues DDL con credencial administrativa separada.
9. Usuario runtime con privilegios mínimos, incluyendo `EXECUTE` sobre procedimientos autorizados.
10. Las tablas técnicas que utilice Laravel (sesiones, colas, caché u otras) deben revisarse y quedar explícitamente permitidas o reemplazadas por servicios externos; no se deben añadir excepciones silenciosas.

## 4.3 Política de plantillas JSON

La configuración JSON solo podrá describir estructura visual y presentación documental, no contener reglas de autorización ni lógica de negocio ejecutable. Debe validar contra un esquema, admitir únicamente campos permitidos, escapar contenido y referenciar assets institucionales aprobados. La edición debe limitarse a los roles que formalmente se autoricen.

---

# 5. Gobernanza y separación de responsabilidades

La plataforma debe reflejar como mínimo estas responsabilidades descritas en el proyecto:

- **Director del ITNN:** autoridad institucional y firmante oficial de documentos del evento. La firma debe estar cargada y aprobada antes de emitir documentos sujetos a esta regla.
- **Subdirector Académico:** dueño operativo del evento; coordina agenda, comités, liberación de resultados y reprogramaciones autorizadas.
- **Superadministrador técnico:** gestiona infraestructura, servidores, despliegues, respaldos y operación técnica. Sus privilegios deben separarse de la aprobación académica y de la firma institucional.
- **Director EMS:** confirma participación del plantel, designa roles locales dentro de sus facultades y administra datos institucionales del plantel.
- **Coordinador EMS:** carga alumnos, configura ventanas diferidas permitidas y monitorea avance.
- **Docentes:** generan reactivos y pueden desempeñar funciones de evaluación/árbitro cuando se asignen formalmente.
- **Alumno:** consulta sus propios datos, participa y accede a resultados individuales autorizados.
- **Comités:** Directivo, Académico, Ética e Integridad y Técnico, cada uno con mandato y facultades documentadas.

La matriz completa de permisos debe ser un artefacto separado y versionado. El nombre del rol nunca sustituye la evaluación del ámbito, la finalidad o el permiso específico.

---

# 6. Reglas de ética, orientación e inteligencia artificial

1. No denominar “CI clínico” a un índice de inteligencia práctica construido con telemetría de juego.
2. No usar el resultado para admisión, disciplina, exclusión o decisiones académicas individuales, salvo política formal, base jurídica, validez y autorización expresa que lo permitan. La línea base actual lo plantea como orientación y planeación, no como veredicto.
3. Mostrar al estudiante explicaciones accesibles de qué mide el instrumento, qué datos utiliza, sus límites y cómo solicitar revisión.
4. Mantener una opción real de no participar en perfilado, en tanto se resuelva la contradicción relativa a N1.
5. Medir y reportar incertidumbre, calidad de datos y población de validación.
6. No publicar comparaciones individuales ni celdas estadísticas que permitan reidentificación.
7. No aplicar el modelo a subsistemas, edades o poblaciones que no hayan sido validados.
8. Mantener revisión humana para cualquier uso relevante de resultados.
9. Documentar versiones del modelo, conjunto de entrenamiento, variables, métricas, limitaciones y fecha de vigencia.
10. Suspender el uso de un modelo cuando se detecte deriva, sesgo material o degradación no explicada.

---

# 7. Protección de datos y cumplimiento

El proyecto debe ser revisado por el área jurídica y el responsable institucional de protección de datos antes de iniciar capturas reales. Debe determinarse formalmente la naturaleza jurídica del custodio, los sujetos obligados/encargados, las finalidades, bases de tratamiento, avisos, mecanismos de consentimiento y asentimiento, derechos de titulares, transferencias, medidas de seguridad, retención y eliminación.

El PDF propone consentimiento de padres/tutores y asentimiento del estudiante para participantes menores, además de autorizaciones separadas para juego, vinculación, contacto educativo y uso agregado para investigación/mejora. Esas plantillas son insumos de diseño, no sustituyen la revisión jurídica vigente.

No fijar periodos de conservación por inferencia. Crear un calendario de retención y eliminación por categoría de dato, aprobado por el área competente.

---

# 8. Calidad y definición de terminado

Una funcionalidad solo se considera terminada cuando cumple todos los elementos aplicables:

- Especificación aprobada y sin bloqueos P0.
- Criterios de aceptación verificables.
- Contratos e interfaces documentados.
- Migraciones y procedimientos revisados.
- Autorización y alcance probados.
- Pruebas unitarias, integración, regresión y seguridad aplicables ejecutadas.
- Manejo de errores y auditoría implementados.
- Accesibilidad y rendimiento revisados para el alcance.
- Documentación actualizada.
- Evidencia de resultados de prueba.
- Revisión de código aprobada.
- Plan de despliegue y reversión aprobado cuando corresponda.

No declarar pruebas como superadas si no se ejecutaron. No confundir generación de código con aceptación.

---

# 9. Protocolo obligatorio para agentes de IA

## 9.1 Antes de modificar el repositorio

1. Inspeccionar estructura, ramas, estado Git, versiones, dependencias, rutas, tablas, procedimientos y pruebas existentes.
2. Identificar qué está implementado, qué está parcialmente implementado y qué solo existe en documentos.
3. No exponer secretos ni valores de `.env` en salidas, logs o documentación.
4. Crear un informe de descubrimiento con hallazgos y riesgos.
5. No sobrescribir ni reconstruir el proyecto completo para añadir una funcionalidad.

## 9.2 Antes de programar una funcionalidad

1. Leer Constitución y Documento Maestro.
2. Localizar la especificación aplicable.
3. Ejecutar el flujo Specify → Clarify → Plan → Checklist → Tasks → Analyze.
4. Resolver bloqueos P0.
5. Identificar archivos y tablas impactados.
6. Proponer pruebas antes de cambiar código.

## 9.3 Durante la implementación

- Trabajar en tareas pequeñas y en orden de dependencia.
- No modificar módulos ajenos fuera del alcance.
- No ejecutar migraciones destructivas sobre producción.
- No usar SQL directo para eludir SP-Only.
- No cambiar Apache, Laravel, MySQL ni el esquema de permisos sin ADR aprobada.
- No introducir dependencias sin justificar mantenimiento, licencia y compatibilidad.
- Registrar hallazgos nuevos como issues o requisitos, no improvisar soluciones silenciosas.

## 9.4 Al cerrar la tarea

Ejecutar pruebas, comparar la implementación con spec/plan/tasks, actualizar trazabilidad, registrar diferencias y repetir implementación/convergencia hasta que no queden brechas aceptadas sin resolver.

---

# 10. Gestión de cambios y decisiones

Todo cambio material debe incluir:

- ID y descripción del cambio.
- Motivo y evidencia.
- Requisitos afectados.
- Impacto en datos, permisos, seguridad, privacidad, rendimiento y operación.
- Alternativas consideradas.
- Aprobador institucional/técnico correspondiente.
- ADR y actualización de especificaciones.
- Plan de migración y reversión.
- Pruebas de regresión.

Una especificación publicada debe conservar historial. Las convocatorias y documentos emitidos no deben modificarse retroactivamente; las correcciones generan una nueva versión y su respectiva trazabilidad.

---

# 11. Adopción de Spec-Driven Development

Se adopta como flujo de referencia el ciclo completo de GitHub Spec Kit para funcionalidades de producción:

1. Constitution.
2. Specify.
3. Clarify.
4. Plan.
5. Checklist.
6. Tasks.
7. Analyze.
8. Implement.
9. Converge.

Las herramientas y comandos exactos dependen de la integración del agente de programación. No se debe asumir que un comando existe hasta verificar la versión instalada. La Constitución se establece una vez y se revisa mediante control de cambios; las fases de especificación, planificación, tareas, implementación y convergencia se repiten por funcionalidad.

---

# 12. Ratificación institucional pendiente

Antes de declarar esta Constitución como aprobada, deben ratificarse como mínimo:

1. Autoridad responsable de aprobar cambios funcionales y de datos.
2. Custodio institucional de la información y responsable jurídico de privacidad.
3. Integración definitiva del instrumento común de perfiles con N1–N5.
4. Política final de obligatoriedad/opcionalidad de N1 y perfilado.
5. Política de uso del índice de resiliencia en el concurso.
6. Versión exacta de Laravel/PHP/infraestructura desplegada.
7. Periodos de conservación y procedimiento de revocación/eliminación.
8. Objetivos RTO/RPO y disponibilidad.

---

# 13. Referencias

## Fuente interna principal

- **Reto iguana mision instinto.pdf**, documento de trabajo de 340 páginas proporcionado para este proyecto. Se utiliza como fuente de visión, gobernanza, diseño de Tekí, niveles, macroáreas, flujos de datos, reglas de operación, arquitectura, seguridad, convocatorias, documentos, contingencias y roadmap.

## Fuentes externas de metodología y marco normativo

- GitHub Spec Kit, documentación oficial: <https://github.github.com/spec-kit/>.
- GitHub Spec Kit, Quickstart: <https://github.github.com/spec-kit/quickstart.html>.
- GitHub Spec Kit, Agentic SDD: <https://github.com/github/spec-kit/blob/main/docs/reference/agentic-sdd.md>.
- Congreso del Estado de Nayarit, Legislación Estatal (indica que el Periódico Oficial es la fuente oficial de publicación y reporta actualización al 11 de noviembre de 2026): <https://congresonayarit.gob.mx/legislacion-estatal/>.
- Congreso del Estado de Nayarit, aprobación de la nueva ley estatal de protección de datos personales (20/21 de mayo de 2026): <https://congresonayarit.gob.mx/aprueba-congreso-nueva-ley-de-proteccion-de-datos-personales-en-nayarit/>.
- Cámara de Diputados, Ley General de Protección de Datos Personales en Posesión de Sujetos Obligados, texto vigente con reforma DOF 14-11-2025: <https://www.diputados.gob.mx/LeyesBiblio/pdf/LGPDPPSO.pdf>.

**Nota normativa:** las referencias anteriores orientan la revisión; el área jurídica debe verificar publicación, vigencia, ámbito de aplicación y obligaciones concretas en el Periódico Oficial y el Diario Oficial de la Federación antes de aprobar avisos, consentimientos y procedimientos.

---

**Fin de la Constitución Técnica RI-CONST v1.0 – Borrador para ratificación.**
