<?php

namespace App\Services;

use App\Models\CdsCase;
use Illuminate\Database\Eloquent\Model;

class CbrMatcherService
{
    /**
     * Bangun vektor 8 fitur agregat 7 hari sesuai Spesifikasi CDS v2.2 bagian 8.1.
     *
     * @param  array<int, array<string, mixed>|Model>  $logs7Days
     * @return array<string, float>
     */
    public function buildFeatureVector(array $logs7Days, array $config = []): array
    {
        $items = array_values($logs7Days);

        if ($items === []) {
            return [
                'avg_sleep' => 0.0,
                'max_sleep_streak' => 0.0,
                'avg_meal_freq' => 0.0,
                'trigger_day_ratio' => 0.0,
                'late_eating_ratio' => 0.0,
                'avg_stress' => 0.0,
                'gastric_complaint_ratio' => 0.0,
                'avg_freshness' => 0.0,
            ];
        }

        $triggerFoods = $config['gastric']['trigger_foods'] ?? ['Pedas', 'Asam', 'High-Caffeine', 'Alkohol'];
        $triggerFlags = $config['gastric']['trigger_flags'] ?? ['porsi_besar', 'rebahan', 'merokok', 'nsaid'];
        $gastricChips = array_merge(
            $config['gastric']['complaint']['specific_chips'] ?? ['perih', 'heartburn', 'regurgitasi', 'cepat_kenyang'],
            $config['gastric']['complaint']['nonspecific_chips'] ?? ['mual', 'kembung']
        );

        $n = count($items);
        $sleepSum = 0.0;
        $mealSum = 0.0;
        $mealCount = 0;
        $triggerDays = 0;
        $lateDays = 0;
        $stressSum = 0.0;
        $freshSum = 0.0;
        $gastricDays = 0;
        $streak = 0;
        $maxStreak = 0;

        foreach ($items as $raw) {
            $log = $raw instanceof Model ? $raw->toArray() : (array) $raw;
            $sleep = (float) ($log['sleep_hours'] ?? 7.0);
            $sleepSum += $sleep;
            if ($sleep < 6.0) {
                $streak++;
                $maxStreak = max($maxStreak, $streak);
            } else {
                $streak = 0;
            }

            $flags = is_array($log['daily_flags'] ?? null) ? $log['daily_flags'] : [];
            $isFasting = in_array('puasa', $flags, true);
            if (! $isFasting) {
                $mealSum += (float) ($log['meal_freq'] ?? 3);
                $mealCount++;
            }

            $foods = is_array($log['food_categories'] ?? null) ? $log['food_categories'] : [];
            if (array_intersect($triggerFoods, $foods) !== [] || array_intersect($triggerFlags, $flags) !== []) {
                $triggerDays++;
            }

            $late = $log['late_eating_hours'] ?? null;
            if ($late !== null && (int) $late < 2) {
                $lateDays++;
            }

            $stressSum += (float) ($log['stress_level'] ?? 2);
            $freshSum += (float) ($log['freshness'] ?? 4);

            $complaints = is_array($log['complaints'] ?? null) ? $log['complaints'] : [];
            if (array_intersect($gastricChips, $complaints) !== []) {
                $gastricDays++;
            }
        }

        $avgSleep = $sleepSum / $n;
        $avgMeal = $mealCount > 0 ? ($mealSum / $mealCount) : 2.0;
        $avgStress = $stressSum / $n;
        $avgFresh = $freshSum / $n;

        return [
            'avg_sleep' => round(1.0 - min($avgSleep, 9.0) / 9.0, 4),
            'max_sleep_streak' => round(min((float) $maxStreak, 7.0) / 7.0, 4),
            'avg_meal_freq' => round(1.0 - min($avgMeal, 3.0) / 3.0, 4),
            'trigger_day_ratio' => round($triggerDays / $n, 4),
            'late_eating_ratio' => round($lateDays / $n, 4),
            'avg_stress' => round(max(0.0, min(1.0, ($avgStress - 1.0) / 4.0)), 4),
            'gastric_complaint_ratio' => round($gastricDays / $n, 4),
            'avg_freshness' => round(max(0.0, min(1.0, 1.0 - ($avgFresh - 1.0) / 4.0)), 4),
        ];
    }

