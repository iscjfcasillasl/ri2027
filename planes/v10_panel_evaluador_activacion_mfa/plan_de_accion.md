# Plan de Acción - PLA-010: Panel Comité Evaluador en Filament, Registro de Evaluadores, Activación con Contraseña Fuerte y MFA

**Identificador**: PLA-010  
**Versión**: v1.0  
**Fecha**: 2026-10-15  
**Agente Responsable**: `orquestador`  
**Agentes de Apoyo**: `backend-laravel`, `frontend-livewire-filament`, `seguridad`, `qa-tester`, `analista-funcional`  
**Estado**: Completado  

---

## 1. Contexto
Con la sala virtual cronometrada y el motor de analítica psicométrica completados (`PLA-008` y `PLA-009`), se requiere habilitar las herramientas operativas del Comité Evaluador en el panel administrativo Filament (`/admin`): auditoría de reactivos críticos, revisión colegiada de justificaciones y publicación oficial de resultados por eje temático. Asimismo, se formaliza el registro de docentes evaluadores por plantel, la generación unívoca de folios de participantes por evento, y el protocolo de activación de cuentas por enlace de confirmación con contraseñas seguras (8–14 caracteres alfanuméricos y especiales) y enrolamiento obligatorio en MFA.

---

## 2. Objetivo
1. Configurar en Filament (`/admin`) el panel de control del Comité Evaluador:
   - Auditoría masiva de reactivos críticos y revisión de justificaciones (`ReactivoAuditoriaResource`).
   - Gestión y registro de docentes evaluadores de los planteles (`EvaluadorPlantelResource`).
   - Dictamen y publicación oficial de resultados por eje temático (`PublicacionResultadosPage`).
2. Implementar la generación determinista de claves y folios de participante enlazada a un único estudiante por evento (`FOLIO-CONV2026-{CURP}`).
3. Informar y respaldar la contraseña oficial del Super Administrador: `IguanaAdmin2026!#TecNM`.
4. Desarrollar el flujo reactivo de confirmación y activación de cuenta por enlace (`/activar-cuenta/{token}`):
   - Creación de contraseña fuerte obligatoria (estrictamente entre 8 y 14 caracteres, mayúsculas, minúsculas, números y caracteres especiales).
   - Enrolamiento y validación obligatoria de MFA (TOTP RFC 6238) para la activación definitiva de la cuenta.

---

## 3. Metas
* **Meta 1 (Recursos Filament en /admin)**: Construir `ReactivoAuditoriaResource`, `EvaluadorPlantelResource` y `PublicacionResultadosPage` para Filament v5 en `App\Filament\Admin\`.
* **Meta 2 (Generador de Folio Unívoco)**: Implementar `RegistroParticipanteService` asegurando que el folio de participante sea único por estudiante y evento a lo largo de todas las fases.
* **Meta 3 (Servicio de Activación y Contraseñas Seguras)**: Desarrollar `ActivacionCuentaService` con validación estricta de regex para contraseñas de 8 a 14 caracteres alfanuméricos y símbolos especiales.
* **Meta 4 (Interfaz Livewire de Activación con MFA)**: Crear componente reactivo `ActivarCuenta` con checklist visual de seguridad y verificación TOTP en vivo.
* **Meta 5 (Certificación de Calidad)**: Elaborar suite de pruebas automatizadas aprobando el 100% de los flujos de activación, validación de contraseñas, MFA y publicación colegiada.

---

## 4. Alcance
* Migración `2026_01_01_000014_agregar_activacion_cuentas_y_folios_participantes.php`.
* Modelos `Docente.php`, `Asignatura.php` e `HistorialDocentePlantel.php`.
* Servicios `ActivacionCuentaService.php` y `RegistroParticipanteService.php`.
* Recursos Filament en `api/app/Filament/Admin/`:
  - `Resources/ReactivoAuditoriaResource.php` y su página `ListReactivosAuditoria.php`.
  - `Resources/EvaluadorPlantelResource.php` y sus páginas `ListEvaluadoresPlantel.php`, `CreateEvaluadorPlantel.php`.
  - `Pages/PublicacionResultadosPage.php` y su vista `resources/views/filament/admin/pages/publicacion-resultados-page.blade.php`.
* Componente Livewire `api/app/Livewire/ActivarCuenta.php` y vista `activar-cuenta.blade.php`.
* Ruta `/activar-cuenta/{token}` en `routes/web.php`.
* Pruebas automatizadas `tests/Feature/PanelEvaluadorYActivacionMfaTest.php`.

---

## 5. Fuera de Alcance
* Módulos de InnovaTec (proyectos y prototipos).
* Integración con proveedores SMS de pago (se emplea TOTP estándar RFC 6238 compatible con apps autenticadoras y código de recuperación).

---

## 6. Reglas Aplicables
1. **Cero claves autoincrementales**: Identificadores naturales y códigos descriptivos.
2. **Cero ENUMs**: Uso de catálogos para estados y roles (`DOC_EVAL`, `ADM`, etc.).
3. **Cero contraseñas en texto plano**: Hasheo con Bcrypt (12 rounds).
4. **Política de Contraseña Fuerte**: Longitud exacta entre 8 y 14 caracteres, requiriendo al menos una mayúscula, una minúscula, un dígito numérico y un símbolo especial (`@$!%*?&#^._-`).
5. **Enrolamiento Obligatorio de MFA**: Ninguna cuenta nueva queda confirmada hasta verificar su primer código TOTP.
6. **Folio Único por Evento**: Un alumno no puede poseer más de un folio por convocatoria (`FOLIO-CONV2026-{CURP}`).

