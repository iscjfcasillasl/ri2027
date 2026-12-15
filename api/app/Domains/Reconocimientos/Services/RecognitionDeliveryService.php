<?php

declare(strict_types=1);

namespace App\Domains\Reconocimientos\Services;

use App\Domains\Reconocimientos\Contracts\DestinatariosElegiblesProvider;
use App\Domains\Reconocimientos\Contracts\PerfilInstitucionalProvider;
use App\Domains\Reconocimientos\Contracts\RepositorioDocumentalBridge;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * Servicio de Emisión Idempotente, Entrega Segura con URLs Firmadas (TTL 5 min)
 * y Aislamiento RBAC/ABAC (cero exposición de CURP/DRM en correo o portal público).
 */
final class RecognitionDeliveryService
{
    public function __construct(
        private readonly DestinatariosElegiblesProvider $elegibilidadProvider,
        private readonly PerfilInstitucionalProvider $perfilProvider,
        private readonly DocumentRenderService $renderService,
        private readonly DrmPasswordService $drmService,
        private readonly LedgerBookService $ledgerService,
        private readonly RepositorioDocumentalBridge $bridge,
    ) {}

    /**
     * Genera una URL temporal firmada con TTL de 5 minutos para descarga privada de PDF.
     */
    public function generarUrlDescargaFirmada(string $emisionId, int $minutos = 5): string
    {
        return URL::temporarySignedRoute(
            'reconocimientos.emisiones.descargar_firmada',
            now()->addMinutes(max(1, min(15, $minutos))),
            ['emisionId' => $emisionId]
        );
    }

    /**
     * Verifica autorización ABAC/RBAC sobre una emisión concreta:
     * - SUPER_ADMIN / DIR_ITNN / SUB_ACAD / ADM: acceso total.
     * - DIR_EMS / DIR_PLANT / COORD_EMS / COORD: únicamente documentos de su plantel (`clave_plantel`).
     * - ALUM / DOC_EMS / DOC_EVAL / DOC_ASESOR: únicamente sus propios documentos (`participante_curp`).
     */
    public function puedeAccederEmision(User $user, object $emision): bool
    {
        $rol = strtoupper((string) ($user->codigo_rol ?? ''));
        if ($user->esSuperAdmin() || in_array($rol, ['SUPER_ADMIN', 'ADM', 'DIR_ITNN', 'SUB_ACAD'], true)) {
            return true;
        }

        if (in_array($rol, ['DIR_EMS', 'DIR_PLANT', 'COORD_EMS', 'COORD'], true)) {
            $plantelUsuario = trim((string) ($user->clave_plantel ?? ''));
            $plantelDoc = trim((string) ($emision->clave_plantel ?? ''));
            return $plantelUsuario !== '' && $plantelUsuario === $plantelDoc;
        }

        $curpUsuario = strtoupper(trim((string) ($user->curp ?? '')));
        $curpDoc = strtoupper(trim((string) ($emision->participante_curp ?? '')));

        return $curpUsuario !== '' && $curpUsuario === $curpDoc;
    }

