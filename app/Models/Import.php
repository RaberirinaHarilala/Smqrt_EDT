<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Import extends Model
{
    protected $table = 'imports';
    protected $fillable = ['user_id', 'nom_fichier', 'chemin', 'statut', 'nb_lignes', 'nb_erreurs', 'resultat', 'erreur'];
    protected function casts(): array { return ['resultat' => 'array']; }
    public function user(): BelongsTo { return $this->belongsTo(User::class, 'user_id'); }
}
