<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'utilisateur';
    protected $primaryKey = 'id_utilisateur';
    public $timestamps = false;
    protected $fillable = ['nom_utilisateur', 'email', 'mot_de_passe_hash', 'role', 'actif'];
    protected $hidden = ['mot_de_passe_hash'];

    public function getAuthPasswordName(): string { return 'mot_de_passe_hash'; }
    public function getAuthPassword(): string { return (string) $this->mot_de_passe_hash; }
    public function isRole(string $role): bool { return $this->role === $role; }
    public function student() { return $this->hasOne(Student::class, 'id_utilisateur', 'id_utilisateur'); }
    public function teacher() { return $this->hasOne(Teacher::class, 'id_utilisateur', 'id_utilisateur'); }
}
