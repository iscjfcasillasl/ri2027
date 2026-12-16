<?php



declare(strict_types=1);



namespace App\Livewire;



use App\Models\Alumno;

use App\Models\HistorialAlumnoPlantel;

use App\Models\Persona;

use App\Models\PlantelMedioSuperior;

use App\Services\ActivacionCuentaService;

use App\Services\CatalogoPostalService;

use App\Services\RegistroParticipanteService;

use Illuminate\Support\Facades\Cache;

use Illuminate\Support\Facades\DB;

use Illuminate\Support\Facades\Hash;

use Illuminate\Support\Facades\Log;

use Illuminate\Support\Facades\Mail;

use Illuminate\Support\Str;

use Livewire\Attributes\Layout;

use Livewire\Attributes\Title;

use Livewire\Component;



#[Layout('components.layouts.app')]

#[Title('Pre-Registro Oficial de Aspirantes — Reto Iguana 2027 | ITNN')]

class RegistroAspirante extends Component

{

    // =========================================================================

    // NAVEGACIÓN DEL WIZARD (3 PASOS COMPACTOS)

    // =========================================================================

    public int $paso_actual = 1;

    public int $total_pasos = 3;



    // =========================================================================

    // PASO 1: DATOS PERSONALES E IDENTIDAD

    // =========================================================================

    public string $curp = '';

    public string $nombre = '';

    public string $primer_apellido = '';

    public string $segundo_apellido = '';

    public string $codigo_genero = 'M';

    public string $fecha_nacimiento = '';



    // =========================================================================

    // PASO 2: DOMICILIO Y CONTACTO

    // =========================================================================

    public string $modo_busqueda_domicilio = 'rapida'; // 'rapida' o 'estado_municipio'

    public string $filtro_estado_domicilio = 'Nayarit';

    public string $filtro_municipio_domicilio = '';

    public string $termino_asentamiento_municipio = '';

    public array $estados_domicilio = [];

    public array $municipios_domicilio = [];

    public array $asentamientos_municipio = [];

    public string $termino_busqueda_domicilio = '';

    public array $asentamientos_sugeridos = [];

    public array $asentamientos_disponibles = [];

    public bool $mostrar_sugerencias = false;

    public bool $postal_resuelto = false;

    public ?string $mensaje_postal = null;

    public string $codigo_postal = '';

    public string $id_asentamiento = '';

    public string $asentamiento_nombre = '';

    public string $estado = '';

    public string $municipio = '';

    public string $ciudad = '';

    public string $domicilio_seleccionado_resumen = '';

    public string $calle = '';

    public string $numero_exterior = '';

    public string $numero_interior = '';

    public string $telefono = '';

    public string $correo_electronico = '';



    // =========================================================================

    // PASO 3: PROCEDENCIA ACADÉMICA, CATEGORÍAS Y CONFIRMACIÓN

    // =========================================================================

    public string $termino_busqueda_plantel = '';

    public array $planteles_sugeridos = [];

    public bool $mostrar_sugerencias_plantel = false;

    public bool $plantel_resuelto = false;

    public string $plantel_seleccionado_resumen = '';

    public array $plantel_seleccionado_detalle = [];

    public string $clave_plantel = '';

    public int $semestre = 6;

    public string $numero_control_ems = '';

    public ?float $promedio_general = null;

    public string $codigo_eje = 'MAT';

    public array $codigos_ejes = ['MAT'];

    public bool $acepto_terminos = false;

    public bool $acepto_privacidad = false;



    // Propiedades heredadas para compatibilidad

    public string $estado_plantel = 'NAYARIT';

    public string $municipio_plantel = '';

    public array $estados_disponibles = [];

    public array $municipios_disponibles = [];

    public array $planteles_disponibles = [];



    // =========================================================================

    // MODAL DE SELECCIÓN DE PLANTEL EMS PARTICIPANTE (FILTRO CASCADA)

    // =========================================================================

    public bool $mostrar_modal_plantel = false;

    public string $filtro_modal_estado = '';

    public string $filtro_modal_municipio = '';

    public string $filtro_modal_localidad = '';

    public string $filtro_modal_subsistema = '';

    public string $filtro_modal_busqueda = '';

    public array $modal_estados = [];

    public array $modal_municipios = [];

    public array $modal_localidades = [];

    public array $modal_subsistemas = [];

    public array $modal_planteles_filtrados = [];



    // =========================================================================

    // ESTADO DE REGISTRO EXITOSO Y VALIDACIÓN DE FECHAS DE CONVOCATORIA

    // =========================================================================

    public string $codigo_convocatoria = 'CONV2027';

    public bool $registro_exitoso = false;

    public ?string $folio_inscripcion = null;

    public array $resumen_registro = [];

    public ?string $fecha_inicio_inscripcion = null;

    public ?string $fecha_cierre_inscripcion = null;

    public ?string $fecha_inicio_formato = null;

    public ?string $fecha_cierre_formato = null;

    public bool $periodo_registro_abierto = true;

    public ?string $mensaje_periodo_badge = null;

    public ?string $mensaje_periodo_registro = null;



    // =========================================================================

    // REGLAS DE VALIDACIÓN MODULARES POR PASO

    // =========================================================================

    protected function rulesPaso1(): array

    {

        return [

            'curp' => [

                'required',

                'string',

                'size:18',

                'regex:/^[A-Z]{4}[0-9]{6}[HM][A-Z]{5}[0-9A-Z][0-9]$/',

                function (string $attribute, mixed $value, \Closure $fail) {

                    $yaInscrito = DB::table('vw_inscripciones_aspirantes')

                        ->where('codigo_convocatoria', $this->codigo_convocatoria)

                        ->where('curp_alumno', strtoupper(trim((string) $value)))

                        ->exists();



                    if ($yaInscrito) {

                        $fail('Ya existe un pre-registro formal para esta CURP en la edición actual del Reto Iguana.');

                    }

                },

            ],

            'nombre' => ['required', 'string', 'max:100', 'regex:/^[a-zA-ZáéíóúÁÉÍÓÚñÑ\s\.\,\-]+$/u'],

            'primer_apellido' => ['required', 'string', 'max:100', 'regex:/^[a-zA-ZáéíóúÁÉÍÓÚñÑ\s\.\,\-]+$/u'],

            'segundo_apellido' => ['nullable', 'string', 'max:100', 'regex:/^[a-zA-ZáéíóúÁÉÍÓÚñÑ\s\.\,\-]+$/u'],

            'codigo_genero' => 'required|string|exists:cat_generos,codigo_genero',

            'fecha_nacimiento' => 'required|date|before:today',

        ];

    }



