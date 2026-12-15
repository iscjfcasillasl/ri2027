<?php

declare(strict_types=1);

namespace App\Mail;

use App\Domains\Reconocimientos\Services\CorreoPlantillaInstitucionalService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EnvioDocumentoOficialAlumnoMailable extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param array<string, mixed> $datosDocumento
     * @param string|null $pdfBytes Contenido binario PDF del documento oficial
     */
    public function __construct(
        public array $datosDocumento,
        protected ?string $pdfBytes = null
    ) {}

    public function envelope(): Envelope
    {
        $titulo = (string) ($this->datosDocumento['tituloDocumento'] ?? 'Documento Oficial');
        $folio = (string) ($this->datosDocumento['folio'] ?? '');

        return new Envelope(
            subject: "{$titulo} ({$folio}) — Reto Iguana ITNN",
        );
    }

    public function content(): Content
    {
        $folio = (string) ($this->datosDocumento['folio'] ?? '');
        $titulo = (string) ($this->datosDocumento['tituloDocumento'] ?? 'Documento Oficial');
        $render = app(CorreoPlantillaInstitucionalService::class)->renderizarCorreoPorTipo(
            'CORREO_DOCUMENTO_OFICIAL',
            [
                'destinatario' => ['nombre_completo' => (string) ($this->datosDocumento['nombreDestinatario'] ?? $this->datosDocumento['nombre'] ?? 'Participante')],
                'documento' => ['titulo' => $titulo],
                'registro' => [
                    'folio_principal' => $folio,
                    'codigo_corto_qr' => (string) ($this->datosDocumento['codigoQr'] ?? $folio),
                ],
                'correo' => [
                    'enlace_accion' => (string) ($this->datosDocumento['urlVerificacion'] ?? url("/verificar-documento/{$folio}")),
                ],
            ],
            "{$titulo} ({$folio}) — Reto Iguana ITNN"
        );

        if ($render !== null) {
            return new Content(htmlString: $render['html']);
        }

        return new Content(
            view: 'emails.envio_documento_oficial_alumno',
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        if (empty($this->pdfBytes)) {
            return [];
        }

        $folioSeguro = preg_replace('/[^A-Za-z0-9\-_]/', '', (string) ($this->datosDocumento['folio'] ?? 'ITNN-DOC')) ?: 'ITNN-DOC';

        return [
            Attachment::fromData(fn (): string => (string) $this->pdfBytes, "Documento_Oficial_{$folioSeguro}.pdf")
                ->withMime('application/pdf'),
        ];
    }
}
