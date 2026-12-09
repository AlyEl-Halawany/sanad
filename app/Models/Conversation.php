<?php

namespace App\Models;

use App\Enums\Channel;
use App\Enums\ConversationStatus;
use App\Enums\Priority;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property string $reference
 * @property string $subject
 * @property int $contact_id
 * @property Channel $channel
 * @property ConversationStatus $status
 * @property Priority $priority
 * @property int|null $assignee_id
 * @property int|null $sla_policy_id
 * @property string $locale
 * @property CarbonInterface|null $first_message_at
 * @property CarbonInterface|null $last_message_at
 * @property CarbonInterface|null $last_inbound_at
 * @property CarbonInterface|null $first_response_at
 * @property CarbonInterface|null $resolved_at
 * @property CarbonInterface|null $snoozed_until
 * @property CarbonInterface|null $sla_first_response_due_at
 * @property CarbonInterface|null $sla_resolution_due_at
 * @property CarbonInterface|null $first_response_breached_at
 * @property CarbonInterface|null $resolution_breached_at
 * @property int $reopened_count
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
class Conversation extends Model
{
    protected $fillable = [
        'reference', 'subject', 'contact_id', 'channel', 'status', 'priority', 'assignee_id',
        'sla_policy_id', 'locale', 'first_message_at', 'last_message_at', 'last_inbound_at',
        'first_response_at', 'resolved_at', 'snoozed_until', 'sla_first_response_due_at',
        'sla_resolution_due_at', 'first_response_breached_at', 'resolution_breached_at', 'reopened_count',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'channel' => Channel::class,
            'status' => ConversationStatus::class,
            'priority' => Priority::class,
            'first_message_at' => 'datetime',
            'last_message_at' => 'datetime',
            'last_inbound_at' => 'datetime',
            'first_response_at' => 'datetime',
            'resolved_at' => 'datetime',
            'snoozed_until' => 'datetime',
            'sla_first_response_due_at' => 'datetime',
            'sla_resolution_due_at' => 'datetime',
            'first_response_breached_at' => 'datetime',
            'resolution_breached_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Contact, $this>
     */
    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    /**
     * @return BelongsTo<SlaPolicy, $this>
     */
    public function slaPolicy(): BelongsTo
    {
        return $this->belongsTo(SlaPolicy::class);
    }

    /**
     * @return HasMany<Message, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class)->orderBy('sent_at');
    }

    /**
     * @return HasOne<Message, $this>
     */
    public function latestMessage(): HasOne
    {
        return $this->hasOne(Message::class)->latestOfMany('sent_at');
    }

    /**
     * @return BelongsToMany<Tag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    /**
     * @return HasMany<ReplyDraft, $this>
     */
    public function drafts(): HasMany
    {
        return $this->hasMany(ReplyDraft::class);
    }

    /**
     * @return HasMany<SlaEscalation, $this>
     */
    public function escalations(): HasMany
    {
        return $this->hasMany(SlaEscalation::class);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', ConversationStatus::active());
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeAwaitingFirstResponse(Builder $query): Builder
    {
        return $query->whereNull('first_response_at');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeOverdue(Builder $query): Builder
    {
        return $query->where(function (Builder $inner) {
            $inner->where(fn (Builder $q) => $q->whereNull('first_response_at')
                ->whereNotNull('sla_first_response_due_at')
                ->where('sla_first_response_due_at', '<', now()))
                ->orWhere(fn (Builder $q) => $q->whereNull('resolved_at')
                    ->whereNotNull('sla_resolution_due_at')
                    ->where('sla_resolution_due_at', '<', now()));
        });
    }

    public function isOverdue(): bool
    {
        if ($this->first_response_breached_at || $this->resolution_breached_at) {
            return true;
        }

        if (! $this->first_response_at && $this->sla_first_response_due_at?->isPast()) {
            return true;
        }

        return ! $this->resolved_at && $this->sla_resolution_due_at?->isPast();
    }

    public function slaState(): string
    {
        if ($this->isOverdue()) {
            return 'breached';
        }

        $due = $this->first_response_at ? $this->sla_resolution_due_at : $this->sla_first_response_due_at;

        if (! $due) {
            return 'none';
        }

        return $due->diffInMinutes(now(), false) > -30 ? 'at_risk' : 'healthy';
    }
}
