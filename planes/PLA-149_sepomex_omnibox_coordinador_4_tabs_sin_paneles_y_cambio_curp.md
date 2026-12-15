# Plan de Acción PLA-149: Buscador SEPOMEX Omnibox en Un Solo Input, Modal de Coordinadores en 4 Pestañas Sin Paneles Anidados y Cambio Libre de Persona / CURP

- **Identificador:** `PLA-149`
- **Versión:** `1.0`
- **Fecha:** `2026-11-20`
- **Agentes Participantes:** `orquestador`, `idea-to-prompt`, `disenador-ui-ux`, `frontend-livewire-filament`, `backend-laravel`, `qa-tester`, `harness-loop`.

---

## 1. Especificación Optimizada (`/idea-to-prompt` · Arquitectura de 6 Pilares)

### Pilar 1 — Rol y Objetivo de Ingeniería
Actuar como Arquitecto Frontend/Backend Laravel 13 + Diseñador UI/UX Institucional de **Reto Iguana ITNN** para evolucionar el componente oficial `<x-buscador-domicilio-sepomex>`, racionalizar el modal de Coordinadores EMS en 4 pestañas limpias libres de paneles anidados redundantes, resolver el bug de visibilidad CSS en resultados SEPOMEX e insignias `.ri-badge.hidden`, y garantizar el relevo o corrección sin bloqueo de la persona/CURP del coordinador ante cualquier edición, ratificación o conflicto.

### Pilar 2 — Contexto del Sistema y Diagnóstico Causa-Raíz
1. **SEPOMEX multi-campo y lista invisible:** El componente `<x-buscador-domicilio-sepomex>` (y el bloque equivalente en Plantel EMS) desplegaba 2 selectores de Estado/Municipio más un cuadro gris anidado, y las clases utilitarias nuevas no compiladas impedían visualizar el listado de resultados aunque el contador indicara `40 asentamiento(s) encontrado(s)`.
2. **Sobrecarga vertical en Paso 2 de Coordinadores:** Mezclar CURP, Identidad y Domicilio en una sola pestaña (`CURP, Identidad y Domicilio`) obligaba a hacer scroll interno dentro del modal y duplicaba contenedores tipo caja sobre caja.
3. **Colisión de cascada CSS (Tailwind v4 `@layer utilities` vs `theme-default.css`):** Las reglas no encapsuladas `.ri-badge { display: inline-flex; }` sobrescribían `.hidden { display: none; }`, manteniendo visible la insignia `IDENTIDAD VERIFICADA (PROTEGIDA)` simultáneamente con la alerta roja de CURP de estudiante.
4. **Bloqueo operativo de `coord_curp`:** `prepararEdicionCoordinador()` forzaba `coord_curp.readOnly = true` y omitía actualizar `#coord_curp_counter` (`0 / 18`), impidiendo sustituir la CURP cuando el registro presentaba conflicto o se requería relevar al coordinador.

### Pilar 3 — Requisitos Funcionales y No Funcionales
1. **Omnibox SEPOMEX en un solo input (`<x-buscador-domicilio-sepomex>` + `CatalogoPostalService`):**
   - Único campo de texto sin `<select>` visibles ni paneles grises anidados.
   - Búsqueda por C.P. (`63600` o prefijo 2–4 dígitos) o por segmentos separados por coma: `"Localidad, Municipio"` o `"Localidad, Municipio, Estado"` (ej. `Centro, Tepic, Nayarit`).
   - Dropdown visible `.ri-sepomex-results` / `.ri-sepomex-item` estilizado explícitamente en `theme-default.css` y reconstruido con Vite + `retoiguana:publicar-tema`.
2. **Modal Coordinadores en 4 Pestañas (`1. Plantel`, `2. CURP e Identidad`, `3. Domicilio`, `4. Contacto y Oficio`):**
   - Separación limpia de Identidad (Paso 2) y Domicilio SEPOMEX + Calle/Números (Paso 3).
   - Validación RENAPO/elegibilidad de Paso 2 exigida al avanzar a Paso 3 o Paso 4.
