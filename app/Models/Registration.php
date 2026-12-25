<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Registration extends Model
{
    protected $table = 'inscription';
    protected $primaryKey = 'id_inscription';
    public $timestamps = false;
    protected $guarded = ['id_inscription'];
}
