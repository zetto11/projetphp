<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Student extends Model
{
    protected $table = 'etudiant';
    protected $primaryKey = 'id_etudiant';
    public $timestamps = false;
    protected $guarded = ['id_etudiant'];
    protected $casts = ['date_naissance' => 'date'];
    public function user() { return $this->belongsTo(User::class, 'id_utilisateur', 'id_utilisateur'); }
    public function registrations() { return $this->hasMany(Registration::class, 'id_etudiant', 'id_etudiant'); }
}
