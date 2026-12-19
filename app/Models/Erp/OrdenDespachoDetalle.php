<?php

namespace App\Models\Erp;

use Illuminate\Database\Eloquent\Model;

class OrdenDespachoDetalle extends Model
{
    protected $table = 'ordenes_despacho_detalle';
    protected $primaryKey = 'id_detalle';
    public $timestamps = true;

    protected $guarded = ['id_detalle'];

    public function orden()
    {
        return $this->belongsTo(OrdenDespacho::class, 'id_orden_despacho', 'id_orden_despacho');
    }

    public function producto()
    {
        return $this->belongsTo(Producto::class, 'id_producto', 'id_producto');
    }

    public function familia()
    {
        return $this->belongsTo(Familia::class, 'id_familia', 'id_familia');
    }

    public function lote()
    {
        return $this->belongsTo(Lote::class, 'id_lote', 'id_lote');
    }

    public function pieza()
    {
        return $this->belongsTo(Pieza::class, 'id_pieza', 'id_pieza');
    }

    public function getSubtotalAttribute()
    {
        $precio = (float) ($this->precio_venta_sin_iva ?? 0);
        $libras = (float) ($this->cantidad_libras ?? 0) + (float) ($this->merma_libras ?? 0);
        $metros = (float) ($this->cantidad_metros ?? 0) + (float) ($this->merma_metros ?? 0);
        $cantidad = $libras > 0 ? $libras : ($metros > 0 ? $metros : 1);
        return round($precio * $cantidad, 2);
    }
}
