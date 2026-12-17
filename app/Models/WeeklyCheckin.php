<?php

namespace App\Models;

use Database\Factories\WeeklyCheckinFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WeeklyCheckin extends Model
{
    /** @use HasFactory<WeeklyCheckinFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'week_start',
        'interference',
        'otc_use',
        'otc_improved',
        'phq2',
        'gad2',
    ];

    protected function casts(): array
    {
        return [
            'week_start' => 'date',
            'interference' => 'encrypted',
            'otc_use' => 'encrypted',
            'otc_improved' => 'encrypted',
            'phq2' => 'encrypted',
            'gad2' => 'encrypted',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
