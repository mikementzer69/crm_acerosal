<?php

namespace App\Models\Erp;

use Illuminate\Database\Eloquent\Model;

class Familia extends Model
{
    protected $table = 'familias';
    protected $primaryKey = 'id_familia';
    public $timestamps = false;

    protected $guarded = ['id_familia'];

    public function productos()
    {
        return $this->hasMany(Producto::class, 'id_familia', 'id_familia');
    }
}