    /**
     * Ejecuta la emisión idempotente por lote sobre una asignación `doc_convocatoria_plantillas`.
     *
     * @return array<string, mixed>
     */
    public function emitirLote(
        string $convocatoriaPlantillaId,
        ?string $solicitadoPorCurp,
        ?string $aprobadoPorCurp = null,
        ?string $clavePlantelFiltro = null,
    ): array {
        $asignacion = DB::table('vw_doc_convocatoria_plantillas')
            ->where('id', $convocatoriaPlantillaId)
            ->where('vigente', 1)
            ->first();

        if (! $asignacion) {
            throw new \RuntimeException('Asignación de plantilla vigente no encontrada para la convocatoria.');
        }

        if ((bool) $asignacion->requiere_aprobacion_sub_acad && ($aprobadoPorCurp === null || trim($aprobadoPorCurp) === '')) {
            throw new \RuntimeException('Este tipo de documento requiere aprobación académica previa de Subdirección Académica (SUB_ACAD).');
        }

        $plantilla = DB::table('vw_doc_plantillas')
            ->where('id', (string) $asignacion->plantilla_id)
            ->first();

        $version = DB::table('vw_doc_plantillas_versiones')
            ->where('id', (string) $asignacion->plantilla_version_id)
            ->first();

        if (! $plantilla || ! $version) {
            throw new \RuntimeException('Plantilla o versión congelada no localizada.');
        }

        $elegibles = $this->elegibilidadProvider->obtenerElegibles(
            (string) $asignacion->codigo_convocatoria,
            (string) $asignacion->codigo_tipo_documento,
            $asignacion->codigo_eje ? (string) $asignacion->codigo_eje : null,
            $clavePlantelFiltro
        );

        $loteId = (string) Str::ulid();
        DB::selectOne(
            'CALL sp_doc_crear_lote_emision(?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $loteId,
                $convocatoriaPlantillaId,
                (string) $asignacion->codigo_convocatoria,
                (string) $asignacion->codigo_tipo_documento,
                count($elegibles),
                $solicitadoPorCurp,
                $aprobadoPorCurp,
                'Emisión oficial ejecutada mediante motor v3.4.',
            ]
        );

        $ownerPassword = $this->drmService->descifrarClave((string) $plantilla->drm_owner_password_enc);
        $perfil = $this->perfilProvider->obtenerPerfilInstitucional();
        $plantillaArr = (array) $plantilla;
        $plantillaArr['schema_json'] = (string) $version->schema_json;

        $emitidos = 0;
        $omitidos = 0;
        $errores = 0;
        $detalle = [];

