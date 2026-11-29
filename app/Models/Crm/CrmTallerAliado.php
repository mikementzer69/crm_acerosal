<?php

namespace App\Models\Crm;

use Illuminate\Database\Eloquent\Model;
use App\Models\Erp\UsuarioErp;

class CrmTallerAliado extends Model
{
    protected $table = 'crm_talleres_aliados';

    protected $fillable = [
        'nombre_taller',
        'propietario_contacto',
        'telefono',
        'whatsapp',
        'direccion',
        'id_departamento',
        'id_municipio',
        'material_promocional_entregado',
        'fecha_entrega_material',
        'id_usuario_gestor',
        'comision_o_beneficio',
        'activo',
        'notas',
    ];

    protected $casts = [
        'material_promocional_entregado' => 'boolean',
        'fecha_entrega_material' => 'date',
        'activo' => 'boolean',
    ];

    public function prospectosReferidos()
    {
        return $this->hasMany(CrmProspecto::class, 'id_taller_referente');
    }

    public function gestor()
    {
        return $this->belongsTo(UsuarioErp::class, 'id_usuario_gestor', 'id_usuario');
    }
}
