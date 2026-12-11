<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AiTask extends Model
{
    protected $table = 'ai_tasks';
    protected $fillable = ['user_id', 'cas', 'statut', 'entree', 'resultat', 'erreur'];
    protected function casts(): array { return ['entree' => 'array', 'resultat' => 'array']; }
    public function user(): BelongsTo { return $this->belongsTo(User::class, 'user_id'); }
}
