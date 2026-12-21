<?php

namespace App\Models;

use Database\Factories\MntMensajeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Mensaje de una conversación.
 *
 * Solo lleva created_at: un mensaje no se edita.
 */
class MntMensaje extends Model
{
    /** @use HasFactory<MntMensajeFactory> */
    use HasFactory;

    public const ROL_USUARIO = 'usuario';

    public const ROL_ASISTENTE = 'asistente';

    public const ROL_SISTEMA = 'sistema';

    public const ESTADO_COMPLETO = 'completo';

    public const ESTADO_CANCELADO = 'cancelado';

    public const ESTADO_ERROR = 'error';

    protected $table = 'mnt_mensaje';

    public const UPDATED_AT = null;

    protected $fillable = [
        'conversacion_id',
        'rol',
        'contenido',
        'tokens_prompt',
        'tokens_respuesta',
        'modelo_id',
        'version_agente_id',
        'id_peticion_proxy',
        'fuentes_web',
        'estado',
    ];

    protected function casts(): array
    {
        return [
            'tokens_prompt'    => 'integer',
            'tokens_respuesta' => 'integer',
            'fuentes_web'      => 'array',
        ];
    }

    /** @return BelongsTo<MntConversacion, $this> */
    public function conversacion(): BelongsTo
    {
        return $this->belongsTo(MntConversacion::class, 'conversacion_id');
    }

    /** @return BelongsTo<CtlModeloIa, $this> */
    public function modelo(): BelongsTo
    {
        return $this->belongsTo(CtlModeloIa::class, 'modelo_id');
    }
}
