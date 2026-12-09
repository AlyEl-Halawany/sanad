<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KbArticle extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id', 'slug', 'locale', 'title', 'summary', 'body', 'status',
        'author_id', 'published_at', 'chunk_count', 'indexed_at',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'indexed_at' => 'datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(KbCategory::class, 'category_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function chunks(): HasMany
    {
        return $this->hasMany(KbChunk::class, 'article_id')->orderBy('position');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }
}
