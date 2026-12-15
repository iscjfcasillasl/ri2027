<?php

declare(strict_types=1);

namespace App\Mail;

use App\Domains\Reconocimientos\Services\CorreoPlantillaInstitucionalService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\SerializesModels;

class NotificacionPreRegistroMailable extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $nombreAspirante,
        public string $curp,
        public string $folioInscripcion,
        public string $plantelNombre,
        public string $enlaceEvaluacion,
        public string $estadoInscripcion = 'PENDIENTE DE VALIDACIÓN POR COORDINADOR DE PLANTEL',
        public ?string $codigoQrUrl = null,
        public ?string $enlaceActivacion = null,
        public ?string $usuarioCorreo = null,
        public string $rolPerfil = 'Alumno Sustentante'
    ) {
        if (empty($this->codigoQrUrl)) {
            $this->codigoQrUrl = url("/verificar-documento/{$this->folioInscripcion}");
        }
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Activación de Cuenta y Confirmación de Registro — Reto Iguana 2027 ITNN',
        );
    }

    public function content(): Content
    {
        $render = app(CorreoPlantillaInstitucionalService::class)->renderizarCorreoPorTipo(
            'CORREO_PRE_REGISTRO',
            [
                'destinatario' => ['nombre_completo' => $this->nombreAspirante, 'curp' => $this->curp],
                'plantel' => ['nombre_oficial' => $this->plantelNombre],
                'registro' => ['folio_principal' => $this->folioInscripcion],
                'correo' => [
                    'estado_registro' => $this->estadoInscripcion,
                    'enlace_accion' => $this->enlaceActivacion ?? $this->enlaceEvaluacion,
                    'usuario_acceso' => (string) ($this->usuarioCorreo ?? ''),
                ],
            ],
            'Activación de Cuenta y Confirmación de Registro — Reto Iguana 2027 ITNN'
        );

        if ($render !== null) {
            return new Content(htmlString: $render['html']);
        }

        return new Content(
            view: 'emails.notificacion_pre_registro',
        );
    }
}
