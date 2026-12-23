<?php

namespace App\Models\Erp;

use Illuminate\Database\Eloquent\Model;
use App\Models\Crm\CrmProspecto;
use App\Models\Crm\CrmInteraccion;
use App\Models\Crm\CrmTareaSeguimiento;

class Cliente extends Model
{
    protected $table = 'clientes';
    protected $primaryKey = 'id_cliente';
    public $timestamps = true;

    protected $guarded = ['id_cliente'];

    // Relación con cotizaciones de la empresa
    public function ordenesDespacho()
    {
        return $this->hasMany(OrdenDespacho::class, 'id_cliente', 'id_cliente');
    }

    // Interacciones registradas en el CRM
    public function interacciones()
    {
        return $this->hasMany(CrmInteraccion::class, 'id_entidad', 'id_cliente')
            ->where('tipo_entidad', 'CLIENTE');
    }

    // Tareas de seguimiento asignadas a este cliente
    public function tareasSeguimiento()
    {
        return $this->hasMany(CrmTareaSeguimiento::class, 'id_cliente', 'id_cliente');
    }

    // Mensajes de WhatsApp recibidos de este cliente
    public function mensajesWhatsapp()
    {
        return $this->hasMany(\App\Models\Crm\CrmWhatsappMensaje::class, 'id_entidad', 'id_cliente')
            ->where('tipo_entidad', 'CLIENTE');
    }
}
