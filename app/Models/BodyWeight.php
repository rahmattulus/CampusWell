<?php

namespace App\Models;

use Database\Factories\BodyWeightFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BodyWeight extends Model
{
    /** @use HasFactory<BodyWeightFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'recorded_on',
        'weight_kg',
        'safety',
    ];

    protected function casts(): array
    {
        return [
            'recorded_on' => 'date',
            'weight_kg' => 'encrypted',
            'safety' => 'encrypted:array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