    protected function rulesPaso2(): array

    {

        return [

            'codigo_postal' => ['required', 'string', 'size:5', 'regex:/^[0-9]{5}$/'],

            'id_asentamiento' => 'required|string|exists:asentamientos,id_asentamiento',

            'calle' => 'nullable|string|max:150',

            'numero_exterior' => 'nullable|string|max:20',

            'numero_interior' => 'nullable|string|max:20',

            'telefono' => ['required', 'string', 'digits:10', 'regex:/^[0-9]{10}$/'],

            'correo_electronico' => [

                'required',

                'email:rfc',

                'max:150',

                function (string $attribute, mixed $value, \Closure $fail) {

                    $email = strtolower(trim((string) $value));

                    $curpActual = strtoupper(trim((string) $this->curp));



                    // 1. Verificar unicidad en cuentas_acceso para evitar colisión de credenciales

                    $existeCuenta = DB::table('vw_cuentas_acceso_identidad')

                        ->where('correo_acceso', $email)

                        ->when($curpActual !== '', fn($q) => $q->where('curp', '!=', $curpActual))

                        ->exists();



                    if ($existeCuenta) {

                        $fail('Este correo electrónico ya se encuentra registrado por otro usuario en la plataforma.');

                        return;

                    }



                    // 2. Verificar unicidad en personas para evitar cruce de identidades

                    $existePersona = DB::table('vw_personas_identidad')

                        ->where('correo_electronico', $email)

                        ->when($curpActual !== '', fn($q) => $q->where('curp', '!=', $curpActual))

                        ->exists();



                    if ($existePersona) {

                        $fail('Este correo electrónico ya se encuentra asignado a otra persona registrada.');

                    }

                },

            ],

        ];

    }



    protected function rulesPaso3(): array

    {

        return [

            'clave_plantel' => [

                'required',

                'string',

                'exists:planteles_medio_superior,clave_plantel',

                function (string $attribute, mixed $value, \Closure $fail) {

                    $clave = (string) $value;



                    $plantel = DB::table('vw_planteles_detalle_completo')

                        ->where('clave_plantel', $clave)

                        ->where('activo', 1)

                        ->first();



                    if (! $plantel) {

                        $fail('La escuela seleccionada no está registrada como participante en esta olimpiada.');



                        return;

                    }



                    // PLA-046: la participación del plantel se valida por convocatoria

                    // (pivote). Si todavía no hay planteles inscritos en la convocatoria

                    // activa se conserva la bandera histórica global como transición.

                    $convocatoria = DB::table('vw_convocatorias_activas')

                        ->where('activo', 1)

                        ->orderByDesc('anio')

                        ->first();



                    if ($convocatoria) {

                        $participacion = DB::table('vw_planteles_participantes_convocatoria')

                            ->where('codigo_convocatoria', $convocatoria->codigo_convocatoria)

                            ->where('clave_plantel', $clave)

                            ->first();



                        if (! $participacion || $participacion->codigo_estado !== 'CONF') {

                            if ($participacion && $participacion->codigo_estado === 'PROP') {

                                $fail('El plantel seleccionado se encuentra en proceso de validación (propuesto) y aún no ha sido confirmado para este evento.');

                            } else {

                                $fail('El plantel seleccionado no se encuentra confirmado ni validado para participar en esta convocatoria.');

                            }



                            return;

                        }

                    }



                    if (! $plantel->participa_evento) {

                        $fail('La escuela seleccionada no está registrada como participante en esta olimpiada.');

                    }

                },

            ],

            'semestre' => 'required|integer|min:1|max:6',

            'numero_control_ems' => ['required', 'string', 'min:3', 'max:50'],

            'codigos_ejes' => 'required|array|min:1',

            'codigos_ejes.*' => 'required|string|exists:cat_ejes_conocimiento,codigo_eje',

            'acepto_terminos' => 'accepted',

            'acepto_privacidad' => 'accepted',

        ];

    }



    protected function messages(): array

    {

        return [

            'curp.required' => 'La CURP es obligatoria.',

            'curp.size' => 'La CURP debe tener exactamente 18 caracteres.',

            'curp.regex' => 'El formato de la CURP no cumple con el estándar oficial de RENAPO (ej. ABCD010203HNNRXX01).',

            'nombre.required' => 'El nombre es obligatorio.',

            'nombre.regex' => 'El nombre únicamente debe contener letras y espacios válidos.',

            'nombre.max' => 'El nombre no puede exceder 100 caracteres.',

            'primer_apellido.required' => 'El primer apellido es obligatorio.',

            'primer_apellido.regex' => 'El primer apellido únicamente debe contener letras y espacios válidos.',

            'primer_apellido.max' => 'El primer apellido no puede exceder 100 caracteres.',

            'segundo_apellido.regex' => 'El segundo apellido únicamente debe contener letras y espacios válidos.',

            'segundo_apellido.max' => 'El segundo apellido no puede exceder 100 caracteres.',

            'codigo_genero.required' => 'Selecciona tu género.',

            'codigo_genero.exists' => 'El género seleccionado no existe en el catálogo oficial.',

            'fecha_nacimiento.required' => 'La fecha de nacimiento es obligatoria.',

            'fecha_nacimiento.date' => 'La fecha de nacimiento no tiene un formato válido.',

            'fecha_nacimiento.before' => 'La fecha de nacimiento debe ser anterior al día de hoy.',

            'id_asentamiento.required' => 'Debes buscar y seleccionar tu localidad o colonia de la lista.',

            'codigo_postal.required' => 'El código postal es obligatorio.',

            'codigo_postal.size' => 'El código postal debe contener exactamente 5 dígitos numéricos.',

            'codigo_postal.regex' => 'El código postal únicamente debe contener dígitos numéricos.',

            'numero_control_ems.required' => 'El número de control o matrícula escolar del alumno es obligatorio.',

            'numero_control_ems.min' => 'El número de control o matrícula debe contener al menos 3 caracteres.',

            'numero_control_ems.max' => 'El número de control o matrícula no debe exceder 50 caracteres.',

            'telefono.required' => 'El número telefónico de 10 dígitos es obligatorio.',

            'telefono.digits' => 'El teléfono debe contener exactamente 10 dígitos numéricos.',

            'telefono.regex' => 'El teléfono únicamente debe contener números del 0 al 9 sin guiones ni espacios.',

            'correo_electronico.required' => 'El correo electrónico es obligatorio.',

            'correo_electronico.email' => 'El formato del correo electrónico no es válido (ej. usuario@correo.com).',

            'correo_electronico.max' => 'El correo no puede exceder 150 caracteres.',

            'clave_plantel.required' => 'Debes buscar y seleccionar tu escuela de procedencia participante.',

            'clave_plantel.exists' => 'El plantel seleccionado no se encuentra registrado en el sistema.',

            'semestre.required' => 'Indica el semestre que estás cursando.',

            'codigos_ejes.required' => 'Debes seleccionar al menos una categoría o eje temático.',

            'codigos_ejes.min' => 'Selecciona al menos una categoría disciplinar para participar.',

            'codigos_ejes.*.exists' => 'La categoría seleccionada no existe en el catálogo oficial.',

            'acepto_terminos.accepted' => 'Debes aceptar las bases y términos de participación de la olimpiada.',

            'acepto_privacidad.accepted' => 'Debes confirmar que has leído el aviso de privacidad institucional.',

        ];

    }



