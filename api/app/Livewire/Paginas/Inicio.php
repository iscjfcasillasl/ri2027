<?php

declare(strict_types=1);

namespace App\Livewire\Paginas;

use App\Services\ConvocatoriaPublicadaService;
use App\Services\PerfilInstitucionalService;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Reto Iguana — Olimpiada Regional del Conocimiento | ITNN')]
class Inicio extends Component
{
    public string $folioBusqueda = '';
    public ?array $resultadoBusqueda = null;
    public ?string $mensajeBusqueda = null;
    public bool $busquedaRealizada = false;

    /**
     * Consulta pública instantánea en el Libro Maestro 2027 por Folio Digital (PLA-101).
     */
    public function buscarFolioLibroMaestro(): void
    {
        $this->folioBusqueda = trim($this->folioBusqueda);
        $this->busquedaRealizada = true;
        $this->resultadoBusqueda = null;
        $this->mensajeBusqueda = null;

        if ($this->folioBusqueda === '') {
            $this->mensajeBusqueda = 'Por favor ingresa un Folio Digital válido (ej. FOL-RI27-REC-00098).';
            return;
        }

        try {
            $folioService = app(\App\Services\FolioHexadecimalService::class);
            $variantes = $folioService->obtenerVariantesBusqueda($this->folioBusqueda);

            $doc = DB::table('vw_documentos_expedidos_detalle')
                ->whereIn('folio_documento', $variantes)
                ->first();

            if ($doc) {
                $this->resultadoBusqueda = [
                    'folio'              => $doc->folio_documento,
                    'folio_estandar'     => $folioService->formatearDualidad($doc->folio_documento)['folio_estandar'],
                    'folio_ascii_hex'    => $folioService->formatearDualidad($doc->folio_documento)['folio_ascii_hex'],
                    'mascara_dual'       => $folioService->formatearDualidad($doc->folio_documento),
                    'tipo_certificacion' => $doc->nombre_tipo_documento ?? 'Constancia Oficial',
                    'categoria'          => $doc->categoria_documento ?? 'PARTICIPACION',
                    'destinatario'       => $doc->nombre_impreso_destinatario,
                    'tipo_destinatario'  => $doc->tipo_destinatario,
                    'curp_destinatario'  => $doc->curp_destinatario,
                    'distincion'         => $doc->texto_distincion,
                    'plantel'            => $doc->nombre_plantel_destinatario ?? 'Sede Anfitriona ITNN',
                    'subsistema'         => $doc->nombre_subsistema_plantel ?? 'Educación Media Superior',
                    'numero_libro'       => (int) ($doc->numero_libro ?? 2027),
                    'numero_hoja'        => (int) ($doc->numero_hoja ?? 1),
                    'numero_registro'    => (int) ($doc->numero_registro_hoja ?? 1),
                    'consecutivo'        => (int) ($doc->numero_registro_consecutivo ?? 1),
                    'sello_digital_hash' => $doc->sello_digital_hash,
                    'fecha_expedicion'   => $doc->fecha_expedicion,
                    'director_general'   => $doc->nombre_firmante_1 ?? 'M.C. Dirección General ITNN',
                    'cargo_director'     => $doc->cargo_firmante_1 ?? 'Director General del ITNN',
                    'presidente_comite'  => $doc->nombre_firmante_2 ?? 'Dr. Coordinación Académica',
                    'qr_url'             => url('/reconocimiento/qr/' . $doc->folio_documento),
                    'pdf_url'            => url('/reconocimiento/pdf/' . $doc->folio_documento),
                    'verificar_url'      => url('/verificar-documento/' . $doc->folio_documento),
                ];
            } else {
                $this->mensajeBusqueda = "No se localizó ningún registro en el Libro Maestro con el folio '{$this->folioBusqueda}'. Verifica los caracteres e intenta nuevamente.";
            }
        } catch (\Throwable $e) {
            $this->mensajeBusqueda = 'Error al consultar el Libro Maestro. Inténtalo más tarde.';
        }
    }

    public function limpiarBusqueda(): void
    {
        $this->folioBusqueda = '';
        $this->resultadoBusqueda = null;
        $this->mensajeBusqueda = null;
        $this->busquedaRealizada = false;
    }

