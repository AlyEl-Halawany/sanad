<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string|null $description
 * @property int $first_response_minutes
 * @property int $resolution_minutes
 * @property bool $business_hours_only
 * @property int $escalation_grace_minutes
 * @property string|null $priority
 * @property bool $is_default
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
class SlaPolicy extends Model
{
    protected $fillable = [
        'name', 'description', 'first_response_minutes', 'resolution_minutes',
        'business_hours_only', 'escalation_grace_minutes', 'priority', 'is_default',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'business_hours_only' => 'boolean',
            'is_default' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Conversation, $this>
     */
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
