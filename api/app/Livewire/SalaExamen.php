<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Services\ExamenCronometradoService;
use Exception;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Sala Virtual de Examen en Vivo - Reto Iguana 2026')]
class SalaExamen extends Component
{
    public string $folio_examen = '';
    public string $codigo_estado = 'PROG';
    public int $duracion_minutos = 90;
    public ?string $fecha_inicio = null;
    public ?string $fecha_finalizacion = null;
    public int $segundos_restantes = 0;
    public bool $finalizado = false;
    public bool $verificado_comite = false;
    public bool $resultados_publicados = false;
    public ?float $calificacion = null;
    public ?int $aciertos = null;
    public int $total_reactivos = 0;
    public float $indice_asertividad = 0.0;

    public array $alumno = [];
    public array $reactivos = [];
    public array $respuestas = [];
    public int $indice_actual = 0;

    public bool $mostrar_modal_finalizar = false;
    public ?string $notificacion_guardado = null;

    public function mount(string $folio, ExamenCronometradoService $servicio): void
    {
        $curpAlumno = auth('web')->user()?->curp ?? 'DEMO010101HNNSAL01';

        // Validar si el folio existe en la base de datos
        $existe = \App\Models\Examen::where('folio_examen', $folio)->exists();
        if (!$existe) {
            $examenModel = \App\Models\Examen::where('curp_alumno', $curpAlumno)
                ->orderByDesc('fecha_programada')
                ->first();
            $folio = $examenModel?->folio_examen ?? 'EX-SIM-DEMO-01';
        }

        $this->folio_examen = $folio;
        $this->sincronizarEstado($servicio);

        // Si ya hay respuestas registradas (recuperación de avance), posicionar en la primera pendiente
        if (!$this->finalizado && !empty($this->respuestas)) {
            foreach ($this->reactivos as $index => $r) {
                if (!isset($this->respuestas[$r['clave_reactivo']])) {
                    $this->indice_actual = $index;
                    break;
                }
            }
        }
    }

    /**
     * Sincroniza el estado actual con el servicio backend y el temporizador en servidor.
     */
    public function sincronizarEstado(ExamenCronometradoService $servicio): void
    {
        try {
            $datos = $servicio->iniciarOSincronizarSesion($this->folio_examen);
        } catch (\Throwable $e) {
            try {
                // Fallback resiliente: buscar cualquier examen activo del aspirante o el demo oficial
                $curpUser = auth('web')->user()?->curp ?? 'DEMO010101HNNSAL01';
                $examenAlt = \App\Models\Examen::where('curp_alumno', $curpUser)->orderByDesc('fecha_programada')->first()
                    ?? \App\Models\Examen::where('folio_examen', 'EX-SIM-DEMO-01')->first();

                if (!$examenAlt) {
                    $folioAlt = \Illuminate\Support\Facades\DB::table('vw_examenes_asignados')->value('folio_examen') ?? 'EX-SIM-DEMO-01';
                    $this->folio_examen = $folioAlt;
                } else {
                    $this->folio_examen = $examenAlt->folio_examen;
                }

                $datos = $servicio->obtenerOSincronizarSesion($this->folio_examen, false);
            } catch (\Throwable $exFallback) {
                \Illuminate\Support\Facades\Log::error('Fallo critico sincronizando examen: ' . $exFallback->getMessage());
                session()->flash('error', 'Error al sincronizar el examen: ' . $exFallback->getMessage());
                return;
            }
        }

        $this->codigo_estado = $datos['codigo_estado'];
        $this->duracion_minutos = $datos['duracion_minutos'];
        $this->fecha_inicio = $datos['fecha_inicio'];
        $this->fecha_finalizacion = $datos['fecha_finalizacion'];
        $this->segundos_restantes = $datos['segundos_restantes'];
        $this->finalizado = $datos['finalizado'];
        $this->verificado_comite = $datos['verificado_comite'] ?? false;
        $this->resultados_publicados = $datos['resultados_publicados'] ?? false;
        $this->calificacion = $datos['calificacion_obtenida'];
        $this->aciertos = $datos['aciertos'];
        $this->total_reactivos = $datos['total_reactivos'];

        $this->alumno = $datos['alumno'];
        $this->reactivos = $datos['reactivos'];
        $this->respuestas = $datos['respuestas'];
    }

