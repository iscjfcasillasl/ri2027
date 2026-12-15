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

/**
 * Correo de designación/inscripción del director de un plantel participante.
 *
 * Si la cuenta es nueva incluye el enlace de activación; si la persona ya
 * tenía una cuenta activa se envía una confirmación sin enlace (la cuenta
 * permanece vigente y no se desactiva).
 */
class ActivacionDirectorPlantelMailable extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $nombreDirector,
        public string $curp,
        public string $correo,
        public string $nombrePlantel,
        public string $clavePlantel,
        public string $codigoConvocatoria,
        public string $nombreConvocatoria,
        public ?string $enlaceActivacion = null,
        public bool $cuentaNueva = true,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Activación de Plantel y Acceso a la Plataforma - Reto Iguana ITNN',
        );
    }

    public function content(): Content
    {
        $render = app(CorreoPlantillaInstitucionalService::class)->renderizarCorreoPorTipo(
            'CORREO_ACTIVACION_DIRECTOR',
            [
                'destinatario' => ['nombre_completo' => $this->nombreDirector, 'curp' => $this->curp],
                'plantel' => ['nombre_oficial' => $this->nombrePlantel, 'clave_plantel' => $this->clavePlantel],
                'correo' => [
                    'usuario_acceso' => $this->correo,
                    'enlace_accion' => $this->enlaceActivacion ?? url('/login'),
                    'minutos_vigencia' => '1440',
                ],
            ],
            'Activación de Plantel y Acceso a la Plataforma - Reto Iguana ITNN'
        );

        if ($render !== null) {
            return new Content(htmlString: $render['html']);
        }

        return new Content(
            view: 'emails.activacion_director_plantel',
        );
    }
}
