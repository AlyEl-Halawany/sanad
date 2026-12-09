<?php

namespace App\Models;

use App\Enums\DraftFeedback;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReplyDraft extends Model
{
    use HasFactory;

    protected $fillable = [
        'conversation_id', 'user_id', 'body', 'provider', 'model', 'grounded',
        'top_score', 'citations', 'feedback', 'feedback_note', 'feedback_at', 'latency_ms',
    ];

    protected function casts(): array
    {
        return [
            'citations' => 'array',
            'grounded' => 'boolean',
            'top_score' => 'float',
            'feedback' => DraftFeedback::class,
            'feedback_at' => 'datetime',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
