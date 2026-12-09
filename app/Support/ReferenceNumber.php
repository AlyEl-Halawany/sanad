<?php

namespace App\Support;

use App\Models\Conversation;

class ReferenceNumber
{
    public static function next(): string
    {
        $next = (int) (Conversation::query()->max('id') ?? 0) + 1;

        return 'SAN-'.str_pad((string) $next, 5, '0', STR_PAD_LEFT);
    }
}
