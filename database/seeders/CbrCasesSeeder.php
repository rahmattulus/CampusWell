<?php

namespace Database\Seeders;

use App\Models\CdsCase;
use App\Models\User;
use Illuminate\Database\Seeder;

class CbrCasesSeeder extends Seeder
{
    public function run(): void
    {
        $doctorId = User::where('role', 'doctor')->value('id');

        $profiles = $this->syntheticProfiles();

        foreach ($profiles as $index => $profile) {
            $caseNumber = str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT);
            CdsCase::updateOrCreate(
                ['case_id' => "CBR-SYN-{$caseNumber}"],
                [
                    'source' => 'synthetic_v2_2',
                    'status' => 'approved',
                    'features' => $profile['features'],
                    'outcome' => $profile['outcome'],
                    'expert_label' => $profile['expert_label'],
                    'validated_by' => $doctorId,
                    'rules_version' => '2.2.0',
                ]
            );
        }

        CdsCase::updateOrCreate(
            ['case_id' => 'CBR-PEND-001'],
            [
                'source' => 'clinical_consult',
                'status' => 'pending_review',
                'features' => [
                    'avg_sleep' => 0.4444,
                    'max_sleep_streak' => 0.4286,
                    'avg_meal_freq' => 0.3333,
                    'trigger_day_ratio' => 0.5714,
                    'late_eating_ratio' => 0.4286,
                    'avg_stress' => 0.75,
                    'gastric_complaint_ratio' => 0.7143,
                    'avg_freshness' => 0.75,
                ],
                'outcome' => 'PERHATIAN_MANDIRI',
                'expert_label' => 'GASTRIC_MODERATE',
                'validated_by' => null,
                'rules_version' => '2.2.0',
            ]
        );
    }

    /**
     * 32 kasus sintetis tervalidasi berbasis 30 skenario + variasi beban akademik v2.2.
     *
     * @return array<int, array{outcome: string, expert_label: string, features: array<string, float>}>
     */
    private function syntheticProfiles(): array
    {
        $cases = [];

        // 10 kasus NORMAL (kebiasaan baik, skor rendah)
        for ($i = 0; $i < 10; $i++) {
            $offset = $i * 0.012;
            $cases[] = [
                'outcome' => 'NORMAL',
                'expert_label' => 'NORMAL',
                'features' => [
                    'avg_sleep' => round(0.14 + $offset, 4),
                    'max_sleep_streak' => 0.0,
                    'avg_meal_freq' => 0.0,
                    'trigger_day_ratio' => round(0.10 + $offset, 4),
                    'late_eating_ratio' => 0.0,
                    'avg_stress' => round(0.20 + $offset, 4),
                    'gastric_complaint_ratio' => 0.0,
                    'avg_freshness' => round(0.18 + $offset, 4),
                ],
            ];
        }

        // 10 kasus PERHATIAN_MANDIRI (stres ujian ringan / makan terlambat intermiten)
        for ($i = 0; $i < 10; $i++) {
            $offset = $i * 0.015;
            $cases[] = [
                'outcome' => 'PERHATIAN_MANDIRI',
                'expert_label' => $i % 2 === 0 ? 'FATIGUE_MILD' : 'GASTRIC_MILD',
                'features' => [
                    'avg_sleep' => round(0.32 + $offset, 4),
                    'max_sleep_streak' => round(0.28 + ($offset / 2), 4),
                    'avg_meal_freq' => round(0.22 + $offset, 4),
                    'trigger_day_ratio' => round(0.42 + $offset, 4),
                    'late_eating_ratio' => round(0.28 + $offset, 4),
                    'avg_stress' => round(0.50 + $offset, 4),
                    'gastric_complaint_ratio' => round(0.35 + $offset, 4),
                    'avg_freshness' => round(0.45 + $offset, 4),
                ],
            ];
        }

        // 12 kasus PERLU_PERHATIAN (kombinasi kurang tidur kronis, stres tinggi, keluhan lambung berulang)
        for ($i = 0; $i < 12; $i++) {
            $offset = $i * 0.01;
            $cases[] = [
                'outcome' => 'PERLU_PERHATIAN',
                'expert_label' => match ($i % 3) {
                    0 => 'FATIGUE_RISK',
                    1 => 'GASTRIC_RISK',
                    default => 'COMBINED_RISK',
                },
                'features' => [
                    'avg_sleep' => round(0.50 + $offset, 4),
                    'max_sleep_streak' => round(0.57 + $offset, 4),
                    'avg_meal_freq' => round(0.40 + $offset, 4),
                    'trigger_day_ratio' => round(0.71 + $offset, 4),
                    'late_eating_ratio' => round(0.57 + $offset, 4),
                    'avg_stress' => round(0.75 + $offset, 4),
                    'gastric_complaint_ratio' => round(0.71 + $offset, 4),
                    'avg_freshness' => round(0.75 + $offset, 4),
                ],
            ];
        }

        return $cases;
    }
}