    /**
     * Hitung kemiripan Euclidean berbobot antara dua vektor fitur 0..1.
     *
     * @param  array<string, float>  $a
     * @param  array<string, float>  $b
     * @param  array<string, float>  $weights
     */
    public function weightedSimilarity(array $a, array $b, array $weights): float
    {
        $sumSq = 0.0;

        foreach ($weights as $key => $w) {
            $va = (float) ($a[$key] ?? 0.0);
            $vb = (float) ($b[$key] ?? 0.0);
            $sumSq += ((float) $w) * (($va - $vb) ** 2);
        }

        return round(max(0.0, 1.0 - sqrt($sumSq)), 4);
    }

    /**
     * Cocokkan vektor kasus mahasiswa dengan pustaka kasus approved (FR-CDS-11 s.d. 13).
     *
     * @param  array<string, float>  $vector
     * @param  array<string, mixed>  $config
     * @param  iterable<int, CdsCase|array<string, mixed>>|null  $approvedCases
     * @return array{enabled: bool, result: ?string, top_similarity: ?float, supporting_neighbors?: int}
     */
    public function match(array $vector, array $config, ?iterable $approvedCases = null): array
    {
        $cbrConfig = $config['cbr'] ?? [];
        $enabledFlag = (bool) ($cbrConfig['enabled'] ?? false);
        $minApprovedCases = (int) ($cbrConfig['min_approved_cases'] ?? 30);

        if (! $enabledFlag) {
            return ['enabled' => false, 'result' => null, 'top_similarity' => null];
        }

        if ($approvedCases === null) {
            $cases = CdsCase::query()
                ->where('status', 'approved')
                ->get(['features', 'outcome'])
                ->all();
        } else {
            $cases = [];
            foreach ($approvedCases as $case) {
                $cases[] = $case;
            }
        }

        if (count($cases) < $minApprovedCases) {
            return ['enabled' => false, 'result' => null, 'top_similarity' => null];
        }

        $weights = $cbrConfig['weights'] ?? [
            'avg_sleep' => 0.15,
            'max_sleep_streak' => 0.15,
            'avg_meal_freq' => 0.10,
            'trigger_day_ratio' => 0.10,
            'late_eating_ratio' => 0.10,
            'avg_stress' => 0.10,
            'gastric_complaint_ratio' => 0.15,
            'avg_freshness' => 0.15,
        ];
        $k = max(1, (int) ($cbrConfig['k'] ?? 5));
        $simMin = (float) ($cbrConfig['similarity_min'] ?? 0.80);
        $minSupporting = max(1, (int) ($cbrConfig['min_supporting'] ?? 3));

        $scored = [];
        foreach ($cases as $case) {
            $features = $case instanceof CdsCase ? ($case->features ?? []) : ($case['features'] ?? []);
            $outcome = $case instanceof CdsCase ? $case->outcome : ($case['outcome'] ?? 'NORMAL');
            $sim = $this->weightedSimilarity($vector, (array) $features, $weights);
            $scored[] = [
                'similarity' => $sim,
                'outcome' => $outcome,
            ];
        }

        usort($scored, fn (array $x, array $y): int => $y['similarity'] <=> $x['similarity']);
        $topK = array_slice($scored, 0, $k);
        $topSimilarity = $topK[0]['similarity'] ?? null;

        $supporting = 0;
        foreach ($topK as $neighbor) {
            if ($neighbor['outcome'] === 'PERLU_PERHATIAN' && $neighbor['similarity'] >= $simMin) {
                $supporting++;
            }
        }

        return [
            'enabled' => true,
            'result' => $supporting >= $minSupporting ? 'RISIKO' : 'TIDAK_RISIKO',
            'top_similarity' => $topSimilarity,
            'supporting_neighbors' => $supporting,
        ];
    }
}
