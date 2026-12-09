<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AlertState extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'type',
        'active',
        'last_modal_score',
        'last_modal_at',
        'below_days',
        'snooze_until',
        'dismissals',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'last_modal_score' => 'integer',
            'last_modal_at' => 'datetime',
            'below_days' => 'integer',
            'snooze_until' => 'datetime',
            'dismissals' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
