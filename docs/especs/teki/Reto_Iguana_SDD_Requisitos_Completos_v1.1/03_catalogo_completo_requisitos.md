# RETO IGUANA – MISIÓN INSTINTO
## Catálogo Integral de Requisitos Funcionales, No Funcionales y Criterios de Aceptación

**Identificador:** RI-REQ-CAT-001  
**Versión:** 1.1  
**Fecha:** 12 de noviembre de 2026  
**Estado:** Línea base ampliada propuesta para revisión y ratificación  
**Institución:** Instituto Tecnológico del Norte de Nayarit (ITNN)  
**Dominio previsto:** `retoiguana.nortenayarit.tecnm.mx`  
**Documento relacionado:** RI-SDD-001 – Documento Maestro SDD  
**Método:** Spec-Driven Development (SDD)

---

## 0. Cómo interpretar este catálogo

Este catálogo amplía el Documento Maestro SDD v1.0. Su objetivo es convertir la información dispersa en requisitos identificables, comprobables y trazables. No significa que todo esté aprobado para producción ni que deban crearse todas las tablas enumeradas.

### 0.1 Estado de cada requisito

- **LB — Línea base documentada o instrucción explícita del proyecto.** Se conserva; puede requerir aclaración de alcance, pero no se cambia silenciosamente.
- **DR — Derivado necesario para volver verificable una regla de la línea base.** Se incorpora como detalle técnico propuesto y se valida en la especificación del dominio.
- **PT — Propuesta técnica para completar un vacío.** No se considera decisión institucional hasta su aprobación.
- **BLQ — Bloqueado por contradicción o decisión institucional pendiente.** No implementar el comportamiento definitivo hasta resolver la decisión.

### 0.2 Prioridades

- **P0 – Bloqueante:** puede afectar integridad académica, privacidad, seguridad, elegibilidad, validez de resultados o una decisión institucional central.
- **P1 – Necesario para liberar el módulo:** la funcionalidad no se acepta sin él.
- **P2 – Evolutivo:** mejora posterior que no debe impedir el núcleo seguro del sistema.

### 0.3 Verificación

Los requisitos funcionales se verifican con pruebas unitarias, de integración, autorización, aceptación y regresión. Los requisitos no funcionales se verifican con pruebas de seguridad, carga, accesibilidad, recuperación, revisión jurídica o evaluación especializada, según corresponda. Ninguna prueba puede marcarse como superada sin evidencia de ejecución.

### 0.4 Precedencia de fuentes

1. Última instrucción explícita y aprobada del responsable institucional.
2. Reglas vigentes ratificadas en acta o especificación aprobada.
3. Documento de requisitos maestro de 5 de noviembre de 2026.
4. PDF `Reto iguana mision instinto.pdf` de 340 páginas.
5. Documento Maestro SDD v1.0 y Constitución Técnica v1.0.
6. Propuestas técnicas del equipo o agente.

Cuando dos fuentes discrepen, se registra la contradicción y se aplica el mecanismo de decisión; no se resuelve mediante una modificación silenciosa del código.

---

# 1. Alcance funcional del ecosistema

Reto Iguana es un ecosistema institucional que integra tres flujos de información separados por finalidad:

1. **Flujo A – Tekí / Misión Instinto:** decisiones, estrategias, exploración, adaptación, microjuegos, señales de habilidades y preferencias.
2. **Flujo B – Evento académico / Olimpiada:** convocatorias, ejes, reactivos, exámenes, evidencias, dictámenes, resultados, rankings y reconocimientos.
3. **Flujo C – Trayectoria:** historial de inscripciones, cambios de plantel o subsistema, egreso y seguimiento posterior, sujeto a las autorizaciones y reglas de conservación aplicables.

La plataforma debe impedir que las puntuaciones académicas propias de cada subsistema se interpreten como una medida universal de orientación. Los instrumentos comunes requieren diseño y validación propios.

## 1.1 Objetivos funcionales

- Administrar identidades, cuentas, perfiles, roles, permisos y ámbitos.
- Administrar ITNN, departamentos, subsistemas, planteles, personas y catálogos geográficos.
- Administrar personal EMS, asignaciones de grupo, ejes y áreas temáticas.
- Mantener el expediente longitudinal del alumno sin sobrescribir el historial.
- Publicar convocatorias estructuradas, versionadas y reproducibles en el portal oficial.
- Operar el concurso académico, desde la elegibilidad hasta la publicación de resultados.
- Mantener el banco de reactivos versionado y aplicar reglas de exclusión interplanteles.
- Conservar respuestas y evidencias originales como registros inmutables después del sellado.
- Operar los cinco niveles de Misión Instinto, microjuegos, rondas, escenarios e insignias.
- Registrar telemetría y producir indicadores psicométricos sujetos a validación.
- Proporcionar orientación explicable, no determinista y separada de los resultados del certamen.
- Producir analítica institucional agregada y seguimiento regional.
- Gestionar noticias, comunicados, notificaciones, documentos oficiales, QR y validación pública.
- Mantener auditoría, seguridad, continuidad y soporte.

## 1.2 Fuera de alcance o usos prohibidos en la línea base

- Emitir un diagnóstico clínico o un coeficiente intelectual clínico a partir de telemetría del videojuego.
- Utilizar el perfil vocacional o cognitivo como filtro de admisión, disciplina o exclusión del certamen.
- Permitir a personal administrativo modificar respuestas originales o evidencias selladas.
- Comparar puntuaciones brutas de exámenes curriculares distintos como si fueran equivalentes.
- Entrenar un modelo predictivo definitivo sin datos de referencia, muestra adecuada, validación externa y revisión especializada.
- Publicar expedientes individuales psicométricos o cognitivos como información pública.
- Crear microservicios o reemplazar la infraestructura existente sin justificación y decisión arquitectónica aprobada.

---

# 2. Catálogo de requisitos funcionales

## RI-01 – Identidad, cuentas y autenticación

**RI-REQ-IDN-001 — P0 / LB**
- **Requisito:** El sistema distinguirá a la persona física de la cuenta de acceso.
- **Criterio de aceptación:** Una persona conserva una identidad institucional y puede tener varios métodos de autenticación vinculados, sin crear identidades duplicadas.

**RI-REQ-IDN-002 — P0 / LB**
- **Requisito:** Cada cuenta principal se vinculará a una persona mediante relación referencial.
- **Criterio de aceptación:** Una cuenta no puede vincularse a dos personas; la restricción se prueba en base de datos y servicio.

**RI-REQ-IDN-003 — P0 / LB**
- **Requisito:** El sistema conservará los usuarios canónicos ITNN existentes.
- **Criterio de aceptación:** El proceso de instalación o migración no crea duplicados ni sustituye credenciales, relaciones, roles o identificadores canónicos sin autorización.

**RI-REQ-IDN-004 — P1 / LB**
- **Requisito:** Se permitirán cuentas institucionales mediante Google Workspace/OAuth u OIDC autorizado.
- **Criterio de aceptación:** Se valida emisor, sujeto estable, audiencia/tenant cuando proceda, firma y vigencia del token.

**RI-REQ-IDN-005 — P1 / DR**
- **Requisito:** Se permitirá Microsoft OIDC y otros proveedores únicamente si se aprueban.
- **Criterio de aceptación:** Un proveedor no autorizado no puede registrar ni vincular cuentas.

**RI-REQ-IDN-006 — P0 / DR**
- **Requisito:** La vinculación de una identidad federada se hará por identificador estable del proveedor, no solo por coincidencia de correo.
- **Criterio de aceptación:** Una cuenta externa con el mismo correo de una cuenta existente no se vincula automáticamente.

**RI-REQ-IDN-007 — P1 / LB**
- **Requisito:** Los usuarios EMS y alumnos dispondrán de autenticación local conforme a la política de su perfil.
- **Criterio de aceptación:** Se validan alta, activación, autenticación, cierre de sesión y cuenta deshabilitada.

**RI-REQ-IDN-008 — P1 / LB**
- **Requisito:** Las cuentas de alumnos podrán activarse mediante un enlace de activación.
- **Criterio de aceptación:** El token se almacena protegido, es de un solo uso, tiene expiración y no revela si otro correo está registrado.

**RI-REQ-IDN-009 — P0 / LB**
- **Requisito:** El sistema ofrecerá recuperación de contraseña segura para cuentas locales.
- **Criterio de aceptación:** Token de un solo uso, expiración, rate limit, invalidación posterior y mensaje que no permita enumerar cuentas.

**RI-REQ-IDN-010 — P1 / LB**
- **Requisito:** El sistema impedirá reutilizar contraseñas recientes conforme a una política aprobada.
- **Criterio de aceptación:** El cambio se rechaza cuando coincide con el hash actual o uno de los últimos N hashes; N queda parametrizado y pendiente de aprobación.

**RI-REQ-IDN-011 — P0 / DR**
- **Requisito:** Se exigirá MFA a cuentas privilegiadas y evaluadores.
- **Criterio de aceptación:** El acceso privilegiado se bloquea hasta completar MFA; el mecanismo alternativo y recuperación quedan auditados.

**RI-REQ-IDN-012 — P1 / PT**
- **Requisito:** Se admitirán TOTP y passkeys/WebAuthn como mecanismos preferentes.
- **Criterio de aceptación:** El alta, verificación, revocación y recuperación del factor superan pruebas específicas.

**RI-REQ-IDN-013 — P1 / DR**
- **Requisito:** Al cambiar contraseña, deshabilitar usuario o detectar incidente se podrán revocar sesiones.
- **Criterio de aceptación:** Una sesión revocada no puede seguir accediendo a rutas privadas.

**RI-REQ-IDN-014 — P1 / DR**
- **Requisito:** El sistema registrará eventos de autenticación sin almacenar secretos.
- **Criterio de aceptación:** Los registros incluyen actor, fecha, proveedor, resultado y correlación; no contienen contraseñas ni tokens.

**RI-REQ-IDN-015 — P1 / DR**
- **Requisito:** Los identificadores de proveedor deberán ser únicos.
- **Criterio de aceptación:** Se aplica unicidad por combinación de proveedor, emisor e identificador estable del sujeto.


### RN-IDN – Reglas de identidad

- RN-IDN-01: una persona, una identidad principal; múltiples credenciales y asignaciones pueden asociarse a ella.
- RN-IDN-02: la cuenta institucional no se elimina cuando termina un nombramiento; se cierra la asignación, no la identidad.
- RN-IDN-03: el correo es un atributo de contacto/identificación, no una prueba suficiente para fusionar identidades.
- RN-IDN-04: los correos canónicos ITNN se cargan mediante un proceso idempotente y se comparan con el inventario real antes de ejecutar seeders.

## RI-02 – RBAC, perfiles, permisos y ámbitos

**RI-REQ-RBAC-001 — P0 / LB**
- **Requisito:** Se implementará control de acceso por rol y permiso, complementado con ámbito contextual.
- **Criterio de aceptación:** Una ruta/API valida usuario activo, asignación vigente, permiso y ámbito antes de operar.

**RI-REQ-RBAC-002 — P0 / LB**
- **Requisito:** El rol y el ámbito se administrarán como conceptos distintos.
- **Criterio de aceptación:** El mismo rol con ámbito distinto obtiene conjuntos de datos diferentes según la asignación.

**RI-REQ-RBAC-003 — P0 / LB**
- **Requisito:** El selector de perfil solo permitirá cambiar entre asignaciones ya otorgadas.
- **Criterio de aceptación:** Enviar un rol no asignado o un ámbito no autorizado produce denegación y auditoría.

**RI-REQ-RBAC-004 — P0 / LB**
- **Requisito:** SUPER_ADMIN tendrá facultades administrativas globales sin necesidad de asumir otros perfiles.
- **Criterio de aceptación:** Puede ejecutar las funciones administrativas autorizadas de perfiles inferiores, pero no eludir las restricciones de integridad académica ni privacidad psicométrica.

**RI-REQ-RBAC-005 — P0 / LB**
- **Requisito:** DIR_ITNN tendrá atribuciones institucionales globales conforme a sus funciones.
- **Criterio de aceptación:** Puede consultar y administrar ámbitos institucionales autorizados; no modifica respuestas ni evidencias selladas.

**RI-REQ-RBAC-006 — P0 / LB**
- **Requisito:** SUB_ACAD será dueño operativo del evento académico.
- **Criterio de aceptación:** Puede coordinar calendario, comités, dictámenes, liberación de resultados y reprogramaciones que le correspondan.

**RI-REQ-RBAC-007 — P1 / LB**
- **Requisito:** DPTO_VINC tendrá acceso institucional a directorio y validación administrativa de planteles.
- **Criterio de aceptación:** No puede administrar resultados psicométricos individuales ni dictámenes fuera de su atribución.

**RI-REQ-RBAC-008 — P1 / LB**
- **Requisito:** DPTO_PLAN consultará indicadores de cobertura, participación y planeación.
- **Criterio de aceptación:** Las vistas por defecto son agregadas y con supresión de grupos pequeños cuando exista riesgo de identificación.

**RI-REQ-RBAC-009 — P1 / LB**
- **Requisito:** DPTO_ACAD consultará analítica de reactivos, ejes y modelos dentro de su ámbito.
- **Criterio de aceptación:** El acceso a expedientes individuales cognitivos/vocacionales requiere permiso, finalidad y registro específicos.

**RI-REQ-RBAC-010 — P0 / LB**
- **Requisito:** DIR_EMS administrará exclusivamente su plantel.
- **Criterio de aceptación:** Una consulta, modificación o exportación de otro plantel se deniega en backend aunque el cliente cambie IDs.

**RI-REQ-RBAC-011 — P1 / LB**
- **Requisito:** COORD_EMS administrará participantes y seguimiento del plantel según sus asignaciones.
- **Criterio de aceptación:** Solo accede a alumnos, grupos y convocatorias dentro del ámbito vigente.

**RI-REQ-RBAC-012 — P1 / LB**
- **Requisito:** DOC_EMS consultará alumnos y reactivos bajo su grupo, autoría y asignaciones.
- **Criterio de aceptación:** No obtiene acceso automático a todos los alumnos del plantel ni a reactivos de otros docentes que no estén compartidos/aprobados.

**RI-REQ-RBAC-013 — P0 / LB**
- **Requisito:** EVAL_EMS dictaminará únicamente respuestas asignadas y de ejes/áreas autorizados.
- **Criterio de aceptación:** La consulta de una respuesta no asignada se deniega y se registra.

**RI-REQ-RBAC-014 — P0 / LB**
- **Requisito:** ALUM solo consultará sus propios datos y resultados liberados.
- **Criterio de aceptación:** Cambiar student_id, user_id, folio privado o ruta no permite consultar otro expediente.

**RI-REQ-RBAC-015 — P0 / LB**
- **Requisito:** El alumno no podrá modificar su adscripción al plantel.
- **Criterio de aceptación:** Un intento de cambiar school_id o inscripción mediante UI/API se rechaza; se ofrece un procedimiento de transferencia.

**RI-REQ-RBAC-016 — P0 / LB**
- **Requisito:** Ningún usuario podrá elevarse privilegios a sí mismo.
- **Criterio de aceptación:** Altas y cambios de asignación requieren actor autorizado y quedan auditados.

**RI-REQ-RBAC-017 — P1 / DR**
- **Requisito:** Los roles podrán crearse, editarse, deshabilitarse y versionarse desde administración.
- **Criterio de aceptación:** Los permisos de un rol de sistema no pueden alterarse sin autorización reforzada y registro de cambio.

**RI-REQ-RBAC-018 — P1 / LB**
- **Requisito:** DIR_EMS podrá crear/administrar docentes, evaluadores y coordinadores dentro de su plantel.
- **Criterio de aceptación:** Se admite alta individual o masiva y asignación de uno o varios ejes, según permiso.

**RI-REQ-RBAC-019 — P0 / LB**
- **Requisito:** La administración global no dará acceso automático a expedientes individuales psicométricos.
- **Criterio de aceptación:** SUPER_ADMIN y DIR_ITNN no pueden consultar esos expedientes sin permiso específico y finalidad registrada.