3. **Minimización de Paneles Anidados:**
   - Eliminación de recuadros grises `p-4/p-5 rounded-2xl bg-slate-50 border` innecesarios en `seccion_coordinadores.blade.php`, `buscador-domicilio-sepomex.blade.php`, `seccion_directorio_ems.blade.php`, `seccion_perfil.blade.php` y `seccion_alumnos.blade.php`.
4. **Cambio Libre de Persona y CURP en Coordinadores:**
   - Mantener `#coord_curp` editable en consulta, ratificación y ante cualquier conflicto de CURP (alumno, formato RENAPO, traslado o error del servidor).
   - Botón explícito **`Cambiar persona / CURP`** (`#btnCambiarCurpCoord` -> `habilitarCambioPersonaCoordinador()`) que desbloquea, limpia campos/domicilio/badges y enfoca `#coord_curp`.
   - Sincronización inmediata del contador `#coord_curp_counter` (`18 / 18`) y prioridad global `.hidden { display: none !important; }` en `theme-default.css`.

### Pilar 4 — Restricciones Absolutas del Proyecto
- Cero `AUTO_INCREMENT`, cero `ENUM`, cero JSON relacional, 100 % español, cero contraseñas en texto plano, cero InnovaTec.
- Cero exposición de nombres de vistas/SPs/triggers en UI (`Regla #15`).
- Cero deuda en `AccesoDatosSpOnlyTest`.
- 100 % CSP/XSS-safe (sin `innerHTML` no escapado en `sepomex-unificado.js`).

### Pilar 5 — Plan de Implementación por Archivos
1. `api/app/Services/CatalogoPostalService.php`: parser estructurado por comas en `buscarUbicacionesUnificadas()`.
2. `api/resources/css/themes/theme-default.css`: estilos `.ri-sepomex-results`, `.ri-sepomex-item` y prioridad global `.hidden, [hidden]`.
3. `api/resources/views/components/buscador-domicilio-sepomex.blade.php` y `api/public/js/core/sepomex-unificado.js`: omnibox de un solo input sin selects ni paneles.
4. `api/resources/views/dashboard/modulos/seccion_coordinadores.blade.php` y `api/public/js/modulos/coordinadores.js`: 4 pestañas, superficie plana, `#btnCambiarCurpCoord`, `habilitarCambioPersonaCoordinador()`, contador CURP sincronizado y `coord_curp` siempre editable.
5. `api/resources/views/dashboard/modulos/seccion_directorio_ems.blade.php` y `api/public/js/modulos/directorio-ems.js`: unificación a omnibox sin recuadro gris ni selects visibles (preservando compatibilidad de IDs para pruebas previas).
6. `api/resources/views/dashboard/modulos/seccion_perfil.blade.php` y `api/resources/views/dashboard/modulos/seccion_alumnos.blade.php`: retiro de paneles grises redundantes y limpieza de manejador CP obsoleto.

### Pilar 6 — Criterios de Aceptación y Pruebas Automatizadas
- Suite `Pla149SepomexOmniboxCoordinador4TabsYCambioCurpTest.php` verificando:
  1. `<x-buscador-domicilio-sepomex>` en un solo input (0 `<select>`, `.ri-sepomex-results`).
  2. Búsqueda estructurada backend por C.P. (`63600`) y por comas (`Localidad, Municipio, Estado`).
  3. Modal Coordinadores con 4 pestañas (`coordWizardPanel1`..`4`), sin paneles grises anidados, con `#btnCambiarCurpCoord` y sin `curpEl.readOnly = true`.
  4. Prioridad CSS `.hidden` y clases `.ri-sepomex-results` publicadas en `api/public/css/theme-default.css`.
- Regresión en verde contra `Pla148`, `Pla147`, `Pla134`, `Pla140`, `PlantelesEmsCpAsentamientoTest`, `GestionPlantelesEmsSp3nfTest` y `AccesoDatosSpOnlyTest`.
