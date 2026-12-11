<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AiLog extends Model
{
    protected $table = 'ai_logs';
    protected $fillable = ['user_id', 'cas', 'prompt_envoye', 'reponse_ia', 'temps_reponse', 'statut', 'erreur'];
    public const UPDATED_AT = null;
    protected function casts(): array { return ['reponse_ia' => 'array']; }
    public function user(): BelongsTo { return $this->belongsTo(User::class, 'user_id'); }
}
