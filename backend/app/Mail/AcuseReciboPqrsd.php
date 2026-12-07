<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * El acuse de recibo de una solicitud ciudadana (matriz fila 252), enviado a la persona cuando dio
 * un correo. Va a la cola y lleva sólo lo que la persona necesita para consultar su solicitud:
 * radicado, código de seguimiento, tipo y fecha. No repite lo que escribió ni sus datos personales.
 */
final class AcuseReciboPqrsd extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    /**
     * @param  string  $radicado  Número de radicado (`2026-000001`).
     * @param  string  $codigoSeguimiento  Código para consultar el estado en línea.
     * @param  string  $tipoEtiqueta  Tipo de solicitud, en minúsculas y legible («petición»).
     * @param  string  $fechaRadicacion  Fecha de radicación ya formateada para quien lee.
     */
    public function __construct(
        public readonly string $radicado,
        public readonly string $codigoSeguimiento,
        public readonly string $tipoEtiqueta,
        public readonly string $fechaRadicacion,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Acuse de recibo de su {$this->tipoEtiqueta} — radicado {$this->radicado}");
    }

    public function content(): Content
    {
        return new Content(text: 'mail.acuse-pqrsd');
    }
}