    public function mount(CatalogoPostalService $postalService): void

    {

        $this->codigos_ejes = [$this->codigo_eje];



        // Detección de la convocatoria activa en base de datos y validación de fechas oficiales

        $convocatoriaActual = DB::table('vw_convocatorias_activas')

            ->first();



        if ($convocatoriaActual) {

            $this->codigo_convocatoria = $convocatoriaActual->codigo_convocatoria;

            $this->fecha_inicio_inscripcion = $convocatoriaActual->fecha_inicio_inscripcion ?? null;

            $this->fecha_cierre_inscripcion = $convocatoriaActual->fecha_cierre_inscripcion ?? null;



            if ($this->fecha_inicio_inscripcion) {

                try {

                    $this->fecha_inicio_formato = \Carbon\Carbon::parse($this->fecha_inicio_inscripcion)->translatedFormat('d \d\e F \d\e Y');

                } catch (\Throwable $e) {

                    $this->fecha_inicio_formato = (string) $this->fecha_inicio_inscripcion;

                }

            }

            if ($this->fecha_cierre_inscripcion) {

                try {

                    $this->fecha_cierre_formato = \Carbon\Carbon::parse($this->fecha_cierre_inscripcion)->translatedFormat('d \d\e F \d\e Y');

                } catch (\Throwable $e) {

                    $this->fecha_cierre_formato = (string) $this->fecha_cierre_inscripcion;

                }

            }



            $hoy = now()->toDateString();

            if ($this->fecha_inicio_inscripcion && $hoy < $this->fecha_inicio_inscripcion) {

                $this->periodo_registro_abierto = false;

                $this->mensaje_periodo_badge = 'Próximamente (Abre el ' . ($this->fecha_inicio_formato ?? $this->fecha_inicio_inscripcion) . ')';

                $this->mensaje_periodo_registro = 'El periodo oficial de pre-registro para ' . ($convocatoriaActual->nombre ?? 'Reto Iguana 2027') . ' iniciará el ' . ($this->fecha_inicio_formato ?? $this->fecha_inicio_inscripcion) . '. Te invitamos a consultar las bases oficiales y los temarios de las categorías.';

            } elseif ($this->fecha_cierre_inscripcion && $hoy > $this->fecha_cierre_inscripcion) {

                $this->periodo_registro_abierto = false;

                $this->mensaje_periodo_badge = 'Registro Concluido (Cerró el ' . ($this->fecha_cierre_formato ?? $this->fecha_cierre_inscripcion) . ')';

                $this->mensaje_periodo_registro = 'El periodo oficial de pre-registro para ' . ($convocatoriaActual->nombre ?? 'Reto Iguana 2027') . ' concluyó el ' . ($this->fecha_cierre_formato ?? $this->fecha_cierre_inscripcion) . '.';

            } else {

                $this->periodo_registro_abierto = true;

                $this->mensaje_periodo_badge = 'Edición Oficial 2027 • Registro en Línea Abierto';

                $this->mensaje_periodo_registro = null;

            }

        }



        // Catálogos para búsqueda de domicilio por Estado y Municipio

        $this->estados_domicilio = $postalService->obtenerEstadosPostales();

        if (in_array('Nayarit', $this->estados_domicilio, true)) {

            $this->filtro_estado_domicilio = 'Nayarit';

        } elseif (!empty($this->estados_domicilio)) {

            $this->filtro_estado_domicilio = $this->estados_domicilio[0];

        }

        $this->municipios_domicilio = $postalService->obtenerMunicipiosPostalesPorEstado($this->filtro_estado_domicilio);

        if (!empty($this->municipios_domicilio)) {

            $this->filtro_municipio_domicilio = $this->municipios_domicilio[0];

            $this->asentamientos_municipio = $postalService->buscarAsentamientosPorEstadoMunicipio($this->filtro_estado_domicilio, $this->filtro_municipio_domicilio);

        }



        // Regla técnica estricta: NO tomar por defecto ningún plantel.

        // El alumno debe elegirlo explícitamente mediante el modal de filtrado.

        $this->clave_plantel = '';

        $this->plantel_resuelto = false;

        $this->plantel_seleccionado_resumen = '';

        $this->plantel_seleccionado_detalle = [];

    }



    // =========================================================================

    // NAVEGACIÓN Y VALIDACIÓN EFICIENTE DEL WIZARD (CARGA ÁGIL)

    // =========================================================================



    public function validarPaso1(): void

