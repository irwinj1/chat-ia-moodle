<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Identidad visual y textos personalizables del sistema (nombre de plataforma,
 * institución, logo principal, imagen y textos del login/registro).
 */
class CtlConfiguracionSistema extends Model
{
    public const DEFAULTS = [
        'nombre_plataforma'       => 'Asistente Institucional',
        'nombre_institucion'      => 'Institución Educativa',
        'login_panel_titulo'      => 'Plataforma de Asistentes IA',
        'login_panel_subtitulo'   => 'Asistentes de inteligencia artificial para tu comunidad académica.',
        'login_form_titulo'       => 'Entra con tu correo',
        'login_form_subtitulo'    => 'Te enviamos un código de 6 caracteres. No necesitas contraseña.',
        'login_boton_texto'       => 'Enviarme el código',
        'registro_form_titulo'    => 'Solicita tu cuenta',
        'registro_form_subtitulo' => 'Tu solicitud pasará a revisión para asignarte roles y permisos. Te avisaremos por correo cuando esté activa.',
    ];

    protected $table = 'ctl_configuracion_sistema';

    protected $fillable = [
        'nombre_plataforma',
        'nombre_institucion',
        'login_panel_titulo',
        'login_panel_subtitulo',
        'login_form_titulo',
        'login_form_subtitulo',
        'login_boton_texto',
        'registro_form_titulo',
        'registro_form_subtitulo',
        'logo_principal_path',
        'login_imagen_path',
    ];
}
