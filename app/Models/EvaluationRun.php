<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EvaluationRun extends Model
{
    use HasFactory;

    protected $fillable = [
        'dataset', 'k', 'question_count', 'recall_at_k', 'mrr', 'citation_precision', 'details', 'ran_at',
    ];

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
