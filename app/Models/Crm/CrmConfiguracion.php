<?php

namespace App\Models\Crm;

use Illuminate\Database\Eloquent\Model;

class CrmConfiguracion extends Model
{
    protected $table = 'crm_configuracion';

    protected $fillable = [
        'clave',
        'valor',
        'descripcion',
    ];

    public static function get(string $clave, $default = null)
    {
        $registro = self::where('clave', $clave)->first();
        return $registro ? $registro->valor : $default;
    }
}
