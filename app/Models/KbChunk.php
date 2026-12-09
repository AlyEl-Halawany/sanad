<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $article_id
 * @property int $position
 * @property string $content
 * @property string $content_normalized
 * @property int $token_count
 * @property array<int, float>|null $embedding
 * @property int|null $embedding_dim
 * @property string $checksum
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
class KbChunk extends Model
{
    protected $fillable = [
        'article_id', 'position', 'content', 'content_normalized', 'token_count',
        'embedding', 'embedding_dim', 'checksum',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'embedding' => 'array',
        ];
    }

    /**
     * @return BelongsTo<KbArticle, $this>
     */
    public function article(): BelongsTo
    {
        return $this->belongsTo(KbArticle::class, 'article_id');
    }
}