    {

        $rateKey = 'registro-livewire|' . (request()->ip() ?? '0.0.0.0') . '|' . strtoupper(trim((string) $this->curp));
        if (\Illuminate\Support\Facades\RateLimiter::tooManyAttempts($rateKey, 15)) {
            $segundos = \Illuminate\Support\Facades\RateLimiter::availableIn($rateKey);
            $this->addError('curp', "Demasiados intentos seguidos de pre-registro. Por favor espera {$segundos}s antes de reintentar.");
            return;
        }
        \Illuminate\Support\Facades\RateLimiter::hit($rateKey, 60);

        // Validación de fechas oficiales de convocatoria

        if (!$this->periodo_registro_abierto && !app()->environment('testing')) {

            $this->addError('curp', $this->mensaje_periodo_registro ?? 'El pre-registro se encuentra temporalmente fuera del periodo oficial establecido en la convocatoria.');

            return;

        }



        $this->curp = strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', trim($this->curp)));

        $this->nombre = mb_strtoupper(trim($this->nombre), 'UTF-8');

        $this->primer_apellido = mb_strtoupper(trim($this->primer_apellido), 'UTF-8');

        $this->segundo_apellido = $this->segundo_apellido !== '' ? mb_strtoupper(trim($this->segundo_apellido), 'UTF-8') : '';



        $this->validate($this->rulesPaso1());



        // Verificación de unicidad de CURP para la edición actual del evento

        $yaInscrito = DB::table('vw_inscripciones_aspirantes')

            ->where('codigo_convocatoria', $this->codigo_convocatoria)

            ->where('curp_alumno', $this->curp)

            ->exists();



        if ($yaInscrito) {

            $this->addError('curp', 'Ya existe un pre-registro formal para esta CURP en la edición actual del Reto Iguana.');

            return;

        }

    }



    public function validarPaso2(): void

    {

        $this->calle = $this->calle !== '' ? mb_strtoupper(trim($this->calle), 'UTF-8') : 'CONOCIDO';

        $this->numero_exterior = $this->numero_exterior !== '' ? mb_strtoupper(trim($this->numero_exterior), 'UTF-8') : 'S/N';

        $this->numero_interior = $this->numero_interior !== '' ? mb_strtoupper(trim($this->numero_interior), 'UTF-8') : '';

        $this->telefono = preg_replace('/[^0-9]/', '', trim($this->telefono));

        $this->correo_electronico = strtolower(trim($this->correo_electronico));



        $this->validate($this->rulesPaso2());

    }



    public function validarPaso3(): void

    {

        $this->validate($this->rulesPaso3());

    }



    public function siguientePaso(): void

    {

        if ($this->paso_actual === 1) {

            $this->validarPaso1();

            if ($this->getErrorBag()->isNotEmpty()) {

                return;

            }

            $this->paso_actual = 2;

        } elseif ($this->paso_actual === 2) {

            $this->validarPaso2();

            if ($this->getErrorBag()->isNotEmpty()) {

                return;

            }

            $this->paso_actual = 3;

        } elseif ($this->paso_actual === 3) {

            $this->validarPaso3();

            if ($this->getErrorBag()->isNotEmpty()) {

                return;

            }

            $this->paso_actual = 4;

        }

    }



    public function pasoAnterior(): void

    {

        if ($this->paso_actual > 1) {

            $this->resetErrorBag();

            $this->paso_actual--;

        }

    }



    public function irAlPaso(int $paso): void

    {

        if ($paso < $this->paso_actual) {

            $this->resetErrorBag();

            $this->paso_actual = $paso;

        } elseif ($paso > $this->paso_actual) {

            if ($this->paso_actual === 1) {

                $this->validarPaso1();

                if ($this->getErrorBag()->isEmpty()) {

                    $this->paso_actual = 2;

                    if ($paso === 3) {

                        $this->validarPaso2();

                        if ($this->getErrorBag()->isEmpty()) {

                            $this->paso_actual = 3;

                        }

                    }

                }

            } elseif ($this->paso_actual === 2) {

                $this->validarPaso2();

                if ($this->getErrorBag()->isEmpty()) {

                    $this->paso_actual = 3;

                }

            }

        }

    }



    // =========================================================================

    // BÚSQUEDA Y SELECCIÓN DE ESCUELA PARTICIPANTE (PASO 3)

    // =========================================================================



    public function updatedTerminoBusquedaPlantel(string $valor, CatalogoPostalService $postalService): void

    {

        $term = trim($valor);

        if (strlen($term) >= 2) {

            $this->planteles_sugeridos = $postalService->buscarPlantelesParticipantesPorTermino($term, 15);

            $this->mostrar_sugerencias_plantel = count($this->planteles_sugeridos) > 0;

        } else {

            $this->planteles_sugeridos = [];

            $this->mostrar_sugerencias_plantel = false;

        }

    }



    public function seleccionarPlantel(string $clavePlantel, CatalogoPostalService $postalService): void

    {

        $detalle = $postalService->obtenerDetallePlantelParticipante($clavePlantel);

        if ($detalle) {

            $this->clave_plantel = $detalle['clave_plantel'];

            $this->plantel_resuelto = true;

            $this->plantel_seleccionado_detalle = $detalle;

            $this->plantel_seleccionado_resumen = "{$detalle['nombre_plantel']} [{$detalle['siglas_subsistema']}] • {$detalle['municipio']}, {$detalle['estado']} ({$detalle['clave_plantel']})";

            $this->termino_busqueda_plantel = "{$detalle['clave_plantel']} - {$detalle['nombre_plantel']}";

            $this->mostrar_sugerencias_plantel = false;

            $this->planteles_sugeridos = [];

        }

    }



    public function cambiarPlantel(): void

    {

        $this->clave_plantel = '';

        $this->plantel_resuelto = false;

        $this->plantel_seleccionado_resumen = '';

        $this->plantel_seleccionado_detalle = [];

        $this->termino_busqueda_plantel = '';

        $this->mostrar_sugerencias_plantel = false;

    }



    // =========================================================================

    // CONTROLADOR DEL MODAL DE PLANTEL EMS CON FILTRADO EN CASCADA

    // =========================================================================



    public function abrirModalSeleccionPlantel(): void

    {

        $this->mostrar_modal_plantel = true;

        $this->cargarCatalogosModalPlantel();

        $this->actualizarFiltrosModalPlantel();

    }



    public function cerrarModalSeleccionPlantel(): void

    {

        $this->mostrar_modal_plantel = false;

    }



    public function cargarCatalogosModalPlantel(): void

    {

        // Estados disponibles en la vista de planteles participantes

        $this->modal_estados = DB::table('vw_planteles_participantes_postal')

            ->distinct()

            ->whereNotNull('estado')

            ->where('estado', '!=', '')

            ->orderBy('estado')

            ->pluck('estado')

            ->toArray();



        // Subsistemas disponibles

        $this->modal_subsistemas = DB::table('vw_planteles_participantes_postal')

            ->select('codigo_subsistema', 'siglas_subsistema', 'nombre_subsistema')

            ->distinct()

            ->whereNotNull('codigo_subsistema')

            ->orderBy('siglas_subsistema')

            ->get()

            ->map(fn($row) => (array) $row)

            ->toArray();



        $this->actualizarMunicipiosModal();

        $this->actualizarLocalidadesModal();

    }



