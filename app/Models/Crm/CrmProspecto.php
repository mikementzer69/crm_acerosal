<?php

namespace App\Models\Crm;

use Illuminate\Database\Eloquent\Model;
use App\Models\Erp\Cliente;
use App\Models\Erp\UsuarioErp;

class CrmProspecto extends Model
{
    protected $table = 'crm_prospectos';

    protected $fillable = [
        'nombre',
        'empresa',
        'telefono',
        'whatsapp',
        'correo',
        'canal_adquisicion',
        'id_taller_referente',
        'acepta_boletin_tecnico',
        'id_usuario_asignado',
        'estado',
        'id_cliente_convertido',
        'notas',
    ];

    protected $casts = [
        'acepta_boletin_tecnico' => 'boolean',
    ];

    public function tallerReferente()
    {
        return $this->belongsTo(CrmTallerAliado::class, 'id_taller_referente');
    }

    public function vendedorAsignado()
    {
        return $this->belongsTo(UsuarioErp::class, 'id_usuario_asignado', 'id_usuario');
    }

    public function clienteConvertido()
    {
        return $this->belongsTo(Cliente::class, 'id_cliente_convertido', 'id_cliente');
    }

    public function interacciones()
    {
        return $this->hasMany(CrmInteraccion::class, 'id_entidad')
            ->where('tipo_entidad', 'PROSPECTO');
    }

    public function tareas()
    {
        return $this->hasMany(CrmTareaSeguimiento::class, 'id_prospecto');
    }

    public function calculos()
    {
        return $this->hasMany(CrmCalculo::class, 'id_prospecto');
    }

    public function mensajesWhatsapp()
    {
        return $this->hasMany(CrmWhatsappMensaje::class, 'id_entidad')
            ->where('tipo_entidad', 'PROSPECTO');
    }
}
