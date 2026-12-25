<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Announcement extends Model
{
    protected $table = 'annonce';
    protected $primaryKey = 'id_annonce';
    public $timestamps = false;
    protected $guarded = ['id_annonce'];
    protected $casts = ['date_publication' => 'datetime', 'date_expiration' => 'date', 'date_modification' => 'datetime'];
}
