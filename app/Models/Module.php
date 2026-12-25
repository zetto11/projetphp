<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Module extends Model
{
    protected $table = 'module';
    protected $primaryKey = 'id_module';
    public $timestamps = false;
    protected $guarded = ['id_module'];
}