    /**
     * Guarda de forma reactiva la opción seleccionada con telemetría de tiempo y auto-avance unitario.
     */
    public function seleccionarRespuesta(
        string $claveReactivo,
        string $letraOpcion,
        ExamenCronometradoService $servicio,
        int $tiempoSegundos = 0
    ): void {
        if ($this->finalizado) {
            return;
        }

        try {
            $servicio->guardarRespuesta($this->folio_examen, $claveReactivo, $letraOpcion, $tiempoSegundos);
            $this->respuestas[$claveReactivo] = $letraOpcion;

            // Confidencialidad reglamentaria: mantener puntaje/aciertos ocultos hasta dictamen del comité;
            // reportar únicamente porcentaje de avance completado sin exponer acierto en vivo.
            $totalReactivos = max(1, count($this->reactivos));
            $this->indice_asertividad = round((count($this->respuestas) / $totalReactivos) * 100, 1);

            // Auto-avance a la siguiente interrogante (Navegación Unitaria 1x1)
            if ($this->indice_actual < count($this->reactivos) - 1) {
                $this->indice_actual++;
                $this->notificacion_guardado = "Respuesta registrada (" . ($tiempoSegundos > 0 ? "{$tiempoSegundos}s" : "al instante") . "). Avanzando al reactivo " . ($this->indice_actual + 1) . " de " . count($this->reactivos) . ".";
            } else {
                $this->notificacion_guardado = "Respuesta registrada (" . ($tiempoSegundos > 0 ? "{$tiempoSegundos}s" : "al instante") . "). Has respondido todos los reactivos. Puedes revisar o concluir tu evaluación.";
            }
        } catch (Exception $e) {
            session()->flash('error', $e->getMessage());
            // Si el tiempo expiró durante el intento de guardado, re-sincronizar
            $this->sincronizarEstado($servicio);
        }
    }

    /**
     * Cambia a una pregunta específica de la lista.
     */
    public function cambiarPregunta(int $nuevoIndice): void
    {
        if ($nuevoIndice >= 0 && $nuevoIndice < count($this->reactivos)) {
            $this->indice_actual = $nuevoIndice;
            $this->notificacion_guardado = null;
        }
    }

    public function preguntaAnterior(): void
    {
        if ($this->indice_actual > 0) {
            $this->indice_actual--;
            $this->notificacion_guardado = null;
        }
    }

    public function preguntaSiguiente(): void
    {
        if ($this->indice_actual < count($this->reactivos) - 1) {
            $this->indice_actual++;
            $this->notificacion_guardado = null;
        }
    }

    /**
     * Se dispara cuando el temporizador llega a cero (por Alpine o por verificación periódica).
     */
    public function tiempoAgotado(ExamenCronometradoService $servicio): void
    {
        if ($this->finalizado) {
            return;
        }

        try {
            $servicio->finalizarExamen($this->folio_examen, true);
            $this->sincronizarEstado($servicio);
            $this->mostrar_modal_finalizar = false;
        } catch (Exception $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    /**
     * Muestra el modal de confirmación para concluir voluntariamente el examen.
     */
    public function abrirModalFinalizar(): void
    {
        $this->mostrar_modal_finalizar = true;
    }

    public function cerrarModalFinalizar(): void
    {
        $this->mostrar_modal_finalizar = false;
    }

    /**
     * Finaliza voluntariamente el examen y computa la calificación oficial.
     */
    public function finalizarExamen(ExamenCronometradoService $servicio): void
    {
        if ($this->finalizado) {
            return;
        }

        try {
            $servicio->finalizarExamen($this->folio_examen, false);
            $this->sincronizarEstado($servicio);
            $this->mostrar_modal_finalizar = false;
        } catch (Exception $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function render()
    {
        $reactivoActual = $this->reactivos[$this->indice_actual] ?? null;

        return view('livewire.sala-examen', [
            'reactivoActual' => $reactivoActual,
            'totalContestadas' => count($this->respuestas),
        ]);
    }
}
