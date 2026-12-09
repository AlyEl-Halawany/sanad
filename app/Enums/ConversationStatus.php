<?php

namespace App\Enums;

enum ConversationStatus: string
{
    case Open = 'open';
    case Pending = 'pending';
    case Snoozed = 'snoozed';
    case Resolved = 'resolved';
    case Closed = 'closed';

    public function label(): string
    {
        return __('inbox.status.'.$this->value);
    }

    public function isOpen(): bool
    {
        return in_array($this, [self::Open, self::Pending, self::Snoozed], true);
    }

    /** Statuses that count as unresolved work in SLA reporting. */
    /**
     * @return list<string>
     */
    public static function active(): array
    {
        return [self::Open->value, self::Pending->value, self::Snoozed->value];
    }
}
