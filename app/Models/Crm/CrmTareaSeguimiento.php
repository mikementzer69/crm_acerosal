<?php

namespace App\Models\Crm;

use Illuminate\Database\Eloquent\Model;
use App\Models\Erp\OrdenDespacho;
use App\Models\Erp\Cliente;
use App\Models\Erp\UsuarioErp;

class CrmTareaSeguimiento extends Model
{
    protected $table = 'crm_tareas_seguimiento';

    protected $fillable = [
        'id_orden_despacho',
        'id_prospecto',
        'id_cliente',
        'id_usuario_asignado',
        'id_usuario_delegado',
        'fecha_programada',
        'fecha_ejecutada',
        'medio_contacto',
        'resultado',
        'atendido_a_tiempo',
        'estado',
        'notas',
    ];

    protected $casts = [
        'fecha_programada' => 'date',
        'fecha_ejecutada' => 'datetime',
        'atendido_a_tiempo' => 'boolean',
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

    public function vendedorAsignado()
    {
        return $this->belongsTo(UsuarioErp::class, 'id_usuario_asignado', 'id_usuario');
    }

    public function vendedorDelegado()
    {
        return $this->belongsTo(UsuarioErp::class, 'id_usuario_delegado', 'id_usuario');
    }
}
