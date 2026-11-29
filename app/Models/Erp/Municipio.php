<?php

namespace App\Models\Erp;

use Illuminate\Database\Eloquent\Model;

class Municipio extends Model
{
    protected $table = 'erp_municipios';
    public $timestamps = false;
    protected $guarded = ['id'];

    public function departamento()
    {
        return $this->belongsTo(Departamento::class, 'depto_id', 'id');
    }
}
