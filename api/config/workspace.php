<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Explorador del Workspace (PLA-042)
|--------------------------------------------------------------------------
| Configuración del componente de desarrollo que permite visualizar la
| estructura del proyecto y analizar los cambios de archivos respecto a
| una instantánea (snapshot), al estilo de VS Code.
|
| Sólo disponible para roles de administración técnica y pensado para el
| entorno local; es de SOLO LECTURA (nunca escribe en los archivos del
| proyecto, únicamente en su almacén interno de instantáneas).
*/

return [

    // Interruptor maestro del explorador (desactivado por defecto en producción por seguridad · PLA-144).
    'habilitado' => (bool) env('WORKSPACE_EXPLORADOR', false),

    // Roles autorizados (codigo_rol de cuentas_acceso).
    'roles' => ['SUPER_ADMIN', 'ADM'],

    // Raíz del workspace: por defecto la carpeta que contiene a api/ (retoiguana/).
    'raiz' => env('WORKSPACE_RAIZ', dirname(base_path())),

    // Almacén interno de instantáneas y blobs (fuera del árbol visible).
    'almacen' => storage_path('app/workspace'),

    // Prefijos/patrones de rutas excluidas del inventario (rutas relativas a la raíz).
    'exclusiones' => [
        '.git',
        'api/vendor',
        'api/node_modules',
        'api/storage',
        'api/public/build',
        'api/.phpunit.result.cache',
        'ejemplo/vendor',
        'ejemplo/node_modules',
        'ejemplo/storage',
        'respaldos',
        'node_modules',
        'vendor',
    ],

    // Tamaño máximo de archivo cuyo contenido se muestra/diffea (bytes).
    'max_bytes_contenido' => 512 * 1024,

    // Tamaño máximo de archivo al que se le calcula hash de contenido (bytes).
    'max_bytes_hash' => 2 * 1024 * 1024,

    // Límite de líneas por lado para calcular diff (evita consumo excesivo).
    'max_lineas_diff' => 1200,

    // Límite de resultados de búsqueda.
    'max_resultados_busqueda' => 200,

    // Ventana de "archivos editados recientemente" (horas).
    'horas_recientes' => 72,

    // Extensiones consideradas binarias (no se muestra su contenido).
    'extensiones_binarias' => [
        'png', 'jpg', 'jpeg', 'gif', 'webp', 'ico', 'bmp', 'tif', 'tiff',
        'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'zip', 'rar', '7z',
        'gz', 'tar', 'exe', 'dll', 'so', 'dylib', 'bin', 'sqlite', 'db',
        'mp3', 'mp4', 'wav', 'ogg', 'webm', 'mov', 'avi', 'woff', 'woff2',
        'ttf', 'eot', 'otf', 'wdp', 'pyc', 'phar', 'jar',
    ],

    // Claves de .env cuyo valor se enmascara al mostrar/diffear.
    'claves_sensibles' => '/(PASS|SECRET|TOKEN|KEY|CREDENTIAL|AUTH)/i',
];
