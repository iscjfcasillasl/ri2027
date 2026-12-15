<?php

declare(strict_types=1);

$resolverBinario = static function (string $envKey, array $candidatosFijos, array $patronesGlob = []): ?string {
    $configurado = trim((string) env($envKey, ''));
    if ($configurado !== '') {
        return $configurado;
    }

    foreach ($candidatosFijos as $ruta) {
        if (is_file($ruta)) {
            return $ruta;
        }
    }

    foreach ($patronesGlob as $patron) {
        $coincidencias = glob($patron);
        if (is_array($coincidencias) && $coincidencias !== []) {
            rsort($coincidencias, SORT_NATURAL);
            foreach ($coincidencias as $ruta) {
                if (is_file($ruta)) {
                    return $ruta;
                }
            }
        }
    }

    return null;
};

return [
    'binarios' => [
        'qpdf' => $resolverBinario(
            'RECONOCIMIENTOS_QPDF_BIN',
            [
                '/usr/bin/qpdf',
                '/usr/local/bin/qpdf',
                'C:\\Program Files\\qpdf\\bin\\qpdf.exe',
                'C:\\tools\\qpdf\\bin\\qpdf.exe',
            ],
            [
                'C:\\Program Files\\qpdf*\\bin\\qpdf.exe',
                'C:\\tools\\qpdf*\\bin\\qpdf.exe',
            ],
        ),
        'gs' => $resolverBinario(
            'RECONOCIMIENTOS_GS_BIN',
            [
                '/usr/bin/gs',
                '/usr/local/bin/gs',
                'C:\\Program Files\\gs\\bin\\gswin64c.exe',
                'C:\\tools\\gs\\bin\\gswin64c.exe',
            ],
            [
                'C:\\Program Files\\gs\\gs*\\bin\\gswin64c.exe',
                'C:\\tools\\gs\\gs*\\bin\\gswin64c.exe',
            ],
        ),
        'chrome' => $resolverBinario(
            'RECONOCIMIENTOS_CHROME_BIN',
            [
                '/usr/bin/chromium',
                '/usr/bin/chromium-browser',
                '/usr/bin/google-chrome',
                'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
                'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',
                'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
            ],
        ),
    ],

    'drm' => [
        'vectorizar' => filter_var(env('RECONOCIMIENTOS_DRM_VECTORIZAR', false), FILTER_VALIDATE_BOOLEAN),
        'timeout_qpdf_segundos' => (int) env('RECONOCIMIENTOS_QPDF_TIMEOUT', 30),
        'timeout_gs_segundos' => (int) env('RECONOCIMIENTOS_GS_TIMEOUT', 60),
        'timeout_chrome_segundos' => (int) env('RECONOCIMIENTOS_CHROME_TIMEOUT', 45),
    ],

    'colas' => [
        'documents' => (string) env('RECONOCIMIENTOS_QUEUE_DOCUMENTS', 'documents'),
        'notifications' => (string) env('RECONOCIMIENTOS_QUEUE_NOTIFICATIONS', 'notifications'),
    ],
];