**RI-REQ-RBAC-020 — P0 / LB**
- **Requisito:** Las respuestas originales y evidencias selladas serán inmutables incluso para SUPER_ADMIN.
- **Criterio de aceptación:** Las APIs de actualización y eliminación devuelven denegación y la integridad se mantiene.


### RN-RBAC – Matriz conceptual de acceso

**SUPER_ADMIN — Ámbito:** Global administrativo
- **Puede ver:** Usuarios, roles, planteles, convocatorias, configuraciones, auditoría técnica y reportes autorizados
- **No puede hacer:** Modificar respuestas/evidencias selladas; acceder indiscriminadamente a perfil psicométrico nominal

**DIR_ITNN — Ámbito:** Global institucional
- **Puede ver:** Planteles, resultados liberados, comités, publicaciones y documentos institucionales
- **No puede hacer:** Alterar respuestas originales; acceso nominal psicométrico sin permiso específico

**SUB_ACAD — Ámbito:** Convocatoria/evento
- **Puede ver:** Calendario, comités, evaluación final, desempates, liberación y contingencias
- **No puede hacer:** Administrar infraestructura/secretos técnicos o modificar respuestas originales

**DPTO_VINC — Ámbito:** Institucional/planteles
- **Puede ver:** Directorio, validación administrativa y enlaces
- **No puede hacer:** Cambiar dictámenes o ver datos psicométricos individuales sin autorización

**DPTO_PLAN — Ámbito:** Global agregado
- **Puede ver:** Cobertura, participación, indicadores regionales
- **No puede hacer:** Exportar microdatos nominales sin permiso

**DPTO_ACAD — Ámbito:** Académico/agregado
- **Puede ver:** Dificultad, error, discriminación, resultados por eje y analítica validada
- **No puede hacer:** Cambiar respuestas o usar perfil vocacional para ranking

**DIR_EMS — Ámbito:** Plantel propio
- **Puede ver:** Alumnos, docentes, coordinadores, ejes y resultados del plantel
- **No puede hacer:** Consultar o administrar otros planteles

**COORD_EMS — Ámbito:** Plantel/asignación
- **Puede ver:** Altas, participación, grupos y seguimiento
- **No puede hacer:** Cambiar resultados académicos o perfiles de otros planteles

**DOC_EMS — Ámbito:** Grupo/autoría/eje
- **Puede ver:** Alumnos asignados y reactivos de su autoría
- **No puede hacer:** Consultar alumnos ajenos a sus asignaciones o editar reactivos ya aplicados

**EVAL_EMS — Ámbito:** Respuesta asignada/eje/convocatoria
- **Puede ver:** Respuestas anonimizadas asignadas y evidencia necesaria
- **No puede hacer:** Seleccionar a quién evaluar o modificar la respuesta/evidencia

**ALUM — Ámbito:** Propio
- **Puede ver:** Perfil propio, participación, resultados liberados y documentos
- **No puede hacer:** Modificar plantel, respuestas selladas o datos de otros alumnos


La matriz detallada de permisos por acción (crear, consultar, actualizar, deshabilitar, publicar, exportar, firmar, rectificar) deberá residir en un artefacto versionado independiente.

## RI-03 – Institución, subsistemas, planteles, geografía y personal

**RI-REQ-INS-001 — P0 / LB**
- **Requisito:** La plataforma mantendrá catálogos separados para institución, departamento, subsistema y plantel.
- **Criterio de aceptación:** Un subsistema puede habilitar varios ejes y un eje puede estar disponible para varios subsistemas.

**RI-REQ-INS-002 — P0 / LB**
- **Requisito:** Cada plantel tendrá CCT único.
- **Criterio de aceptación:** La carga de un CCT duplicado se rechaza y muestra un error localizable.

**RI-REQ-INS-003 — P0 / LB**
- **Requisito:** La geografía usará el catálogo existente de código postal y asentamiento.
- **Criterio de aceptación:** `id_asentamiento` será la relación geográfica de referencia; el código postal se deriva del catálogo y no se mantienen dos fuentes independientes.

**RI-REQ-INS-004 — P1 / LB**
- **Requisito:** Los planteles conservarán domicilio y ubicación institucional.
- **Criterio de aceptación:** Se validará consistencia entre asentamiento, código postal, localidad, municipio y estado. Coordenadas serán complementarias.

**RI-REQ-INS-005 — P1 / LB**
- **Requisito:** El sistema permitirá validar/activar planteles para cada convocatoria.
- **Criterio de aceptación:** La participación del plantel mantiene responsable, estado, fecha y evidencia de aprobación.

**RI-REQ-INS-006 — P1 / LB**
- **Requisito:** El Director EMS podrá confirmar participación y administrar responsables locales.
- **Criterio de aceptación:** Las acciones se limitan al plantel que tiene asignado y quedan auditadas.

**RI-REQ-INS-007 — P1 / LB**
- **Requisito:** El sistema permitirá invitar/activar directores de plantel.
- **Criterio de aceptación:** El token de invitación es protegido, de un solo uso y expirable.

**RI-REQ-INS-008 — P1 / LB**
- **Requisito:** Un usuario podrá tener varias asignaciones de responsabilidad y ejes.
- **Criterio de aceptación:** No se requiere crear cuentas duplicadas para convertir a una persona en docente y evaluador.

**RI-REQ-INS-009 — P1 / LB**
- **Requisito:** DIR_EMS podrá registrar docentes, coordinadores y evaluadores de forma individual.
- **Criterio de aceptación:** La asignación requiere que el usuario esté asociado al plantel y tenga la vigencia correspondiente.

**RI-REQ-INS-010 — P1 / LB**
- **Requisito:** DIR_EMS podrá realizar altas masivas de personal y alumnos mediante archivos tabulares.
- **Criterio de aceptación:** El sistema valida encabezados, registros, duplicados, campos obligatorios y devuelve reporte de errores antes de confirmar.

**RI-REQ-INS-011 — P1 / DR**
- **Requisito:** Las importaciones serán idempotentes.
- **Criterio de aceptación:** Repetir el mismo archivo/lote no duplica registros; cada fila conserva resultado de importación.

**RI-REQ-INS-012 — P1 / LB**
- **Requisito:** Las asignaciones de docente/evaluador/coordinador podrán vincularse a uno o varios ejes temáticos.
- **Criterio de aceptación:** Se valida la vigencia, plantel, convocatoria y ámbito; eje asignado no implica automáticamente permiso de evaluación.

**RI-REQ-INS-013 — P1 / DR**
- **Requisito:** Los cambios de cargo o plantel cerrarán nombramientos previos y crearán nuevos.
- **Criterio de aceptación:** La autoría y dictámenes históricos siguen asociados a la asignación vigente al momento del acto.


## RI-04 – Expediente longitudinal del alumno

**RI-REQ-ALU-001 — P0 / LB**
- **Requisito:** El alumno tendrá una identidad y expediente longitudinal persistente.
- **Criterio de aceptación:** El cambio de ciclo, plantel o subsistema no crea un expediente nuevo si ya existe la persona.

**RI-REQ-ALU-002 — P0 / LB**
- **Requisito:** La inscripción escolar será un episodio con plantel, periodo, grado/semestre, estado y vigencia.
- **Criterio de aceptación:** No se sobrescribe la inscripción anterior para representar una transferencia.

**RI-REQ-ALU-003 — P0 / LB**
- **Requisito:** El sistema registrará historial de altas, cambios, bajas, egresos y reingresos.
- **Criterio de aceptación:** Cada evento identifica quién lo realizó, cuándo, motivo y relación anterior/nueva.

**RI-REQ-ALU-004 — P0 / LB**
- **Requisito:** El cambio de plantel se realizará mediante transferencia controlada.
- **Criterio de aceptación:** Una transacción cierra el episodio de origen y crea el de destino; si falla, no queda historial parcial.

**RI-REQ-ALU-005 — P0 / LB**
- **Requisito:** El alumno no modificará directamente su pertenencia al plantel.
- **Criterio de aceptación:** El cambio requiere procedimiento autorizado y evidencia/validación institucional cuando aplique.

**RI-REQ-ALU-006 — P1 / LB**
- **Requisito:** Se conservará historial por convocatoria, plantel, subsistema y año.
- **Criterio de aceptación:** Un reporte histórico puede reconstruir la adscripción congelada al inscribirse a cada edición.

**RI-REQ-ALU-007 — P1 / LB**
- **Requisito:** El alumno podrá ser elegible para convocatorias futuras mientras su inscripción siga activa y no exista baja/egreso.
- **Criterio de aceptación:** El motor calcula elegibilidad con las reglas de cada edición y el estado escolar vigente.

**RI-REQ-ALU-008 — P0 / BLQ**
- **Requisito:** La participación automática recurrente se separará de la elegibilidad automática.
- **Criterio de aceptación:** El sistema conserva elegibilidad y exige confirmación por edición, salvo que el comité apruebe expresamente inscripción automática.

**RI-REQ-ALU-009 — P1 / LB**
- **Requisito:** El coordinador podrá declarar egreso o baja conforme al procedimiento.
- **Criterio de aceptación:** Se cierra la inscripción activa; no se borran cuenta, participaciones, evaluaciones ni documentos previos.

**RI-REQ-ALU-010 — P1 / DR**
- **Requisito:** El sistema conservará grupo y adscripción como snapshots históricos por convocatoria.
- **Criterio de aceptación:** Un cambio posterior no altera los permisos, resultados ni rankings de una edición ya concluida.


## RI-05 – Convocatorias, categorías, elegibilidad y fases

**RI-REQ-CONV-001 — P0 / LB**
- **Requisito:** Cada convocatoria será un registro estructurado y versionado, no solo un PDF estático.
- **Criterio de aceptación:** El portal puede reconstruir la convocatoria desde metadatos, secciones, bloques y elementos relacionados.

**RI-REQ-CONV-002 — P1 / LB**
- **Requisito:** La convocatoria contendrá metadatos, secciones, bloques de contenido, fases, fechas, premios, contactos y archivos relacionados.
- **Criterio de aceptación:** Cada elemento puede consultarse y ordenarse mediante su relación.

**RI-REQ-CONV-003 — P0 / LB**
- **Requisito:** Las convocatorias publicadas serán inmutables.
- **Criterio de aceptación:** Cualquier corrección genera nueva versión y registro de quién, cuándo y por qué cambió.

**RI-REQ-CONV-004 — P0 / LB**
- **Requisito:** El sistema calculará elegibilidad de alumnos según reglas versionadas.
- **Criterio de aceptación:** Se conserva la versión de regla y el snapshot de datos que motivó el resultado.

**RI-REQ-CONV-005 — P0 / LB**
- **Requisito:** La elegibilidad será distinta de la inscripción/participación confirmada.
- **Criterio de aceptación:** La participación no se crea dos veces para la misma combinación permitida de alumno, edición y categoría.

**RI-REQ-CONV-006 — P1 / LB**
- **Requisito:** Las categorías, semestres, subsistemas y condiciones podrán configurarse por edición.
- **Criterio de aceptación:** No se fijan reglas de edad o elegibilidad universales que contradigan una convocatoria específica.

**RI-REQ-CONV-007 — P1 / LB**
- **Requisito:** La convocatoria podrá definir requisitos como CURP verificada, semestre activo, correo y teléfono.
- **Criterio de aceptación:** Para RTIG-2027 se aplican solamente si están ratificados en la versión aprobada de esa convocatoria.

**RI-REQ-CONV-008 — P1 / LB**
- **Requisito:** La convocatoria tendrá fases ordenadas con fechas, sedes, modalidad y reglas de transición.
- **Criterio de aceptación:** No se puede avanzar a una fase si no se cumplen sus condiciones y autorizaciones.

**RI-REQ-CONV-009 — P1 / LB**
- **Requisito:** El administrador autorizado podrá modificar fases y publicaciones antes de publicar la edición.
- **Criterio de aceptación:** El cambio queda versionado; después de publicación no altera silenciosamente las condiciones ya vigentes.

**RI-REQ-CONV-010 — P0 / LB**
- **Requisito:** La convocatoria pública reproducirá íntegramente la versión publicada en el portal oficial.
- **Criterio de aceptación:** Secciones, tablas, listas, enlaces y archivos visibles coinciden con el contenido aprobado y su hash.

**RI-REQ-CONV-011 — P1 / LB**
- **Requisito:** La convocatoria tendrá hash de integridad del contenido y folio/versión identificable.
- **Criterio de aceptación:** El verificador detecta una alteración o versión distinta.

**RI-REQ-CONV-012 — P1 / DR**
- **Requisito:** La publicación se someterá a flujo de borrador, revisión, aprobación, programación y publicación.
- **Criterio de aceptación:** Solo un actor con permiso de aprobación puede hacer la transición a publicada.

**RI-REQ-CONV-013 — P1 / LB**
- **Requisito:** La convocatoria conservará actas, comités, criterios de desempate y premios por edición.
- **Criterio de aceptación:** Una edición posterior no reemplaza los datos de una edición anterior.


## RI-06 – Catálogo académico, ejes, áreas y asignaciones

**RI-REQ-EJE-001 — P0 / LB**
- **Requisito:** El sistema diferenciará subsistemas de ejes temáticos y áreas de conocimiento.
- **Criterio de aceptación:** Una relación N:M permitirá habilitar ejes en distintos subsistemas sin duplicar catálogos.

**RI-REQ-EJE-002 — P1 / LB**
- **Requisito:** Cada convocatoria definirá ejes y áreas habilitados.
- **Criterio de aceptación:** El alumno solo participa en ejes/áreas vigentes que su plantel tenga habilitados.

**RI-REQ-EJE-003 — P0 / LB**
- **Requisito:** El alumno participará en todos los ejes/áreas habilitados por su plantel para esa convocatoria.
- **Criterio de aceptación:** El alumno no puede elegir, eliminar o modificar unilateralmente la lista asignada.

**RI-REQ-EJE-004 — P1 / LB**
- **Requisito:** Docentes, coordinadores y evaluadores podrán tener uno o varios ejes/áreas asignados.
- **Criterio de aceptación:** Una operación fuera de la asignación vigente se deniega.

**RI-REQ-EJE-005 — P1 / DR**
- **Requisito:** Los ejes se congelarán al validar la participación.
- **Criterio de aceptación:** Una modificación extraordinaria requiere autorización, motivo y bitácora.

**RI-REQ-EJE-006 — P1 / LB**
- **Requisito:** Los reportes podrán segmentarse por eje, área, plantel y subsistema.
- **Criterio de aceptación:** El reporte indica convocatoria, versión, fecha de corte y denominador.

**RI-REQ-EJE-007 — P2 / PT**
- **Requisito:** El catálogo podrá mantener equivalencias curriculares entre subsistemas.
- **Criterio de aceptación:** Una equivalencia solo se utiliza después de revisión académica y versionado.

**RI-REQ-EJE-008 — P1 / DR**
- **Requisito:** El sistema guardará snapshots de las habilitaciones aplicables a cada participante.
- **Criterio de aceptación:** Los cambios posteriores del catálogo no alteran la edición histórica.


## RI-07 – Banco de reactivos y procedencia interplanteles

**RI-REQ-REA-001 — P0 / LB**
- **Requisito:** Cada reactivo conservará autor, plantel de origen, eje, área, convocatoria, versión, estado y rúbrica.
- **Criterio de aceptación:** Una consulta de auditoría reconstruye la procedencia y versión aplicada.

**RI-REQ-REA-002 — P1 / DR**
- **Requisito:** El reactivo tendrá ciclo de borrador, revisión, aprobación, aplicación, análisis y retiro.
- **Criterio de aceptación:** Solo versiones aprobadas y vigentes pueden entrar en un blueprint.

**RI-REQ-REA-003 — P0 / LB**
- **Requisito:** Un reactivo originado en el plantel A no se aplicará a estudiantes de ese mismo plantel A.
- **Criterio de aceptación:** Una prueba con origen=destino demuestra que el generador excluye el reactivo.

**RI-REQ-REA-004 — P0 / LB**
- **Requisito:** Un reactivo se asignará a otro plantel del mismo subsistema, sujeto a eje/área y elegibilidad.
- **Criterio de aceptación:** El motor rechaza destino del mismo plantel y destino de otro subsistema.

