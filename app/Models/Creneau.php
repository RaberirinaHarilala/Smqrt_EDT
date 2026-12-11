<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Creneau extends Model
{
    protected $table = 'creneaux';
    protected $fillable = ['jour', 'heure_debut', 'heure_fin'];
    public function cours(): HasMany { return $this->hasMany(Cours::class, 'creneau_id'); }
}