    public function render()
    {
        $contexto = app(ConvocatoriaPublicadaService::class)->obtenerContextoOficial();

        $convocatoria = $contexto['convocatoriaModelo'] ?? $contexto['convocatoria'];
        $fasesConvocatoria = $contexto['fases'];
        $ejes = $contexto['ejes']->all();
        $plantelesValidados = $contexto['plantelesValidados'];
        $comunicadosOficiales = $contexto['comunicados']->all();
        $estimulosConvocatoria = $contexto['estimulos'];
        $gruposBases = $contexto['gruposBases'];
        $casosNoPrevistos = $contexto['casosNoPrevistos'];

        // Consultar fondo hero personalizable desde vw_perfil_institucional_publico (PLA-101 / PLA-108)
        $perfilItnn = $contexto['perfilInstitucional'];
        $fondoHeroUrl = null;
        try {
            if (! empty($perfilItnn?->fondo_hero_url)) {
                $posibleFondo = public_path($perfilItnn->fondo_hero_url);
                $posibleStorage = public_path('storage/' . $perfilItnn->fondo_hero_url);
                if (file_exists($posibleFondo)) {
                    $fondoHeroUrl = $perfilItnn->fondo_hero_url;
                } elseif (file_exists($posibleStorage)) {
                    $fondoHeroUrl = 'storage/' . $perfilItnn->fondo_hero_url;
                }
            }
        } catch (\Throwable) {
            $fondoHeroUrl = null;
        }

        if (! $fondoHeroUrl && file_exists(public_path('img/building_itnn.png'))) {
            $fondoHeroUrl = 'img/building_itnn.png';
        }

            $carrusel = [
            [
                'kind' => 'hero',
                'path' => 'images/hero/hero-4-teki-itnn.webp',
                'alt' => 'Mascota Oficial Teki frente al Instituto Tecnológico del Norte de Nayarit',
                'width' => 1920,
                'height' => 800,
            ],
            [
                'kind' => 'hero',
                'path' => 'images/hero/hero-1-edificio-principal.webp',
                'alt' => 'Edificio Principal ITNN TecNM en Ruiz, Nayarit',
                'width' => 1920,
                'height' => 800,
            ],
            [
                'kind' => 'hero',
                'path' => 'images/hero/hero-2-entrada-campus.webp',
                'alt' => 'Entrada Oficial del Campus ITNN',
                'width' => 1920,
                'height' => 800,
            ],
            [
                'kind' => 'hero',
                'path' => 'images/hero/hero-3-letras-campus.webp',
                'alt' => 'Identidad Institucional Campus Ruiz TecNM',
                'width' => 1920,
                'height' => 800,
            ],
        ];

        $carreras = [
            'igem' => [
                'nombre' => 'Ingeniería en Gestión Empresarial',
                'siglas' => 'IGEM',
                'modalidad' => 'Escolarizada · Sabatina · Virtual',
                'logo' => 'images/optimized/carrera-igem.webp',
                'teki' => 'images/optimized/teki-igem.webp',
                'descripcion' => 'Formación para crear, administrar y desarrollar organizaciones sustentables, con pensamiento estratégico, liderazgo e innovación.',
                'esencia' => 'Convierte recursos, conocimientos y oportunidades en organizaciones productivas, competitivas y sostenibles.',
                'color' => '#f59e0b',
                'icono' => 'fa-briefcase',
            ],
            'itic' => [
                'nombre' => 'Ingeniería en Tecnologías de la Información y Comunicaciones',
                'siglas' => 'ITIC',
                'modalidad' => 'Escolarizada',
                'logo' => 'images/optimized/carrera-itic.webp',
                'teki' => 'images/optimized/teki-itic.webp',
                'descripcion' => 'Diseño, desarrollo y gestión de sistemas de información, redes de computadoras, telecomunicaciones y ciberseguridad avanzada.',
                'esencia' => 'Transforma información, conectividad y tecnología en soluciones innovadoras que optimizan procesos y resuelven problemas del entorno.',
                'color' => '#0ea5e9',
                'icono' => 'fa-laptop-code',
            ],
            'idco' => [
                'nombre' => 'Ingeniería en Desarrollo Comunitario',
                'siglas' => 'IDCO',
                'modalidad' => 'Escolarizada · Sabatina',
                'logo' => 'images/optimized/carrera-idco.webp',
                'teki' => 'images/optimized/teki-idco.webp',
                'descripcion' => 'Planeación, formulación y evaluación de proyectos integrales que impactan el entorno social, económico y ambiental.',
                'esencia' => 'Trabaja con las comunidades promoviendo soluciones participativas que generan beneficios económicos y sustentables a largo plazo.',
                'color' => '#10b981',
                'icono' => 'fa-seedling',
            ],
        ];

        $identidadPublica = app(PerfilInstitucionalService::class)->obtenerIdentidadPublicaCompleta();
        $tituloConv = $convocatoria?->nombre
            ? ($convocatoria->nombre . ' | ITNN')
            : 'Reto Iguana — Olimpiada Regional del Conocimiento | ITNN';

        return view('livewire.paginas.inicio', [
            'convocatoria'          => $convocatoria,
            'fasesConvocatoria'     => $fasesConvocatoria,
            'estimulosConvocatoria' => $estimulosConvocatoria,
            'gruposBases'           => $gruposBases,
            'casosNoPrevistos'      => $casosNoPrevistos,
            'ejes'                  => $ejes,
            'plantelesValidados'    => $plantelesValidados,
            'comunicadosOficiales'  => $comunicadosOficiales,
            'perfilItnn'            => $identidadPublica['perfil'] ?? $perfilItnn,
            'identidadPublica'      => $identidadPublica,
            'fondoHeroUrl'          => $fondoHeroUrl,
            'carrusel'              => $carrusel,
            'carreras'              => $carreras,
            'folioBusqueda'         => $this->folioBusqueda,
            'resultadoBusqueda'     => $this->resultadoBusqueda,
            'mensajeBusqueda'       => $this->mensajeBusqueda,
            'busquedaRealizada'     => $this->busquedaRealizada,
        ])->layout('components.layouts.app', [
            'isHome' => true,
            'title'  => $tituloConv,
        ]);
    }
}