**RI-REQ-REA-005 — P0 / LB**
- **Requisito:** La regla de exclusión no se relajará automáticamente por falta de reactivos.
- **Criterio de aceptación:** Si el pool elegible es insuficiente, el examen no se genera y se produce incidencia.

**RI-REQ-REA-006 — P1 / LB**
- **Requisito:** El examen se generará en servidor a partir de blueprint aprobado.
- **Criterio de aceptación:** El alumno no elige reactivo, plantel de origen, dificultad ni orden del banco.

**RI-REQ-REA-007 — P1 / LB**
- **Requisito:** El sistema aleatorizará y balanceará la exposición por eje/área, dificultad, origen y frecuencia.
- **Criterio de aceptación:** Se evita repetir reactivos dentro del intento y se conserva la exposición histórica.

**RI-REQ-REA-008 — P1 / DR**
- **Requisito:** Se excluirá al autor de la evaluación de sus propios reactivos y se controlarán conflictos de interés.
- **Criterio de aceptación:** El sistema registra el conflicto y bloquea asignación no autorizada.

**RI-REQ-REA-009 — P1 / DR**
- **Requisito:** Las opciones se aleatorizarán y las respuestas se almacenarán por identificador estable, no por letra/posición.
- **Criterio de aceptación:** La misma respuesta se interpreta correctamente tras reordenar la interfaz.

**RI-REQ-REA-010 — P1 / LB**
- **Requisito:** Los reactivos críticos mostrarán métricas de margen de error, acierto y exposición.
- **Criterio de aceptación:** El panel presenta denominador, muestra, versión y fecha; evita conclusiones sin muestra mínima aprobada.

**RI-REQ-REA-011 — P1 / DR**
- **Requisito:** Los reactivos aplicados no se editarán en sitio; una revisión crea nueva versión.
- **Criterio de aceptación:** El intento conserva la versión exacta aplicada.

**RI-REQ-REA-012 — P1 / DR**
- **Requisito:** La detección de reactivos ambiguos generará revisión académica.
- **Criterio de aceptación:** El comité puede suspender/anular la versión y recalcular por procedimiento trazable.


## RI-08 – Exámenes, intentos, respuestas y evidencias

**RI-REQ-EXA-001 — P0 / LB**
- **Requisito:** Cada intento pertenecerá a un participante, convocatoria, fase y versión de examen.
- **Criterio de aceptación:** Las claves referenciales impiden intento huérfano o asociado a otra edición.

**RI-REQ-EXA-002 — P0 / DR**
- **Requisito:** El servidor será la autoridad de tiempo para inicio, cierre y entrega.
- **Criterio de aceptación:** El tiempo del navegador no puede extender el límite del examen.

**RI-REQ-EXA-003 — P0 / LB**
- **Requisito:** El examen conservará la versión exacta de reactivos y opciones presentadas.
- **Criterio de aceptación:** Se puede reconstruir qué vio cada estudiante y en qué orden.

**RI-REQ-EXA-004 — P0 / LB**
- **Requisito:** La respuesta original se sellará al entregarse y no podrá editarse ni borrarse desde la aplicación.
- **Criterio de aceptación:** Cualquier intento de UPDATE/DELETE de contenido sellado es denegado; una rectificación se registra aparte.

**RI-REQ-EXA-005 — P0 / LB**
- **Requisito:** Cada respuesta tendrá evidencia adjunta conforme a la regla de evidencia aprobada para la convocatoria/reactivo.
- **Criterio de aceptación:** La respuesta no se sella como completa sin evidencia válida cuando la regla la exige. La obligatoriedad universal frente a excepciones por reactivo queda como decisión P0.

**RI-REQ-EXA-006 — P0 / LB**
- **Requisito:** La ausencia de evidencia obligatoria invalida la respuesta.
- **Criterio de aceptación:** El sistema registra motivo AUSENTE, separado de otros motivos.

**RI-REQ-EXA-007 — P0 / LB**
- **Requisito:** La evidencia será validada por presencia, formato, legibilidad, integridad y consistencia.
- **Criterio de aceptación:** Se distinguen AUSENTE, ILEGIBLE, INCOMPLETA, INCONSISTENTE y DESARROLLO_INCORRECTO.

**RI-REQ-EXA-008 — P0 / LB**
- **Requisito:** La evidencia recibida conservará hash criptográfico, metadatos y relación con la respuesta.
- **Criterio de aceptación:** Modificar un archivo produce una huella diferente y la verificación lo detecta.

**RI-REQ-EXA-009 — P1 / DR**
- **Requisito:** Los archivos se almacenarán fuera de rutas públicas, con autorización por recurso.
- **Criterio de aceptación:** Una URL directa sin autorización no permite descargar evidencia.

**RI-REQ-EXA-010 — P1 / DR**
- **Requisito:** Se verificará MIME real, tamaño, extensión, nombre y contenido del archivo.
- **Criterio de aceptación:** Archivos no permitidos, corruptos o sospechosos son rechazados o puestos en cuarentena.

**RI-REQ-EXA-011 — P1 / DR**
- **Requisito:** Los reintentos de entrega serán idempotentes.
- **Criterio de aceptación:** Reenviar la misma entrega no crea una segunda respuesta final.

**RI-REQ-EXA-012 — P1 / DR**
- **Requisito:** El sistema registrará eventos de sesión y recuperación ante desconexiones.
- **Criterio de aceptación:** Una desconexión no duplica ni pierde silenciosamente una respuesta confirmada por el servidor.

**RI-REQ-EXA-013 — P0 / BLQ**
- **Requisito:** La regla universal de evidencia por respuesta debe ratificarse contra la regla configurable por reactivo/convocatoria.
- **Criterio de aceptación:** El motor solo aplica una política aprobada y visible en el blueprint.

**RI-REQ-EXA-014 — P1 / DR**
- **Requisito:** El alumno recibirá confirmación de entrega y folio del intento.
- **Criterio de aceptación:** Puede consultar estado y sello de recepción sin modificar la respuesta entregada.


## RI-09 – Evaluación, arbitraje, apelación y resultados

**RI-REQ-EVA-001 — P0 / LB**
- **Requisito:** El evaluador debe tener usuario activo, asignación vigente y eje/área/convocatoria autorizados.
- **Criterio de aceptación:** Sin una asignación coincidente no puede abrir el expediente de evaluación.

**RI-REQ-EVA-002 — P0 / LB**
- **Requisito:** El evaluador solo podrá evaluar alumnos del mismo subsistema y de un plantel diferente al suyo, conforme a la regla del documento maestro.
- **Criterio de aceptación:** Mismo plantel o subsistema distinto producen denegación.

**RI-REQ-EVA-003 — P0 / LB**
- **Requisito:** La asignación se generará en servidor y no podrá ser elegida por el evaluador.
- **Criterio de aceptación:** Manipular alumno_id o respuesta_id no cambia la asignación.

**RI-REQ-EVA-004 — P0 / LB**
- **Requisito:** La evaluación será ciega cuando el procedimiento académico así lo establezca.
- **Criterio de aceptación:** La interfaz oculta campos identificatorios no necesarios para el dictamen.

**RI-REQ-EVA-005 — P0 / LB**
- **Requisito:** El evaluador no modificará respuesta, desarrollo, opción o evidencia originales.
- **Criterio de aceptación:** Los controles de backend/base de datos impiden la escritura sobre estos datos.

**RI-REQ-EVA-006 — P1 / LB**
- **Requisito:** Los dictámenes distinguirán CORRECT, INCORRECT e INVALID.
- **Criterio de aceptación:** INCORRECT e INVALID requieren motivo y justificación obligatorios.

**RI-REQ-EVA-007 — P1 / LB**
- **Requisito:** El dictamen conservará versión de rúbrica, puntuación, evaluador, fecha y comentario.
- **Criterio de aceptación:** Un dictamen se puede reconstruir históricamente.

**RI-REQ-EVA-008 — P1 / LB**
- **Requisito:** El documento contempla doble evaluación y escalamiento a tercer árbitro cuando exista discrepancia definida.
- **Criterio de aceptación:** La regla de diferencia (por ejemplo, ≥2 puntos) será configurable por convocatoria y aprobada antes de evaluar.

**RI-REQ-EVA-009 — P1 / DR**
- **Requisito:** Una segunda revisión crea un nuevo registro de decisión, no sobrescribe el primero.
- **Criterio de aceptación:** La comparación de dictámenes y resolución final queda disponible para auditoría.

**RI-REQ-EVA-010 — P1 / DR**
- **Requisito:** El alumno podrá presentar apelación dentro del plazo de la convocatoria.
- **Criterio de aceptación:** La apelación crea expediente separado y se asigna a revisor no involucrado cuando corresponda.

**RI-REQ-EVA-011 — P0 / LB**
- **Requisito:** Los resultados seguirán estados preliminar, evaluado, en revisión, apelado, aprobado y publicado.
- **Criterio de aceptación:** No se publica una puntuación que no haya cumplido los estados previos.

**RI-REQ-EVA-012 — P0 / LB**
- **Requisito:** Solo autoridad competente liberará resultados oficiales.
- **Criterio de aceptación:** La operación de publicar requiere permiso y queda registrada con actor, fecha y versión.


## RI-10 – Resultados, rankings, criterios de desempate y transparencia

**RI-REQ-RES-001 — P0 / LB**
- **Requisito:** Los resultados se consolidarán por participante y convocatoria, con desglose por eje/área.
- **Criterio de aceptación:** El puntaje general y los componentes se derivan de una fórmula versionada.

**RI-REQ-RES-002 — P1 / LB**
- **Requisito:** Los rankings serán snapshots por edición, categoría, plantel, subsistema o ámbito aprobado.
- **Criterio de aceptación:** Una nueva edición no cambia el ranking histórico ya publicado.

**RI-REQ-RES-003 — P0 / LB**
- **Requisito:** No se compararán puntuaciones brutas de exámenes distintos como equivalentes.
- **Criterio de aceptación:** Los reportes longitudinales muestran normalización/metodología o no comparan.

**RI-REQ-RES-004 — P0 / LB**
- **Requisito:** Los resultados públicos se publicarán solo después de la liberación oficial.
- **Criterio de aceptación:** Antes de liberar, la ruta pública no expone puntuaciones.

**RI-REQ-RES-005 — P1 / LB**
- **Requisito:** La publicación pública podrá limitarse al Top 10 por categoría, según reglas de la convocatoria.
- **Criterio de aceptación:** La consulta pública no devuelve desglose de todos los alumnos.

**RI-REQ-RES-006 — P0 / LB**
- **Requisito:** El alumno podrá consultar su desglose detallado autenticado.
- **Criterio de aceptación:** Un alumno no ve el desglose de otros participantes.

**RI-REQ-RES-007 — P1 / LB**
- **Requisito:** Los criterios de desempate estarán versionados y publicados antes de la evaluación.
- **Criterio de aceptación:** El resultado conserva el orden de criterios que se aplicó.

**RI-REQ-RES-008 — P0 / BLQ**
- **Requisito:** El posible uso del índice de resiliencia como criterio de desempate se resolverá por separado.
- **Criterio de aceptación:** No se usa hasta que el comité ratifique su validez, base jurídica y coherencia con la separación entre orientación y mérito académico.

**RI-REQ-RES-009 — P0 / LB**
- **Requisito:** Los resultados académicos no usarán puntajes de IQ/vocación como criterio de ganador.
- **Criterio de aceptación:** Las pruebas de ranking demuestran que esos campos no intervienen en el cálculo.

**RI-REQ-RES-010 — P1 / DR**
- **Requisito:** Toda rectificación tendrá motivo, autoridad, evidencia y relación con el resultado anterior.
- **Criterio de aceptación:** No se modifica silenciosamente el snapshot histórico; se genera nueva versión/rectificación.


## RI-11 – Misión Instinto, niveles y narrativa de Tekí

**RI-REQ-GAM-001 — P0 / LB**
- **Requisito:** La experiencia de Tekí se estructurará en cinco niveles N1–N5.
- **Criterio de aceptación:** El flujo conserva orden y trazabilidad de los cinco niveles.

**RI-REQ-GAM-002 — P1 / LB**
- **Requisito:** N1 se denomina “El Patrón Oculto”.
- **Criterio de aceptación:** El contenido, progresión y registro identifican N1 con ese código y versión.

**RI-REQ-GAM-003 — P1 / LB**
- **Requisito:** N2 se denomina “El Taller”.
- **Criterio de aceptación:** El nivel registra su versión de escenario, nodo, elección y microjuegos.

**RI-REQ-GAM-004 — P1 / LB**
- **Requisito:** N3 se denomina “El Equipo”.
- **Criterio de aceptación:** El nivel registra dilemas de colaboración, mediación y contexto social según el guion aprobado.

**RI-REQ-GAM-005 — P1 / LB**
- **Requisito:** N4 se denomina “La Creación” o “El Laboratorio Vivo”.
- **Criterio de aceptación:** El nivel registra combinación de módulos, orden y solución creada.

**RI-REQ-GAM-006 — P1 / LB**
- **Requisito:** N5 se denomina “El Imprevisto”.
- **Criterio de aceptación:** La crisis se relaciona con la creación de N4 y conserva trazabilidad.

**RI-REQ-GAM-007 — P0 / LB**
- **Requisito:** Cada nivel conservará sesión, nodos, opciones, decisiones, latencias y resultados.
- **Criterio de aceptación:** Se puede reconstruir la ruta N1→N2→N3→N4→N5.

**RI-REQ-GAM-008 — P1 / LB**
- **Requisito:** Los nodos permitirán varias rutas válidas y consecuencias narrativas.
- **Criterio de aceptación:** La finalización no depende de acertar una respuesta académica única cuando el diseño establece decisión abierta.

**RI-REQ-GAM-009 — P1 / LB**
- **Requisito:** Tekí proporcionará diálogos de transición al finalizar N1–N4.
- **Criterio de aceptación:** Los mensajes están vinculados a nivel, ronda, idioma/variante y versión narrativa.

**RI-REQ-GAM-010 — P1 / LB**
- **Requisito:** Tekí proporcionará mensajes de cierre y provocación al finalizar cada ronda.
- **Criterio de aceptación:** Los mensajes corresponden al nivel de dificultad/etapa de la iguana.

**RI-REQ-GAM-011 — P1 / LB**
- **Requisito:** El tono de Tekí evolucionará desde “La Cría” hasta “Iguana Alfa”.
- **Criterio de aceptación:** Los guiones cambian por ronda y nunca humillan, amenazan ni penalizan al participante.

**RI-REQ-GAM-012 — P1 / LB**
- **Requisito:** El sistema guardará progreso y permitirá reanudar una sesión interrumpida conforme a la política aprobada.
- **Criterio de aceptación:** Una reanudación no duplica decisiones ni altera la ronda.

**RI-REQ-GAM-013 — P0 / LB**
- **Requisito:** El cierre de una ronda requerirá concluir N1, N2, N3, N4 y N5.
- **Criterio de aceptación:** Completar solo N1–N4 no incrementa contador de rondas ni dificultad.

**RI-REQ-GAM-014 — P0 / LB**
- **Requisito:** La dificultad aumentará solo cuando el alumno complete N1–N5 y comience otra ronda.
- **Criterio de aceptación:** Repetir o reanudar un nivel incompleto no aumenta la dificultad.

**RI-REQ-GAM-015 — P1 / LB**
- **Requisito:** Una ronda completa otorgará la insignia correspondiente.
- **Criterio de aceptación:** La insignia se emite una sola vez por ronda completa y queda en historial.

**RI-REQ-GAM-016 — P1 / LB**
- **Requisito:** El sistema evitará repetir escenarios ya presentados al mismo alumno en rondas anteriores.
- **Criterio de aceptación:** El motor conserva identificador/semilla/versión y no selecciona el mismo escenario dentro de la política de no repetición.

**RI-REQ-GAM-017 — P1 / LB**
- **Requisito:** Las rondas posteriores incrementarán complejidad de escenarios y microjuegos.
- **Criterio de aceptación:** La dificultad se selecciona desde un catálogo/configuración versionada; no se infiere solo por clics.

