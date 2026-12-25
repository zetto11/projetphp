<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Teacher extends Model
{
    protected $table = 'enseignant';
    protected $primaryKey = 'id_enseignant';
    public $timestamps = false;
    protected $guarded = ['id_enseignant'];
    public function user() { return $this->belongsTo(User::class, 'id_utilisateur', 'id_utilisateur'); }
    public function teachings() { return $this->hasMany(Teaching::class, 'id_enseignant', 'id_enseignant'); }
}
