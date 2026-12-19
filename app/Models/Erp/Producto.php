<?php

namespace App\Models\Erp;

use Illuminate\Database\Eloquent\Model;

class Producto extends Model
{
    protected $table = 'productos';
    protected $primaryKey = 'id_producto';
    public $timestamps = false;

    protected $guarded = ['id_producto'];

    public function familia()
    {
        return $this->belongsTo(Familia::class, 'id_familia', 'id_familia');
    }

    public function lotes()
    {
        return $this->hasMany(Lote::class, 'id_producto', 'id_producto');
    }

    public function piezas()
    {
        return $this->hasMany(Pieza::class, 'id_producto', 'id_producto');
    }
}
