# Plan de Acción - PLA-042
# Explorador del Workspace y Análisis de Cambios de Archivos (estilo VS Code)

---

## Metadatos del Plan de Acción
- **Identificador**: `PLA-042`
- **Versión**: `v1.0`
- **Fecha**: 2026-10-22
- **Agentes Responsables**: `orquestador` / `frontend-livewire-filament` / `backend-laravel` / `qa-tester`
- **Estado**: Completado (2026-10-22)
- **Documentación asociada**: [`docs/explorador-workspace.md`](../../docs/explorador-workspace.md)

---

## 1. Contexto

El usuario solicitó **un componente para visualizar toda la estructura del proyecto
(workspace) y analizar los cambios de los archivos editados, como si fuera VS Code**.
El proyecto no está bajo control de versiones, por lo que no existía ninguna vista de
árbol, estado de archivos ni diff integrada a la plataforma; la única forma de auditar
cambios era revisar reportes y fechas de modificación del sistema de archivos.

## 2. Objetivo

Entregar una herramienta integrada a la plataforma (Livewire + Blade + Tailwind) que
inventaríe el workspace, capture instantáneas del estado de los archivos y permita
navegar el árbol y analizar cambios (nuevo/modificado/eliminado) con diff unificado,
respetando el sistema de diseño, la seguridad y el control de acceso institucional.

## 3. Metas

1. Árbol del workspace con expansión bajo demanda y búsqueda por ruta.
2. Motor de instantáneas (manifest + SHA-256 + blobs de texto) con histórico.
3. Detección de archivos `A`/`M`/`D` y resumen por instantánea.
4. Visor de código con numeración de líneas y diff unificado estilo git (`@@`, `+`, `−`).
5. Panel de archivos recientes (mtime) para auditar la sesión de trabajo.
6. Acceso restringido a `SUPER_ADMIN`/`ADM`, sólo lectura, `.env` enmascarado y
   directorios pesados excluidos.
7. Pruebas automatizadas y documentación.

## 4. Alcance

- Servicio `ExploradorWorkspaceService` (inventario, instantáneas, cambios, diff).
- Servicio `DiffService` (LCS con matriz empaquetada, límites de seguridad).
- Comando `retoiguana:workspace:instantanea` (+ `--listar`).
- Componente Livewire `App\Livewire\Workspace\ExploradorWorkspace` + vistas y layout.
- Ruta `GET /workspace` (autenticada) y configuración `config/workspace.php`.
- Pruebas: `tests/Feature/ExploradorWorkspaceTest.php`, `tests/Unit/DiffServiceTest.php`.
- Documentación `docs/explorador-workspace.md`, entrada en bitácora y README.

## 5. Fuera de alcance

- Edición de archivos desde la interfaz (la herramienta es de sólo lectura).
- Integración con git/instalación de VCS o recuperación de contenido anterior a la
  primera instantánea (el proyecto no estaba versionado).
- Resaltado de sintaxis avanzado por lenguaje y vista side-by-side (mejora futura).
- Cambios al modelo de datos o reglas de negocio.

## 6. Reglas aplicables

- Sistema de diseño PLA-041 (`docs/sistema-diseno-visual.md`): colores por tokens,
  tipografía Inter/Montserrat, sin hex ad-hoc en vistas de interfaz.
- Seguridad: acceso por rol, doble guarda (middleware + componente), `.env`
  enmascarado, sin escritura sobre el proyecto.
- AGENTS.md: dominio en español, sin módulos de InnovaTec, plan versionado y bitácora.

## 7. Entregables