**RI-REQ-GAM-018 — P0 / LB**
- **Requisito:** El sistema no aplicará Game Over punitivo por una decisión o microjuego fallido.
- **Criterio de aceptación:** Los caminos previstos alcanzan un cierre narrativo; el error queda registrado sin expulsión.

**RI-REQ-GAM-019 — P1 / LB**
- **Requisito:** El patrón de parálisis/evitación en N5 se registra como comportamiento, no como expulsión o fracaso moral.
- **Criterio de aceptación:** La opción de parálisis permite continuar y se codifica separadamente.

**RI-REQ-GAM-020 — P1 / DR**
- **Requisito:** La experiencia de abandono ofrecerá guardar y salir o continuar, sin presión manipuladora.
- **Criterio de aceptación:** El alumno puede salir sin perder progreso confirmado ni sufrir perjuicio académico.


### RN-GAM – Reglas narrativas y de progresión

- R-GAM-01: una ronda es exactamente un ciclo N1→N2→N3→N4→N5.
- R-GAM-02: la dificultad no aumenta por repetir un nivel aislado ni por reanudar una sesión.
- R-GAM-03: las etapas narrativas propuestas son R1 La Cría, R2 El Escamoso, R3 Cresta de Fuego, R4 Dragón de Nayarit y R5 Iguana Alfa. La nomenclatura final y el mapeo de insignias deben ratificarse.
- R-GAM-04: N5 consulta la solución creada en N4 y genera una crisis contextual relacionada.
- R-GAM-05: el bloqueo de las dos macroáreas más fuertes en N5 está en la línea base de diseño, pero su mecanismo debe revisarse psicométricamente para no penalizar a un alumno por no usar un área o herramienta concreta.

## RI-12 – N4 “La Creación” y neutralidad institucional

**RI-REQ-N4-001 — P1 / LB**
- **Requisito:** N4 construirá un reto híbrido a partir de las dos macroáreas más fuertes detectadas previamente, conforme a la versión aprobada del perfil.
- **Criterio de aceptación:** El reto guarda dimensiones usadas y versión del perfil que lo generó.

**RI-REQ-N4-002 — P0 / LB**
- **Requisito:** Los recursos reales del ITNN serán opciones disponibles, no la única respuesta válida.
- **Criterio de aceptación:** El alumno puede ignorarlos y producir una solución genérica o combinada.

**RI-REQ-N4-003 — P0 / LB**
- **Requisito:** La elección de recursos del ITNN no recibe bonificación automática.
- **Criterio de aceptación:** La puntuación no contiene un multiplicador por elegir instalaciones ITNN.

**RI-REQ-N4-004 — P1 / LB**
- **Requisito:** Los módulos ITNN y genéricos tendrán presentación visual y complejidad descriptiva equivalentes.
- **Criterio de aceptación:** Revisión UX/psicométrica verifica igualdad de tamaño, atractivo visual, extensión y carga informativa.

**RI-REQ-N4-005 — P1 / LB**
- **Requisito:** El tablero permitirá seleccionar y combinar módulos/herramientas.
- **Criterio de aceptación:** Se guarda conjunto elegido y orden de combinación.

**RI-REQ-N4-006 — P1 / LB**
- **Requisito:** El nivel medirá coherencia, originalidad y visión sistémica según rúbrica validada.
- **Criterio de aceptación:** Las puntuaciones tienen rúbrica, evidencia de validez y no dependen de usar un recurso ITNN específico.

**RI-REQ-N4-007 — P1 / LB**
- **Requisito:** Los recursos del ITNN podrán incluir invernadero, sistema geotérmico, IoT, acuaponía, multifrutal, gallinas, barrera tres bolillo, drones, laboratorio, taller, centros de cómputo, biblioteca y sala magna.
- **Criterio de aceptación:** Cada recurso tiene descripción neutral y versión; elementos no disponibles se marcan como futuros/no activos.

**RI-REQ-N4-008 — P2 / PT**
- **Requisito:** El catálogo podrá contener entre 12 y 28 módulos y de 10 a 12 retos híbridos iniciales.
- **Criterio de aceptación:** Cantidades parametrizadas y no codificadas rígidamente; validar disponibilidad de contenido.


## RI-13 – N5 “El Imprevisto”, fracaso controlado y resiliencia

**RI-REQ-N5-001 — P1 / LB**
- **Requisito:** N5 generará una crisis basada en decisiones/creación de N4.
- **Criterio de aceptación:** La crisis y su relación con la solución de N4 se guardan con versión del generador.

**RI-REQ-N5-002 — P1 / LB**
- **Requisito:** La crisis podrá incluir apagón tecnológico, crisis de salud, pérdida financiera, censura u otros tipos aprobados.
- **Criterio de aceptación:** El catálogo de crisis es versionado y no depende de un texto fijo por alumno.

**RI-REQ-N5-003 — P1 / LB**
- **Requisito:** El sistema podrá bloquear las dos macroáreas más fuertes del alumno como mecánica de salida de la zona de confort.
- **Criterio de aceptación:** Se registra qué áreas se bloquearon, por qué y con qué versión de perfil.

**RI-REQ-N5-004 — P0 / DR**
- **Requisito:** El bloqueo no se traducirá en penalización por no usar una herramienta o área particular.
- **Criterio de aceptación:** La métrica evalúa estrategia/adaptación, no el simple uso de una disciplina específica.

**RI-REQ-N5-005 — P1 / LB**
- **Requisito:** N5 integrará microjuegos e imprevistos/glitches conforme a dificultad y semilla.
- **Criterio de aceptación:** El registro identifica glitch, instante, intensidad y efecto presentado.

**RI-REQ-N5-006 — P1 / LB**
- **Requisito:** El sistema registrará la respuesta ante errores, pérdida de recursos, bloqueo y necesidad de pedir ayuda.
- **Criterio de aceptación:** Los eventos diferencian persistencia, replanteamiento, evitación, petición de ayuda y abandono.

**RI-REQ-N5-007 — P0 / LB**
- **Requisito:** El fracaso controlado no provocará Game Over ni borrado de progreso.
- **Criterio de aceptación:** Todos los caminos del árbol alcanzan el cierre y quedan registrados.

**RI-REQ-N5-008 — P1 / LB**
- **Requisito:** La finalización de N5 cierra la ronda y otorga la insignia aplicable.
- **Criterio de aceptación:** La transacción de cierre es idempotente y no duplica insignias.

**RI-REQ-N5-009 — P1 / DR**
- **Requisito:** El sistema distinguirá error de tarea, timeout, evitación, parálisis, abandono voluntario y fallo técnico.
- **Criterio de aceptación:** Cada evento tiene código de causa diferente y consecuencias técnicas definidas.


## RI-14 – Instrumento común y microjuegos de perfilado

**RI-REQ-COM-001 — P0 / BLQ**
- **Requisito:** Se definirá si el instrumento común de aproximadamente 12–13 minutos es independiente de N1–N5 o se integra como parte de la experiencia.
- **Criterio de aceptación:** El flujo, consentimiento, almacenamiento, tiempo y puntuación se documentan en una sola especificación aprobada antes de integrarse.

**RI-REQ-COM-002 — P1 / LB**
- **Requisito:** El instrumento común considerará cuatro minijuegos: El Patrón Oculto, Decisiones bajo Incertidumbre, El Explorador y Reglas que Cambian.
- **Criterio de aceptación:** Cada módulo registra inicio, intentos, acciones, tiempos, resultado y cierre.

**RI-REQ-COM-003 — P1 / LB**
- **Requisito:** La duración propuesta será onboarding aproximado de 90 s, módulos de 3+3+2+2 min y cierre aproximado de 30 s.
- **Criterio de aceptación:** Las pruebas de usabilidad registran duración real, fatiga y tasa de finalización; la duración puede reajustarse con evidencia.

**RI-REQ-COM-004 — P0 / LB**
- **Requisito:** El instrumento será neutral respecto al subsistema y no dependerá de conocimiento curricular específico.
- **Criterio de aceptación:** Revisión de contenidos y análisis de funcionamiento diferencial entre subsistemas.

**RI-REQ-COM-005 — P1 / LB**
- **Requisito:** M1 medirá reconocimiento de patrones y adaptación a cambio sutil de regla.
- **Criterio de aceptación:** Se conserva regla aplicada, ensayo de cambio, aciertos tempranos, recuperación y latencias.

**RI-REQ-COM-006 — P1 / LB**
- **Requisito:** M2 recogerá juicios de viabilidad en viñetas cotidianas.
- **Criterio de aceptación:** La puntuación se compara con consenso de expertos cuando corresponda; no se declara una respuesta universal sin validación.

**RI-REQ-COM-007 — P1 / LB**
- **Requisito:** M3 observará exploración frente a explotación con recursos/movimientos limitados.
- **Criterio de aceptación:** Se registran descubrimientos, acciones exploratorias y decisiones de explotación.

**RI-REQ-COM-008 — P1 / LB**
- **Requisito:** M4 observará adaptación a reglas que cambian.
- **Criterio de aceptación:** Se registra el punto del cambio, errores, estrategia y ensayos hasta recuperación.

**RI-REQ-COM-009 — P1 / LB**
- **Requisito:** La semilla variará parámetros por sesión para reducir repetición/aprendizaje de estímulos.
- **Criterio de aceptación:** Se guarda semilla/versión para reproducibilidad sin revelar patrones al participante.

**RI-REQ-COM-010 — P1 / LB**
- **Requisito:** El orden del módulo común se mantendrá fijo si así se aprueba para comparabilidad.
- **Criterio de aceptación:** Todas las sesiones del mismo protocolo siguen el mismo orden.

**RI-REQ-COM-011 — P1 / LB**
- **Requisito:** Se incluirán ensayos de calibración que no se puntúan.
- **Criterio de aceptación:** La telemetría etiqueta esos ensayos como calibración y no los incorpora a features.

**RI-REQ-COM-012 — P1 / LB**
- **Requisito:** Se marcarán sesiones con clic aleatorio, timeouts anómalos o telemetría incompleta.
- **Criterio de aceptación:** La sesión conserva indicador de calidad y se excluye de inferencias cuando incumple umbrales validados.


## RI-15 – Telemetría y calidad de datos

**RI-REQ-TEL-001 — P0 / LB**
- **Requisito:** Cada evento psicométrico tendrá identificador de sesión seudonimizado.
- **Criterio de aceptación:** El flujo de telemetría no contiene nombre, CURP ni correo en claro.

**RI-REQ-TEL-002 — P1 / LB**
- **Requisito:** Se registrarán session_start, module_start, trial_start, action, feedback_shown, timeout, trial_end, module_end y session_end.
- **Criterio de aceptación:** Las sesiones completas pueden reconstruirse con orden temporal.

**RI-REQ-TEL-003 — P1 / LB**
- **Requisito:** Cada evento registrará timestamp relativo, módulo, ensayo, escenario, tipo de acción, latencia y resultado cuando aplique.
- **Criterio de aceptación:** Los campos obligatorios son validados antes de aceptar el evento.

**RI-REQ-TEL-004 — P1 / LB**
- **Requisito:** La secuencia destinada al modelo temporal se limitará a un máximo definido por protocolo (documento propone 200 pasos).
- **Criterio de aceptación:** El proceso aplica truncamiento reproducible y registra cuántos eventos fueron conservados.

**RI-REQ-TEL-005 — P0 / LB**
- **Requisito:** No se capturarán IP, geolocalización ni identificadores de dispositivo para el perfil psicométrico salvo decisión justificada y autorización.
- **Criterio de aceptación:** La inspección de eventos confirma minimización; los datos de operación, si se requieren, están separados.

**RI-REQ-TEL-006 — P1 / LB**
- **Requisito:** Los eventos de timeout se registrarán explícitamente.
- **Criterio de aceptación:** No se interpretan como evento ausente ni se confunden con un clic.

**RI-REQ-TEL-007 — P1 / DR**
- **Requisito:** Los eventos recibidos serán idempotentes y tendrán identificador de origen/acción.
- **Criterio de aceptación:** Reenviar un paquete por desconexión no duplica la misma acción.

**RI-REQ-TEL-008 — P1 / DR**
- **Requisito:** Se mantendrá trazabilidad entre sesión, ronda, nivel, versión de escenario y semilla.
- **Criterio de aceptación:** Un resultado puede reproducirse usando la versión de instrumento y parámetros archivados.

**RI-REQ-TEL-009 — P0 / PT**
- **Requisito:** La estructura de almacenamiento de telemetría respetará la regla de no JSON en tablas de negocio.
- **Criterio de aceptación:** Los eventos se almacenan en columnas tipadas/tablas relacionales o en un almacén de eventos aprobado; no se introduce una columna JSON sin ADR.


## RI-16 – Modelo psicométrico, IA y orientación vocacional

**RI-REQ-PSI-001 — P0 / LB**
- **Requisito:** Se manejarán 15 macroáreas versionadas.
- **Criterio de aceptación:** Cada respuesta/módulo se mapea mediante catálogo y versión; no se codifica el nombre del área en lógica fija.

**RI-REQ-PSI-002 — P1 / LB**
- **Requisito:** Las 15 macroáreas cubrirán Medicina y Salud Humana; Biología y Ciencias de la Vida; Ciencias de la Tierra y Ambiente; Veterinaria y Zootecnia; Agro y Producción Rural; Derecho y Ciencias Sociales; Arte, Diseño y Humanidades; Ingeniería y Tecnología; Ciencias Exactas y Física; Economía y Negocios; Educación y Pedagogía; Industria y Producción; Psicología y Comportamiento; Salud Pública y Epidemiología; Comunicación y Medios.
- **Criterio de aceptación:** El catálogo puede versionarse y cada versión conserva trazabilidad.

**RI-REQ-PSI-003 — P1 / LB**
- **Requisito:** Se podrán mapear dimensiones RIASEC y Big Five cuando exista instrumento y evidencia adecuados.
- **Criterio de aceptación:** Cada dimensión indica instrumento, versión, población y advertencia de interpretación.

**RI-REQ-PSI-004 — P0 / LB**
- **Requisito:** El índice de inteligencia práctica/intuitiva no se denominará CI clínico.
- **Criterio de aceptación:** Interfaz, reporte, base de datos y comunicaciones evitan presentarlo como diagnóstico clínico.

**RI-REQ-PSI-005 — P0 / LB**
- **Requisito:** Las pruebas vocacionales/cognitivas serán instrumentos diferenciados del examen académico.
- **Criterio de aceptación:** El resultado académico no se mezcla en la escala psicométrica sin un diseño validado.

**RI-REQ-PSI-006 — P0 / LB**
- **Requisito:** Los perfiles individuales tendrán incertidumbre, límites y población de validación.
- **Criterio de aceptación:** El informe muestra nivel de confianza/calidad de datos y no emite sentencia determinista.

**RI-REQ-PSI-007 — P0 / LB**
- **Requisito:** Los resultados de orientación no determinarán ganadores ni admisión.
- **Criterio de aceptación:** Pruebas de ranking y acceso demuestran que las variables no influyen en los resultados académicos.

**RI-REQ-PSI-008 — P1 / LB**
- **Requisito:** El modelo conservará versión, variables, código, datos de entrenamiento, métricas y fecha de vigencia.
- **Criterio de aceptación:** Toda inferencia señala versión exacta del modelo.

**RI-REQ-PSI-009 — P0 / PT**
- **Requisito:** Se compararán modelos simples y secuenciales solo si el volumen/calidad de datos lo soporta.
- **Criterio de aceptación:** Ningún modelo se promueve sin comparación, validación externa y justificación.

**RI-REQ-PSI-010 — P0 / LB**
- **Requisito:** Las variables del subsistema no actuarán como atajo predictivo de la salida vocacional.
- **Criterio de aceptación:** Auditoría de variables y análisis de invariancia/diferencias entre subsistemas.

**RI-REQ-PSI-011 — P0 / LB**
- **Requisito:** Género y edad exacta no se usarán como predictores del modelo según el diseño actual.
- **Criterio de aceptación:** Se verifica el conjunto de características; cualquier uso para auditoría de equidad requiere aprobación y base válida.