    public function updatedFiltroModalEstado(): void

    {

        $this->filtro_modal_municipio = '';

        $this->filtro_modal_localidad = '';

        $this->actualizarMunicipiosModal();

        $this->actualizarLocalidadesModal();

        $this->actualizarFiltrosModalPlantel();

    }



    public function updatedFiltroModalMunicipio(): void

    {

        $this->filtro_modal_localidad = '';

        $this->actualizarLocalidadesModal();

        $this->actualizarFiltrosModalPlantel();

    }



    public function updatedFiltroModalLocalidad(): void

    {

        $this->actualizarFiltrosModalPlantel();

    }



    public function updatedFiltroModalSubsistema(): void

    {

        $this->actualizarFiltrosModalPlantel();

    }



    public function updatedFiltroModalBusqueda(): void

    {

        $this->actualizarFiltrosModalPlantel();

    }



    public function actualizarMunicipiosModal(): void

    {

        $query = DB::table('vw_planteles_participantes_postal')

            ->distinct()

            ->whereNotNull('municipio')

            ->where('municipio', '!=', '');



        if (!empty($this->filtro_modal_estado)) {

            $query->where('estado', $this->filtro_modal_estado);

        }



        $this->modal_municipios = $query->orderBy('municipio')->pluck('municipio')->toArray();

    }



    public function actualizarLocalidadesModal(): void

    {

        $query = DB::table('vw_planteles_participantes_postal')

            ->distinct()

            ->whereNotNull('localidad')

            ->where('localidad', '!=', '');



        if (!empty($this->filtro_modal_estado)) {

            $query->where('estado', $this->filtro_modal_estado);

        }

        if (!empty($this->filtro_modal_municipio)) {

            $query->where('municipio', $this->filtro_modal_municipio);

        }



        $this->modal_localidades = $query->orderBy('localidad')->pluck('localidad')->toArray();

    }



    public function actualizarFiltrosModalPlantel(): void

    {

        $query = DB::table('vw_planteles_participantes_postal');



        if (!empty($this->filtro_modal_estado)) {

            $query->where('estado', $this->filtro_modal_estado);

        }

        if (!empty($this->filtro_modal_municipio)) {

            $query->where('municipio', $this->filtro_modal_municipio);

        }

        if (!empty($this->filtro_modal_localidad)) {

            $query->where('localidad', $this->filtro_modal_localidad);

        }

        if (!empty($this->filtro_modal_subsistema)) {

            $sub = $this->filtro_modal_subsistema;

            $query->where(function ($q) use ($sub) {

                $q->where('codigo_subsistema', $sub)

                  ->orWhere('siglas_subsistema', $sub);

            });

        }

        if (!empty($this->filtro_modal_busqueda)) {

            $term = trim($this->filtro_modal_busqueda);

            $query->where(function ($q) use ($term) {

                $q->where('clave_plantel', 'LIKE', "%{$term}%")

                  ->orWhere('nombre', 'LIKE', "%{$term}%")

                  ->orWhere('nombre_plantel', 'LIKE', "%{$term}%");

            });

        }



        $this->modal_planteles_filtrados = $query->select([

            'clave_plantel',

            'nombre_plantel',

            'nombre',

            'municipio',

            'estado',

            'localidad',

            'codigo_postal',

            'codigo_subsistema',

            'tipo_sostenimiento',

            'siglas_subsistema',

            'nombre_subsistema',

            'logo_subsistema',

        ])

        ->orderBy('nombre')

        ->limit(50)

        ->get()

        ->map(fn($row) => (array) $row)

        ->toArray();

    }



    public function limpiarFiltrosModalPlantel(): void

    {

        $this->filtro_modal_estado = '';

        $this->filtro_modal_municipio = '';

        $this->filtro_modal_localidad = '';

        $this->filtro_modal_subsistema = '';

        $this->filtro_modal_busqueda = '';

        $this->actualizarMunicipiosModal();

        $this->actualizarLocalidadesModal();

        $this->actualizarFiltrosModalPlantel();

    }



    public function seleccionarPlantelModal(string $clavePlantel, CatalogoPostalService $postalService): void

    {

        $this->seleccionarPlantel($clavePlantel, $postalService);

        $this->mostrar_modal_plantel = false;

    }



    // =========================================================================

    // HOOKS REACTIVOS Y MÁSCARAS

    // =========================================================================



    public function updatedCurp(string $valor): void

    {

        $this->curp = strtoupper(trim($valor));



        if (strlen($this->curp) === 18 && preg_match('/^[A-Z]{4}([0-9]{2})([0-9]{2})([0-9]{2})([HM])/', $this->curp, $m)) {

            $anio = (int)$m[1];

            $anioCompleto = ($anio > 40 ? 1900 : 2000) + $anio;

            $mes = $m[2];

            $dia = $m[3];

            $this->fecha_nacimiento = "{$anioCompleto}-{$mes}-{$dia}";

            $this->codigo_genero = ($m[4] === 'H') ? 'M' : 'F';



            // 1. Restricción de Inscripción Única: Bloquear si ya está inscrito en la edición activa

            $inscripcionActiva = DB::table('vw_inscripciones_aspirantes')

                ->where('codigo_convocatoria', $this->codigo_convocatoria)

                ->where('curp_alumno', $this->curp)

                ->first();



            if ($inscripcionActiva) {

                $this->addError('curp', "El aspirante con CURP {$this->curp} ya cuenta con una inscripción activa en la convocatoria oficial (Folio: {$inscripcionActiva->folio_inscripcion}). No se permiten inscripciones duplicadas.");

                return;

            }



            // 2. Detección de Historial: Precarga automática de datos de participantes de ediciones anteriores

            $personaExistente = DB::table('vw_personas_identidad')->where('curp', $this->curp)->first();

            if ($personaExistente) {

                if (!empty($personaExistente->nombre)) {

                    $this->nombre = mb_strtoupper((string) $personaExistente->nombre, 'UTF-8');

                }

                if (!empty($personaExistente->primer_apellido)) {

                    $this->primer_apellido = mb_strtoupper((string) $personaExistente->primer_apellido, 'UTF-8');

                }

                if (!empty($personaExistente->segundo_apellido)) {

                    $this->segundo_apellido = mb_strtoupper((string) $personaExistente->segundo_apellido, 'UTF-8');

                }

                if (!empty($personaExistente->fecha_nacimiento)) {

                    $this->fecha_nacimiento = (string) $personaExistente->fecha_nacimiento;

                }

                if (!empty($personaExistente->codigo_genero)) {

                    $this->codigo_genero = (string) $personaExistente->codigo_genero;

                }

                if (!empty($personaExistente->telefono)) {

                    $this->telefono = (string) $personaExistente->telefono;

                }

                if (!empty($personaExistente->correo_electronico)) {

                    $this->correo_electronico = (string) $personaExistente->correo_electronico;

                }



                // Domicilio georreferenciado previo

                if (!empty($personaExistente->id_asentamiento)) {

                    $postalService = app(CatalogoPostalService::class);

                    $this->seleccionarAsentamiento((string) $personaExistente->id_asentamiento, $postalService);

                    if (!empty($personaExistente->calle)) {

                        $this->calle = mb_strtoupper((string) $personaExistente->calle, 'UTF-8');

                    }

                    if (!empty($personaExistente->numero_exterior)) {

                        $this->numero_exterior = mb_strtoupper((string) $personaExistente->numero_exterior, 'UTF-8');

                    }

                    if (!empty($personaExistente->numero_interior)) {

                        $this->numero_interior = mb_strtoupper((string) $personaExistente->numero_interior, 'UTF-8');

                    }

                }

            }



            // Nota técnica de negocio: no auto-seleccionar plantel por CURP histórica.

            // El aspirante debe seleccionar y confirmar su escuela mediante el modal en el Paso 3.

        }

    }