        foreach ($elegibles as $dest) {
            try {
                $identificadorDest = (string) ($dest['curp'] ?? $dest['clave_plantel'] ?? Str::ulid());
                $llaveUnicidad = hash('sha256', implode('|', [
                    (string) $asignacion->codigo_convocatoria,
                    (string) $asignacion->codigo_tipo_documento,
                    (string) ($asignacion->codigo_eje ?? 'GENERAL'),
                    $identificadorDest,
                ]));

                $folios = $this->ledgerService->construirFolios(
                    (string) ($asignacion->prefijo_folio ?: 'DOC'),
                    (int) ($asignacion->convocatoria_anio ?: date('Y')),
                    $llaveUnicidad
                );

                $datosHidratados = [
                    'destinatario' => [
                        'nombre_completo' => (string) ($dest['nombre_completo'] ?? ''),
                        'curp' => (string) ($dest['curp'] ?? ''),
                        'rol' => (string) ($dest['rol'] ?? ''),
                        'correo' => (string) ($dest['correo'] ?? ''),
                    ],
                    'plantel' => [
                        'nombre_oficial' => (string) ($dest['plantel']['nombre_oficial'] ?? ''),
                        'cct' => (string) ($dest['clave_plantel'] ?? ''),
                        'subsistema' => (string) ($dest['plantel']['subsistema'] ?? ''),
                        'municipio' => (string) ($dest['plantel']['municipio'] ?? ''),
                        'entidad_federativa' => (string) ($dest['plantel']['entidad_federativa'] ?? 'Nayarit'),
                    ],
                    'convocatoria' => [
                        'nombre' => (string) ($asignacion->convocatoria_nombre ?? ''),
                        'anio' => (string) ($asignacion->convocatoria_anio ?? date('Y')),
                    ],
                    'eje' => [
                        'nombre' => (string) ($dest['eje_nombre'] ?? $asignacion->eje_nombre ?? ''),
                        'categoria' => (string) ($dest['codigo_eje'] ?? ''),
                    ],
                    'premio' => [
                        'lugar_texto' => (string) ($dest['premio_lugar_texto'] ?? ''),
                        'descripcion' => (string) ($asignacion->tipo_documento_nombre ?? ''),
                    ],
                    'registro' => [
                        'libro' => 'LIBRO-RI-' . (int) ($asignacion->convocatoria_anio ?: date('Y')),
                        'folio_principal' => $folios['folio_principal'],
                        'folio_hex_completo' => $folios['folio_hex_completo'],
                        'codigo_corto_qr' => $folios['codigo_corto_qr'],
                        'fecha_emision' => now()->format('d/m/Y'),
                    ],
                    'institucion' => [
                        'nombre_oficial' => (string) ($perfil['nombre_oficial'] ?? 'Instituto Tecnológico del Norte de Nayarit'),
                        'leyenda_anual' => (string) ($perfil['lema'] ?? ''),
                        'lugar_expedicion' => (string) ($perfil['lugar_expedicion'] ?? 'Ruiz, Nayarit, México'),
                    ],
                ];

                $pdfResult = $this->renderService->renderizarPdfProtegido($plantillaArr, $datosHidratados, $ownerPassword, false);
                $rutaPrivada = 'reconocimientos/emisiones/' . date('Y') . '/' . $folios['folio_principal'] . '.pdf';
                Storage::disk('local')->put($rutaPrivada, $pdfResult['bytes']);

                // Sanitizar payload público/correo: nunca incluir clave DRM
                $asiento = $this->ledgerService->asentarEmision([
                    'anio' => (int) ($asignacion->convocatoria_anio ?: date('Y')),
                    'plantilla_version_id' => (string) $asignacion->plantilla_version_id,
                    'lote_emision_id' => $loteId,
                    'codigo_convocatoria' => (string) $asignacion->codigo_convocatoria,
                    'participante_curp' => $dest['curp'] ?? null,
                    'clave_plantel' => $dest['clave_plantel'] ?? null,
                    'folio_principal' => $folios['folio_principal'],
                    'folio_hex_completo' => $folios['folio_hex_completo'],
                    'codigo_corto_qr' => $folios['codigo_corto_qr'],
                    'llave_unicidad_activa' => $llaveUnicidad,
                    'datos_hidratados' => $datosHidratados,
                    'pdf_storage_path' => $rutaPrivada,
                    'sha256_documento' => $pdfResult['sha256'],
                    'drm_engine' => $pdfResult['engine'],
                    'emitido_por' => $solicitadoPorCurp,
                ]);

                if ((int) ($asiento['ya_existia'] ?? 0) === 1) {
                    Storage::disk('local')->delete($rutaPrivada);
                    $omitidos++;
                } else {
                    $emitidos++;
                    $emisionIdCreada = (string) ($asiento['emision_id'] ?? '');
                    $folioCreado = (string) ($asiento['folio_principal'] ?? $folios['folio_principal']);
                    $codigoQrCreado = (string) ($asiento['codigo_corto_qr'] ?? $folios['codigo_corto_qr']);
                    $urlDescarga = $this->generarUrlDescargaFirmada($emisionIdCreada);

                    $detalle[] = [
                        'emision_id' => $emisionIdCreada,
                        'folio_principal' => $folioCreado,
                        'codigo_corto_qr' => $codigoQrCreado,
                        'url_descarga_firmada' => $urlDescarga,
                    ];

                    // Brecha A-04: Encolar notificación en Transactional Outbox (CERO CURP, CERO clave DRM)
                    $correoDest = strtolower(trim((string) ($dest['correo'] ?? '')));
                    if ($correoDest !== '' && filter_var($correoDest, FILTER_VALIDATE_EMAIL) !== false && $emisionIdCreada !== '') {
                        $payloadOutbox = $this->construirPayloadNotificacionSegura((object) [
                            'id' => $emisionIdCreada,
                            'folio_principal' => $folioCreado,
                            'codigo_corto_qr' => $codigoQrCreado,
                            'tipo_documento_nombre' => (string) ($asignacion->tipo_documento_nombre ?? $asignacion->codigo_tipo_documento ?? ''),
                            'convocatoria_nombre' => (string) ($asignacion->convocatoria_nombre ?? ''),
                        ]);

                        DB::selectOne(
                            'CALL sp_outbox_encolar(?, ?, ?, ?, ?, ?)',
                            [
                                (string) Str::ulid(),
                                'DOCUMENTO_OFICIAL',
                                $emisionIdCreada,
                                $correoDest,
                                mb_substr('[Reto Iguana ITNN] Documento Oficial Disponible: ' . $folioCreado, 0, 220),
                                json_encode($payloadOutbox, JSON_UNESCAPED_UNICODE),
                            ]
                        );
                    }
                }
            } catch (\Throwable) {
                $errores++;
            }
        }

