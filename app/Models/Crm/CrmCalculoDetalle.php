<?php

namespace App\Models\Crm;

use Illuminate\Database\Eloquent\Model;
use App\Models\Erp\Familia;
use App\Models\Erp\Producto;

class CrmCalculoDetalle extends Model
{
    protected $table = 'crm_calculos_detalle';

    protected $fillable = [
        'id_calculo',
        'id_familia',
        'nombre_familia',
        'id_producto',
        'descripcion_producto',
        'medida_solicitada',
        'cantidad_cortes',
        'medida_unitaria',
        'unidad_entrada',
        'valor_entrada',
        'cantidad_metros',
        'peso_lb_mts',
        'tolerancia_unitaria_mts',
        'merma_metros',
        'cantidad_libras',
        'merma_libras',
        'tipo_precio',
        'precio_venta_sin_iva',
        'precio_unitario_corte',
        'subtotal',
        'tenia_stock',
    ];

    protected $casts = [
        'cantidad_cortes' => 'integer',
        'medida_unitaria' => 'decimal:4',
        'valor_entrada' => 'decimal:4',
        'cantidad_metros' => 'decimal:4',
        'peso_lb_mts' => 'decimal:4',
        'tolerancia_unitaria_mts' => 'decimal:4',
        'merma_metros' => 'decimal:4',
        'cantidad_libras' => 'decimal:4',
        'merma_libras' => 'decimal:4',
        'precio_venta_sin_iva' => 'decimal:4',
        'precio_unitario_corte' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'tenia_stock' => 'boolean',
    ];

    public function calculo()
    {
        return $this->belongsTo(CrmCalculo::class, 'id_calculo');
    }

    public function familia()
    {
        return $this->belongsTo(Familia::class, 'id_familia', 'id_familia');
    }

    public function producto()
    {
        return $this->belongsTo(Producto::class, 'id_producto', 'id_producto');
    }
}
