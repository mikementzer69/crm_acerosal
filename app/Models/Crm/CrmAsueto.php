<?php

namespace App\Models\Crm;

use Illuminate\Database\Eloquent\Model;

class CrmAsueto extends Model
{
    protected $table = 'crm_asuetos';

    protected $fillable = [
        'fecha',
        'descripcion',
    ];

    protected $casts = [
        'fecha' => 'date',
    ];
}