**RI-REQ-PSI-012 — P1 / PT**
- **Requisito:** Se podrá explorar una arquitectura MLP y una rama secuencial LSTM/Transformer ligero.
- **Criterio de aceptación:** Las arquitecturas se consideran candidatas; solo se elige una con evidencia de validación y mantenimiento.

**RI-REQ-PSI-013 — P0 / PT**
- **Requisito:** La muestra piloto y las etiquetas de referencia serán definidas por psicometrista/estadístico.
- **Criterio de aceptación:** Tamaño muestral, representación por subsistema, criterios externos y potencia se documentan antes del entrenamiento.

**RI-REQ-PSI-014 — P1 / LB**
- **Requisito:** El juicio de viabilidad de viñetas podrá basarse en consenso de expertos.
- **Criterio de aceptación:** Se documenta panel, acuerdo, versión y tratamiento de ítems sin acuerdo suficiente.

**RI-REQ-PSI-015 — P0 / LB**
- **Requisito:** El estudiante podrá conocer finalidad, límites y uso de sus datos y solicitar revisión conforme al proceso institucional.
- **Criterio de aceptación:** El portal enlaza aviso, consentimiento aplicable y canal de derechos/consultas.


### Catálogo inicial de features (no equivale a fórmula de puntuación aprobada)

**Grupo: evento académico**

- `lat_med_z`: mediana de latencia normalizada dentro del contexto/subsistema.
- `lat_var_z`: variabilidad de latencia.
- `cambio_estrategia`: cambios de patrón tras error.
- `entropia_opcion`: distribución de opciones/exploración.
- `persistencia`: desempeño después de errores previos.
- `precision_ultimo_tercio`: desempeño en tramo final.
- `delta_mejora`: pendiente de mejora durante el evento.

**Grupo: módulo común**

- `lat_primera_decision`: latencia de primeras decisiones.
- `acierto_temprano`: desempeño previo a regla explícita/cambio.
- `adaptacion_cambio_regla`: ensayos para recuperar desempeño.
- `consistencia_intuitiva`: relación entre decisión rápida y resultado bajo protocolo.
- `juicio_viabilidad`: alineación con consenso experto en viñetas.
- `exploracion_modulo`: acciones exploratorias previas a decidir.

**Estado de todas las features:** propuesta a validar. No asignar pesos, multiplicadores, umbrales ni uso decisorio sin dictamen psicométrico y aprobación correspondiente.

El documento propone una rama estática MLP y una rama secuencial LSTM/Transformer. Se conserva como hipótesis de arquitectura, no como especificación científica aprobada.

## RI-17 – Orientación, recomendaciones e informes

**RI-REQ-ORI-001 — P1 / LB**
- **Requisito:** El alumno podrá consultar su perfil de fortalezas y recomendaciones autorizadas.
- **Criterio de aceptación:** El informe explica señales, fecha, instrumento y limitaciones.

**RI-REQ-ORI-002 — P0 / LB**
- **Requisito:** Las recomendaciones serán orientativas y no deterministas.
- **Criterio de aceptación:** El lenguaje ofrece alternativas, no etiquetas rígidas ni restricciones.

**RI-REQ-ORI-003 — P1 / LB**
- **Requisito:** El catálogo profesional será independiente del catálogo de carreras ofertadas por ITNN.
- **Criterio de aceptación:** El motor puede recomendar campos no ofertados en ITNN y muestra oferta ITNN como opción adicional.

**RI-REQ-ORI-004 — P0 / LB**
- **Requisito:** DIR_EMS y COORD_EMS tendrán por defecto información agregada del plantel.
- **Criterio de aceptación:** La vista nominal requiere permiso, finalidad y auditoría específicos.

**RI-REQ-ORI-005 — P0 / LB**
- **Requisito:** El acceso a perfil psicométrico individual se limitará al alumno y personal profesional específicamente autorizado.
- **Criterio de aceptación:** SUPER_ADMIN no obtiene acceso nominal automático por su rol global.

**RI-REQ-ORI-006 — P1 / LB**
- **Requisito:** Los informes podrán mostrar intereses, dimensiones, nivel de confianza, recomendaciones y fuentes.
- **Criterio de aceptación:** Cada recomendación conserva explicación, mapping y versión de motor.

**RI-REQ-ORI-007 — P1 / LB**
- **Requisito:** Se podrán producir reportes agregados por plantel, subsistema, municipio, generación y convocatoria.
- **Criterio de aceptación:** Se aplican umbrales de privacidad y no se publican celdas reidentificables.


## RI-18 – Analítica institucional y seguimiento regional

**RI-REQ-ANA-001 — P1 / LB**
- **Requisito:** Se implementará un observatorio de participación, talento, preferencias y trayectorias.
- **Criterio de aceptación:** Los indicadores tienen fecha de corte, metodología y fuente.

**RI-REQ-ANA-002 — P1 / LB**
- **Requisito:** Se informará cobertura por subsistema, plantel, municipio y estado.
- **Criterio de aceptación:** Los denominadores y tasas se muestran junto con el número absoluto.

**RI-REQ-ANA-003 — P1 / LB**
- **Requisito:** Se analizará permanencia, transferencia, baja, egreso y reingreso.
- **Criterio de aceptación:** Los episodios históricos pueden agregarse sin duplicar alumnos activos.

**RI-REQ-ANA-004 — P1 / LB**
- **Requisito:** Se analizarán métricas de exposición, acierto, error, invalidez, dificultad y discriminación de reactivos.
- **Criterio de aceptación:** Cada estadístico muestra tamaño de muestra y advertencia cuando no alcanza mínimo aprobado.

**RI-REQ-ANA-005 — P0 / LB**
- **Requisito:** Los indicadores de población participante no se generalizarán automáticamente a toda la población EMS.
- **Criterio de aceptación:** Reportes describen cobertura, tasa de participación y sesgo de selección conocido.

**RI-REQ-ANA-006 — P1 / LB**
- **Requisito:** Se conservarán snapshots analíticos por convocatoria/periodo.
- **Criterio de aceptación:** Los informes históricos son reproducibles incluso si cambia el modelo de cálculo.

**RI-REQ-ANA-007 — P1 / PT**
- **Requisito:** Se podrá estudiar predicción frente a trayectoria real en universidad/empleo con seguimiento autorizado.
- **Criterio de aceptación:** El análisis informa pérdida de seguimiento, sesgo de selección y límites de causalidad.


## RI-19 – Portal, noticias, comunicados y experiencia pública

**RI-REQ-WEB-001 — P1 / LB**
- **Requisito:** El portal público presentará convocatoria vigente, fases, noticias y comunicados.
- **Criterio de aceptación:** Un usuario anónimo ve únicamente contenido publicado.

**RI-REQ-WEB-002 — P1 / LB**
- **Requisito:** El carrusel principal usará fondo claro/translúcido y texto legible.
- **Criterio de aceptación:** El efecto de desenfoque nunca afecta al texto y se respeta contraste.

**RI-REQ-WEB-003 — P1 / LB**
- **Requisito:** La portada podrá mostrar las publicaciones más recientes por departamento.
- **Criterio de aceptación:** No se muestran tarjetas vacías; se aplica una regla estable de selección.

**RI-REQ-WEB-004 — P1 / LB**
- **Requisito:** Cada comunicado abrirá en página completa dentro de main-content.
- **Criterio de aceptación:** Tiene URL individual, autor/departamento, fecha, contenido y adjuntos.

**RI-REQ-WEB-005 — P1 / LB**
- **Requisito:** Los planteles validados aparecerán en sección pública con datos institucionales autorizados.
- **Criterio de aceptación:** Un plantel no validado no se muestra como participante oficial.

**RI-REQ-WEB-006 — P1 / LB**
- **Requisito:** El portal podrá incluir comentarios y “Me gusta”.
- **Criterio de aceptación:** Requiere autenticación según política, unicidad por usuario, moderación, rate limit y protección XSS.

**RI-REQ-WEB-007 — P1 / LB**
- **Requisito:** La página de acceso será independiente y podrá abrirse en nueva pestaña desde el portal.
- **Criterio de aceptación:** La sesión sigue perteneciendo al dominio oficial y no se duplican cuentas.

**RI-REQ-WEB-008 — P1 / DR**
- **Requisito:** Noticias/comunicados tendrán ciclo editorial y permisos por departamento.
- **Criterio de aceptación:** Borrador, revisión, programación, publicación, despublicación y archivo se auditan.


## RI-20 – Documentos oficiales, firmas, QR y folios

**RI-REQ-DOC-001 — P0 / LB**
- **Requisito:** El sistema emitirá constancias, diplomas, reconocimientos y oficios desde plantillas aprobadas.
- **Criterio de aceptación:** Cada emisión conserva tipo, versión de plantilla y datos utilizados.

**RI-REQ-DOC-002 — P1 / LB**
- **Requisito:** Las plantillas tendrán encabezado, fondo y pie institucional.
- **Criterio de aceptación:** El encabezado admite los logos TecNM, ITNN y evento conforme al diseño autorizado.

**RI-REQ-DOC-003 — P0 / LB**
- **Requisito:** Los fondos serán seleccionados de un catálogo institucional autorizado.
- **Criterio de aceptación:** No se permite asignar como fondo de un documento oficial una imagen arbitraria no aprobada.

**RI-REQ-DOC-004 — P0 / LB**
- **Requisito:** JSON estará permitido exclusivamente para configuración de plantillas documentales en la tabla autorizada.
- **Criterio de aceptación:** El esquema se valida, no ejecuta lógica ni contiene permisos, y solo roles autorizados pueden editarlo.

**RI-REQ-DOC-005 — P0 / LB**
- **Requisito:** El pie institucional incluirá identidad gráfica y datos de contacto aprobados.
- **Criterio de aceptación:** La versión del pie usada queda asociada al documento emitido.

**RI-REQ-DOC-006 — P0 / LB**
- **Requisito:** El Director del ITNN será firmante oficial obligatorio de los documentos institucionales del evento.
- **Criterio de aceptación:** La emisión se bloquea si su firma no está cargada y aprobada.

**RI-REQ-DOC-007 — P1 / LB**
- **Requisito:** Podrán agregarse firmas secundarias según tipo documental aprobado.
- **Criterio de aceptación:** La tabla de firmantes por documento se valida antes de emitir.

**RI-REQ-DOC-008 — P0 / LB**
- **Requisito:** Cada documento tendrá folio único y QR de verificación en el dominio oficial.
- **Criterio de aceptación:** El QR resuelve a una ruta de validación del folio y no expone más datos personales de los necesarios.

**RI-REQ-DOC-009 — P0 / LB**
- **Requisito:** El QR tendrá el logo TecNM al centro conforme al diseño aprobado.
- **Criterio de aceptación:** La verificación rechaza un QR/documento cuyo contenido/folio/hash no coincida.

**RI-REQ-DOC-010 — P0 / DR**
- **Requisito:** El documento final tendrá hash de integridad y registro de emisión inmutable.
- **Criterio de aceptación:** Cualquier modificación del archivo/contenido cambia la huella o invalida la verificación.

**RI-REQ-DOC-011 — P0 / BLQ**
- **Requisito:** El uso de HMAC, firma electrónica institucional y firma autógrafa estampada se distinguirá jurídicamente.
- **Criterio de aceptación:** El área legal define el alcance de validez; la interfaz no denomina “firma electrónica avanzada” a un simple PNG/HMAC.

**RI-REQ-DOC-012 — P1 / DR**
- **Requisito:** Los documentos podrán rectificarse o revocarse mediante estado nuevo y razón registrada.
- **Criterio de aceptación:** El original emitido permanece en archivo; el verificador muestra vigente/rectificado/revocado.


## RI-21 – Notificaciones, correo, soporte y operación del participante

**RI-REQ-NOT-001 — P1 / LB**
- **Requisito:** El sistema enviará activaciones, avisos de convocatoria, cambios de fecha, resultados liberados y recordatorios.
- **Criterio de aceptación:** Cada mensaje queda en cola/outbox con plantilla y entrega rastreable.

**RI-REQ-NOT-002 — P1 / DR**
- **Requisito:** Los envíos masivos serán por lotes y con reintentos controlados.
- **Criterio de aceptación:** No se duplica un aviso por reintento y se respeta rate limit del proveedor.

**RI-REQ-NOT-003 — P1 / LB**
- **Requisito:** Se podrán usar cuentas institucionales/SMTP autorizado para comunicados.
- **Criterio de aceptación:** La configuración de credenciales está fuera del repositorio y no aparece en logs.

**RI-REQ-NOT-004 — P1 / DR**
- **Requisito:** Los usuarios podrán consultar el historial de notificaciones relevantes.
- **Criterio de aceptación:** Se muestra estado enviado, entregado, rechazado o pendiente cuando el proveedor lo reporte.

**RI-REQ-NOT-005 — P1 / PT**
- **Requisito:** Existirá módulo de soporte/incidencias por usuario, plantel y convocatoria.
- **Criterio de aceptación:** Ticket con folio, prioridad, responsable, mensajes y estado.


## RI-22 – Privacidad, consentimiento, derechos y gobierno de datos

**RI-REQ-PRI-001 — P0 / LB**
- **Requisito:** El sistema mantendrá aviso de privacidad por versión y finalidad.
- **Criterio de aceptación:** Cada titular recibe la versión vigente aplicable y el registro conserva fecha y método de entrega.

**RI-REQ-PRI-002 — P0 / LB**
- **Requisito:** Concurso, perfilado, vinculación de flujos, comunicaciones educativas e investigación/mejora se manejarán como finalidades diferenciadas cuando proceda.
- **Criterio de aceptación:** Los registros permiten identificar qué autorización fue otorgada, negada o revocada.

**RI-REQ-PRI-003 — P0 / LB**
- **Requisito:** Para menores se establecerá el proceso legal de representación y asentimiento aplicable.
- **Criterio de aceptación:** No se activa tratamiento opcional sin completar la condición jurídica definida por el área legal.

**RI-REQ-PRI-004 — P0 / LB**
- **Requisito:** El módulo de orientación no tendrá consecuencias académicas por no participar.
- **Criterio de aceptación:** Un alumno sin consentimiento puede participar en el concurso si las reglas de la edición así lo permiten.

**RI-REQ-PRI-005 — P0 / BLQ**
- **Requisito:** La relación entre obligatoriedad de N1, voluntariedad del perfilado y participación en el concurso debe resolverse formalmente.
- **Criterio de aceptación:** No se mezclan los estados de consentimiento de perfilado con elegibilidad académica.

**RI-REQ-PRI-006 — P0 / LB**
- **Requisito:** La revocación impedirá tratamientos futuros basados en la autorización revocada, conforme a ley.
- **Criterio de aceptación:** El sistema registra fecha, finalidad, efectos y tareas pendientes de supresión/anonimización cuando correspondan.

**RI-REQ-PRI-007 — P0 / LB**
- **Requisito:** Existirá procedimiento para derechos ARCO y otras solicitudes aplicables.
- **Criterio de aceptación:** Se registra folio, identidad verificada, fechas, responsable, respuesta y evidencia de cumplimiento.

**RI-REQ-PRI-008 — P0 / LB**
- **Requisito:** Se definirán periodos de conservación por categoría y finalidad.
- **Criterio de aceptación:** Ningún plazo se codifica como indefinido por defecto; cada política tiene aprobador y fundamento.

**RI-REQ-PRI-009 — P0 / LB**
- **Requisito:** Se separarán identificadores directos de telemetría y datasets analíticos.
- **Criterio de aceptación:** Los conjuntos de entrenamiento no exponen CURP, correo o nombre.

**RI-REQ-PRI-010 — P0 / DR**
- **Requisito:** El acceso a información sensible y exportaciones nominales se registrará.
- **Criterio de aceptación:** El log captura quién, finalidad, alcance, fecha, acción y resultado.

**RI-REQ-PRI-011 — P0 / PT**
- **Requisito:** Se realizará evaluación jurídica/de impacto del tratamiento antes del piloto real de datos cognitivos/vocacionales.
- **Criterio de aceptación:** El piloto no inicia hasta que exista dictamen, responsable designado, aviso y medidas aprobadas.