---

## 7. Entregables
1. Migración `2026_01_01_000014_agregar_activacion_cuentas_y_folios_participantes.php`
2. Modelos `Docente.php`, `Asignatura.php`, `HistorialDocentePlantel.php` y actualizaciones a `User.php`, `Reactivo.php`.
3. Servicios `ActivacionCuentaService.php` y `RegistroParticipanteService.php`.
4. `App/Filament/Admin/Resources/ReactivoAuditoriaResource.php` y `ListReactivosAuditoria.php`.
5. `App/Filament/Admin/Resources/EvaluadorPlantelResource.php`, `ListEvaluadoresPlantel.php` y `CreateEvaluadorPlantel.php`.
6. `App/Filament/Admin/Pages/PublicacionResultadosPage.php` y `publicacion-resultados-page.blade.php`.
7. `App/Livewire/ActivarCuenta.php` y `resources/views/livewire/activar-cuenta.blade.php`.
8. Enlace de activación integrado en `RegistroAspirante.php` y `InscripcionDirectorResource.php`.
9. `tests/Feature/PanelEvaluadorYActivacionMfaTest.php` (7 pruebas pasando al 100%).

---

## 8. Implementación
1. **Credenciales del Super Administrador**:
   - Cuenta: `admin_service@nortenayarit.tecnm.mx`
   - Contraseña Segura: `IguanaAdmin2026!#TecNM`
   - Clave Base32 TOTP: `JBSWY3DPEHPK3PXP`
   - Código de Respaldo: `REC-2026-IGUANA-ADM`
2. **Panel de Control Filament (/admin)**:
   - Configuración de `ReactivoAuditoriaResource` con filtros para reactivos críticos ($\text{error} \ge 75\%$), modal de revisión colegiada de justificaciones, y acciones individuales y en lote (`Aprobar`, `En Revisión`, `Dar de Baja`).
   - Configuración de `EvaluadorPlantelResource` con formulario de registro por plantel, creación atómica de persona, docente, historial de plantel, cuenta `DOC_EVAL` y generación automática de enlace de activación.
   - Configuración de `PublicacionResultadosPage` con tarjetas interactivas por eje de conocimiento (`MAT`, `FIS`, `QUI`, `BIO`, `ADM`), métricas agregadas, tabla de participantes con folios únicos y botón colegiado de publicación oficial.
3. **Flujo de Activación y Contraseña Fuerte**:
   - Ruta `/activar-cuenta/{token}` servida por Livewire con validación en tiempo real de longitud (8-14 caracteres), mayúsculas, minúsculas, números y caracteres especiales.
   - Configuración de MFA con código QR / secreto Base32 y verificación obligatoria de 6 dígitos antes de habilitar la cuenta y mostrar el código de recuperación.

---

## 9. Pruebas
- Suite `tests/Feature/PanelEvaluadorYActivacionMfaTest.php` ejecutada: 7 pruebas exitosas, 42 aserciones.
- Suite global completa: 38 pruebas exitosas, 289 aserciones en toda la plataforma.

---

## 10. Riesgos
- **Riesgo**: Que los usuarios ingresen contraseñas de longitud mayor a 14 caracteres o no reconozcan el teclado de su dispositivo autenticador.
  - **Mitigación**: Checklist visual dinámico en la vista Livewire indicando con iconos de color cada uno de los 5 requisitos de contraseña y tolerancia de $\pm 1$ ventana de 30 segundos en TOTP.

---

## 11. Siguiente paso
- Preparar los escenarios de simulación de alta concurrencia con K6 para el día del examen oficial y afinar las plantillas de emisión de diplomas y reconocimientos oficiales con código QR.

