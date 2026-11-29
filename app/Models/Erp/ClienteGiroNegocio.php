<?php

namespace App\Models\Erp;

use Illuminate\Database\Eloquent\Model;

class ClienteGiroNegocio extends Model
{
    protected $table = 'cliente_gironegocio';
    public $timestamps = false;
    protected $guarded = ['id'];
}
