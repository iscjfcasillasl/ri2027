# Plan de Acción - PLA-053
# Planteles EMS Sólo Inscritos, Alta desde el Padrón y Diseño Compacto Global

---

## Metadatos del Plan de Acción
- **Identificador**: `PLA-053`
- **Versión**: `v1.0`
- **Fecha**: 2026-10-23
- **Agentes Responsables**: `orquestador` / `disenador-ui-ux` / `frontend-livewire-filament` / `backend-laravel` / `qa-tester`
- **Estado**: Completado
- **Planes base**: [`PLA-047`](../v47_simplificacion_visual_dashboard/plan_de_accion.md) / [`PLA-050`](../v50_normalizacion_direcciones_convocatoria_unica/plan_de_accion.md)

---

## 1. Contexto

El usuario pidió dos cosas:
1. Extender a **todas las páginas del sistema** el concepto compacto: menos paneles, encabezados proporcionados y menor cantidad de información, priorizando calidad sobre cantidad.
2. En **Planteles EMS**, mostrar únicamente los planteles inscritos en la convocatoria activa. El alta debe hacerse buscando primero en la vista normalizada del padrón y luego insertando en `convocatoria_planteles_participantes`; el formulario debe permitir buscar por código postal, subsistema y estado→municipio→localidad, y conservar/actualizar/agregar al director.

## 2. Objetivo

Convertir Planteles EMS en la vista operativa de participantes de la convocatoria y homogeneizar el diseño compacto en los módulos del dashboard.

## 3. Metas

1. Listado y KPIs de Planteles EMS calculados exclusivamente desde el pivote de la convocatoria activa.
2. Endpoint de búsqueda de planteles disponibles del padrón (no inscritos) con filtros CP/subsistema/estado/municipio/localidad.
3. Endpoint de inscripción con director: mantener el actual, actualizarlo o agregarlo; correo de activación.
4. UI compacta con modal plano de alta y sin estados/acciones redundantes.
5. Compactar 20 módulos + shell admin (21 vistas).
6. Pruebas y capturas.

## 4. Alcance

Controlador/vista/rutas de Planteles EMS, sus pruebas; 20 módulos del dashboard y `admin.blade.php`; estilos base de tarjetas/encabezados.

## 5. Fuera de alcance

Reescribir el resto de pantallas públicas, migraciones de datos y cambios al modelo de convocatoria.

## 6. Reglas aplicables

Diseño PLA-041/PLA-047, datos normalizados por asentamiento (PLA-050), sólo una convocatoria activa, histórico conservado, correo obligatorio al designar director y sin exponer credenciales.

## 7. Entregables

- Página Planteles EMS sólo con inscritos + modal **Agregar plantel**.
- Endpoints `disponibles` y `inscribir-participante`.
- 21 vistas compactadas (−30.8 % en el contenido de los módulos).
- [Captura de inscritos](docs/capturas/planteles-inscritos-2027.png) y [captura del modal](docs/capturas/planteles-agregar-2027.png).
- Pruebas y bitácora.

## 8. Implementación

- **Listado:** `index()` parte del pivote de la convocatoria activa (PROP/CONF) y une la vista normalizada, configuración y director. Filtros sobre inscritos; tabla sin columna de estado de inscripción.
- **Alta:** modal plano con CP, subsistema, estado→municipio→localidad y búsqueda. `GET /disponibles` devuelve hasta 30 planteles del padrón no inscritos, con catálogos en cascada y director actual. `POST /inscribir-participante` valida permiso, delega en `InscripcionPlantelConvocatoriaService` y `DirectorPlantelService`, y envía `ActivacionDirectorPlantelMailable`; si el correo falla conserva la inscripción y devuelve enlace de respaldo.
- **Director:** si el plantel ya tiene director se puede **mantener** o **actualizar/agregar**; el correo es obligatorio al designar.
- **Diseño compacto:** se redujeron 27 `ri-page-header`, KPIs redundantes (4→3), paneles anidados y textos introductorios en 20 módulos; el shell `admin.blade.php` también pasó a encabezados compactos. Se ajustaron tarjetas base (padding/sombra/radio) en el tema.
- **Compatibilidad:** se conservó la ruta legacy de inscripción; los IDs/JS/títulos que usan las pruebas se mantuvieron.

## 9. Pruebas

- Planteles EMS: 7 pruebas de seguridad/listado + 5 de alta/director = **12 passed / 188 assertions**.
- Diseño: `PantallasFaltantesTipografiaHeroiconsYRegistroFixTest | PlantillaGlobalNavegacionSpaTest | HomogeneizacionVisualConfiguracionTest` → 20/20.
- **Suite completa: 290 passed / 0 failed / 0 skipped (3,019 aserciones).**
- Verificación visual: tabla vacía con KPIs 0, botón **Agregar plantel** y modal con filtros CP/subsistema/estado/municipio/localidad.

## 10. Riesgos

| Riesgo | Mitigación |
|---|---|
| Correo fallido al inscribir | La inscripción se conserva y se devuelve enlace de respaldo. |
| Sin convocatoria activa | Listado vacío y alta responde 422. |
| Cambios de diseño en módulos con JS | Se conservaron IDs, `onclick` y textos de pruebas; smoke test de 20 módulos OK. |
| Duplicado de director | El servicio cierra/reactiva periodos y mantiene la exclusividad. |

## 11. Siguiente paso

1. Inscribir el primer plantel real desde el modal y verificar director/correo.
2. Revisar visualmente los módulos compactados en móvil.
3. Completar la compactación de pantallas públicas restantes.
