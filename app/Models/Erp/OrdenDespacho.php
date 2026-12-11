<?php

namespace App\Models\Erp;

use Illuminate\Database\Eloquent\Model;
use App\Models\Crm\CrmCotizacionSeguimiento;
use App\Models\Crm\CrmTareaSeguimiento;
use App\Models\Crm\CrmDemandaInsatisfecha;

class OrdenDespacho extends Model
{
    protected $table = 'ordenes_despacho';
    protected $primaryKey = 'id_orden_despacho';
    public $timestamps = true;

    protected $guarded = ['id_orden_despacho'];

    public function cliente()
    {
        return $this->belongsTo(Cliente::class, 'id_cliente', 'id_cliente');
    }

    public function vendedor()
    {
        return $this->belongsTo(UsuarioErp::class, 'id_usuario', 'id_usuario');
    }

    public function detalles()
    {
        return $this->hasMany(OrdenDespachoDetalle::class, 'id_orden_despacho', 'id_orden_despacho');
    }

    // Seguimiento específico del CRM
    public function seguimientoCrm()
    {
        return $this->hasOne(CrmCotizacionSeguimiento::class, 'id_orden_despacho', 'id_orden_despacho');
    }

    // Tareas automáticas de SLA
    public function tareas()
    {
        return $this->hasMany(CrmTareaSeguimiento::class, 'id_orden_despacho', 'id_orden_despacho');
    }

    // Reportes de falta de stock o medidas
    public function demandasInsatisfechas()
    {
        return $this->hasMany(CrmDemandaInsatisfecha::class, 'id_orden_despacho', 'id_orden_despacho');
    }

    public function getTotalSinIvaAttribute()
    {
        return (float) $this->detalles->sum('subtotal');
    }

    public function getEstadoNormalizadoAttribute(): string
    {
        return strtoupper(trim((string) ($this->estado ?? '')));
    }

    public function getEsAnuladaAttribute(): bool
    {
        return $this->estado_normalizado === 'ANULADA';
    }

    public function getEsFinalizadaErpAttribute(): bool
    {
        return in_array($this->estado_normalizado, ['FINALIZADA', 'DESPACHADA', 'FACTURADA'], true);
    }

    public function getEsperaAttribute(): bool
    {
        return in_array($this->estado_normalizado, ['COTIZACION', 'ESPERA', 'BORRADOR'], true);
    }
}
