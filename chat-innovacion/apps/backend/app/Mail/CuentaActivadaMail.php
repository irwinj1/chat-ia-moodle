<?php

namespace App\Mail;

use App\Models\CtlConfiguracionSistema;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Notifica al usuario que su solicitud de registro fue aprobada y su cuenta
 * ya está activa para iniciar sesión con código al correo.
 */
class CuentaActivadaMail extends Mailable
{
    use Queueable, SerializesModels;

    /** @param array<int, string> $roles */
    public function __construct(
        public readonly string $nombre,
        public readonly array $roles = [],
    ) {}

    public function envelope(): Envelope
    {
        $plataforma = CtlConfiguracionSistema::query()->value('nombre_plataforma')
            ?? CtlConfiguracionSistema::DEFAULTS['nombre_plataforma'];

        return new Envelope(
            subject: "Tu cuenta en {$plataforma} ya está activada",
        );
    }

    public function content(): Content
    {
        $apariencia = CtlConfiguracionSistema::query()->first();

        return new Content(
            markdown: 'mail.cuenta-activada',
            with: [
                'nombre'      => $this->nombre,
                'roles'       => $this->roles,
                'plataforma'  => $apariencia->nombre_plataforma ?? CtlConfiguracionSistema::DEFAULTS['nombre_plataforma'],
                'institucion' => $apariencia->nombre_institucion ?? CtlConfiguracionSistema::DEFAULTS['nombre_institucion'],
            ],
        );
    }
}
