<?php

namespace App\Models;

use App\Enums\Channel;
use App\Enums\MessageAuthor;
use App\Enums\MessageDirection;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $conversation_id
 * @property MessageDirection $direction
 * @property MessageAuthor $author_type
 * @property int|null $user_id
 * @property int|null $contact_id
 * @property string $body
 * @property Channel $channel
 * @property string|null $external_id
 * @property string|null $message_id_header
 * @property string|null $in_reply_to_header
 * @property string|null $references_header
 * @property array<int, array<string, mixed>>|null $attachments
 * @property CarbonInterface $sent_at
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
class Message extends Model
{
    protected $fillable = [
        'conversation_id', 'direction', 'author_type', 'user_id', 'contact_id', 'body', 'channel',
        'external_id', 'message_id_header', 'in_reply_to_header', 'references_header', 'attachments', 'sent_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'direction' => MessageDirection::class,
            'author_type' => MessageAuthor::class,
            'channel' => Channel::class,
            'attachments' => 'array',
            'sent_at' => 'datetime',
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
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsTo<Contact, $this>
     */
    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function isInbound(): bool
    {
        return $this->direction === MessageDirection::Inbound;
    }
}
