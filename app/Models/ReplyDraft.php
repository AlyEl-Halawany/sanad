<?php

namespace App\Models;

use App\Enums\DraftFeedback;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $conversation_id
 * @property int|null $user_id
 * @property string $body
 * @property string $provider
 * @property string $model
 * @property bool $grounded
 * @property float|null $top_score
 * @property array<int, array<string, mixed>>|null $citations
 * @property DraftFeedback|null $feedback
 * @property string|null $feedback_note
 * @property CarbonInterface|null $feedback_at
 * @property int $latency_ms
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
class ReplyDraft extends Model
{
    protected $fillable = [
        'conversation_id', 'user_id', 'body', 'provider', 'model', 'grounded',
        'top_score', 'citations', 'feedback', 'feedback_note', 'feedback_at', 'latency_ms',
    ];

    /**
     * @return array<string, string>
     */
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

    /**
     * @return BelongsTo<Conversation, $this>
     */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