**RI-REQ-PRI-012 — P1 / DR**
- **Requisito:** Los datos para investigación/modelo se anonimizarán o seudonimizarán conforme al protocolo aprobado.
- **Criterio de aceptación:** Se evalúa riesgo de reidentificación y se suprimen grupos pequeños.


## RI-23 – Auditoría, integridad y gobierno institucional

**RI-REQ-AUD-001 — P0 / LB**
- **Requisito:** Las acciones críticas generarán auditoría.
- **Criterio de aceptación:** Altas, cambios de rol, publicación, evaluación, liberación, reprogramación, firma y exportación quedan registradas.

**RI-REQ-AUD-002 — P0 / DR**
- **Requisito:** La auditoría será de solo inserción desde la aplicación.
- **Criterio de aceptación:** No existe operación de edición/eliminación ordinaria de eventos anteriores.

**RI-REQ-AUD-003 — P1 / LB**
- **Requisito:** Los comités Directivo, Académico, Ética e Integridad y Técnico tendrán facultades documentadas.
- **Criterio de aceptación:** Toda decisión de comité conserva fecha, miembros, asunto, resolución y alcance.

**RI-REQ-AUD-004 — P1 / DR**
- **Requisito:** Las decisiones extraordinarias tendrán folio, aprobador y evidencia.
- **Criterio de aceptación:** No se acepta una modificación extraordinaria sin justificación auditable.

**RI-REQ-AUD-005 — P1 / DR**
- **Requisito:** Los nombramientos y firmas se conservarán históricamente.
- **Criterio de aceptación:** Un cambio de persona en un cargo no reasigna retroactivamente documentos o actas anteriores.

**RI-REQ-AUD-006 — P1 / LB**
- **Requisito:** Las convocatorias y resultados publicados conservarán hash/versionado.
- **Criterio de aceptación:** Se puede validar si un contenido corresponde a la versión aprobada.


## RI-24 – Infraestructura, arquitectura y persistencia

**RI-REQ-TEC-001 — P0 / LB**
- **Requisito:** El servidor web de producción utilizará Apache.
- **Criterio de aceptación:** La configuración y pruebas de despliegue se ejecutan sobre Apache; no se sustituye por Nginx sin ADR aprobada.

**RI-REQ-TEC-002 — P0 / LB**
- **Requisito:** La línea base de aplicación es Laravel 13 y MySQL 8.0, sujeta a verificación del repositorio real.
- **Criterio de aceptación:** El diagnóstico registra versión efectiva de Laravel, PHP, MySQL, extensiones y paquetes.

**RI-REQ-TEC-003 — P1 / LB**
- **Requisito:** Docker/Compose podrá utilizarse para construir entornos reproducibles; Redis está contemplado para caché/colas/sesión.
- **Criterio de aceptación:** La configuración no utiliza credenciales por defecto ni publica puertos internos innecesarios.

**RI-REQ-TEC-004 — P0 / LB**
- **Requisito:** La arquitectura será un monolito modular con límites de dominio.
- **Criterio de aceptación:** No se extraen microservicios sin una decisión arquitectónica basada en volumen, equipo o aislamiento necesario.

**RI-REQ-TEC-005 — P0 / LB**
- **Requisito:** MySQL mantendrá modelo relacional para datos de negocio.
- **Criterio de aceptación:** Entidades, relaciones, claves, restricciones e índices están documentados.

**RI-REQ-TEC-006 — P0 / LB**
- **Requisito:** No se utilizarán columnas ENUM.
- **Criterio de aceptación:** Los estados se representan por catálogos/relaciones o códigos validados.

**RI-REQ-TEC-007 — P0 / LB**
- **Requisito:** JSON solo se utilizará en configuración autorizada de plantillas documentales.
- **Criterio de aceptación:** Un análisis de esquema detecta columnas JSON fuera del alcance; cualquier excepción requiere ADR.

**RI-REQ-TEC-008 — P0 / LB**
- **Requisito:** Se aplicará política SP-Only a operaciones de negocio.
- **Criterio de aceptación:** La cuenta runtime tiene EXECUTE sobre procedimientos autorizados y no posee permisos genéricos de DML sobre tablas de negocio.

**RI-REQ-TEC-009 — P0 / DR**
- **Requisito:** Migraciones y despliegues DDL utilizarán credencial separada de la cuenta runtime.
- **Criterio de aceptación:** La cuenta de despliegue no se usa en solicitudes web ni workers de negocio.

**RI-REQ-TEC-010 — P0 / DR**
- **Requisito:** Tablas técnicas de Laravel se resolverán mediante Redis/servicios externos o excepciones explícitas y mínimas.
- **Criterio de aceptación:** No se agregan permisos genéricos para sesiones/colas/caché sin inventario y aprobación.

**RI-REQ-TEC-011 — P1 / DR**
- **Requisito:** Se utilizarán transacciones para transferencias, entrega, sellado, evaluación, publicación y emisión.
- **Criterio de aceptación:** Ante error se revierte la operación completa, sin estados parciales.

**RI-REQ-TEC-012 — P1 / DR**
- **Requisito:** Jobs reintentables serán idempotentes y se apoyarán en patrón outbox cuando corresponda.
- **Criterio de aceptación:** Reintentos no duplican correos, folios, resultados o documentos.

**RI-REQ-TEC-013 — P0 / LB**
- **Requisito:** Las migraciones serán incrementales, reversibles y no destructivas.
- **Criterio de aceptación:** No se elimina ni renombra información productiva sin plan de backfill, respaldo, reversión y autorización.

**RI-REQ-TEC-014 — P1 / DR**
- **Requisito:** Las PK nuevas podrán usar ULID/UUID personalizados sin convertir masivamente IDs existentes.
- **Criterio de aceptación:** Se verifica compatibilidad de PK/FK y coexistencia con entidades heredadas.

**RI-REQ-TEC-015 — P1 / DR**
- **Requisito:** El sistema mantendrá separación entre rutas públicas y privadas.
- **Criterio de aceptación:** Rutas privadas exigen autenticación, autorización y protección contra IDOR.


## RI-25 – Seguridad, archivos y sesiones

**RI-REQ-SEG-001 — P0 / LB**
- **Requisito:** Todo tráfico autenticado y sensible se servirá bajo HTTPS.
- **Criterio de aceptación:** Redirección HTTP→HTTPS, cookies seguras y certificado válido en producción.

**RI-REQ-SEG-002 — P0 / DR**
- **Requisito:** Se aplicarán controles contra CSRF, XSS, inyección, enumeración e IDOR.
- **Criterio de aceptación:** Pruebas de seguridad muestran denegación/escape en los casos definidos.

**RI-REQ-SEG-003 — P0 / DR**
- **Requisito:** Los secretos y credenciales permanecerán fuera del código, commits y logs.
- **Criterio de aceptación:** Escaneo del repositorio y revisión de despliegue sin secretos expuestos.

**RI-REQ-SEG-004 — P0 / DR**
- **Requisito:** Los archivos privados se descargarán mediante autorización y enlaces temporales cuando proceda.
- **Criterio de aceptación:** Una ruta pública predecible no permite acceder a evidencias o documentos restringidos.

**RI-REQ-SEG-005 — P1 / DR**
- **Requisito:** Los archivos tendrán límites de tamaño, MIME y extensión configurables por tipo.
- **Criterio de aceptación:** El servidor rechaza cargas superiores o no permitidas.

**RI-REQ-SEG-006 — P1 / DR**
- **Requisito:** Los procesos de carga podrán integrar análisis antimalware/cuarentena.
- **Criterio de aceptación:** El archivo no se publica/usa antes de completar los controles definidos.

**RI-REQ-SEG-007 — P1 / DR**
- **Requisito:** Las sesiones rotarán identificador al autenticarse o elevar privilegios.
- **Criterio de aceptación:** Se prueba prevención de session fixation.

**RI-REQ-SEG-008 — P1 / DR**
- **Requisito:** El sistema aplicará rate limit a login, recuperación, activación, comentarios y APIs críticas.
- **Criterio de aceptación:** Los intentos excesivos se ralentizan/bloquean y se auditan.

**RI-REQ-SEG-009 — P1 / DR**
- **Requisito:** Los datos de identificación sensibles se cifrarán y su búsqueda usará índice derivado protegido cuando proceda.
- **Criterio de aceptación:** CURP no aparece en texto claro en logs ni backups sin cifrado.

**RI-REQ-SEG-010 — P1 / DR**
- **Requisito:** Los accesos nominales a datos sensibles tendrán control y bitácora independiente.
- **Criterio de aceptación:** Un acceso de consulta/exportación queda registrado y revisable.


## RI-26 – Continuidad, modo offline, rendimiento y soporte

**RI-REQ-OPS-001 — P1 / LB**
- **Requisito:** El sistema contará con respaldos automáticos de base de datos y archivos críticos.
- **Criterio de aceptación:** Se conserva registro de respaldo, fecha, integridad y destino.

**RI-REQ-OPS-002 — P0 / DR**
- **Requisito:** Se realizarán pruebas periódicas de restauración.
- **Criterio de aceptación:** Se documenta restauración real, duración, pérdida de datos observada y resultado.

**RI-REQ-OPS-003 — P0 / BLQ**
- **Requisito:** Se definirán RPO y RTO por criticidad.
- **Criterio de aceptación:** No se declara producción lista hasta que TI apruebe objetivos y pruebas asociadas.

**RI-REQ-OPS-004 — P1 / LB**
- **Requisito:** Se monitorearán Apache, Laravel, MySQL, colas, almacenamiento, certificados y disponibilidad.
- **Criterio de aceptación:** Alertas tienen responsable, severidad, canal y procedimiento.

**RI-REQ-OPS-005 — P1 / LB**
- **Requisito:** Se contará con un plan de contingencia para caída de servidor, base de datos, SSL, correo, conectividad y archivos.
- **Criterio de aceptación:** Cada contingencia tiene detección, contención, recuperación, comunicación y autoridad.

**RI-REQ-OPS-006 — P1 / LB**
- **Requisito:** La falla local de energía/internet de un plantel podrá activar protocolo ordinario de reprogramación.
- **Criterio de aceptación:** Se registra llamada, plantel, solicitante, motivo, ventana, autorizador y nueva fecha.

**RI-REQ-OPS-007 — P0 / LB**
- **Requisito:** El Subdirector Académico será autorizador único de la reprogramación ordinaria de plantel, según el protocolo vigente.
- **Criterio de aceptación:** Otro perfil no puede ejecutar el cambio ordinario.

**RI-REQ-OPS-008 — P1 / LB**
- **Requisito:** La llamada ordinaria de contingencia se realizará dentro del plazo documentado de tres días hábiles posteriores a la fecha programada.
- **Criterio de aceptación:** El sistema valida plazo; excepciones y extensiones globales se someten a aprobación correspondiente.

**RI-REQ-OPS-009 — P1 / LB**
- **Requisito:** El sistema notificará a los alumnos, docentes y responsables afectados por reprogramaciones.
- **Criterio de aceptación:** La lista de afectados se obtiene del snapshot de convocatoria/plantel y los envíos quedan trazados.

**RI-REQ-OPS-010 — P1 / LB**
- **Requisito:** La reprogramación se publicará en el calendario/portal de transparencia.
- **Criterio de aceptación:** La nueva fecha aparece vinculada a la decisión y versión del evento.

**RI-REQ-OPS-011 — P1 / LB**
- **Requisito:** El juego podrá utilizar PWA/autoguardado local para tolerar cortes de red, conforme al alcance aprobado.
- **Criterio de aceptación:** Al recuperar conexión se sincroniza sin duplicar; el usuario ve estado pendiente/confirmado.

**RI-REQ-OPS-012 — P0 / DR**
- **Requisito:** El modo offline no se considerará confirmación oficial hasta que el servidor reciba y valide la entrega.
- **Criterio de aceptación:** El cliente no puede autodeclarar entrega o alterar marca temporal oficial.

**RI-REQ-OPS-013 — P1 / DR**
- **Requisito:** Se probará carga concurrente prevista antes de cada evento de alto volumen.
- **Criterio de aceptación:** Se reportan usuarios concurrentes, percentiles de latencia, errores y consumo; umbral de aceptación aprobado antes de la prueba.

**RI-REQ-OPS-014 — P1 / DR**
- **Requisito:** El sistema manejará colas, reintentos y fallas parciales sin duplicar operaciones.
- **Criterio de aceptación:** Pruebas de caída y recuperación no producen doble emisión/entrega.

**RI-REQ-OPS-015 — P1 / DR**
- **Requisito:** Se prepararán manuales de soporte, escalamiento y continuidad.
- **Criterio de aceptación:** El equipo puede seguir el runbook sin depender de una sola persona.


---

# 3. Catálogos maestros

## 3.1 Perfiles institucionales y EMS

Los perfiles iniciales que deben aparecer en la matriz RBAC son:

- `SUPER_ADMIN`
- `DIR_ITNN`
- `SUB_ACAD`
- `DPTO_VINC`
- `DPTO_PLAN`
- `DPTO_ACAD`
- `DIR_EMS`
- `COORD_EMS`
- `DOC_EMS`
- `EVAL_EMS`
- `ALUM`

Los nombres/códigos finales deben compararse con los usuarios canónicos, roles y permisos que ya existen en la base de datos. No se reemplazarán los códigos institucionales actuales sin inventario y mapeo de compatibilidad.

## 3.2 Quince macroáreas de Misión Instinto

1. Medicina y Salud Humana.
2. Biología y Ciencias de la Vida.
3. Ciencias de la Tierra y Ambiente.
4. Medicina Veterinaria y Zootecnia.
5. Agro y Producción Rural.
6. Derecho y Ciencias Sociales.
7. Arte, Diseño y Humanidades.
8. Ingeniería y Tecnología.
9. Ciencias Exactas y Física.
10. Economía y Negocios.
11. Educación y Pedagogía.
12. Industria y Producción.
13. Psicología y Comportamiento.
14. Salud Pública y Epidemiología.
15. Comunicación y Medios.

## 3.3 Niveles del juego y rondas

**Niveles de la aventura**

- **N1 — El Patrón Oculto:** diagnóstico inicial, patrón, flexibilidad y entrada al flujo del reto.
- **N2 — El Taller:** problemas cotidianos/comunitarios e intervención.
- **N3 — El Equipo:** dilemas sociales, mediación, colaboración y ética.
- **N4 — La Creación:** reto híbrido, combinación de áreas y visión sistémica.
- **N5 — El Imprevisto:** crisis derivada de N4, adaptación, persistencia y resiliencia.

**Rondas de dificultad (nombres propuestos en el documento)**

- **Ronda 1 — La Cría:** insignia Explorador/primera metamorfosis (nombre final por ratificar).
- **Ronda 2 — El Escamoso:** insignia Persistente.
- **Ronda 3 — Cresta de Fuego:** insignia Analítico.
- **Ronda 4 — Dragón de Nayarit:** insignia Estratega.
- **Ronda 5 — Iguana Alfa:** insignia Maestro Iguana.

La nomenclatura y correspondencia entre ocho insignias/logros y cinco insignias de ronda deben consolidarse en el catálogo definitivo. La dificultad solo incrementa al completar N1–N5 y comenzar una ronda nueva.

---

# 4. Reglas de negocio transversales

**RI-RN-001 — P0**
- Un usuario solo actúa dentro de roles/asignaciones vigentes y ámbitos autorizados.

**RI-RN-002 — P0**
- El rol no sustituye al ámbito; el ámbito no sustituye al permiso específico.

**RI-RN-003 — P0**
- El Director EMS administra exclusivamente su plantel.

**RI-RN-004 — P0**
- El alumno no cambia su adscripción; la transferencia es proceso institucional.

**RI-RN-005 — P0**
- Una transferencia cierra una inscripción y abre otra; no borra historial.

**RI-RN-006 — P0**
- El alumno participa en todos los ejes/áreas habilitados por su plantel para la edición.

**RI-RN-007 — P0**
- Un reactivo no se aplica al plantel del que procede.

**RI-RN-008 — P0**
- Reactivos interplanteles solo se comparten dentro del mismo subsistema, eje/área y elegibilidad.

**RI-RN-009 — P0**
- Si el banco es insuficiente, no se relaja automáticamente la exclusión.

**RI-RN-010 — P0**
- La respuesta y evidencia selladas son inmutables.

