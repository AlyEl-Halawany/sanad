<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $dataset
 * @property int $k
 * @property int $question_count
 * @property float $recall_at_k
 * @property float $mrr
 * @property float $citation_precision
 * @property array<string, mixed>|null $details
 * @property CarbonInterface $ran_at
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
class EvaluationRun extends Model
{
    protected $fillable = [
        'dataset', 'k', 'question_count', 'recall_at_k', 'mrr', 'citation_precision', 'details', 'ran_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'details' => 'array',
            'ran_at' => 'datetime',
            'recall_at_k' => 'float',
            'mrr' => 'float',
            'citation_precision' => 'float',
        ];
    }
}
