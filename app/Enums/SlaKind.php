<?php

namespace App\Enums;

enum SlaKind: string
{
    case FirstResponse = 'first_response';
    case Resolution = 'resolution';

    public function label(): string
    {
        return __('reports.sla_kind.'.$this->value);
    }
}
