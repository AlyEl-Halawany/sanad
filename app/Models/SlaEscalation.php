<?php

namespace App\Models;

use App\Enums\SlaKind;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $conversation_id
 * @property SlaKind $kind
 * @property CarbonInterface $due_at
 * @property CarbonInterface $breached_at
 * @property int $minutes_late
 * @property int|null $escalated_to
 * @property string|null $note
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
class SlaEscalation extends Model
{
    protected $fillable = ['conversation_id', 'kind', 'due_at', 'breached_at', 'minutes_late', 'escalated_to', 'note'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => SlaKind::class,
            'due_at' => 'datetime',
            'breached_at' => 'datetime',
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
    public function escalatedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'escalated_to');
    }
}
