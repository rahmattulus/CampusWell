<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'p1_gastric_history',
        'p2_smoking',
        'p3_nsaid_usage',
        'p5_ulcer_history',
        'p6_corticosteroid_usage',
        'p7_alcohol_usage',
        'c1_height_weight',
        'c2_h_pylori_history',
        'c3_family_cancer_history',
        'c4_comorbidities',
        'c5_pregnancy_possibility',
        'c6_medication_allergies',
        'c7_other_medications',
        'c8_pain_medications',
        'c9_otc_acid_suppressants',
        'consent_at',
        'consent_clinical_at',
    ];

    protected function casts(): array
    {
        return [
            'consent_at' => 'datetime',
            'consent_clinical_at' => 'datetime',
            'c1_height_weight' => 'encrypted:array',
            'c2_h_pylori_history' => 'encrypted:array',
            'c3_family_cancer_history' => 'encrypted:array',
            'c4_comorbidities' => 'encrypted:array',
            'c5_pregnancy_possibility' => 'encrypted:array',
            'c6_medication_allergies' => 'encrypted:array',
            'c7_other_medications' => 'encrypted:array',
            'c8_pain_medications' => 'encrypted:array',
            'c9_otc_acid_suppressants' => 'encrypted:array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
