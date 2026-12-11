<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Contrainte extends Model
{
    protected $table = 'contraintes';
    protected $fillable = ['type', 'formateur_id', 'classe_id', 'jour', 'creneau', 'description', 'priorite'];
    protected function casts(): array { return ['priorite' => 'integer']; }
    public function formateur(): BelongsTo { return $this->belongsTo(Formateur::class, 'formateur_id'); }
    public function classe(): BelongsTo { return $this->belongsTo(Classe::class, 'classe_id'); }
    public function slot(): BelongsTo { return $this->belongsTo(Creneau::class, 'creneau'); }
}
