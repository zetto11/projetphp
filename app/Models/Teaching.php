<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Teaching extends Model
{
    protected $table = 'enseignement';
    protected $primaryKey = 'id_enseignement';
    public $timestamps = false;
    protected $guarded = ['id_enseignement'];
    public function module() { return $this->belongsTo(Module::class, 'id_module', 'id_module'); }
    public function teacher() { return $this->belongsTo(Teacher::class, 'id_enseignant', 'id_enseignant'); }
    public function evaluations() { return $this->hasMany(Evaluation::class, 'id_enseignement', 'id_enseignement'); }
}
