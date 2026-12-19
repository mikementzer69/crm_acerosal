<?php

namespace App\Models\Erp;

use Illuminate\Database\Eloquent\Model;

class Lote extends Model
{
    protected $table = 'lotes';
    protected $primaryKey = 'id_lote';
    public $timestamps = false;

    protected $guarded = ['id_lote'];

    public function producto()
    {
        return $this->belongsTo(Producto::class, 'id_producto', 'id_producto');
    }

    public function piezas()
    {
        return $this->hasMany(Pieza::class, 'id_lote', 'id_lote');
    }
}
