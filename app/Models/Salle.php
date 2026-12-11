<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Salle extends Model
{
    protected $table = 'salles';
    protected $fillable = ['nom', 'capacite', 'type'];
    protected function casts(): array { return ['capacite' => 'integer']; }
    public function cours(): HasMany { return $this->hasMany(Cours::class, 'salle_id'); }
    public function classes(): HasMany { return $this->hasMany(Classe::class, 'salle_principale'); }
}
