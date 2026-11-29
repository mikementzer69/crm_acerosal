<?php

namespace App\Models\Crm;

use Illuminate\Database\Eloquent\Model;
use App\Models\Erp\OrdenDespacho;

class CrmCotizacionSeguimiento extends Model
{
    protected $table = 'crm_cotizacion_seguimiento';

    protected $fillable = [
        'id_orden_despacho',
        'estado_crm',
        'motivo_perdida',
        'detalle_motivo_perdida',
        'competidor_nombre',
        'permite_recontacto',
        'fecha_recontacto',
    ];

    protected $casts = [
        'permite_recontacto' => 'boolean',
        'fecha_recontacto' => 'date',
    ];

    public function ordenDespacho()
    {
        return $this->belongsTo(OrdenDespacho::class, 'id_orden_despacho', 'id_orden_despacho');
    }
}
