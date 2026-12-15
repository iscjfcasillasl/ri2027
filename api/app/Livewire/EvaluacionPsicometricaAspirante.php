<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\EvaluacionAspirante;
use App\Models\Inscripcion;
use App\Models\ReactivoPsicometrico;
use App\Services\EvaluacionPsicometricaService;
use Livewire\Component;

class EvaluacionPsicometricaAspirante extends Component
{
    public string $folio_inscripcion = '';
    public ?Inscripcion $inscripcion = null;

    // Control de Flujo: 'VOCACIONAL' | 'INVITACION_IQ' | 'IQ_TEST' | 'RESULTADOS'
    public string $paso_actual = 'VOCACIONAL';

    // Navegación unitaria 1 reactivo por pantalla
    public int $indice_vocacional = 0;
    public int $indice_iq = 0;

    // Respuestas del Inventario Vocacional RIASEC
    public array $respuestas_vocacionales = [];

    // Respuestas del Test de IQ Lógico Opcional
    public array $respuestas_iq = [];
    public bool $omite_iq = false;

    // Perfiles y Resultados Calculados
    public ?string $folio_evaluacion_voc = null;
    public ?string $perfil_vocacional = null;
    public ?string $area_primaria_nombre = null;
    public ?string $area_secundaria_nombre = null;
    public ?string $folio_evaluacion_iq = null;
    public ?string $clasificacion_iq = null;
    public ?float $ci_percentil = null;

    public function mount(string $folio): void
    {
        $this->folio_inscripcion = $folio;
        $this->inscripcion = Inscripcion::with(['alumno.persona', 'plantel'])->where('folio_inscripcion', $folio)->firstOrFail();

        // Protección anti-IDOR (PLA-144): solo el propio sustentante o administración central autorizada
        $user = \Illuminate\Support\Facades\Auth::guard('web')->user();
        $rol = strtoupper((string) ($user?->codigo_rol ?? ''));
        $esAdmin = in_array($rol, ['SUPER_ADMIN', 'ADM', 'DIR_ITNN', 'SUB_ACAD'], true);
        if (!$user || (!$esAdmin && strtoupper(trim((string) $user->curp)) !== strtoupper(trim((string) $this->inscripcion->curp_alumno)))) {
            abort(403, 'No tienes autorización para acceder o responder la evaluación de otro participante.');
        }

        // Verificar si ya cuenta con evaluación previa
        $evalVocPrevia = EvaluacionAspirante::where('folio_inscripcion', $folio)
            ->where('codigo_tipo', 'VOCACIONAL_RIASEC')
            ->where('codigo_estado', 'COMPLETADA')
            ->first();

        if ($evalVocPrevia) {
            $this->folio_evaluacion_voc = $evalVocPrevia->folio_evaluacion_psi;
            $this->perfil_vocacional = $evalVocPrevia->perfil_resultante;
            $this->area_primaria_nombre = $evalVocPrevia->areaPrimaria?->nombre;
            $this->area_secundaria_nombre = $evalVocPrevia->areaSecundaria?->nombre;

            $evalIQPrevia = EvaluacionAspirante::where('folio_inscripcion', $folio)
                ->where('codigo_tipo', 'IQ_LOGICO')
                ->where('codigo_estado', 'COMPLETADA')
                ->first();

            if ($evalIQPrevia) {
                $this->folio_evaluacion_iq = $evalIQPrevia->folio_evaluacion_psi;
                $this->clasificacion_iq = $evalIQPrevia->perfil_resultante;
                $this->ci_percentil = (float) $evalIQPrevia->percentil_estimado;
            }

            $this->paso_actual = 'RESULTADOS';
        }
    }

    public function seleccionarRespuestaVocacional(string $claveReactivo, string $letraOpcion): void
    {
        $this->respuestas_vocacionales[$claveReactivo] = $letraOpcion;
        $total = $this->obtenerReactivosVocacionales()->count();
        if ($this->indice_vocacional < ($total - 1)) {
            $this->indice_vocacional++;
        }
    }

    public function irVocacionalIndice(int $indice): void
    {
        $total = $this->obtenerReactivosVocacionales()->count();
        if ($total > 0) {
            $this->indice_vocacional = max(0, min($indice, $total - 1));
        }
    }

    public function anteriorVocacional(): void
    {
        if ($this->indice_vocacional > 0) {
            $this->indice_vocacional--;
        }
    }

    public function siguienteVocacional(): void
    {
        $total = $this->obtenerReactivosVocacionales()->count();
        if ($this->indice_vocacional < ($total - 1)) {
            $this->indice_vocacional++;
        }
    }

