# Plan de Acción - Versión v68: Corrección de Diseño Visual en Modales, Carga Reactiva de Coordinadores y Restricción Estricta por Plantel de Adscripción

## 1. Contexto
En las interfaces operativas del panel institucional se presentaron deficiencias visuales y de ciclo de vida en dos componentes críticos:
1. En el **Modal de Edición de Alumnos Sustentantes** (`seccion_alumnos.blade.php`), el botón de acción principal ("Guardar Cambios") carecía de clases canónicas del sistema de diseño institucional, provocando que se renderizara como un recuadro blanco sin contraste, además de presentar un encabezado sin la estructura oficial de títulos de Reto Iguana.
2. En el módulo de **Coordinadores de Plantel** (`seccion_coordinadores.blade.php`), el padrón se quedaba en estado de carga permanente ("Cargando padrón de coordinadores...") debido a que la llamada asíncrona estaba sujeta al evento `DOMContentLoaded`, el cual no se dispara cuando los módulos son inyectados vía AJAX por el menú lateral (`cargarModuloAsincrono`). Asimismo, el botón de cabecera "Designar Coordinador" presentaba problemas de contraste y visibilidad.
3. El usuario estableció la regla de negocio estricta: los coordinadores **solo pueden ser agregados y designados a su plantel de adscripción vía el Director del Plantel o un Super Administrador**. Los directores no deben poder designar coordinadores en planteles ajenos y su selector debe estar bloqueado a su CCT asignado.

## 2. Objetivo
Homogeneizar el diseño visual de los modales y botones del sistema conforme a la norma `docs/sistema-diseno-visual.md` (`theme-default.css`), resolver la inicialización inmediata del padrón de coordinadores eliminando el spinner infinito, e implementar la restricción estricta de adscripción institucional (ABAC) para la designación de coordinadores por Directores y Super Administradores.

## 3. Metas
- [x] Incorporar el accesor canónico `clave_plantel_asignada` en `App\Models\User` resolviendo dinámicamente desde vistas oficiales (`vw_historial_directores_plantel`, `vw_plantel_coordinadores_coordinador`).
- [x] Corregir el diseño del modal `#modalEditarAlumnoParticipante` en `seccion_alumnos.blade.php` con clases `ri-btn ri-btn-primary`, `ri-btn ri-btn-outline`, `ri-input`, `ri-label`, cabecera formal institucional y contraste accesible WCAG 2.1 AA.
- [x] Eliminar el spinner infinito en `seccion_coordinadores.blade.php` ejecutando la carga inmediatamente tanto en cargas estáticas como dinámicas por AJAX.
- [x] Corregir la botonera de cabecera en `seccion_coordinadores.blade.php` usando `ri-btn ri-btn-primary` y restringir su visibilidad exclusivamente a roles autorizados (`DIR_PLANT`, `DIR_EMS`, `ADM`, `SUPER_ADMIN`).
- [x] En el modal `#modalDesignarCoordinador`, preseleccionar y bloquear el plantel si el usuario es Director de Plantel; permitir selección libre si es Super Admin.
- [x] Blindar `CoordinadorPlantelController::designar()` y `concluir()` rechazando con HTTP 403 a cualquier rol no facultado o intento de un director de operar en otro plantel.
- [x] Mantener 100% verde las suites de pruebas y el guard `AccesoDatosSpOnlyTest`.

## 4. Alcance
- `api/app/Models/User.php`
- `api/app/Http/Controllers/CoordinadorPlantelController.php`
- `api/resources/views/dashboard/modulos/seccion_alumnos.blade.php`
- `api/resources/views/dashboard/modulos/seccion_coordinadores.blade.php`
- `tests/Feature/CoordinadoresPermisosYDisenoVisualTest.php`

## 5. Fuera de alcance
- Modificación del esquema de contraseñas o tokens de activación.
- Módulos de InnovaTec (prohibido por Regla 10).

## 6. Reglas aplicables
- Regla 4: Dominio 100% en español.
- Regla 5: Contraseñas seguras mediante hash criptográfico.
- Regla 6: Identidad basada en `personas.curp`.
- Regla 7: Preservación histórica en cambios de periodo.
- Norma PLA-041 (`docs/sistema-diseno-visual.md`): Cero estilos hexadecimales sueltos en línea; uso de `ri-btn`, `ri-input`, `ri-card`, `ri-badge`.
- Regla 11: Auto-invocación de `harness-loop` ante cualquier discrepancia en el baseline de acceso a datos.

## 7. Entregables
1. `User.php` con accesor `clave_plantel_asignada` soportado en vistas.
2. `seccion_alumnos.blade.php` con modal de edición estilizado según tokens oficiales ITNN.
3. `seccion_coordinadores.blade.php` con carga inmediata, botón estilizado y formulario acotado por adscripción.
4. `CoordinadorPlantelController.php` blindado para directores y administradores.
5. Suite de pruebas `CoordinadoresPermisosYDisenoVisualTest.php` al 100% OK.

## 8. Implementación
1. Implementar `getClavePlantelAsignadaAttribute()` en `User.php` consultando `vw_historial_directores_plantel` y `vw_plantel_coordinadores_coordinador`.
2. En `seccion_alumnos.blade.php`:
   - Rediseñar `#modalEditarAlumnoParticipante` con cabecera sólida Teal/Oro, iconos alineados, `ri-btn ri-btn-primary` para "Guardar Cambios" y `ri-btn ri-btn-outline` para "Cancelar".
3. En `seccion_coordinadores.blade.php`:
   - Invocar directamente `cargarListadoCoordinadores()` y `cargarPlantelesParaSelectCoordinador()`.
   - Modificar el botón de cabecera con `@if($puedeDesignar)` y clase `ri-btn ri-btn-primary`.
   - Si `$esDirectorEms`, fijar el valor de `#coord_clave_plantel` al plantel del director y bloquear el campo con un aviso visual de adscripción institucional.
4. En `CoordinadorPlantelController.php`:
   - Validar que solo `SUPER_ADMIN`, `ADM`, `DIR_PLANT` y `DIR_EMS` puedan designar y concluir.
   - Forzar que para directores la `clave_plantel` coincida obligatoriamente con su adscripción.

## 9. Pruebas
- Prueba unitaria/funcional de resolución de `clave_plantel_asignada`.
- Prueba de restricción ABAC: Director intentando designar en otro plantel recibe HTTP 403.
- Prueba de rol no autorizado (docente o alumno) intentando designar recibe HTTP 403.
- Prueba de Super Admin designando exitosamente en cualquier plantel.
- Prueba de carga del padrón de coordinadores sin depender de `DOMContentLoaded`.
- Verificación de guard `AccesoDatosSpOnlyTest`.

## 10. Riesgos
- Directores que tengan más de un registro histórico en planteles: mitigado filtrando estrictamente por `codigo_estado = 'ACT'`.

## 11. Siguiente paso
Implementar los cambios de código, ejecutar las pruebas automatizadas y registrar en `planes/bitacora.md`.
