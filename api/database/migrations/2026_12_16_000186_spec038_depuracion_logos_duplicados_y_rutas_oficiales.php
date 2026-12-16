<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const TEST_LOGO_HASHES = [
        '22674dba2fe28531276baf101461e04c80cc19e98e1c42c0db1c95099582d93c',
        '6b7fa434f92a8b80aab02d9bf1a12e49ffcae424e4013a1c4f68b67e3d2bbcd0',
        'c45f7b8751917cfda8e32b378924eca949538fc267a4645a8dcf5a52c7f6a040',
    ];

    public function up(): void
    {
        // 1. Depurar versiones duplicadas de prueba (70 B / 114 B) acumuladas en LOGO_TECNM
        DB::table('institucional_recursos_graficos')
            ->where('clave_plantel', '18DIT0005W')
            ->where('codigo_tipo_recurso', 'LOGO_TECNM')
            ->where('version', '>', 1)
            ->whereIn('hash_sha256', self::TEST_LOGO_HASHES)
            ->delete();

        // 2. Asegurar que LOGO_TECNM v1 quede activo apuntando al archivo oficial real
        $rutaTecnm = 'images/logos/logo-tecnm.png';
        $absTecnm = public_path($rutaTecnm);
        $hashTecnm = is_file($absTecnm) ? hash_file('sha256', $absTecnm) : null;

        DB::table('institucional_recursos_graficos')
            ->where('clave_plantel', '18DIT0005W')
            ->where('codigo_tipo_recurso', 'LOGO_TECNM')
            ->where('version', 1)
            ->update([
                'ruta_archivo' => $rutaTecnm,
                'hash_sha256' => $hashTecnm,
                'es_activo' => 1,
            ]);

        // 3. Corregir LOGO_SEP v1 si apuntaba a images/logos/logo_sep.png inexistente
        $rutaSep = 'images/logos/logo-sep.webp';
        $absSep = public_path($rutaSep);
        if (is_file($absSep)) {
            DB::table('institucional_recursos_graficos')
                ->where('clave_plantel', '18DIT0005W')
                ->where('codigo_tipo_recurso', 'LOGO_SEP')
                ->where('version', 1)
                ->where('ruta_archivo', 'images/logos/logo_sep.png')
                ->update([
                    'ruta_archivo' => $rutaSep,
                    'hash_sha256' => hash_file('sha256', $absSep),
                ]);
        }
    }

    public function down(): void
    {
        DB::table('institucional_recursos_graficos')
            ->where('clave_plantel', '18DIT0005W')
            ->where('codigo_tipo_recurso', 'LOGO_TECNM')
            ->where('version', 1)
            ->update([
                'ruta_archivo' => 'images/logos/logo_tecnm.png',
                'es_activo' => 1,
            ]);

        DB::table('institucional_recursos_graficos')
            ->where('clave_plantel', '18DIT0005W')
            ->where('codigo_tipo_recurso', 'LOGO_SEP')
            ->where('version', 1)
            ->where('ruta_archivo', 'images/logos/logo-sep.webp')
            ->update([
                'ruta_archivo' => 'images/logos/logo_sep.png',
            ]);
    }
};
