<?php

declare(strict_types=1);

namespace App\Domains\Reconocimientos\Adapters;

use App\Domains\Reconocimientos\Contracts\PerfilInstitucionalProvider;
use Illuminate\Support\Facades\DB;

final class RetoIguanaPerfilAdapter implements PerfilInstitucionalProvider
{
    public function obtenerPerfilInstitucional(): array
    {
        $perfil = DB::table('vw_perfil_institucional_completo')
            ->orderByRaw("CASE WHEN clave_plantel = '18DIT0005W' THEN 0 ELSE 1 END")
            ->first();

        if (! $perfil) {
            $perfil = DB::table('vw_perfil_institucional_publico')->first();
        }

        if (! $perfil) {
            return [
                'clave_plantel' => '18DIT0005W',
                'nombre_oficial' => 'Instituto Tecnológico del Norte de Nayarit',
                'nombre_corto' => 'ITNN',
                'lema' => 'Tecnología y Conocimiento para el Desarrollo Regional',
                'lugar_expedicion' => 'Ruiz, Nayarit, México',
                'ruta_logo_principal' => 'images/logos/logo_itnn.png',
                'ruta_logo_secundario' => 'images/logos/logo_tecnm.png',
                'ruta_isotipo' => 'images/logos/logo-reto-iguana.png',
            ];
        }

        $municipio = trim((string) ($perfil->nombre_municipio ?? $perfil->municipio ?? 'Ruiz'));
        $estado = trim((string) ($perfil->nombre_estado ?? $perfil->estado ?? 'Nayarit'));

        return [
            'clave_plantel' => (string) ($perfil->clave_plantel ?? '18DIT0005W'),
            'nombre_oficial' => (string) ($perfil->nombre_oficial ?? 'Instituto Tecnológico del Norte de Nayarit'),
            'nombre_corto' => (string) ($perfil->nombre_corto ?? 'ITNN'),
            'lema' => (string) ($perfil->lema ?? ''),
            'eslogan_campana' => (string) ($perfil->eslogan_campana ?? ''),
            'lugar_expedicion' => trim("{$municipio}, {$estado}, México", ', '),
            'ruta_logo_principal' => (string) ($perfil->ruta_logo_principal ?? 'images/logos/logo_itnn.png'),
            'ruta_logo_secundario' => (string) ($perfil->ruta_logo_secundario ?? 'images/logos/logo_tecnm.png'),
            'ruta_isotipo' => (string) ($perfil->ruta_isotipo ?? 'images/logos/logo-reto-iguana.png'),
        ];
    }

    public function obtenerDirectorVigente(): array
    {
        $dir = DB::table('vw_historial_directores_itnn')
            ->where('vigente', 'S')
            ->orderByDesc('fecha_inicio')
            ->first();

        if (! $dir) {
            return [
                'curp' => null,
                'nombre_completo' => 'Dirección del Instituto Tecnológico del Norte de Nayarit',
                'cargo_oficial' => 'Director(a) del Instituto Tecnológico del Norte de Nayarit',
                'correo_institucional' => 'direccion@nortenayarit.tecnm.mx',
                'ruta_firma' => null,
            ];
        }

        return [
            'curp' => (string) ($dir->curp_director ?? ''),
            'nombre_completo' => trim((string) ($dir->nombre_director ?? '')),
            'cargo_oficial' => trim((string) ($dir->cargo_director ?? 'Director(a)')),
            'correo_institucional' => trim((string) ($dir->correo_institucional ?? '')),
            'ruta_firma' => $dir->ruta_firma_director ? (string) $dir->ruta_firma_director : null,
        ];
    }

    public function listarActivosGraficos(): array
    {
        $activos = DB::table('vw_cat_activos_institucionales')
            ->where('activo', 1)
            ->orderBy('nombre_visible')
            ->get()
            ->map(static fn (object $row): array => (array) $row)
            ->all();

        if ($activos !== []) {
            // SPEC-019: Superponer rutas activas de `vw_institucional_recursos_graficos` para reflejar
            // inmediatamente cualquier actualización de logotipos hecha en Perfil Institucional o Estudio.
            try {
                $versiones = DB::table('vw_institucional_recursos_graficos')
                    ->where('es_activo', 1)
                    ->pluck('ruta_archivo', 'codigo_tipo_recurso')
                    ->all();
                $mapa = [
                    'LOGO_ITNN'        => 'LOGO_PRINCIPAL',
                    'LOGO_PRINCIPAL'   => 'LOGO_PRINCIPAL',
                    'LOGO_TECNM'       => 'LOGO_TECNM',
                    'LOGO_SEP'         => 'LOGO_SEP',
                    'LOGO_RETO_IGUANA' => 'LOGO_RETO_IGUANA',
                    'LOGO_SECUNDARIO'  => 'LOGO_SECUNDARIO',
                    'ISOTIPO'          => 'ISOTIPO',
                ];
                foreach ($activos as &$item) {
                    $key = strtoupper((string) ($item['asset_key'] ?? ''));
                    $codRec = $mapa[$key] ?? $key;
                    if (isset($versiones[$codRec]) && trim((string) $versiones[$codRec]) !== '') {
                        $item['file_path'] = (string) $versiones[$codRec];
                    }
                }
                unset($item);
            } catch (\Throwable) {
                // Conservar activos base si la vista no está disponible
            }

            return $activos;
        }

        $perfil = $this->obtenerPerfilInstitucional();

        return [
            [
                'asset_key' => 'LOGO_ITNN',
                'asset_ref_id' => 'asset_logo_itnn',
                'nombre_visible' => 'Logotipo Oficial ITNN',
                'file_path' => $perfil['ruta_logo_principal'],
                'es_default_qr_centro' => 1,
            ],
            [
                'asset_key' => 'LOGO_TECNM',
                'asset_ref_id' => 'asset_logo_tecnm',
                'nombre_visible' => 'Logotipo Oficial TecNM',
                'file_path' => $perfil['ruta_logo_secundario'],
                'es_default_qr_centro' => 0,
            ],
            [
                'asset_key' => 'LOGO_RETO_IGUANA',
                'asset_ref_id' => 'asset_logo_reto_iguana',
                'nombre_visible' => 'Logotipo Reto Iguana',
                'file_path' => $perfil['ruta_isotipo'],
                'es_default_qr_centro' => 0,
            ],
        ];
    }
}
