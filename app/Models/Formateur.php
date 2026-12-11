<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Formateur extends Model
{
    protected $table = 'formateurs';
    protected $fillable = ['nom', 'prenom', 'matricule', 'telephone', 'email', 'specialite', 'max_heures_semaine', 'actif'];
    protected function casts(): array { return ['actif' => 'boolean', 'max_heures_semaine' => 'integer']; }
    public function cours(): HasMany { return $this->hasMany(Cours::class, 'formateur_id'); }
    public function contraintes(): HasMany { return $this->hasMany(Contrainte::class, 'formateur_id'); }
    public function besoins(): HasMany { return $this->hasMany(Besoin::class, 'formateur_id'); }
}
