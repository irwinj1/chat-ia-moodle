<?php

namespace App\Mail;

use App\Models\CtlConfiguracionSistema;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Correo con el código de acceso.
 *
 * No se encola: el usuario está esperando con la pantalla abierta, y un
 * trabajador caído convertiría el login en un silencio sin explicación.
 */
class CodigoAccesoMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $codigo,
        public readonly string $nombre,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Tu código de acceso: {$this->codigo}",
        );
    }

    public function content(): Content
    {
        $apariencia = CtlConfiguracionSistema::query()->first();

        return new Content(
            markdown: 'mail.codigo-acceso',
            with: [
                'codigo'      => $this->codigo,
                'nombre'      => $this->nombre,
                'minutos'     => (int) config('acceso.codigo.vigencia_minutos'),
                'plataforma'  => $apariencia->nombre_plataforma ?? CtlConfiguracionSistema::DEFAULTS['nombre_plataforma'],
                'institucion' => $apariencia->nombre_institucion ?? CtlConfiguracionSistema::DEFAULTS['nombre_institucion'],
            ],
        );
    }
}