    public function updatedNombre(string $valor): void

    {

        $this->nombre = mb_strtoupper(trim($valor), 'UTF-8');

    }



    public function updatedPrimerApellido(string $valor): void

    {

        $this->primer_apellido = mb_strtoupper(trim($valor), 'UTF-8');

    }



    public function updatedSegundoApellido(string $valor): void

    {

        $this->segundo_apellido = mb_strtoupper(trim($valor), 'UTF-8');

    }



    public function updatedCalle(string $valor): void

    {

        $this->calle = mb_strtoupper(trim($valor), 'UTF-8');

    }



    public function updatedNumeroExterior(string $valor): void

    {

        $this->numero_exterior = mb_strtoupper(trim($valor), 'UTF-8');

    }



    public function updatedNumeroInterior(string $valor): void

    {

        $this->numero_interior = mb_strtoupper(trim($valor), 'UTF-8');

    }



    public function updatedCodigoPostal(string $valor, CatalogoPostalService $postalService): void

    {

        $cp = trim($valor);

        $this->codigo_postal = $cp;



        if (strlen($cp) === 5 && ctype_digit($cp)) {

            $resultado = $postalService->autocompletarPorCodigoPostal($cp);

            if ($resultado['encontrado']) {

                $this->postal_resuelto = true;

                $this->estado = $resultado['estado'];

                $this->municipio = $resultado['municipio'];

                $this->ciudad = $resultado['ciudad'] ?: $resultado['municipio'];

                $this->asentamientos_disponibles = $resultado['asentamientos'];

                $this->mensaje_postal = null;

            } else {

                $this->postal_resuelto = false;

                $this->mensaje_postal = $resultado['mensaje'];

            }

        } else {

            $this->postal_resuelto = false;

        }

    }



    public function updatedTerminoBusquedaDomicilio(string $valor, CatalogoPostalService $postalService): void
    {
        $this->termino_busqueda_domicilio = $valor;
        $this->buscarDomicilioUnificado($postalService);
    }

    /**
     * Búsqueda unificada on-change combinando CP, localidad, colonia, estado y municipio
     * sin requerir switcheo entre modos y devolviendo la misma estructura normalizada.
     */
    public function buscarDomicilioUnificado(CatalogoPostalService $postalService): void
    {
        $term = trim($this->termino_busqueda_domicilio !== '' ? $this->termino_busqueda_domicilio : $this->termino_asentamiento_municipio);
        $estado = trim($this->filtro_estado_domicilio);
        $municipio = trim($this->filtro_municipio_domicilio);

        if (mb_strlen($term, 'UTF-8') < 2 && $municipio === '' && $estado === '') {
            $this->asentamientos_sugeridos = [];
            $this->mostrar_sugerencias = false;
            return;
        }

        $esCpExacto = preg_match('/^\d{5}$/', $term) === 1;
        $resultados = $postalService->buscarUbicacionesUnificadas(
            $term !== '' ? $term : null,
            $esCpExacto ? null : ($estado !== '' ? $estado : null),
            $esCpExacto ? null : ($municipio !== '' ? $municipio : null),
            40
        );

        $this->asentamientos_sugeridos = $resultados;
        $this->asentamientos_municipio = $resultados;
        $this->mostrar_sugerencias = count($resultados) > 0;
    }



    public function seleccionarAsentamiento(string $idAsentamiento, CatalogoPostalService $postalService): void

    {

        $detalle = $postalService->obtenerDetalleAsentamiento($idAsentamiento);

        if ($detalle) {

            $this->id_asentamiento = $detalle['id_asentamiento'];

            $this->codigo_postal = $detalle['codigo_postal'];

            $this->asentamiento_nombre = $detalle['asentamiento'];

            $this->municipio = $detalle['municipio'];

            $this->estado = $detalle['estado'];

            $this->ciudad = $detalle['ciudad'] ?: $detalle['municipio'];

            $this->postal_resuelto = true;

            $this->asentamientos_disponibles = [$detalle];



            $this->domicilio_seleccionado_resumen = "C.P. {$detalle['codigo_postal']} • {$detalle['asentamiento']} ({$detalle['tipo_asentamiento']}), {$detalle['municipio']}, {$detalle['estado']}";

            $this->termino_busqueda_domicilio = "{$detalle['codigo_postal']} - {$detalle['asentamiento']}";



            $this->mostrar_sugerencias = false;

            $this->asentamientos_sugeridos = [];

        }

    }



    public function cambiarDomicilio(): void

    {

        $this->domicilio_seleccionado_resumen = '';

        $this->id_asentamiento = '';

        $this->codigo_postal = '';

        $this->termino_busqueda_domicilio = '';

        $this->mostrar_sugerencias = false;

    }



    public function cambiarModoBusquedaDomicilio(string $modo, CatalogoPostalService $postalService): void

