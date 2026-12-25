<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Grade extends Model
{
    protected $table = 'note';
    protected $primaryKey = 'id_note';
    public $timestamps = false;
    protected $guarded = ['id_note'];
    protected $casts = ['date_saisie' => 'datetime', 'valeur' => 'decimal:2'];
    public function evaluation() { return $this->belongsTo(Evaluation::class, 'id_evaluation', 'id_evaluation'); }
    public function registration() { return $this->belongsTo(Registration::class, 'id_inscription', 'id_inscription'); }
}
