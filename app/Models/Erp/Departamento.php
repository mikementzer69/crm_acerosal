<?php

namespace App\Models\Erp;

use Illuminate\Database\Eloquent\Model;

class Departamento extends Model
{
    protected $table = 'erp_departamentos';
    public $timestamps = false;
    protected $guarded = ['id'];

    public function municipios()
    {
        return $this->hasMany(Municipio::class, 'depto_id', 'id');
    }
}
