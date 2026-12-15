<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

echo "--- CONVOCATORIAS ---\n";
echo json_encode(DB::table('convocatorias')->get(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";

echo "--- CONVOCATORIA_PLANTELES_PARTICIPANTES ---\n";
echo json_encode(DB::table('convocatoria_planteles_participantes')->get(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
