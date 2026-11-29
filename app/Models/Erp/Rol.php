<?php

namespace App\Models\Erp;

use Illuminate\Database\Eloquent\Model;

class Rol extends Model
{
    protected $table = 'roles';
    protected $primaryKey = 'id_rol';
    public $timestamps = true;
    protected $guarded = ['id_rol'];
}
