<?php

namespace App\Models\Crm;

use Illuminate\Database\Eloquent\Model;
use App\Models\Erp\UsuarioErp;

class CrmMetaVendedor extends Model
{
    protected $table = 'crm_metas_vendedores';

    protected $fillable = [
        'id_usuario',
        'mes',
        'anio',
        'meta_contactos_diarios',
        'meta_monto_cotizado',
        'meta_monto_cerrado',
    ];

    protected $casts = [
        'meta_contactos_diarios' => 'integer',
        'meta_monto_cotizado' => 'decimal:2',
        'meta_monto_cerrado' => 'decimal:2',
    ];

    public function vendedor()
    {
        return $this->belongsTo(UsuarioErp::class, 'id_usuario', 'id_usuario');
    }
}
