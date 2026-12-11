<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Classe extends Model
{
    protected $table = 'classes';
    protected $fillable = ['nom', 'niveau', 'effectif', 'salle_principale'];
    protected function casts(): array { return ['effectif' => 'integer']; }
    public function sallePrincipale(): BelongsTo { return $this->belongsTo(Salle::class, 'salle_principale'); }
    public function cours(): HasMany { return $this->hasMany(Cours::class, 'classe_id'); }
    public function contraintes(): HasMany { return $this->hasMany(Contrainte::class, 'classe_id'); }
    public function besoins(): HasMany { return $this->hasMany(Besoin::class, 'classe_id'); }
}