        $estadoFinal = $errores > 0 ? 'COMPLETADO_CON_ERRORES' : 'COMPLETADO';
        DB::selectOne(
            'CALL sp_doc_actualizar_lote_emision(?, ?, ?, ?, ?, ?)',
            [
                $loteId,
                $estadoFinal,
                $emitidos,
                $omitidos,
                $errores,
                "Emitidos: {$emitidos}, Omitidos por idempotencia: {$omitidos}, Errores: {$errores}.",
            ]
        );

        return [
            'lote_id' => $loteId,
            'estado' => $estadoFinal,
            'total_elegibles' => count($elegibles),
            'total_emitidos' => $emitidos,
            'total_omitidos_duplicado' => $omitidos,
            'total_errores' => $errores,
            'emisiones' => $detalle,
        ];
    }

    /**
     * Emite automáticamente los documentos oficiales aprobados para una convocatoria y tipo de documento
     * si aún no han sido emitidos (idempotente por llave de unicidad y sin requerir intervención manual).
     *
     * @return array<string, mixed>|null
     */
    public function emitirAutomaticoSiProcede(
        string $codigoConvocatoria,
        string $codigoTipoDocumento,
        ?string $clavePlantelFiltro = null,
    ): ?array {
        $asignacion = DB::table('vw_doc_convocatoria_plantillas')
            ->where('codigo_convocatoria', $codigoConvocatoria)
            ->where('codigo_tipo_documento', $codigoTipoDocumento)
            ->where('vigente', 1)
            ->orderByDesc('asignado_at')
            ->first();

        if (! $asignacion) {
            return null;
        }

        // Si el tipo requiere aprobación académica, usar el responsable de aprobación vigente registrado
        $aprobadoPor = null;
        if ((bool) ($asignacion->requiere_aprobacion_sub_acad ?? false)) {
            $aprobadoPor = (string) (DB::table('vw_cuentas_acceso_identidad')
                ->whereIn('codigo_rol', ['SUB_ACAD', 'DIR_ITNN', 'SUPER_ADMIN', 'ADM'])
                ->value('curp') ?? '');
            if ($aprobadoPor === '') {
                return null;
            }
        }

        try {
            return $this->emitirLote(
                (string) $asignacion->id,
                null,
                $aprobadoPor,
                $clavePlantelFiltro
            );
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Construye el payload seguro para notificaciones por correo:
     * JAMÁS incluye CURP ni clave DRM.
     *
     * @return array<string, mixed>
     */
    public function construirPayloadNotificacionSegura(object $emision): array
    {
        return [
            'folio_principal' => (string) $emision->folio_principal,
            'codigo_corto_qr' => (string) $emision->codigo_corto_qr,
            'tipo_documento' => (string) ($emision->tipo_documento_nombre ?? $emision->codigo_tipo_documento ?? ''),
            'convocatoria' => (string) ($emision->convocatoria_nombre ?? ''),
            'url_descarga_firmada' => $this->generarUrlDescargaFirmada((string) $emision->id, 5),
            'url_verificacion' => url('/verificar-documento/' . urlencode((string) $emision->codigo_corto_qr)),
        ];
    }
}
