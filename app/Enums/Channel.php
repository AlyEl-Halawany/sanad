<?php

namespace App\Enums;

enum Channel: string
{
    case Email = 'email';
    case WebForm = 'web_form';

    public function label(): string
    {
        return __('inbox.channel.'.$this->value);
    }
}
