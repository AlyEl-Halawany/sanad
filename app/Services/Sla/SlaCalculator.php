<?php

namespace App\Services\Sla;

use App\Enums\Priority;
use App\Models\Conversation;
use App\Models\SlaPolicy;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Applies the matching SLA policy to a conversation and stamps the due dates.
 * Due dates are computed once, at intake, so editing a policy later does not
 * move the clock on tickets that are already running.
 */
class SlaCalculator
{
    public function __construct(private readonly BusinessClock $clock) {}

    public function apply(Conversation $conversation, ?SlaPolicy $policy = null): Conversation
    {
        $policy ??= $conversation->slaPolicy
            ?? SlaPolicy::resolveFor(optional($conversation->priority)->value ?? Priority::Normal->value);

        $start = $conversation->first_message_at
            ?? $conversation->created_at
            ?? $this->clock->now();

        $conversation->sla_policy_id = $policy->id;
        $conversation->sla_first_response_due_at = $this->dueAt($start, $policy->first_response_minutes, $policy->business_hours_only);
        $conversation->sla_resolution_due_at = $this->dueAt($start, $policy->resolution_minutes, $policy->business_hours_only);
        $conversation->save();

        return $conversation;
    }

    public function dueAt(CarbonInterface $start, int $minutes, bool $businessHoursOnly = true): CarbonImmutable
    {
        return $this->clock->addMinutes($start, $minutes, $businessHoursOnly);
    }
}
