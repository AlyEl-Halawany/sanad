<?php

namespace App\Models;

use App\Enums\SlaKind;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SlaEscalation extends Model
{
    use HasFactory;

    protected $fillable = ['conversation_id', 'kind', 'due_at', 'breached_at', 'minutes_late', 'escalated_to', 'note'];

    protected function casts(): array
    {
        return [
            'kind' => SlaKind::class,
            'due_at' => 'datetime',
            'breached_at' => 'datetime',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function escalatedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'escalated_to');
    }
}