**RI-RN-011 — P0**
- Dictámenes y rectificaciones son registros independientes de la respuesta original.

**RI-RN-012 — P0**
- La convocatoria publicada es inmutable; las correcciones generan versión nueva.

**RI-RN-013 — P0 / salvo aprobación de inscripción recurrente automática**
- Elegibilidad automática no equivale a participación confirmada.

**RI-RN-014 — P0**
- IQ/vocación no determinan ganadores ni admisión.

**RI-RN-015 — P0**
- El índice de resiliencia no se usa para desempate hasta resolver el bloqueo RI-DEC.

**RI-RN-016 — P0**
- Una ronda solo termina al completar N1–N5.

**RI-RN-017 — P0**
- La dificultad solo sube cuando inicia una nueva ronda tras completar la anterior.

**RI-RN-018 — P0**
- Ningún fracaso controlado causa Game Over punitivo.

**RI-RN-019 — P0**
- Los recursos del ITNN en N4 no reciben bonificación por ser institucionales.

**RI-RN-020 — P0**
- El Director del ITNN es firmante oficial obligatorio de los documentos del evento sujetos a esta regla.

**RI-RN-021 — P0**
- El Subdirector Académico es dueño operativo del evento y autorizador del protocolo ordinario de reprogramación.

**RI-RN-022 — P0**
- Perfilado y telemetría están sujetos a consentimiento, privacidad y finalidad autorizada.

**RI-RN-023 — P0**
- Las exportaciones/consultas nominales sensibles quedan auditadas.

**RI-RN-024 — P0**
- SP-Only se aplica al runtime sobre datos de negocio; las credenciales de DDL/migración son separadas.


---

# 5. Matriz mínima de criterios de aceptación transversales

**RI-AC-001 — Director EMS de plantel A intenta consultar alumno de plantel B**
- **Resultado esperado:** Acceso denegado sin revelar datos del alumno B; evento auditado.

**RI-AC-002 — Alumno modifica `school_id` o `enrollment_id` desde navegador/API**
- **Resultado esperado:** Solicitud rechazada; el historial permanece intacto.

**RI-AC-003 — Director EMS agrega docente, coordinador y evaluador**
- **Resultado esperado:** Altas correctas solo en plantel propio; ejes/ámbitos quedan vigentes y auditados.

**RI-AC-004 — Se carga dos veces el mismo CSV**
- **Resultado esperado:** No duplica registros; muestra resultados de importación y errores por fila.

**RI-AC-005 — Generador intenta asignar pregunta a su propio plantel**
- **Resultado esperado:** El generador excluye el reactivo; prueba automatizada confirma la regla.

**RI-AC-006 — No existen reactivos suficientes de otros planteles del mismo subsistema**
- **Resultado esperado:** Examen no se genera; se reporta pool insuficiente; no se relaja la exclusión.

**RI-AC-007 — Alumno entrega respuesta con evidencia obligatoria ausente**
- **Resultado esperado:** La respuesta queda incompleta/no sellada o inválida según procedimiento aprobado; motivo AUSENTE registrado.

**RI-AC-008 — SUPER_ADMIN intenta editar respuesta/evidencia sellada**
- **Resultado esperado:** Escritura denegada; original y hash no cambian; evento auditado.

**RI-AC-009 — Evaluador consulta respuesta de su mismo plantel**
- **Resultado esperado:** Acceso denegado.

**RI-AC-010 — Evaluador consulta respuesta asignada de otro plantel del mismo subsistema y eje permitido**
- **Resultado esperado:** Acceso permitido con datos personales mínimos.

**RI-AC-011 — Diferencia de dictámenes alcanza umbral configurado**
- **Resultado esperado:** Se activa tercer árbitro o flujo de desempate de dictamen según edición.

**RI-AC-012 — Usuario intenta publicar resultados sin autorización**
- **Resultado esperado:** Publicación denegada; resultado continúa en estado previo.

**RI-AC-013 — Alumno completa N1–N4 pero no N5 y vuelve a entrar**
- **Resultado esperado:** Reanuda la ronda sin incremento de dificultad ni insignia de ronda completa.

**RI-AC-014 — Alumno termina N1–N5 y comienza ciclo siguiente**
- **Resultado esperado:** Sube una etapa de dificultad, usa escenarios nuevos y conserva trazabilidad.

**RI-AC-015 — En N5 el alumno elige parálisis/evitación**
- **Resultado esperado:** La misión continúa; se registra patrón de evitación, no Game Over.

**RI-AC-016 — Alumno no autoriza perfilado opcional**
- **Resultado esperado:** No se generan ni vinculan features de perfilado opcional; el concurso sigue conforme a la política aprobada.

**RI-AC-017 — Se revoca consentimiento de una finalidad**
- **Resultado esperado:** Se detiene el tratamiento futuro aplicable y se inicia el proceso aprobado de retención/supresión/anonimización.

**RI-AC-018 — SUPER_ADMIN abre expediente psicométrico nominal sin permiso**
- **Resultado esperado:** Acceso denegado; se registra intento de acceso sensible.

**RI-AC-019 — Director ITNN no tiene firma aprobada**
- **Resultado esperado:** La emisión de documentos sujetos a firma obligatoria se bloquea.

**RI-AC-020 — Se modifica contenido de un documento emitido**
- **Resultado esperado:** La validación por folio/hash detecta discrepancia; el original permanece.

**RI-AC-021 — Se intenta editar una convocatoria publicada**
- **Resultado esperado:** Se bloquea; se exige nueva versión con motivo y aprobador.

**RI-AC-022 — Plantel reporta falla local de conectividad dentro del plazo**
- **Resultado esperado:** Subdirector puede autorizar reprogramación conforme al protocolo; bitácora y notificaciones se generan.

**RI-AC-023 — Cae el servidor durante examen**
- **Resultado esperado:** Se activa runbook, se conserva estado confirmado por servidor y se aplica el protocolo de contingencia aprobado.

**RI-AC-024 — Se restaura una copia de seguridad**
- **Resultado esperado:** Se comprueba consistencia y se mide el RPO/RTO real contra objetivo aprobado.

**RI-AC-025 — Runtime intenta leer tablas de negocio sin procedimiento**
- **Resultado esperado:** MySQL deniega acceso; EXECUTE sobre procedimiento autorizado permite la operación.


---

# 6. Arquitectura lógica y entidades

El diseño de entidades es lógico y no equivale a una orden de crear todas las tablas. Cada entidad debe compararse con el esquema real; puede reutilizarse, extenderse, renombrarse mediante compatibilidad o descartarse si ya está cubierta.

## 6.1 Dominios lógicos

El siguiente inventario es lógico, no una instrucción para crear todas las tablas. Cada conjunto debe cotejarse con el esquema actual y reutilizarse o extenderse cuando ya exista.

- **Identidad:** `people`, `users`, `auth_identities`, `password_history`, `mfa_factors`, `sessions`, `auth_events`.
- **RBAC:** `roles`, `permissions`, `role_permissions`, `access_scopes`, `user_role_assignments`, `staff_appointments`, `staff_axis_assignments`.
- **Institucional:** `institutions`, `institutional_sites`, `departments`, `subsystems`, `schools`, `school_convocation_participations`.
- **Geografía:** catálogos existentes de asentamientos/códigos postales/localidades/municipios/estados y `person_addresses`.
- **Personal:** `staff_profiles`, `staff_appointments`, `school_groups`, `teacher_group_assignments`, `coordinator_group_assignments`.
- **Alumno:** `student_profiles`, `student_enrollments`, `student_enrollment_events`, `student_transfers`, `student_guardians`, `academic_periods`, `school_generations`, `school_group_students`.
- **Convocatorias:** `convocations`, `convocation_phases`, `categories`, `eligibility_rules`, `eligibilities`, `participants`, `participant_axes`.
- **Catálogo académico:** `knowledge_axes`, `knowledge_areas`, `convocation_axes`, `subsystem_convocation_axes`, `school_convocation_axes`, `staff_axis_assignments`.
- **Reactivos:** `questions`, `question_versions`, `question_options`, `question_eligibilities`, `exam_blueprints`, `question_exposure_stats`.
- **Exámenes:** `exams`, `exam_versions`, `exam_attempts`, `exam_question_instances`, `exam_option_instances`, `exam_responses`, `exam_session_events`.
- **Evidencias y evaluación:** `response_evidence`, `evaluator_assignments`, `response_evaluations`, `evaluation_appeals`, `exam_incidents`, `result_rectifications`.
- **Resultados:** `exam_results`, `exam_result_details`, `student_ranking_snapshots`, `student_ranking_entries`, `student_recognitions`.
- **Misión y telemetría:** `mission_levels`, `mission_scenarios`, `mission_sessions`, `mission_decisions`, `mission_rounds`, `mission_microgames`, `mission_events`, `mission_badges`.
- **Psicometría:** `assessment_instruments`, `assessment_versions`, `assessment_dimensions`, `assessment_items`, `assessment_attempts`, `assessment_responses`, `assessment_results`, `assessment_norm_sets`.
- **Analítica:** `career_catalog`, `career_fields`, `career_competency_mappings`, `institution_career_offerings`, `recommendations`, `analytics_snapshots`.
- **Comunicación:** `news`, `news_categories`, `news_comments`, `news_reactions`, `notification_templates`, `notification_events`, `notification_deliveries`, `notification_outbox`.
- **Documentos:** `documents`, `document_relations`, `document_access_logs`, `template_documento`, `documento_emitido_firma`, `document_validation`.
- **Privacidad y auditoría:** `consent_records`, `consent_notice_versions`, `guardian_authorizations`, `retention_policies`, `audit_events`, `sensitive_data_access_logs`, `security_events`.
- **Operación y soporte:** `support_tickets`, `incident_records`, `backup_records`, `restore_tests`, `system_health_events`.

## 6.2 Reglas técnicas de identificadores

- CURP, correo, CCT y folio son claves de negocio; no sustituyen automáticamente la PK técnica.
- El modelo existente puede tener PK personalizadas; no se migrará todo a ULID/UUID sin análisis.
- Toda FK debe coincidir exactamente en tipo, longitud y collation con su PK.
- En OIDC se aplica unicidad por proveedor, emisor y sujeto estable.
- Las relaciones pivote deben tener restricciones únicas para evitar duplicados.
- Los estados se modelarán con catálogos/referencias, no con ENUM.

## 6.3 Política SP-Only

La cuenta runtime de Laravel no tendrá SELECT/INSERT/UPDATE/DELETE genéricos sobre tablas de negocio. Se le otorgará EXECUTE únicamente sobre procedimientos aprobados. Las tareas de migración/DDL usarán una cuenta diferente, de uso controlado. Las tablas técnicas que Laravel necesita para sesiones, colas o caché deberán ir a Redis/servicios externos o contar con excepciones mínimas, explícitas y aprobadas. La regla no debe romperse mediante consultas directas desde controladores, modelos o jobs.

JSON solo se permite en configuración de `plantilla_documento`, con esquema de validación cerrado. El JSON no contendrá permisos, expresiones ejecutables ni reglas de negocio.

---

# 7. Decisiones bloqueantes y registro de decisiones

Las siguientes decisiones requieren resolución formal. El responsable propuesto puede cambiarse institucionalmente.

**RI-DEC-001 — P0 — ¿N1 es obligatorio para participar en la Olimpiada o es una experiencia opcional de perfilado?**
- **Recomendación técnica inicial:** Separar la puerta de acceso al certamen de cualquier instrumento opcional de orientación; confirmar el flujo exacto.
- **Responsable sugerido:** Comité organizador / Subdirección Académica

**RI-DEC-002 — P0 — ¿El módulo común de cuatro microjuegos es independiente de N1–N5 o está integrado en los niveles?**
- **Recomendación técnica inicial:** Mantenerlo como instrumento/versionado independiente hasta aprobar diseño de medición y consentimiento.
- **Responsable sugerido:** Psicometrista / Game Design

**RI-DEC-003 — P0 — ¿El índice de resiliencia se utiliza para desempatar ganadores?**
- **Recomendación técnica inicial:** No utilizar indicadores de orientación como desempate académico hasta dictamen de validez y aprobación jurídica/académica.
- **Responsable sugerido:** Comité Académico / Ética

**RI-DEC-004 — P0 — ¿La evidencia es obligatoria en absolutamente todas las respuestas o depende del reactivo/formato?**
- **Recomendación técnica inicial:** La instrucción explícita del proyecto indica evidencia por respuesta; confirmar excepciones para preguntas objetivas o formatos que no la admitan.
- **Responsable sugerido:** Comité Académico

**RI-DEC-005 — P0 — ¿Quién es el responsable/custodio institucional y responsable de privacidad?**
- **Recomendación técnica inicial:** Designar formalmente, incluyendo suplente, contacto, atribuciones y escalamiento.
- **Responsable sugerido:** Dirección ITNN / Jurídico

**RI-DEC-006 — P0 — ¿Qué autorizaciones y asentimientos se requieren para menores y para cada finalidad?**
- **Recomendación técnica inicial:** Separar concurso, perfilado, vinculación, comunicaciones e investigación; revisión legal previa.
- **Responsable sugerido:** Jurídico / Comité de Ética

**RI-DEC-007 — P0 — ¿Elegibilidad automática implica inscripción automática en futuras convocatorias?**
- **Recomendación técnica inicial:** Calcular elegibilidad automáticamente y solicitar confirmación en cada edición salvo autorización expresa de inscripción recurrente.
- **Responsable sugerido:** Comité Organizador

**RI-DEC-008 — P0 — ¿Qué sucede si un alumno cambia de plantel durante una convocatoria?**
- **Recomendación técnica inicial:** Congelar el snapshot de la edición iniciada; aplicar el cambio a futuras ediciones y definir excepción documentada.
- **Responsable sugerido:** Subdirección Académica

**RI-DEC-009 — P0 — ¿Qué reglas de evidencia y apelación aplican a cada tipo de reactivo?**
- **Recomendación técnica inicial:** Catálogo por formato y convocatoria; nunca permitir que un cambio borre el expediente anterior.
- **Responsable sugerido:** Comité Académico

**RI-DEC-010 — P0 — ¿Se mantiene doble evaluación siempre o solo por muestra/condición?**
- **Recomendación técnica inicial:** Definir antes de aplicación por blueprint/convocatoria y conservar trazabilidad de discrepancias.
- **Responsable sugerido:** Comité Académico

**RI-DEC-011 — P0 — ¿Qué umbral activa tercer árbitro?**
- **Recomendación técnica inicial:** Parametrizar por convocatoria; el valor ≥2 puntos del documento es propuesta hasta aprobación.
- **Responsable sugerido:** Comité Académico

**RI-DEC-012 — P0 — ¿Quién puede consultar psicometría individual nominal?**
- **Recomendación técnica inicial:** Alumno y profesional específicamente autorizado; acceso institucional agregado por defecto.
- **Responsable sugerido:** Jurídico / Desarrollo Académico

**RI-DEC-013 — P0 — ¿Qué plazo de conservación aplica a cada categoría de datos?**
- **Recomendación técnica inicial:** Crear calendario de retención y eliminación con fundamento jurídico/archivístico.
- **Responsable sugerido:** Jurídico / Archivo

**RI-DEC-014 — P0 — ¿Cuál es el alcance exacto del modo offline?**
- **Recomendación técnica inicial:** Autoguardado local y sincronización; la recepción oficial solo se acredita al confirmar servidor.
- **Responsable sugerido:** TI / Comité Académico

**RI-DEC-015 — P0 — ¿Cuáles son RPO, RTO y concurrencia esperada?**
- **Recomendación técnica inicial:** Aprobar objetivos con pruebas de carga/restauración; no inventar metas.
- **Responsable sugerido:** TI / Dirección

**RI-DEC-016 — P0 — ¿Cómo se reconoce jurídicamente PDF, QR, imagen de firma, HMAC y firma electrónica?**
- **Recomendación técnica inicial:** Dictamen legal; separar autenticidad gráfica, integridad técnica y firma electrónica reconocida.
- **Responsable sugerido:** Jurídico / Dirección

