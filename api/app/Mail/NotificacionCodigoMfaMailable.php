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

class NotificacionCodigoMfaMailable extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $nombreUsuario,
        public string $curp,
        public string $codigoMfa,
        public int $minutosVigencia = 10
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Código de Verificación de Acceso (MFA) — Reto Iguana ITNN',
        );
    }

    public function content(): Content
    {
        $render = app(CorreoPlantillaInstitucionalService::class)->renderizarCorreoPorTipo(
            'CORREO_MFA',
            [
                'destinatario' => ['nombre_completo' => $this->nombreUsuario, 'curp' => $this->curp],
                'correo' => [
                    'codigo_mfa' => $this->codigoMfa,
                    'minutos_vigencia' => (string) $this->minutosVigencia,
                ],
            ],
            'Código de Verificación de Acceso (MFA) — Reto Iguana ITNN'
        );

        if ($render !== null) {
            return new Content(htmlString: $render['html']);
        }

        return new Content(
            view: 'emails.notificacion_codigo_mfa',
        );
    }
}
