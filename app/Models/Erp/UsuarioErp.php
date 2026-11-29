<?php

namespace App\Models\Erp;

use Illuminate\Database\Eloquent\Model;

class UsuarioErp extends Model
{
    protected $table = 'usuarios';
    protected $primaryKey = 'id_usuario';
    public $timestamps = true;

    protected $guarded = ['id_usuario'];

    protected $hidden = [
        'password',
    ];

    public function getNombreCompletoAttribute()
    {
        return trim("{$this->nombre} {$this->apellidos}");
    }
}
