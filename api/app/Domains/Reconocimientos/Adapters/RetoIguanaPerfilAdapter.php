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
        try {
            $recursos = DB::table('vw_institucional_recursos')
                ->where('es_activo', 1)
                ->orderBy('nombre_tipo')
                ->get();

            if ($recursos->isNotEmpty()) {
                $activos = [];
                $clavesVistas = [];

                foreach ($recursos as $row) {
                    $cod = strtoupper(trim((string) ($row->codigo_tipo_recurso ?? '')));
                    if ($cod === '' || trim((string) ($row->ruta_archivo ?? '')) === '') {
                        continue;
                    }

                    $assetKey = $cod === 'LOGO_PRINCIPAL' ? 'LOGO_ITNN' : $cod;
                    if (isset($clavesVistas[$assetKey])) {
                        continue;
                    }
                    $clavesVistas[$assetKey] = true;

                    $activos[] = [
                        'asset_key'            => $assetKey,
                        'asset_ref_id'         => 'asset_' . strtolower($assetKey),
                        'nombre_visible'       => trim((string) ($row->nombre_tipo ?? $assetKey)),
                        'file_path'            => (string) $row->ruta_archivo,
                        'storage_disk'         => 'public',
                        'activo'               => 1,
                        'es_default_qr_centro' => $assetKey === 'LOGO_ITNN' ? 1 : 0,
                    ];

                    // Mantener alias LOGO_PRINCIPAL además de LOGO_ITNN para compatibilidad Studio/Render
                    if ($cod === 'LOGO_PRINCIPAL' && ! isset($clavesVistas['LOGO_PRINCIPAL'])) {
                        $clavesVistas['LOGO_PRINCIPAL'] = true;
                        $activos[] = [
                            'asset_key'            => 'LOGO_PRINCIPAL',
                            'asset_ref_id'         => 'asset_logo_principal',
                            'nombre_visible'       => trim((string) ($row->nombre_tipo ?? 'Logotipo principal')),
                            'file_path'            => (string) $row->ruta_archivo,
                            'storage_disk'         => 'public',
                            'activo'               => 1,
                            'es_default_qr_centro' => 1,
                        ];
                    }
                }

                if ($activos !== []) {
                    return $activos;
                }
            }
        } catch (\Throwable) {
            // Usar respaldo del perfil institucional si la vista aún no está disponible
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
