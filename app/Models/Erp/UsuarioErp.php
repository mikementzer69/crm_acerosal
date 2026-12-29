<?php

namespace App\Models\Erp;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class UsuarioErp extends Authenticatable
{
    use Notifiable;

    protected $table = 'usuarios';
    protected $primaryKey = 'id_usuario';
    public $timestamps = true;

    protected $guarded = ['id_usuario'];

    protected $hidden = [
        'password',
    ];

    public function rol()
    {
        return $this->belongsTo(Rol::class, 'id_rol', 'id_rol');
    }

    public function getNombreCompletoAttribute()
    {
        $nom = trim("{$this->nombre} {$this->apellidos}");
        return !empty($nom) ? $nom : $this->username;
    }

    public function getAuthIdentifierName()
    {
        return 'id_usuario';
    }

    public function getAuthPassword()
    {
        return $this->password;
    }

    public function getRememberToken()
    {
        return null;
    }

    public function setRememberToken($value)
    {
    }

    public function getRememberTokenName()
    {
        return '';
    }

    public function esAdmin(): bool
    {
        return in_array((int) $this->id_rol, [1, 4], true);
    }

    public function esSupervisorOAdmin(): bool
    {
        if ($this->esAdmin()) {
            return true;
        }

        $rolNombre = mb_strtoupper((string) ($this->rol?->name ?? ''));

        return str_contains($rolNombre, 'ADMIN')
            || str_contains($rolNombre, 'SUPER')
            || str_contains($rolNombre, 'GEREN');
    }
}
