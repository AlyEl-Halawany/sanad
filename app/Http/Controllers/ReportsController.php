<?php

namespace App\Http\Controllers;

use App\Models\EvaluationRun;
use App\Services\Reporting\DeskMetrics;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class ReportsController extends Controller
{
    public function index(Request $request, DeskMetrics $metrics): View
    {
        $days = (int) $request->query('days', 30);
        $days = in_array($days, [7, 30, 90], true) ? $days : 30;

        $from = Carbon::now()->subDays($days)->startOfDay();
        $to = Carbon::now()->endOfDay();

        return view('reports.index', [
            'days' => $days,
            'summary' => $metrics->summary($from, $to),
            'series' => $metrics->volumeByDay(min($days, 14)),
            'agents' => $metrics->byAgent($from, $to),
            'topArticles' => $metrics->topArticles(),
            'evaluation' => EvaluationRun::query()->latest('ran_at')->first(),
        ]);
    }
}
