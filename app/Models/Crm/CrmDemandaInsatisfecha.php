<?php

namespace App\Models\Crm;

use Illuminate\Database\Eloquent\Model;
use App\Models\Erp\OrdenDespacho;
use App\Models\Erp\Cliente;
use App\Models\Erp\Producto;
use App\Models\Erp\UsuarioErp;

class CrmDemandaInsatisfecha extends Model
{
    protected $table = 'crm_demanda_insatisfecha';

    protected $fillable = [
        'id_orden_despacho',
        'id_prospecto',
        'id_cliente',
        'id_usuario',
        'id_producto',
        'descripcion_material',
        'medida_solicitada',
        'cantidad_solicitada',
        'unidad_medida',
        'motivo',
        'estado_abastecimiento',
        'fecha_registro',
        'notas',
    ];

    protected $casts = [
        'fecha_registro' => 'datetime',
        'cantidad_solicitada' => 'decimal:4',
    ];

    public function ordenDespacho()
    {
        return $this->belongsTo(OrdenDespacho::class, 'id_orden_despacho', 'id_orden_despacho');
    }

    public function prospecto()
    {
        return $this->belongsTo(CrmProspecto::class, 'id_prospecto');
    }

    public function cliente()
    {
        return $this->belongsTo(Cliente::class, 'id_cliente', 'id_cliente');
    }

    public function usuario()
    {
        return $this->belongsTo(UsuarioErp::class, 'id_usuario', 'id_usuario');
    }

    public function producto()
    {
        return $this->belongsTo(Producto::class, 'id_producto', 'id_producto');
    }
}
