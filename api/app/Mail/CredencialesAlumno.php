<?php

namespace App\Mail;

use App\Domains\Reconocimientos\Services\CorreoPlantillaInstitucionalService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Mailable para enviar las credenciales de acceso al alumno registrado.
 */
class CredencialesAlumno extends Mailable
{
    use Queueable, SerializesModels;

    public string $nombreAlumno;
    public string $correo;
    public string $passwordPlano;

    public function __construct(string $nombreAlumno, string $correo, string $passwordPlano)
    {
        $this->nombreAlumno = $nombreAlumno;
        $this->correo = $correo;
        $this->passwordPlano = $passwordPlano;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Tus Credenciales - Concurso de Ciencias Básicas ITNN',
        );
    }

    public function content(): Content
    {
        $render = app(CorreoPlantillaInstitucionalService::class)->renderizarCorreoPorTipo(
            'CORREO_CREDENCIALES',
            [
                'destinatario' => ['nombre_completo' => $this->nombreAlumno],
                'correo' => [
                    'usuario_acceso' => $this->correo,
                    'clave_temporal' => $this->passwordPlano,
                    'enlace_accion' => url('/login'),
                ],
            ],
            'Tus Credenciales - Reto Iguana ITNN'
        );

        if ($render !== null) {
            return new Content(htmlString: $render['html']);
        }

        return new Content(
            view: 'emails.credenciales',
        );
    }
}
