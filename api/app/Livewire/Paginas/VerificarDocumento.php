<?php

declare(strict_types=1);

namespace App\Livewire\Paginas;

use App\Services\FolioHexadecimalService;
use App\Services\PlantillaDisenoService;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class VerificarDocumento extends Component
{
    public string $folio = '';
    public ?object $documento = null;
    public ?object $perfilItnn = null;
    public ?object $convocatoria = null;
    public ?object $alumnoPerfil = null;
    public ?object $inscripcion = null;
    public string $logoItnnUrl = '';
    public string $logoEventoUrl = '';
    public string $firmaDirectorUrl = '';
    public string $folioDocumentoHex = '';
    public string $folioAsciiHex = '';
    public string $folioUrlHex = '';
    public string $folioParticipanteHex = '';
    public bool $encontrado = false;

    public function mount(string $folio = ''): void
    {
        $this->folio = trim($folio);

        $this->perfilItnn = DB::table('vw_perfil_institucional_completo')
            ->orderByRaw("CASE WHEN clave_plantel = '18DIT0005W' THEN 0 ELSE 1 END")
            ->first() ?? DB::table('vw_perfil_institucional_publico')->first();

        $this->convocatoria = DB::table('vw_convocatorias_activas')
            ->where('activo', 1)
            ->orderByDesc('anio')
            ->first();

        $disenoService = app(PlantillaDisenoService::class);

        $this->logoItnnUrl = $disenoService->resolverUrlPublica(
            (string) ($this->perfilItnn?->ruta_logo_principal ?? $this->perfilItnn?->ruta_logo_secundario ?? ''),
            'images/logos/logo_itnn.png'
        );

        $this->logoEventoUrl = $disenoService->resolverUrlPublica(
            (string) ($this->convocatoria?->ruta_logotipo ?? $this->perfilItnn?->ruta_isotipo ?? ''),
            'images/logos/logo-reto-iguana.png'
        );

        $firmantePrincipal = $disenoService->resolverFirmantePrincipal(null);
        $this->firmaDirectorUrl = $firmantePrincipal['firma_url'];

        if ($this->folio !== '') {
            $folioService = app(FolioHexadecimalService::class);
            $variantes = $folioService->obtenerVariantesBusqueda($this->folio);

            $doc = DB::table('vw_documentos_expedidos_detalle')
                ->whereIn('folio_documento', $variantes)
                ->first();

            $esConsultaPase = false;
            foreach ($variantes as $varItem) {
                if (str_contains($varItem, 'PASE') || str_contains($varItem, 'ACPT')) {
                    $esConsultaPase = true;
                    break;
                }
            }

            if (! $doc && $esConsultaPase) {
                $paseRow = DB::table('vw_mision_instinto_pase_oficial')
                    ->whereIn('folio_pase', $variantes)
                    ->first();
                if (! $paseRow) {
                    foreach ($variantes as $varCand) {
                        if (str_contains($varCand, 'ACPT-')) {
                            $hexSuffix = substr($varCand, strrpos($varCand, '-') + 1);
                            $paseRow = DB::table('vw_mision_instinto_pase_oficial')
                                ->where('folio_pase', 'LIKE', '%' . $hexSuffix)
                                ->first();
                            if ($paseRow) {
                                break;
                            }
                        }
                    }
                }
                if ($paseRow) {
                    $doc = (object) [
                        'folio_documento'             => $paseRow->folio_pase,
                        'codigo_plantilla'            => 'PLANTILLA-ACPT-RI2027',
                        'nombre_plantilla'            => 'Carta Oficial de Aceptación y Pase — Fase 1 Virtual',
                        'codigo_convocatoria'         => $this->convocatoria?->codigo_convocatoria ?? 'CONV2027',
                        'nombre_convocatoria'         => $this->convocatoria?->nombre ?? 'Olimpiada Regional del Conocimiento Reto Iguana 2027',
                        'codigo_tipo_documento'       => 'CARTA_ACEPTACION',
                        'nombre_tipo_documento'       => 'Carta Oficial de Aceptación y Pase',
                        'tipo_destinatario'           => 'ALUMNO',
                        'curp_destinatario'           => $paseRow->curp,
                        'clave_plantel_destinatario'  => $paseRow->clave_plantel,
                        'nombre_plantel_destinatario' => $paseRow->nombre_plantel,
                        'nombre_subsistema_plantel'   => 'Educación Media Superior',
                        'nombre_impreso_destinatario' => $paseRow->nombre_completo,
                        'texto_distincion'            => 'Acreditación de Etapa Inicial Misión Instinto y Pase a Evaluaciones Fase 1',
                        'numero_libro'                => 2027,
                        'numero_hoja'                 => 1,
                        'numero_registro_hoja'        => 1,
                        'numero_registro_consecutivo' => 1,
                        'categoria_documento'         => 'PARTICIPACION',
                        'fase_premiacion'             => 'FASE_1',
                        'lugar_obtenido'              => null,
                        'sello_digital_hash'          => hash('sha256', $paseRow->folio_pase . '|' . $paseRow->curp . '|ITNN2027'),
                        'fecha_expedicion'            => $paseRow->fecha_pase ?? now()->toDateTimeString(),
                        'folio_registro_participante' => $paseRow->folio_participante_hex ?? ('RI27-' . strtoupper(substr(md5($paseRow->curp . '|RI27'), 0, 8))),
                        'nombre_firmante_1'           => $firmantePrincipal['nombre'],
                        'cargo_firmante_1'            => $firmantePrincipal['cargo'],
                        'nombre_firmante_2'           => 'Comité Académico Reto Iguana',
                        'cargo_firmante_2'            => 'Coordinación General de Evaluación ITNN',
                    ];
                }
            }

            if ($doc) {
                $plantillaDoc = ! empty($doc->codigo_plantilla)
                    ? DB::table('vw_plantillas_reconocimientos_catalogo')->where('codigo_plantilla', $doc->codigo_plantilla)->first()
                    : null;
                if (! $plantillaDoc || (int) ($plantillaDoc->usar_director_vigente ?? 1) === 1) {
                    $firmanteDoc = $disenoService->resolverFirmantePrincipal($plantillaDoc);
                    $doc->nombre_firmante_1 = $firmanteDoc['nombre'];
                    $doc->cargo_firmante_1 = $firmanteDoc['cargo'];
                    $this->firmaDirectorUrl = $firmanteDoc['firma_url'];
                } elseif (! empty($doc->ruta_sello_o_firma_1)) {
                    $this->firmaDirectorUrl = $disenoService->resolverUrlPublica((string) $doc->ruta_sello_o_firma_1, $firmantePrincipal['firma_url']);
                }

                $this->documento = $doc;
                $this->encontrado = true;

                $dual = $folioService->formatearDualidad((string) $doc->folio_documento);
                $this->folioDocumentoHex = $dual['folio_estandar'] ?? (string) $doc->folio_documento;
                $this->folioAsciiHex = $dual['folio_ascii_hex'] ?? (string) $doc->folio_documento;
                $this->folioUrlHex = $dual['folio_url_hex'] ?? $folioService->codificarFolioUrlHex((string) $doc->folio_documento);

                $curpDest = (string) ($doc->curp_destinatario ?? '');
                if ($curpDest !== '') {
                    $this->alumnoPerfil = DB::table('vw_alumnos_perfil')->where('curp', $curpDest)->first();
                    $this->inscripcion = DB::table('vw_inscripciones_aspirantes')
                        ->where('curp_alumno', $curpDest)
                        ->orderByDesc('fecha_inscripcion')
                        ->first();
                }

                $this->folioParticipanteHex = (string) ($doc->folio_registro_participante
                    ?? $this->inscripcion?->folio_participante_evento
                    ?? ('RI27-' . strtoupper(substr(md5(($curpDest ?: $doc->folio_documento) . '|RI27'), 0, 8))));
            }
        }
    }

    public function render()
    {
        return view('livewire.paginas.verificar-documento')
            ->layout('components.layouts.app', [
                'title' => 'Verificación Oficial de Documento Electrónico — Reto Iguana ITNN',
            ]);
    }
}
