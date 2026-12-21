<?php

namespace App\Models;

use Database\Factories\CtlModeloIaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Modelo de IA disponible en el proxy institucional.
 */
class CtlModeloIa extends Model
{
    /** @use HasFactory<CtlModeloIaFactory> */
    use HasFactory;

    protected $table = 'ctl_modelo_ia';

    protected $fillable = [
        'nombre',
        'clave_modelo',
        'descripcion',
        'ventana_contexto',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'activo'           => 'boolean',
            'ventana_contexto' => 'integer',
        ];
    }

    /**
     * Usuarios con acceso explícito a este modelo.
     *
     * @return BelongsToMany<MntUsuario, $this>
     */
    public function usuarios(): BelongsToMany
    {
        return $this->belongsToMany(MntUsuario::class, 'mnt_usuario_modelo', 'modelo_id', 'usuario_id')
            ->withPivot('otorgado_en');
    }
}
