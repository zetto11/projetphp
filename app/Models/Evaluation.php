<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Evaluation extends Model
{
    protected $table = 'evaluation';
    protected $primaryKey = 'id_evaluation';
    public $timestamps = false;
    protected $guarded = ['id_evaluation'];
    protected $casts = ['date_evaluation' => 'date'];
    public function teaching() { return $this->belongsTo(Teaching::class, 'id_enseignement', 'id_enseignement'); }
}
