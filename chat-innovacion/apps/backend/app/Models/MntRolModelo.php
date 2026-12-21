<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Modelo que recibe todo usuario de un rol.
 *
 * Es la base que le toca a cualquiera con ese rol; `mnt_usuario_modelo` añade
 * excepciones por persona. El acceso efectivo es la unión de ambas.
 */
class MntRolModelo extends Model
{
    use HasFactory;

    protected $table = 'mnt_rol_modelo';

    public $timestamps = false;

    protected $fillable = [
        'rol',
        'modelo_id',
        'otorgado_en',
    ];

    protected function casts(): array
    {
        return [
            'otorgado_en' => 'datetime',
        ];
    }

    public function modelo(): BelongsTo
    {
        return $this->belongsTo(CtlModeloIa::class, 'modelo_id');
    }
}
