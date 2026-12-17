<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CdsCase extends Model
{
    use HasFactory;

    protected $fillable = [
        'case_id',
        'source',
        'status',
        'features',
        'outcome',
        'doctor_diagnosis',
        'expert_label',
        'validated_by',
        'rules_version',
    ];

    protected function casts(): array
    {
        return [
            'features' => 'encrypted:array',
            'doctor_diagnosis' => 'encrypted',
            'expert_label' => 'encrypted',
        ];
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }
}
