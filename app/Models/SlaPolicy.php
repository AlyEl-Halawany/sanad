<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SlaPolicy extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'description', 'first_response_minutes', 'resolution_minutes',
        'business_hours_only', 'escalation_grace_minutes', 'priority', 'is_default',
    ];

    protected function casts(): array
    {
        return [
            'business_hours_only' => 'boolean',
            'is_default' => 'boolean',
        ];
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class);
    }

    public static function resolveFor(string $priority): self
    {
        return static::query()
            ->where('priority', $priority)
            ->first()
            ?? static::query()->where('is_default', true)->first()
            ?? static::query()->orderBy('id')->firstOrFail();
    }
}
