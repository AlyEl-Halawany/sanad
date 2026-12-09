<?php

namespace App\Services\Evaluation;

use App\Models\EvaluationRun;
use App\Services\Retrieval\HybridRetriever;
use Illuminate\Support\Facades\File;
use RuntimeException;

/**
 * Measures the retrieval stack against a golden question set instead of
 * asserting that it works: recall@k, mean reciprocal rank, and how often the
 * top citations come from the article that actually answers the question.
 */
class RetrievalEvaluator
{
    public function __construct(private readonly HybridRetriever $retriever)
    {
    }

    /**
     * @param  list<array{id?:string, question:string, expected:string}>  $questions
     * @return array{recall_at_k:float, mrr:float, citation_precision:float, rows:list<array<string,mixed>>}
     */
    public function evaluate(array $questions, int $k = 5): array
    {
        $rows = [];
        $recallHits = 0;
        $reciprocalSum = 0.0;
        $precisionSum = 0.0;

        foreach ($questions as $question) {
            $expected = (string) $question['expected'];
            $results = $this->retriever->search((string) $question['question'], $k, 0.0);

            $rank = null;
            foreach ($results as $index => $result) {
                if ($result->chunk->article?->slug === $expected) {
                    $rank = $index + 1;

                    break;
                }
            }

            $top = array_slice($results, 0, 3);
            $relevant = 0;
            foreach ($top as $result) {
                if ($result->chunk->article?->slug === $expected) {
                    $relevant++;
                }
            }

            $precision = $top === [] ? 0.0 : $relevant / count($top);
            $recallHits += $rank !== null ? 1 : 0;
            $reciprocalSum += $rank !== null ? 1 / $rank : 0.0;
            $precisionSum += $precision;

            $rows[] = [
                'id' => $question['id'] ?? null,
                'question' => $question['question'],
                'expected' => $expected,
                'rank' => $rank,
                'recall' => $rank !== null,
                'citation_precision' => round($precision, 4),
                'retrieved' => array_map(fn ($r) => $r->chunk->article?->slug, $results),
            ];
        }

        $count = max(1, count($questions));

        return [
            'recall_at_k' => round($recallHits / $count, 4),
            'mrr' => round($reciprocalSum / $count, 4),
            'citation_precision' => round($precisionSum / $count, 4),
            'rows' => $rows,
        ];
    }

    /**
     * @return array{run:EvaluationRun, rows:list<array<string,mixed>>}
     */
    public function run(string $datasetPath, int $k = 5, bool $persist = true): array
    {
        if (! File::exists($datasetPath)) {
            throw new RuntimeException("Evaluation dataset not found at [{$datasetPath}].");
        }

        /** @var array{name?:string, questions?:list<array{id?:string,question:string,expected:string}>} $dataset */
        $dataset = json_decode((string) File::get($datasetPath), true, 512, JSON_THROW_ON_ERROR);
        $questions = $dataset['questions'] ?? [];
        if ($questions === []) {
            throw new RuntimeException('The evaluation dataset has no questions.');
        }

        $metrics = $this->evaluate($questions, $k);

        $run = new EvaluationRun([
            'dataset' => $dataset['name'] ?? basename($datasetPath),
            'k' => $k,
            'question_count' => count($questions),
            'recall_at_k' => $metrics['recall_at_k'],
            'mrr' => $metrics['mrr'],
            'citation_precision' => $metrics['citation_precision'],
            'details' => ['rows' => $metrics['rows']],
            'ran_at' => now(),
        ]);

        if ($persist) {
            $run->save();
        }

        return ['run' => $run, 'rows' => $metrics['rows']];
    }
}
