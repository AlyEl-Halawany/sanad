<?php

namespace App\Services\Reporting;

use App\Enums\ConversationStatus;
use App\Enums\DraftFeedback;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\ReplyDraft;
use App\Models\SlaEscalation;
use App\Models\User;
use App\Services\Sla\BusinessClock;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The numbers the desk is judged on: how fast it answers, how fast it closes,
 * how often it keeps its SLA, and whether the drafts it is offered are good
 * enough to send.
 */
class DeskMetrics
{
    public function __construct(private readonly BusinessClock $clock) {}

    /**
     * @return array<string, mixed>
     */
    public function summary(Carbon $from, Carbon $to): array
    {
        $conversations = Conversation::query()
            ->whereBetween('created_at', [$from, $to])
            ->get();

        $responded = $conversations->filter(fn (Conversation $c) => $c->first_response_at !== null);
        $resolved = $conversations->filter(fn (Conversation $c) => $c->resolved_at !== null);

        $firstResponseMinutes = $responded->map(fn (Conversation $c) => $this->clock->minutesBetween($c->created_at, $c->first_response_at));
        $resolutionMinutes = $resolved->map(fn (Conversation $c) => $this->clock->minutesBetween($c->created_at, $c->resolved_at));

        $breaches = SlaEscalation::query()
            ->whereBetween('created_at', [$from, $to])
            ->count();

        $dueCount = $conversations->filter(fn (Conversation $c) => $c->sla_first_response_due_at !== null)->count();
        $onTime = $conversations->filter(fn (Conversation $c) => $c->first_response_at !== null && $c->first_response_breached_at === null)->count();

        $drafts = ReplyDraft::query()->whereBetween('created_at', [$from, $to])->get();
        $graded = $drafts->filter(fn (ReplyDraft $d) => $d->feedback !== null);

        return [
            'volume' => $conversations->count(),
            'open' => Conversation::query()->whereIn('status', ConversationStatus::active())->count(),
            'first_response_minutes' => $this->median($firstResponseMinutes),
            'resolution_minutes' => $this->median($resolutionMinutes),
            'sla_compliance' => $dueCount === 0 ? null : round($onTime / $dueCount, 4),
            'breaches' => $breaches,
            'draft_acceptance' => $graded->isEmpty() ? null : round(
                $graded->filter(fn (ReplyDraft $d) => in_array($d->feedback, [DraftFeedback::Accepted, DraftFeedback::Edited], true))->count() / $graded->count(),
                4,
            ),
            'drafts_sent' => $graded->count(),
            'drafts_offered' => $drafts->count(),
        ];
    }

    /**
     * @return Collection<int, array{day:string, total:int, resolved:int}>
     */
    public function volumeByDay(int $days = 14): Collection
    {
        $start = now()->subDays($days - 1)->startOfDay();

        $rows = Conversation::query()
            ->where('created_at', '>=', $start)
            ->select(DB::raw('date(created_at) as day'), DB::raw('count(*) as total'))
            ->groupBy('day')
            ->pluck('total', 'day');

        $resolved = Conversation::query()
            ->where('resolved_at', '>=', $start)
            ->select(DB::raw('date(resolved_at) as day'), DB::raw('count(*) as total'))
            ->groupBy('day')
            ->pluck('total', 'day');

        $series = collect();
        for ($i = 0; $i < $days; $i++) {
            $day = $start->copy()->addDays($i)->toDateString();
            $series->push([
                'day' => $day,
                'total' => (int) ($rows[$day] ?? 0),
                'resolved' => (int) ($resolved[$day] ?? 0),
            ]);
        }

        return $series;
    }

    /**
     * @return Collection<int, array{agent:string, handled:int, replies:int, first_response_minutes:?int}>
     */
    public function byAgent(Carbon $from, Carbon $to): Collection
    {
        return User::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(function (User $user) use ($from, $to) {
                $handled = Conversation::query()
                    ->where('assignee_id', $user->id)
                    ->whereBetween('created_at', [$from, $to])
                    ->count();

                $replies = Message::query()
                    ->where('user_id', $user->id)
                    ->where('direction', 'outbound')
                    ->whereBetween('sent_at', [$from, $to])
                    ->count();

                $responseTimes = Conversation::query()
                    ->where('assignee_id', $user->id)
                    ->whereNotNull('first_response_at')
                    ->whereBetween('created_at', [$from, $to])
                    ->get()
                    ->map(fn (Conversation $c) => $this->clock->minutesBetween($c->created_at, $c->first_response_at));

                return [
                    'agent' => $user->name,
                    'handled' => $handled,
                    'replies' => $replies,
                    'first_response_minutes' => $this->median($responseTimes),
                ];
            });
    }

    /**
     * @return Collection<int, array{title:string, score:float, chunks:int}>
     */
    public function topArticles(int $limit = 5): Collection
    {
        $counts = [];
        ReplyDraft::query()->whereNotNull('citations')->latest()->limit(200)->get()
            ->each(function (ReplyDraft $draft) use (&$counts) {
                foreach ((array) $draft->citations as $citation) {
                    $title = (string) ($citation['title'] ?? '');
                    if ($title !== '') {
                        $counts[$title] = ($counts[$title] ?? 0) + 1;
                    }
                }
            });

        arsort($counts);

        return collect(array_slice($counts, 0, $limit, true))
            ->map(fn (int $count, string $title) => ['title' => $title, 'score' => (float) $count, 'chunks' => $count])
            ->values();
    }

    /**
     * @param  Collection<int, int>  $values
     */
    private function median(Collection $values): ?int
    {
        if ($values->isEmpty()) {
            return null;
        }

        $sorted = $values->sort()->values();
        $count = $sorted->count();
        $middle = intdiv($count, 2);

        return $count % 2 === 0
            ? (int) round(($sorted[$middle - 1] + $sorted[$middle]) / 2)
            : (int) $sorted[$middle];
    }
}
