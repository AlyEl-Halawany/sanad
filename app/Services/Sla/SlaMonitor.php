<?php

namespace App\Services\Sla;

use App\Enums\ConversationStatus;
use App\Enums\SlaKind;
use App\Events\SlaBreached;
use App\Models\Conversation;
use App\Models\SlaEscalation;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Runs on the scheduler. Finds conversations whose first-response or resolution
 * clock has run out, records the breach once, points it at a supervisor and
 * broadcasts it so the inbox can raise it in real time.
 */
class SlaMonitor
{
    public function __construct(private readonly BusinessClock $clock)
    {
    }

    /**
     * @return Collection<int, SlaEscalation>
     */
    public function escalate(): Collection
    {
        $created = collect();

        foreach ($this->candidates() as $conversation) {
            foreach ($this->breaches($conversation) as $breach) {
                if ($breach['existing']) {
                    continue;
                }

                $escalation = SlaEscalation::create([
                    'conversation_id' => $conversation->id,
                    'kind' => $breach['kind'],
                    'due_at' => $breach['due_at'],
                    'breached_at' => $breach['breached_at'],
                    'minutes_late' => $breach['minutes_late'],
                    'escalated_to' => $this->supervisor()?->id,
                    'note' => $breach['kind'] === SlaKind::FirstResponse
                        ? 'First response clock expired.'
                        : 'Resolution clock expired.',
                ]);

                $conversation->forceFill([
                    $breach['kind'] === SlaKind::FirstResponse ? 'first_response_breached_at' : 'resolution_breached_at' => $breach['breached_at'],
                ])->save();

                SlaBreached::dispatch($escalation);
                $created->push($escalation);
            }
        }

        return $created;
    }

    /**
     * @return Collection<int, Conversation>
     */
    private function candidates(): Collection
    {
        return Conversation::query()
            ->whereIn('status', ConversationStatus::active())
            ->where(function ($query) {
                $query->where(function ($q) {
                    $q->whereNull('first_response_at')->whereNotNull('sla_first_response_due_at')->where('sla_first_response_due_at', '<=', now());
                })->orWhere(function ($q) {
                    $q->whereNull('resolved_at')->whereNotNull('sla_resolution_due_at')->where('sla_resolution_due_at', '<=', now());
                });
            })
            ->with(['escalations', 'slaPolicy'])
            ->get();
    }

    /**
     * @return list<array{kind:SlaKind, due_at:CarbonInterface, breached_at:CarbonInterface, minutes_late:int, existing:bool}>
     */
    private function breaches(Conversation $conversation): array
    {
        $breaches = [];

        if ($conversation->first_response_at === null && $conversation->sla_first_response_due_at?->isPast()) {
            $breaches[] = $this->breach($conversation, SlaKind::FirstResponse, $conversation->sla_first_response_due_at);
        }

        if ($conversation->resolved_at === null && $conversation->sla_resolution_due_at?->isPast()) {
            $breaches[] = $this->breach($conversation, SlaKind::Resolution, $conversation->sla_resolution_due_at);
        }

        return $breaches;
    }

    /**
     * @return array{kind:SlaKind, due_at:CarbonInterface, breached_at:CarbonInterface, minutes_late:int, existing:bool}
     */
    private function breach(Conversation $conversation, SlaKind $kind, CarbonInterface $dueAt): array
    {
        $policy = $conversation->slaPolicy;
        $grace = $policy?->escalation_grace_minutes ?? 0;
        $breachedAt = $dueAt->copy()->addMinutes($grace);

        return [
            'kind' => $kind,
            'due_at' => $dueAt,
            'breached_at' => $breachedAt->isFuture() ? now() : $breachedAt,
            'minutes_late' => $this->clock->minutesBetween($dueAt, now()),
            'existing' => $conversation->escalations->contains(fn (SlaEscalation $e) => $e->kind === $kind),
        ];
    }

    private function supervisor(): ?User
    {
        return User::query()->whereIn('role', ['admin', 'supervisor'])->orderBy('id')->first();
    }
}
