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

class NotificacionRecuperacionMailable extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $curp,
        public string $correo,
        public string $enlaceRecuperacion,
        public string $minutosVigencia = '120'
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Restablecimiento Seguro de Contraseña — Reto Iguana ITNN',
        );
    }

    public function content(): Content
    {
        $render = app(CorreoPlantillaInstitucionalService::class)->renderizarCorreoPorTipo(
            'CORREO_RECUPERACION',
            [
                'destinatario' => ['nombre_completo' => $this->correo, 'curp' => $this->curp],
                'correo' => [
                    'usuario_acceso' => $this->correo,
                    'enlace_accion' => $this->enlaceRecuperacion,
                    'minutos_vigencia' => $this->minutosVigencia,
                ],
            ],
            'Restablecimiento Seguro de Contraseña — Reto Iguana ITNN'
        );

        if ($render !== null) {
            return new Content(htmlString: $render['html']);
        }

        return new Content(
            view: 'emails.recuperacion_contrasena',
        );
    }
}
