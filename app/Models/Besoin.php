<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Besoin extends Model
{
    protected $table = 'besoins';
    protected $fillable = ['formateur_id', 'classe_id', 'matiere_id', 'seances', 'duree_minutes', 'type_salle'];
    protected function casts(): array { return ['seances' => 'integer', 'duree_minutes' => 'integer']; }
    public function formateur(): BelongsTo { return $this->belongsTo(Formateur::class, 'formateur_id'); }
    public function classe(): BelongsTo { return $this->belongsTo(Classe::class, 'classe_id'); }
    public function matiere(): BelongsTo { return $this->belongsTo(Matiere::class, 'matiere_id'); }
}