1. `api/app/Services/Workspace/DiffService.php`
2. `api/app/Services/Workspace/ExploradorWorkspaceService.php`
3. `api/app/Console/Commands/InstantaneaWorkspaceCommand.php`
4. `api/app/Livewire/Workspace/ExploradorWorkspace.php`
5. `api/resources/views/livewire/workspace/{explorador-workspace,partial-arbol,partial-resultado}.blade.php`
6. `api/resources/views/components/layouts/workspace.blade.php`
7. `api/config/workspace.php` + ruta `GET /workspace`
8. `api/tests/Feature/ExploradorWorkspaceTest.php`, `api/tests/Unit/DiffServiceTest.php`
9. `docs/explorador-workspace.md`, este plan y bitácora PLA-042.
10. Corrección del handler global de excepciones: los HTTP 403/404 ya no se convierten
    en 500 (y el invitado se redirige a `/login`).

## 8. Implementación

1. **Inventario**: recorrido recursivo con iterator filtrando exclusiones, sin seguir
   enlaces simbólicos; metadatos (tamaño, mtime) para todos y SHA-256 <= 2 MB.
2. **Instantáneas**: `storage/app/workspace/snapshots/<id>/{meta,manifest}.json` +
   `blobs/<hash>.txt` (sólo texto <= 512 KB; `.env*` enmascarado). Escritura atómica
   con `rename` y etiqueta/slug único.
3. **Estado**: comparación tamaño → mtime → hash; índice de cambios por instantánea;
   altas y bajas calculadas contra el manifest.
4. **Diff**: LCS con matriz de direcciones empaquetada en string, contexto de 3 líneas,
   hunks `@@`; límite de 1,200 líneas por lado y *fallback* de comparación simplificada
   para archivos grandes (se avisa en la interfaz).
5. **UI**: layout oscuro institucional con tokens; árbol recursivo Livewire, pestañas
   Árbol/Cambios/Recientes, búsqueda, visor de código y diff coloreado; botones para
   crear instantánea y refrescar inventario.
6. **Seguridad**: rol obligatorio, `WORKSPACE_EXPLORADOR` como interruptor, `.env`
   enmascarado, exclusión de dependencias/build/storage/respaldos y corrección del
   handler global para respetar códigos HTTP legítimos.
7. **Línea base**: se creó la instantánea `Línea base PLA-042 · explorador del workspace`
   con 845 archivos inventariados (247.7 MB, 1.9 s).

## 9. Pruebas

- `npm run build` → OK (Tailwind incluye las utilidades del nuevo componente).
- `php artisan test --filter='DiffServiceTest|ExploradorWorkspaceTest'` → **13/13**.
- Suite completa del proyecto → **233 passed / 0 failed / 0 skipped** (~73 s).
- Verificación funcional con el workspace real: instantánea 845 archivos, resumen
  `845 iguales / 0 M / 0 A / 0 D`, listado de raíz correcto y 100 archivos recientes.
- Control de acceso probado: invitado → `/login`, alumno → 403, admin → 200.

## 10. Riesgos

| Riesgo | Mitigación / estado |
|---|---|
| No hay contenido previo a la primera instantánea | Documentado (§2 guía y aviso en la UI); se creó línea base y se recomienda capturar por plan. |
| Coste de inventariar proyectos grandes | Exclusiones + metadatos y hash acotado; 845 archivos en ~1.9 s; caché por instancia. |
| Fuga de secretos por el visor | `.env*` enmascarado antes de almacenar y de mostrar; acceso sólo a roles técnicos. |
| Exposición del código en producción | Interruptor `WORKSPACE_EXPLORADOR=false` y acceso por rol; recomendado dejarlo deshabilitado fuera de local. |
| Crecimiento del almacén de instantáneas | Blobs content-addressed (sin duplicados); se puede vaciar `storage/app/workspace`. |

## 11. Siguiente paso

1. Revisar la herramienta en `http://localhost/retoiguana/api/public/workspace`
   (rol `ADM`/`SUPER_ADMIN`) y crear una instantánea al cerrar cada plan.
2. Siguiente iteración opcional: vista side-by-side, resaltado de sintaxis, filtros por
   tipo de archivo y exportación del diff a texto/Markdown.
3. Mantener en CI: `php artisan test` (incluye las pruebas del explorador) y `npm run build`.