**RI-DEC-017 — P1 — ¿Quién puede editar plantillas JSON y assets oficiales?**
- **Recomendación técnica inicial:** Limitar a Superadmin técnico y autoridad documental designada; aprobar assets con Comunicación.
- **Responsable sugerido:** Dirección / TI

**RI-DEC-018 — P1 — ¿Qué criterios rigen edad, categoría y múltiples participaciones?**
- **Recomendación técnica inicial:** Configurar por edición y categoría, no globalmente.
- **Responsable sugerido:** Comité Organizador

**RI-DEC-019 — P1 — ¿Cuándo puede modificarse un eje tras inscripción?**
- **Recomendación técnica inicial:** Congelar al validar; excepción auditada antes del examen.
- **Responsable sugerido:** Comité Académico

**RI-DEC-020 — P1 — ¿Cuál es la población y muestra mínima por indicador/modelo?**
- **Recomendación técnica inicial:** Dictamen de psicometrista/estadístico con análisis de potencia, representatividad e invariancia.
- **Responsable sugerido:** Desarrollo Académico

**RI-DEC-021 — P1 — ¿Qué catálogo de carreras se publicará y quién lo mantiene?**
- **Recomendación técnica inicial:** Catálogo profesional independiente de la oferta de ITNN.
- **Responsable sugerido:** Vinculación / Desarrollo Académico

**RI-DEC-022 — P1 — ¿Qué protocolo de adaptaciones y apoyos para estudiantes con discapacidad se aplicará?**
- **Recomendación técnica inicial:** Definir solicitud, revisión, modalidad, tiempo y no penalización.
- **Responsable sugerido:** Comité Académico / Inclusión

**RI-DEC-023 — P1 — ¿Qué contingencias permiten reprogramación automática a nivel de plataforma?**
- **Recomendación técnica inicial:** Separar falla local de plantel (protocolo telefónico) de incidente global de plataforma (runbook de crisis).
- **Responsable sugerido:** Subdirección / TI

**RI-DEC-024 — P1 — ¿Qué versiones reales de Laravel, PHP, Apache, MySQL y paquetes están desplegadas?**
- **Recomendación técnica inicial:** Discovery del repositorio/servidor antes de cambiar código.
- **Responsable sugerido:** Líder Técnico / DevOps

**RI-DEC-025 — P1 — ¿Qué excepciones técnicas necesita SP-Only para tablas Laravel?**
- **Recomendación técnica inicial:** Preferir Redis/servicios externos; aprobar excepciones mínimas y documentadas.
- **Responsable sugerido:** DBA / Líder Técnico

**RI-DEC-026 — P1 — ¿Cuál es el nombre/código definitivo de etapas, rondas e insignias?**
- **Recomendación técnica inicial:** Consolidar una tabla de mapeo única y versionada.
- **Responsable sugerido:** Game Design / Dirección


---

# 8. Riesgos y contingencias que deben convertirse en pruebas/runbooks

**Caída de Apache/VPS**
- **Detección:** Monitoreo de disponibilidad y alertas
- **Contención/recuperación:** Modo mantenimiento, restauración del servicio/snapshot, comunicación y calendario de contingencia
- **Responsable sugerido:** DevOps / Superadmin

**Corrupción de MySQL**
- **Detección:** Checks, errores de integridad, monitor de DB
- **Contención/recuperación:** Congelar escrituras afectadas, restaurar backup y reconciliar eventos confirmados
- **Responsable sugerido:** DBA / DevOps

**Expiración SSL/DNS**
- **Detección:** Alertas de certificado y resolución
- **Contención/recuperación:** Renovación/restablecimiento, prueba de dominio y aviso
- **Responsable sugerido:** DevOps

**DDoS/sobrecarga**
- **Detección:** Métricas de tráfico, errores y latencia
- **Contención/recuperación:** Rate limiting, mitigación de proveedor y degradación controlada
- **Responsable sugerido:** DevOps

**Pérdida de evidencias**
- **Detección:** Verificación de hash, disponibilidad y backup
- **Contención/recuperación:** Restaurar archivo; solicitar reenvío solo bajo procedimiento y sin alterar la respuesta original
- **Responsable sugerido:** DevOps / Coordinador

**Falla de correo**
- **Detección:** Rebotes, cuota, demora de cola
- **Contención/recuperación:** Envíos escalonados/proveedor alterno aprobado; canal de contingencia
- **Responsable sugerido:** Vinculación / TI

**Coordinador no carga alumnos**
- **Detección:** Alertas por plazo y tablero de avance
- **Contención/recuperación:** Director asume temporalmente rol autorizado; intervención de Vinculación
- **Responsable sugerido:** Director EMS / Vinculación

**Docente no entrega reactivos**
- **Detección:** Pool insuficiente
- **Contención/recuperación:** Reasignación y comité; no relajar exclusiones automáticamente
- **Responsable sugerido:** Director EMS / Subdirección

**Reactivo ambiguo**
- **Detección:** Estadística anómala y revisión
- **Contención/recuperación:** Suspender versión, resolver por comité y recalcular transparentemente
- **Responsable sugerido:** Comité Académico

**Sesgo de evaluador**
- **Detección:** Desviación y revisión muestral
- **Contención/recuperación:** Segundo árbitro, retiro de asignación y revisión de dictámenes
- **Responsable sugerido:** Subdirección / Comité

**Colusión/copia**
- **Detección:** Patrones y evidencia contextual
- **Contención/recuperación:** Revisión humana, comité de integridad y procedimiento de impugnación
- **Responsable sugerido:** Comité de Integridad

**Uso de IA generativa**
- **Detección:** Señal heurística + análisis de evidencia/proceso
- **Contención/recuperación:** No sancionar automáticamente por detector; revisión humana y protocolo público
- **Responsable sugerido:** Comité de Integridad

**Sesgo/degradación del modelo**
- **Detección:** Métricas por grupo, deriva y revisión
- **Contención/recuperación:** Suspender inferencia, volver a versión validada y revisar datos
- **Responsable sugerido:** Psicometrista / Comité Ética

**Queja de familia/estudiante**
- **Detección:** Ticket y canal institucional
- **Contención/recuperación:** Respuesta formal, pausa de tratamiento si aplica y revisión de privacidad
- **Responsable sugerido:** Jurídico / Subdirección

**Rotación de autoridad**
- **Detección:** Cambio de nombramiento
- **Contención/recuperación:** Transferencia formal de funciones y revocación de accesos
- **Responsable sugerido:** Dirección / TI

**Desastre natural/salud pública**
- **Detección:** Aviso oficial y afectación territorial
- **Contención/recuperación:** Suspensión/reprogramación masiva con acta y comunicación
- **Responsable sugerido:** Dirección / Subdirección

**Falta de presupuesto**
- **Detección:** Seguimiento de contratos/partidas
- **Contención/recuperación:** Priorización por fases solo mediante decisión formal de alcance
- **Responsable sugerido:** Dirección / PM


---

# 9. Hoja de ruta y correspondencia con los sprints existentes

El catálogo no sustituye ni reordena el roadmap aprobado de diez sprints. Lo completa y hace explícitas las dependencias/temas que deben localizarse en las tareas reales.

**1 — Apache/Docker, Git, MySQL, Auth SSO/local y tablas base**
- **Requisitos/dominios:** RI-01, RI-02, RI-24, RI-25
- **Brecha a verificar:** Usuarios canónicos, RBAC con ámbitos y cuenta runtime SP-Only.

**2 — Vinculación, planteles, CSV y correo**
- **Requisitos/dominios:** RI-03, RI-04, RI-21
- **Brecha a verificar:** Historial de inscripción, idempotencia, eje/área, alta de personal.

**3 — Universo Tekí, N1–N2, árbol y telemetría**
- **Requisitos/dominios:** RI-11, RI-15
- **Brecha a verificar:** N3–N5, consentimiento, bloqueo de N1, progresión por ronda.

**4 — Motor psicométrico, macroáreas, Big Five y configuración**
- **Requisitos/dominios:** RI-16, RI-17
- **Brecha a verificar:** Instrumento común, validez, confianza, acceso a datos sensibles.

**5 — Microjuegos, glitches y beta**
- **Requisitos/dominios:** RI-14, RI-15, RI-13
- **Brecha a verificar:** Escalado por ronda completa, no repetición y neutralidad.

**6 — Banco de reactivos, Round-Robin/Fase 1 y código de acceso**
- **Requisitos/dominios:** RI-07, RI-08
- **Brecha a verificar:** Exclusión interplanteles, suficiencia del pool y evidencia por respuesta.

**7 — Hash de evidencia, doble árbitro, rúbricas y evaluación ciega**
- **Requisitos/dominios:** RI-08, RI-09
- **Brecha a verificar:** Inmutabilidad, apelaciones y reglas de discrepancia.

**8 — Homologación de ejes, Z-Score y rankings**
- **Requisitos/dominios:** RI-06, RI-10, RI-18
- **Brecha a verificar:** No mezclar perfil vocacional/resiliencia con ranking académico sin aprobación.

**9 — PDFs, firmas, QR y transparencia**
- **Requisitos/dominios:** RI-19, RI-20
- **Brecha a verificar:** Firma obligatoria Director ITNN, plantillas JSON limitadas, moderación y privacidad.

**10 — Cierre de convocatoria, hash, egresados y auditoría**
- **Requisitos/dominios:** RI-04, RI-18, RI-22, RI-23, RI-26
- **Brecha a verificar:** Retención, restauración, soporte, gobierno de datos y validación de egresados.


### 9.1 Temas que deben aparecer expresamente en el backlog

- N3, N4 y N5 como historias técnicas independientes con criterio de aceptación.
- Transferencias, egreso, baja y expediente longitudinal.
- Administración completa de perfiles y asignaciones RBAC por ámbito.
- Consentimientos, avisos, derechos, retención y acceso a datos psicométricos individuales.
- Apelaciones y rectificaciones del proceso de evaluación.
- Noticias, comunicados, comentarios y moderación.
- Soporte, capacitación, monitoreo, continuidad y runbooks.
- Procedimientos de migración/backfill y pruebas de restauración.

### 9.2 Fases de entrega preservadas

- **MVP:** núcleo mínimo operativo definido en el plan previo. Las funcionalidades que afecten privacidad, seguridad, integridad de respuestas y permisos no se eliminan del MVP.
- **Expansión:** completar niveles, evidencias, rúbricas, arbitraje, documentos y paneles.
- **Consolidación:** perfil longitudinal, validación psicométrica, egresados, observatorio y ampliación territorial.

Las duraciones citadas en el documento anterior son estimaciones de planificación, no compromisos hasta tener equipo, alcance, presupuesto y ambiente auditados.

---

# 10. Definition of Ready y Definition of Done

## 10.1 Definition of Ready (antes de programar)

Una tarea puede iniciar cuando:

1. Tiene ID de requisito e historia de usuario.
2. Tiene actor, ámbito y permiso definidos.
3. Tiene reglas de negocio y excepciones identificadas.
4. No tiene bloqueo P0 sin resolver en su flujo.
5. Tiene datos de entrada/salida, estados y errores descritos.
6. Tiene criterio de aceptación y prueba propuesta.
7. Tiene componentes/tablas/procedimientos afectados identificados.
8. Tiene dependencias técnicas y de privacidad conocidas.
9. Se ha inspeccionado si la funcionalidad ya existe en el repositorio.

## 10.2 Definition of Done (antes de aceptar)

Una funcionalidad solo se acepta cuando:

1. Cumple todos los requisitos aplicables.
2. Pasan pruebas unitarias, integración y aceptación.
3. Pasan pruebas de permisos/ámbito y acceso negativo.
4. Pasan pruebas de regresión sobre módulos relacionados.
5. Las operaciones críticas tienen auditoría y manejo de error.
6. El esquema y los procedimientos respetan SP-Only, no ENUM y política JSON.
7. La interfaz es accesible y usable en los dispositivos acordados.
8. Las migraciones tienen plan de reversión y se probaron fuera de producción.
9. La documentación, trazabilidad y ADR están actualizadas.
10. Hay evidencia de pruebas y revisión de código.
11. El despliegue tiene runbook y rollback cuando corresponda.

---

# 11. Instrucción operativa para el agente de desarrollo

**No comenzar con migraciones masivas ni reemplazar el proyecto existente.** El primer trabajo técnico es Discovery:

1. Inspeccionar repositorio, ramas, estado Git, Laravel/PHP, paquetes, rutas, controladores, modelos, servicios, políticas y pruebas.
2. Inspeccionar MySQL: bases, tablas, PK/FK, índices, vistas, procedimientos, triggers, usuarios y grants, sin mostrar secretos.
3. Identificar usuarios canónicos ITNN y sus asignaciones vigentes.
4. Comparar cada requisito RI-REQ con lo existente y clasificarlo como `EXISTE`, `PARCIAL`, `FALTANTE`, `DUPLICADO`, `CONFLICTO` o `NO_VERIFICABLE`.
5. Entregar mapa de arquitectura real, ERD existente, diccionario de datos y matriz de brechas.
6. Proponer migraciones incrementales, procedimientos, permisos y pruebas; no aplicarlas a producción sin autorización.
7. Implementar una especificación a la vez mediante SDD.
8. Entregar archivos creados/modificados, comandos, resultados de pruebas y procedimiento de reversión.

El agente no debe afirmar que un requisito está implementado por encontrar una pantalla o una tabla con nombre parecido. Debe demostrar el comportamiento mediante pruebas.

---

# 12. Referencias y notas de validación

## 12.1 Fuentes internas utilizadas

- `Reto iguana mision instinto.pdf`, documento de 340 páginas. Fuente de la visión, flujos A/B/C, Tekí, niveles, microjuegos, telemetría, psicometría, convocatoria, operación, SP-Only, plantillas, documentos, riesgos y roadmap.
- `Especificación Maestra Consolidada - Reto Iguana ITNN.docx`, versión 1.0 del 5 de noviembre de 2026. Fuente de identidad, autenticación, RBAC, ámbitos, inscripciones longitudinales, reglas interplanteles, evidencia, evaluación, analítica y catálogo de entidades.
- `Documento Maestro SDD RI-SDD-001 v1.0` y `Constitución Técnica RI-CONST v1.0`, preparados el 12 de noviembre de 2026.
- Correcciones explícitas del responsable: Apache como servidor web; Director del ITNN como firmante institucional oficial; preservación de usuarios canónicos; límites de acceso por plantel; integridad de respuestas/evidencias.

## 12.2 Fuentes externas de verificación técnica/jurídica

- Laravel 13 Release Notes y política de soporte: https://laravel.com/framework/docs/13.x/releases. Laravel 13 fue publicado el 17 de marzo de 2026 y requiere PHP 8.3 o superior. La versión del servidor debe verificarse en el Discovery antes de implementar.
- Laravel 13 Deployment: https://laravel.com/framework/docs/deployment.
- GitHub Spec Kit: https://github.github.com/spec-kit/.
- Congreso del Estado de Nayarit, Legislación Estatal: https://congresonayarit.gob.mx/legislacion-estatal/. La página señala que el Periódico Oficial es la fuente oficial de publicación de ordenamientos y reporta actualización al 11 de noviembre de 2026.
- Congreso del Estado de Nayarit, aprobación de la nueva Ley de Protección de Datos Personales en Posesión de Sujetos Obligados: https://congresonayarit.gob.mx/aprueba-congreso-nueva-ley-de-proteccion-de-datos-personales-en-nayarit/.
- Ley General de Protección de Datos Personales en Posesión de Sujetos Obligados, Cámara de Diputados: https://www.diputados.gob.mx/LeyesBiblio/pdf/LGPDPPSO.pdf.

**Nota jurídica:** el Congreso informó la aprobación de la nueva ley estatal el 21 de mayo de 2026. Una fuente de consulta jurídica reporta su publicación en el Periódico Oficial el 1 de junio de 2026; esa fecha y el texto aplicable deben verificarse en la edición oficial del Periódico Oficial antes de aprobar avisos, consentimientos, transferencias y conservación. La página del Congreso advierte que la versión web es informativa y que el Periódico Oficial es la fuente oficial.

---

**Fin del Catálogo Integral de Requisitos RI-REQ-CAT-001 v1.1.**
