<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cours extends Model
{
    protected $table = 'cours';
    protected $fillable = ['formateur_id', 'classe_id', 'matiere_id', 'salle_id', 'creneau_id', 'semaine'];
    protected function casts(): array { return ['semaine' => 'date']; }
    public function formateur(): BelongsTo { return $this->belongsTo(Formateur::class, 'formateur_id'); }
    public function classe(): BelongsTo { return $this->belongsTo(Classe::class, 'classe_id'); }
    public function matiere(): BelongsTo { return $this->belongsTo(Matiere::class, 'matiere_id'); }
    public function salle(): BelongsTo { return $this->belongsTo(Salle::class, 'salle_id'); }
    public function creneau(): BelongsTo { return $this->belongsTo(Creneau::class, 'creneau_id'); }
}
