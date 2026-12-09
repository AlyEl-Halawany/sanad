<?php

namespace App\Enums;

enum MessageAuthor: string
{
    case Contact = 'contact';
    case Agent = 'agent';
    case System = 'system';
}
