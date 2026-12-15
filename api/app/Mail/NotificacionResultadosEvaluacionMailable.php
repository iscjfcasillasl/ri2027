<?php

declare(strict_types=1);

namespace App\Mail;

use App\Domains\Reconocimientos\Services\CorreoPlantillaInstitucionalService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NotificacionResultadosEvaluacionMailable extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * @param string $nombreAspirante
     * @param string $curp
     * @param string $tipoEvaluacion 'CONOCIMIENTOS' | 'VOCACIONAL_RIASEC' | 'IQ_LOGICO'
     * @param string $folioReferencia Folio del examen o de la evaluación psicométrica
     * @param array $detallesResultados Métricas específicas (calificación, percentil, perfil vocacional, desglose)
     * @param string|null $enlaceConsulta Enlace web directo para consultar o descargar el dictamen oficial
     */
    public function __construct(
        public string $nombreAspirante,
        public string $curp,
        public string $tipoEvaluacion,
        public string $folioReferencia,
        public array $detallesResultados = [],
        public ?string $enlaceConsulta = null
    ) {
        if (empty($this->enlaceConsulta)) {
            $this->enlaceConsulta = url("/resultados?folio={$this->folioReferencia}");
        }
    }

    public function envelope(): Envelope
    {
        $titulo = match ($this->tipoEvaluacion) {
            'CONOCIMIENTOS' => 'Resultados Oficiales de Examen STEM',
            'VOCACIONAL_RIASEC' => 'Dictamen de Orientación Vocacional RIASEC',
            'IQ_LOGICO' => 'Resultados de Razonamiento Lógico e IQ',
            default => 'Resultados de Evaluación Académica',
        };

        return new Envelope(
            subject: "{$titulo} — Reto Iguana 2027 ITNN",
        );
    }

    public function content(): Content
    {
        $resumenPartes = [];
        foreach ($this->detallesResultados as $k => $v) {
            if (is_scalar($v)) {
                $resumenPartes[] = ucfirst(str_replace('_', ' ', (string) $k)) . ': ' . (string) $v;
            }
        }
        $resumen = count($resumenPartes) > 0
            ? implode(' · ', array_slice($resumenPartes, 0, 4))
            : 'Evaluación completada y registrada en tu expediente oficial.';

        $render = app(CorreoPlantillaInstitucionalService::class)->renderizarCorreoPorTipo(
            'CORREO_RESULTADOS',
            [
                'destinatario' => ['nombre_completo' => $this->nombreAspirante, 'curp' => $this->curp],
                'registro' => ['folio_principal' => $this->folioReferencia],
                'resultados' => [
                    'tipo_evaluacion' => $this->tipoEvaluacion,
                    'resumen' => $resumen,
                ],
                'correo' => [
                    'enlace_accion' => $this->enlaceConsulta ?? url("/resultados?folio={$this->folioReferencia}"),
                ],
            ],
            'Resultados Oficiales — Reto Iguana 2027 ITNN'
        );

        if ($render !== null) {
            return new Content(htmlString: $render['html']);
        }

        return new Content(
            view: 'emails.notificacion_resultados_evaluacion',
        );
    }
}
