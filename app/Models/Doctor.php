<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Doctor extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'specialization',
        'sip_number',
        'practice_schedule',
        'weekly_schedule',
        'is_online',
        'auto_offline',
    ];

    protected function casts(): array
    {
        return [
            'is_online' => 'boolean',
            'auto_offline' => 'boolean',
            'weekly_schedule' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
