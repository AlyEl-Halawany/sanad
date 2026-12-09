<?php

namespace App\Console\Commands;

use App\Services\Evaluation\RetrievalEvaluator;
use Illuminate\Console\Command;

class EvaluateRetrieval extends Command
{
    protected $signature = 'kb:evaluate
        {--k=5 : Cut-off for recall}
        {--dataset= : Path to a golden question set (defaults to database/eval/golden_questions.json)}
        {--no-persist : Do not store the run}';

    protected $description = 'Score the hybrid retrieval stack against the golden question set';

    public function handle(RetrievalEvaluator $evaluator): int
    {
        $dataset = (string) ($this->option('dataset') ?: database_path('eval/golden_questions.json'));
        $k = (int) $this->option('k');

        $result = $evaluator->run($dataset, $k, ! $this->option('no-persist'));
        $run = $result['run'];

        $this->table(
            ['question', 'expected', 'rank', 'citation precision'],
            array_map(fn (array $row) => [
                mb_strimwidth($row['question'], 0, 58, '…'),
                $row['expected'],
                $row['rank'] ?? 'miss',
                number_format((float) $row['citation_precision'], 2),
            ], $result['rows']),
        );

        $this->newLine();
        $this->table(['metric', 'value'], [
            ['questions', $run->question_count],
            ["recall@{$run->k}", number_format($run->recall_at_k, 4)],
            ['MRR', number_format($run->mrr, 4)],
            ['citation precision', number_format($run->citation_precision, 4)],
        ]);

        return self::SUCCESS;
    }
}