    public function guardarVocacional(EvaluacionPsicometricaService $service): void
    {
        $reactivosTotal = ReactivoPsicometrico::where('codigo_tipo', 'VOCACIONAL_RIASEC')->where('activo', true)->count();
        if (count($this->respuestas_vocacionales) < $reactivosTotal) {
            $this->dispatch('notificar', [
                'tipo' => 'warning',
                'mensaje' => 'Por favor responde a todas las afirmaciones vocacionales para un diagnóstico preciso.',
            ]);
            return;
        }

        // Crear evaluación y persistir respuestas
        $eval = $service->iniciarEvaluacion($this->inscripcion->curp_alumno, 'VOCACIONAL_RIASEC', $this->folio_inscripcion);
        foreach ($this->respuestas_vocacionales as $clave => $letra) {
            $service->registrarRespuesta($eval->folio_evaluacion_psi, $clave, $letra);
        }

        $evalProcesada = $service->finalizarEvaluacion($eval->folio_evaluacion_psi);

        $this->folio_evaluacion_voc = $evalProcesada->folio_evaluacion_psi;
        $this->perfil_vocacional = $evalProcesada->perfil_resultante;
        $this->area_primaria_nombre = $evalProcesada->areaPrimaria?->nombre;
        $this->area_secundaria_nombre = $evalProcesada->areaSecundaria?->nombre;

        // Pasar a la invitación opcional del test de IQ
        $this->paso_actual = 'INVITACION_IQ';
    }

    public function aceptarTestIQ(): void
    {
        $this->omite_iq = false;
        $this->indice_iq = 0;
        $this->paso_actual = 'IQ_TEST';
    }

    public function omitirTestIQ(): void
    {
        $this->omite_iq = true;
        $this->clasificacion_iq = 'Prueba Opcional Omitida por el Aspirante';
        $this->paso_actual = 'RESULTADOS';
    }

    public function seleccionarRespuestaIQ(string $claveReactivo, string $letraOpcion): void
    {
        $this->respuestas_iq[$claveReactivo] = $letraOpcion;
        $total = $this->obtenerReactivosIq()->count();
        if ($this->indice_iq < ($total - 1)) {
            $this->indice_iq++;
        }
    }

    public function irIqIndice(int $indice): void
    {
        $total = $this->obtenerReactivosIq()->count();
        if ($total > 0) {
            $this->indice_iq = max(0, min($indice, $total - 1));
        }
    }

    public function anteriorIQ(): void
    {
        if ($this->indice_iq > 0) {
            $this->indice_iq--;
        }
    }

    public function siguienteIQ(): void
    {
        $total = $this->obtenerReactivosIq()->count();
        if ($this->indice_iq < ($total - 1)) {
            $this->indice_iq++;
        }
    }

    public function guardarIQ(EvaluacionPsicometricaService $service): void
    {
        $reactivosTotal = ReactivoPsicometrico::where('codigo_tipo', 'IQ_LOGICO')->where('activo', true)->count();
        if (count($this->respuestas_iq) < $reactivosTotal) {
            $this->dispatch('notificar', [
                'tipo' => 'warning',
                'mensaje' => 'Por favor responde a todas las preguntas de la prueba de razonamiento lógico.',
            ]);
            return;
        }

        $eval = $service->iniciarEvaluacion($this->inscripcion->curp_alumno, 'IQ_LOGICO', $this->folio_inscripcion);
        foreach ($this->respuestas_iq as $clave => $letra) {
            $service->registrarRespuesta($eval->folio_evaluacion_psi, $clave, $letra);
        }

        $evalProcesada = $service->finalizarEvaluacion($eval->folio_evaluacion_psi);

        $this->folio_evaluacion_iq = $evalProcesada->folio_evaluacion_psi;
        $this->clasificacion_iq = $evalProcesada->perfil_resultante;
        $this->ci_percentil = (float) $evalProcesada->percentil_estimado;

        $this->paso_actual = 'RESULTADOS';
    }

    protected function obtenerReactivosVocacionales()
    {
        return app(\App\Services\CacheInstitucionalService::class)->remember(
            'reactivos_vocacional_riasec_activos',
            1800,
            static fn () => ReactivoPsicometrico::where('codigo_tipo', 'VOCACIONAL_RIASEC')
                ->where('activo', true)
                ->with(['opciones', 'area'])
                ->orderBy('orden')
                ->get(),
            [\App\Services\CacheInstitucionalService::NS_PSICOMETRICO]
        );
    }

    protected function obtenerReactivosIq()
    {
        return app(\App\Services\CacheInstitucionalService::class)->remember(
            'reactivos_iq_logico_activos',
            1800,
            static fn () => ReactivoPsicometrico::where('codigo_tipo', 'IQ_LOGICO')
                ->where('activo', true)
                ->with('opciones')
                ->orderBy('orden')
                ->get(),
            [\App\Services\CacheInstitucionalService::NS_PSICOMETRICO]
        );
    }

    public function render()
    {
        $reactivosVocacionales = $this->paso_actual === 'VOCACIONAL'
            ? $this->obtenerReactivosVocacionales()
            : collect();

        $reactivosIQ = $this->paso_actual === 'IQ_TEST'
            ? $this->obtenerReactivosIq()
            : collect();

        return view('livewire.evaluacion-psicometrica-aspirante', [
            'reactivosVocacionales' => $reactivosVocacionales,
            'reactivosIQ' => $reactivosIQ,
        ]);
    }
}
