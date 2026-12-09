<?php

namespace App\Enums;

enum DraftFeedback: string
{
    case Accepted = 'accepted';
    case Edited = 'edited';
    case Rejected = 'rejected';
}
