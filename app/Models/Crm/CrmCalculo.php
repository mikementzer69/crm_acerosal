<?php

namespace App\Models\Crm;

use Illuminate\Database\Eloquent\Model;
use App\Models\Erp\Cliente;
use App\Models\Erp\OrdenDespacho;
use App\Models\Erp\UsuarioErp;

class CrmCalculo extends Model
{
    protected $table = 'crm_calculos';

    protected $fillable = [
        'codigo',
        'id_prospecto',
        'id_cliente',
        'id_usuario',
        'id_empresa',
        'total_metros',
        'total_libras',
        'subtotal_sin_iva',
        'iva',
        'total_con_iva',
        'estado',
        'id_orden_despacho',
        'motivo_precio',
        'observaciones',
    ];

    protected $casts = [
        'total_metros' => 'decimal:4',
        'total_libras' => 'decimal:4',
        'subtotal_sin_iva' => 'decimal:2',
        'iva' => 'decimal:2',
        'total_con_iva' => 'decimal:2',
    ];

    public function detalles()
    {
        return $this->hasMany(CrmCalculoDetalle::class, 'id_calculo');
    }

    public function prospecto()
    {
        return $this->belongsTo(CrmProspecto::class, 'id_prospecto');
    }

    public function cliente()
    {
        return $this->belongsTo(Cliente::class, 'id_cliente', 'id_cliente');
    }

    public function vendedor()
    {
        return $this->belongsTo(UsuarioErp::class, 'id_usuario', 'id_usuario');
    }

    public function ordenDespacho()
    {
        return $this->belongsTo(OrdenDespacho::class, 'id_orden_despacho', 'id_orden_despacho');
    }
}
