<?php

namespace Tests\Unit;

use App\Services\CbrMatcherService;
use App\Services\CdsEvaluatorService;
use PHPUnit\Framework\TestCase;

class CbrMatcherServiceTest extends TestCase
{
    private CbrMatcherService $cbr;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cbr = new CbrMatcherService;
    }

    public function test_builds_eight_feature_vector_within_unit_bounds(): void
    {
        $logs = [];
        for ($i = 0; $i < 7; $i++) {
            $logs[] = [
                'sleep_hours' => 4.5,
                'meal_freq' => 2,
                'food_categories' => ['Pedas'],
                'daily_flags' => [],
                'late_eating_hours' => 1,
                'stress_level' => 5,
                'complaints' => ['perih', 'lelah'],
                'freshness' => 1,
            ];
        }

        $vector = $this->cbr->buildFeatureVector($logs);

        $this->assertCount(8, $vector);
        foreach ($vector as $value) {
            $this->assertGreaterThanOrEqual(0.0, $value);
            $this->assertLessThanOrEqual(1.0, $value);
        }
        $this->assertSame(1.0, $vector['max_sleep_streak']);
        $this->assertSame(1.0, $vector['avg_stress']);
        $this->assertSame(1.0, $vector['gastric_complaint_ratio']);
    }

    public function test_weighted_similarity_returns_one_for_identical_vectors(): void
    {
        $weights = [
            'avg_sleep' => 0.15,
            'max_sleep_streak' => 0.15,
            'avg_meal_freq' => 0.10,
            'trigger_day_ratio' => 0.10,
            'late_eating_ratio' => 0.10,
            'avg_stress' => 0.10,
            'gastric_complaint_ratio' => 0.15,
            'avg_freshness' => 0.15,
        ];
        $vec = array_fill_keys(array_keys($weights), 0.5);

        $this->assertSame(1.0, $this->cbr->weightedSimilarity($vec, $vec, $weights));

        $opposite = array_fill_keys(array_keys($weights), 0.0);
        $this->assertLessThan(0.6, $this->cbr->weightedSimilarity($vec, $opposite, $weights));
    }

    public function test_cbr_auto_disables_when_approved_cases_below_minimum(): void
    {
        $vector = array_fill_keys([
            'avg_sleep', 'max_sleep_streak', 'avg_meal_freq', 'trigger_day_ratio',
            'late_eating_ratio', 'avg_stress', 'gastric_complaint_ratio', 'avg_freshness',
        ], 0.8);

        $cases = array_fill(0, 29, [
            'features' => $vector,
            'outcome' => 'PERLU_PERHATIAN',
        ]);

        $config = [
            'cbr' => [
                'enabled' => true,
                'min_approved_cases' => 30,
                'k' => 5,
                'similarity_min' => 0.80,
                'min_supporting' => 3,
            ],
        ];

        $result = $this->cbr->match($vector, $config, $cases);

        $this->assertFalse($result['enabled']);
        $this->assertNull($result['result']);
    }

    public function test_cbr_matches_risk_when_minimum_approved_cases_and_supporting_neighbors_met(): void
    {
        $vector = [
            'avg_sleep' => 0.55,
            'max_sleep_streak' => 0.57,
            'avg_meal_freq' => 0.40,
            'trigger_day_ratio' => 0.71,
            'late_eating_ratio' => 0.57,
            'avg_stress' => 0.75,
            'gastric_complaint_ratio' => 0.71,
            'avg_freshness' => 0.75,
        ];

        $cases = [];
        for ($i = 0; $i < 5; $i++) {
            $cases[] = ['features' => $vector, 'outcome' => 'PERLU_PERHATIAN'];
        }
        for ($i = 0; $i < 25; $i++) {
            $cases[] = [
                'features' => array_fill_keys(array_keys($vector), 0.1),
                'outcome' => 'NORMAL',
            ];
        }

        $config = [
            'cbr' => [
                'enabled' => true,
                'min_approved_cases' => 30,
                'k' => 5,
                'similarity_min' => 0.80,
                'min_supporting' => 3,
            ],
        ];

        $result = $this->cbr->match($vector, $config, $cases);

        $this->assertTrue($result['enabled']);
        $this->assertSame('RISIKO', $result['result']);
        $this->assertSame(1.0, $result['top_similarity']);
        $this->assertSame(5, $result['supporting_neighbors']);
    }

    public function test_supporting_cbr_only_upgrades_perhatian_mandiri_with_minimum_evidence(): void
    {
        $evaluator = new CdsEvaluatorService;

        $normalToday = [
            'date' => '2026-12-09',
            'sleep_hours' => 7.5,
            'meal_freq' => 3,
            'food_categories' => ['Netral'],
            'late_eating_hours' => 3,
            'stress_level' => 2,
            'complaints' => [],
            'freshness' => 4,
        ];
        $normalEval = $evaluator->evaluate($normalToday, []);

        $highRiskVector = [
            'avg_sleep' => 0.2,
            'max_sleep_streak' => 0.0,
            'avg_meal_freq' => 0.0,
            'trigger_day_ratio' => 0.0,
            'late_eating_ratio' => 0.0,
            'avg_stress' => 0.25,
            'gastric_complaint_ratio' => 0.0,
            'avg_freshness' => 0.25,
        ];
        $approvedCases = array_fill(0, 30, [
            'features' => $highRiskVector,
            'outcome' => 'PERLU_PERHATIAN',
        ]);

        $unchangedNormal = $evaluator->applySupportingCbr($normalEval, $normalToday, [], $this->cbr, $approvedCases);
        $this->assertSame('NORMAL', $unchangedNormal['final_level']);

        $mandiriToday = [
            'date' => '2026-12-09',
            'sleep_hours' => 5.5,
            'meal_freq' => 3,
            'food_categories' => ['Netral'],
            'late_eating_hours' => 3,
            'stress_level' => 3,
            'complaints' => ['lelah'],
            'freshness' => 3,
        ];
        $mandiriHistory = [
            ['date' => '2026-12-08', 'sleep_hours' => 7.0, 'meal_freq' => 3, 'food_categories' => ['Netral'], 'stress_level' => 2, 'freshness' => 4],
            ['date' => '2026-12-07', 'sleep_hours' => 7.0, 'meal_freq' => 3, 'food_categories' => ['Netral'], 'stress_level' => 2, 'freshness' => 4],
            ['date' => '2026-12-06', 'sleep_hours' => 7.0, 'meal_freq' => 3, 'food_categories' => ['Netral'], 'stress_level' => 2, 'freshness' => 4],
        ];
        $mandiriEval = $evaluator->evaluate($mandiriToday, $mandiriHistory);
        $this->assertSame('PERHATIAN_MANDIRI', $mandiriEval['final_level']);

        $timeline = [$mandiriToday, ...$mandiriHistory];
        $vector = $this->cbr->buildFeatureVector($timeline);
        $riskCases = array_fill(0, 30, [
            'features' => $vector,
            'outcome' => 'PERLU_PERHATIAN',
        ]);

        $upgraded = $evaluator->applySupportingCbr($mandiriEval, $mandiriToday, $mandiriHistory, $this->cbr, $riskCases);
        $this->assertSame('PERLU_PERHATIAN', $upgraded['final_level']);
        $this->assertContains('FATIGUE', $upgraded['ui']['modal']);
    }
}
