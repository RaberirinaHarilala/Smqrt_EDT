<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Matiere extends Model
{
    protected $table = 'matieres';
    protected $fillable = ['nom', 'coefficient', 'couleur'];
    protected function casts(): array { return ['coefficient' => 'decimal:2']; }
    public function cours(): HasMany { return $this->hasMany(Cours::class, 'matiere_id'); }
    public function besoins(): HasMany { return $this->hasMany(Besoin::class, 'matiere_id'); }
}
