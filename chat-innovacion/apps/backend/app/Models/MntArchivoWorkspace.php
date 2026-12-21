<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MntArchivoWorkspace extends Model
{
    protected $table = 'mnt_archivo_workspace';

    protected $fillable = [
        'usuario_id',
        'agente_id',
        'nombre_original',
        'ruta_storage',
        'mime_type',
        'tamano_bytes',
        'sha256',
        'extracto_texto',
    ];

    protected $hidden = [
        'ruta_storage',
    ];

    protected function casts(): array
    {
        return [
            'tamano_bytes' => 'integer',
        ];
    }
}