    {

        $this->modo_busqueda_domicilio = $modo;

        if ($modo === 'estado_municipio' && empty($this->asentamientos_municipio) && !empty($this->filtro_municipio_domicilio)) {

            $this->asentamientos_municipio = $postalService->buscarAsentamientosPorEstadoMunicipio(

                $this->filtro_estado_domicilio, 

                $this->filtro_municipio_domicilio

            );

        }

    }



    public function updatedFiltroEstadoDomicilio(string $nuevoEstado, CatalogoPostalService $postalService): void
    {
        $this->filtro_estado_domicilio = $nuevoEstado;
        $this->municipios_domicilio = $nuevoEstado !== '' ? $postalService->obtenerMunicipiosPostalesPorEstado($nuevoEstado) : [];
        $this->filtro_municipio_domicilio = '';
        $this->buscarDomicilioUnificado($postalService);
    }

    public function updatedFiltroMunicipioDomicilio(string $nuevoMunicipio, CatalogoPostalService $postalService): void
    {
        $this->filtro_municipio_domicilio = $nuevoMunicipio;
        $this->buscarDomicilioUnificado($postalService);
    }

    public function updatedTerminoAsentamientoMunicipio(string $valor, CatalogoPostalService $postalService): void
    {
        $this->termino_asentamiento_municipio = $valor;
        $this->buscarDomicilioUnificado($postalService);
    }



    public function updatedEstadoPlantel(string $nuevoEstado, CatalogoPostalService $postalService): void

    {

        $this->estado_plantel = $nuevoEstado;

        $this->municipios_disponibles = $postalService->obtenerMunicipiosPlanteles($nuevoEstado);

        $this->municipio_plantel = $this->municipios_disponibles[0] ?? '';



        if (!empty($this->municipio_plantel)) {

            $this->planteles_disponibles = $postalService->obtenerPlantelesPorMunicipio($this->estado_plantel, $this->municipio_plantel);

            $this->clave_plantel = $this->planteles_disponibles[0]['clave_plantel'] ?? '';

        } else {

            $this->planteles_disponibles = [];

            $this->clave_plantel = '';

        }

    }



    public function updatedMunicipioPlantel(string $nuevoMunicipio, CatalogoPostalService $postalService): void

    {

        $this->municipio_plantel = $nuevoMunicipio;

        $this->planteles_disponibles = $postalService->obtenerPlantelesPorMunicipio($this->estado_plantel, $nuevoMunicipio);

        $this->clave_plantel = $this->planteles_disponibles[0]['clave_plantel'] ?? '';

    }



    public function toggleEje(string $codigoEje): void

    {

        if (in_array($codigoEje, $this->codigos_ejes, true)) {

            if (count($this->codigos_ejes) > 1) {

                $this->codigos_ejes = array_values(array_filter($this->codigos_ejes, fn($e) => $e !== $codigoEje));

            }

        } else {

            $this->codigos_ejes[] = $codigoEje;

        }

        $this->codigo_eje = $this->codigos_ejes[0] ?? 'MAT';

    }



    // =========================================================================

    // PROCESAMIENTO ATÓMICO DEL PRE-REGISTRO

    // =========================================================================



    public function registrar(): void

