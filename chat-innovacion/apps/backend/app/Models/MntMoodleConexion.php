<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MntMoodleConexion extends Model
{
    protected $table = 'mnt_moodle_conexion';

    protected $fillable = [
        'usuario_id',
        'instance_key',
        'moodle_user_id',
        'username',
        'fullname',
        'token_encrypted',
        'status',
        'last_validated_at',
    ];

    protected $hidden = [
        'token_encrypted',
    ];

    protected function casts(): array
    {
        return [
            'token_encrypted' => 'encrypted',
            'last_validated_at' => 'datetime',
        ];
    }
}
