# Explorador del Workspace (PLA-042)

Herramienta de desarrollo integrada a la plataforma que permite **ver la estructura
completa del proyecto** y **analizar los cambios de los archivos editados** al estilo
de VS Code (árbol + visor de código + diff unificado), sin abrir un editor ni una
terminal.

- **URL**: `http://localhost/retoiguana/api/public/workspace`
- **Acceso**: usuarios autenticados con rol `SUPER_ADMIN` o `ADM`.
- **Naturaleza**: **sólo lectura**. Nunca modifica archivos del proyecto; su único
  almacén propio es `api/storage/app/workspace`.
- **Rutas y exclusiones**: se inventaría la raíz del workspace (`retoiguana/`)
  excluyendo `vendor`, `node_modules`, `api/storage`, `api/public/build`, `.git` y
  `respaldos/`.

---

## 1. Qué muestra

| Panel | Contenido |
|---|---|
| **Árbol** | Directorios y archivos con estado `M` (modificado), `A` (agregado), `D` (eliminado) respecto a la instantánea seleccionada; expansión bajo demanda; búsqueda por ruta. |
| **Cambios** | Lista plana de todos los archivos con diferencias frente a la instantánea (ruta, estado, tamaño, fechas). |
| **Recientes** | Archivos con fecha de modificación en las últimas 72 h, ordenados de más reciente a más antiguo (útil para auditar la sesión de trabajo). |
| **Visor** | Código con numeración de líneas, aviso de binarios/archivos grandes y pestaña **Diff** con hunks `@@`, líneas `+`/`−` y conteo de cambios. |

La cabecera muestra la instantánea activa, el resumen (`M/A/D`, total de archivos
inventariados) y los botones **Nueva instantánea** y **Refrescar**.

## 2. Instantáneas (línea base de comparación)

Los cambios se calculan contra una **instantánea**: una captura del inventario del
workspace (ruta, tamaño, fecha y SHA-256 de cada archivo; los archivos de texto se
guardan en un almacén de blobs comprimido por contenido).

- Crear desde la interfaz con el botón **Nueva instantánea** (etiqueta opcional).
- Crear desde consola:

```powershell
cd api
php artisan retoiguana:workspace:instantanea "Cierre de sprint" --origen=plan
php artisan retoiguana:workspace:instantanea --listar
```

- Se conservan todas las instantáneas: puedes cambiar entre ellas en el selector
  superior para comparar el estado actual contra cualquier momento capturado.

### Limitación importante

El proyecto no estaba bajo control de versiones (git) al momento de construir esta
herramienta, por lo que **no existe contenido previo recuperable para los archivos
editados antes de la primera instantánea**. Esos archivos:

- aparecen en **Recientes** con su fecha de modificación (auditoría objetiva), y
- se muestran con su contenido actual en el visor,

pero su diff sólo puede calcularse contra instantáneas creadas después. Se creó una
instantánea inicial (**"Línea base PLA-042 · explorador del workspace"**) como punto
de partida para todas las comparaciones siguientes. Recomendación: crear una
instantánea al cerrar cada plan de acción.

## 3. Seguridad y privacidad

- Sólo roles `SUPER_ADMIN` / `ADM` (doble control: middleware de sesión + guarda en
  el propio componente; el 403 ya no se degrada a 500).
- Los archivos `.env*` se **enmascaran** (`KEY="••••••••"`) tanto en pantalla como en
  la instantánea almacenada: los valores sensibles nunca se guardan ni se muestran.
- Se omiten binarios y archivos mayores a 512 KB en el visor; el hash se calcula
  hasta 2 MB.
- El inventario excluye dependencias, build, storage, `.git` y respaldos SQL.
- Interruptor maestro: `WORKSPACE_EXPLORADOR=false` en `.env` deshabilita la ruta
  (404). Configuración completa en `api/config/workspace.php`.

## 4. Arquitectura

| Pieza | Archivo |
|---|---|
| Componente Livewire | `api/app/Livewire/Workspace/ExploradorWorkspace.php` |
| Vista principal | `api/resources/views/livewire/workspace/explorador-workspace.blade.php` |
| Árbol recursivo / filas | `api/resources/views/livewire/workspace/partial-{arbol,resultado}.blade.php` |
| Layout (shell oscuro institucional) | `api/resources/views/components/layouts/workspace.blade.php` |
| Motor de inventario, instantáneas y diffs | `api/app/Services/Workspace/ExploradorWorkspaceService.php` |
| Motor de diff unificado (LCS) | `api/app/Services/Workspace/DiffService.php` |
| Comando de instantáneas | `api/app/Console/Commands/InstantaneaWorkspaceCommand.php` |
| Configuración | `api/config/workspace.php` |
| Ruta | `api/routes/web.php` → `GET /workspace` (`workspace.explorador`) |

## 5. Pruebas

```powershell
cd api
php artisan test --filter='DiffServiceTest|ExploradorWorkspaceTest'
```

Cobertura: control de acceso (invitado → login, alumno → 403, admin → 200), creación de
instantáneas, detección de altas/bajas/modificaciones, enmascarado de `.env` (incluido el
blob almacenado), diff de archivo modificado y de altas/bajas, exclusiones y búsqueda.

## 6. Mantenimiento

- Si cambias la estructura de directorios, ajusta `exclusiones` en
  `api/config/workspace.php`.
- Las instantáneas viven en `api/storage/app/workspace/snapshots/` y los blobs en
  `.../blobs/`; puedes vaciar el directorio para liberar espacio (se pierde el
  histórico de comparación, no los archivos del proyecto).
- `api/storage/app/workspace` debe permanecer fuera de control de versiones
  (ya excluido en `api/.gitignore`).