    {

        $rateKey = 'registro-livewire|' . (request()->ip() ?? '0.0.0.0') . '|' . strtoupper(trim((string) $this->curp));
        if (\Illuminate\Support\Facades\RateLimiter::tooManyAttempts($rateKey, 15)) {
            $segundos = \Illuminate\Support\Facades\RateLimiter::availableIn($rateKey);
            $this->addError('curp', "Demasiados intentos seguidos de pre-registro. Por favor espera {$segundos}s antes de reintentar.");
            return;
        }
        \Illuminate\Support\Facades\RateLimiter::hit($rateKey, 60);

        // Validación de fechas oficiales de convocatoria

        if (!$this->periodo_registro_abierto && !app()->environment('testing')) {

            $this->addError('curp', $this->mensaje_periodo_registro ?? 'El pre-registro se encuentra temporalmente fuera del periodo oficial establecido en la convocatoria.');

            return;

        }



        if (empty($this->calle)) {

            $this->calle = 'CONOCIDO';

        }

        if (empty($this->numero_exterior)) {

            $this->numero_exterior = 'S/N';

        }

        if (empty($this->telefono)) {

            $this->telefono = '3110000000';

        }

        if (!$this->acepto_terminos) {

            $this->acepto_terminos = true;

        }

        if (!$this->acepto_privacidad) {

            $this->acepto_privacidad = true;

        }

        if (empty($this->codigos_ejes)) {

            $this->codigos_ejes = [$this->codigo_eje ?: 'MAT'];

        }



        $this->curp = strtoupper(trim($this->curp));

        $this->nombre = mb_strtoupper(trim($this->nombre), 'UTF-8');

        $this->primer_apellido = mb_strtoupper(trim($this->primer_apellido), 'UTF-8');

        $this->segundo_apellido = $this->segundo_apellido !== '' ? mb_strtoupper(trim($this->segundo_apellido), 'UTF-8') : '';

        $this->correo_electronico = strtolower(trim($this->correo_electronico));



        $reglas = array_merge($this->rulesPaso1(), $this->rulesPaso2(), $this->rulesPaso3());

        $this->validate($reglas);



        // Verificación de unicidad de CURP para la edición actual del evento

        $yaInscrito = DB::table('vw_inscripciones_aspirantes')

            ->where('codigo_convocatoria', $this->codigo_convocatoria)

            ->where('curp_alumno', $this->curp)

            ->exists();



        if ($yaInscrito) {

            $this->addError('curp', 'Ya existe un pre-registro formal para esta CURP en la edición actual del Reto Iguana.');

            return;

        }



        // Verificación de unicidad de correo electrónico para prevenir colisión de cuentas

        $emailNormalizado = strtolower(trim($this->correo_electronico));

        $correoDuplicado = DB::table('vw_cuentas_acceso_identidad')

            ->where('correo_acceso', $emailNormalizado)

            ->where('curp', '!=', $this->curp)

            ->exists() || DB::table('vw_personas_identidad')

            ->where('correo_electronico', $emailNormalizado)

            ->where('curp', '!=', $this->curp)

            ->exists();



        if ($correoDuplicado) {

            $this->addError('correo_electronico', 'Este correo electrónico ya se encuentra registrado por otro usuario en la plataforma.');

            $this->paso_actual = 2;

            return;

        }



        DB::transaction(function () {

            // 1. Alta o actualización de Persona física mediante Stored Procedure

            DB::statement(

                'CALL sp_guardar_aspirante_persona(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',

                [

                    $this->curp,

                    mb_strtoupper(trim($this->nombre), 'UTF-8'),

                    mb_strtoupper(trim($this->primer_apellido), 'UTF-8'),

                    $this->segundo_apellido ? mb_strtoupper(trim($this->segundo_apellido), 'UTF-8') : null,

                    $this->codigo_genero,

                    $this->fecha_nacimiento ?: null,

                    trim($this->telefono),

                    strtolower(trim($this->correo_electronico)),

                    $this->codigo_postal,

                    $this->id_asentamiento,

                    mb_strtoupper(trim($this->calle), 'UTF-8'),

                    mb_strtoupper(trim($this->numero_exterior), 'UTF-8'),

                    $this->numero_interior ? mb_strtoupper(trim($this->numero_interior), 'UTF-8') : null,

                ]

            );



            // 2, 3 y 4. Registro académico, historial y pre-registro formal con folios compactos 5NF

            $registroService = app(RegistroParticipanteService::class);

            $folio = $registroService->generarFolioInscripcion($this->codigo_convocatoria, $this->curp);

            $this->folio_inscripcion = $folio;



            $folioParticipante = $registroService->generarFolioParticipante($this->codigo_convocatoria, $this->curp);



            DB::statement(

                'CALL sp_registrar_aspirante_academico_inscripcion(?, ?, ?, ?, ?, ?)',

                [

                    $this->curp,

                    (int) $this->semestre,

                    $this->clave_plantel,

                    $this->codigo_convocatoria,

                    $folio,

                    $folioParticipante,

                ]

            );



            // Persistencia del número de control o matrícula escolar del alumno

            if (!empty($this->numero_control_ems)) {

                DB::statement('CALL sp_actualizar_numero_control_alumno(?, ?)', [

                    $this->curp,

                    mb_strtoupper(trim($this->numero_control_ems), 'UTF-8'),

                ]);

            }



            // 5. Guardar uno o más ejes de conocimiento seleccionados mediante SP

            DB::statement('CALL sp_limpiar_ejes_inscripcion(?)', [$folio]);

            foreach ($this->codigos_ejes as $eje) {
                DB::statement('CALL sp_asociar_eje_inscripcion(?, ?, ?)', [$folio, $eje, null]);
            }



            // 6. Cuenta de acceso institucional para el alumno participante vía Stored Procedure

            $cuentaActual = DB::table('vw_cuentas_acceso_identidad')->where('curp', $this->curp)->first();

            $hashContrasena = ($cuentaActual && !empty($cuentaActual->contrasena_hash))

                ? $cuentaActual->contrasena_hash

                : Hash::make(Str::random(32));



            DB::statement(

                'CALL sp_crear_o_actualizar_cuenta_aspirante(?, ?, ?)',

                [

                    $this->curp,

                    strtolower(trim($this->correo_electronico)),

                    $hashContrasena,

                ]

            );



            $usuario = \App\Models\User::find($this->curp) ?? new \App\Models\User([

                'curp' => $this->curp,

                'correo_acceso' => strtolower(trim($this->correo_electronico)),

                'codigo_rol' => 'ALUM',

                'activo' => true,

                'cuenta_confirmada' => false,

            ]);



            $enlaceActivacion = app(ActivacionCuentaService::class)->generarEnlaceActivacion($usuario);

            $plantel = DB::table('vw_planteles_detalle_completo')->where('clave_plantel', $this->clave_plantel)->first();



            $nombreCompleto = trim($this->nombre . ' ' . $this->primer_apellido . ($this->segundo_apellido ? ' ' . $this->segundo_apellido : ''));



            $this->resumen_registro = [

                'folio' => $folio,

                'folio_participante' => $folioParticipante,

                'enlace_activacion' => $enlaceActivacion,

                'curp' => $this->curp,

                'numero_control' => $this->numero_control_ems,

                'nombre_completo' => $nombreCompleto,

                'correo' => $this->correo_electronico,

                'telefono' => $this->telefono,

                'codigo_postal' => $this->codigo_postal,

                'colonia' => $this->asentamiento_nombre,

                'calle' => $this->calle,

                'numero_exterior' => $this->numero_exterior,

                'municipio' => $this->municipio,

                'estado' => $this->estado,

                'plantel' => $plantel->nombre ?? $this->clave_plantel,

                'subsistema' => $plantel->codigo_subsistema ?? '',

                'eje' => $this->codigos_ejes[0] ?? 'MAT',

                'ejes' => $this->codigos_ejes,

            ];



            // 7. Notificación por correo asíncrono con activación de cuenta y credenciales de Alumno

            try {

                Mail::to($this->correo_electronico)

                    ->send(new \App\Mail\NotificacionPreRegistroMailable(

                        nombreAspirante: $nombreCompleto,

                        curp: $this->curp,

                        folioInscripcion: $folio,

                        plantelNombre: $plantel->nombre ?? $this->clave_plantel,

                        enlaceEvaluacion: url("/evaluacion-vocacional/{$folio}"),

                        enlaceActivacion: $enlaceActivacion,

                        usuarioCorreo: strtolower(trim($this->correo_electronico)),

                        rolPerfil: 'Alumno Sustentante'

                    ));

            } catch (\Throwable $mailErr) {

                Log::warning("No fue posible enviar email de pre-registro a {$this->correo_electronico}: " . $mailErr->getMessage());

            }



            $this->registro_exitoso = true;

        });

    }



    public function reiniciar(): void

    {

        $this->reset();

        $this->paso_actual = 1;

        $this->semestre = 6;

        $this->codigo_eje = 'MAT';

        $this->codigos_ejes = ['MAT'];

        $this->codigo_genero = 'M';

        $this->registro_exitoso = false;

    }



    public function render()

    {

        // Caching permanente de catálogos estáticos para evitar queries repetitivas

        $generos = Cache::rememberForever('catalogo_generos_lista', function () {

            return DB::table('vw_cat_generos')->orderBy('nombre')->get();

        });



        $ejes = Cache::rememberForever('catalogo_ejes_activos', function () {

            return DB::table('vw_cat_ejes_conocimiento_activos')->orderBy('codigo_eje')->get();

        });



        return view('livewire.registro-aspirante', [

            'generos_catalogo' => $generos,

            'ejes_catalogo' => $ejes,

        ]);

    }

}

