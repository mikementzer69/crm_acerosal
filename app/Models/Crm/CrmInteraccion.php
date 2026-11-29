<?php

namespace App\Models\Crm;

use Illuminate\Database\Eloquent\Model;
use App\Models\Erp\UsuarioErp;
use App\Models\Erp\Cliente;

class CrmInteraccion extends Model
{
    protected $table = 'crm_interacciones';

    protected $fillable = [
        'tipo_entidad',
        'id_entidad',
        'id_usuario_cartera',
        'id_usuario_registro',
        'canal',
        'asunto',
        'detalle',
        'fecha_interaccion',
        'requiere_seguimiento',
    ];

    protected $casts = [
        'fecha_interaccion' => 'datetime',
        'requiere_seguimiento' => 'boolean',
    ];

    public function vendedorCartera()
    {
        return $this->belongsTo(UsuarioErp::class, 'id_usuario_cartera', 'id_usuario');
    }

    public function usuarioRegistro()
    {
        return $this->belongsTo(UsuarioErp::class, 'id_usuario_registro', 'id_usuario');
    }

    public function prospecto()
    {
        return $this->belongsTo(CrmProspecto::class, 'id_entidad');
    }

    public function cliente()
    {
        return $this->belongsTo(Cliente::class, 'id_entidad', 'id_cliente');
    }
}
