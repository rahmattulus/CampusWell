<?php

namespace Tests\Unit;

use App\Models\UserProfile;
use App\Services\CdsEvaluatorService;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class CdsEvaluatorTest extends TestCase
{
    private CdsEvaluatorService $evaluator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->evaluator = new CdsEvaluatorService;
    }

    public function test_specification_scenarios_match_the_v2_2_reference(): void
    {
        foreach ($this->referenceScenarios() as $scenarioId => $scenario) {
            $result = $this->evaluator->evaluate(
                $scenario['today'],
                $scenario['history'],
                $scenario['profile'],
                $scenario['weekly']
            );
            $expected = $scenario['expected'];

            $this->assertSame($expected['fatigue_score'], $result['fatigue_score'], "Scenario {$scenarioId}: fatigue score");
            $this->assertSame($expected['gastric_score'], $result['gastric_score'], "Scenario {$scenarioId}: gastric score");
            $this->assertSame($expected['final_level'], $result['final_level'], "Scenario {$scenarioId}: final level");
            $this->assertSame($expected['fatigue_level'], $result['fatigue_level'], "Scenario {$scenarioId}: fatigue level");
            $this->assertSame($expected['gastric_level'], $result['gastric_level'], "Scenario {$scenarioId}: gastric level");
            $this->assertSame($expected['rules'], $result['rules_triggered'], "Scenario {$scenarioId}: rules");
            $this->assertSame($expected['safety'], $result['safety']['urgency'], "Scenario {$scenarioId}: safety");
            $this->assertSame($expected['acute_hint'], $result['acute_hint'], "Scenario {$scenarioId}: acute hint");
            $this->assertSame($expected['counseling_referral'], $result['counseling_referral'], "Scenario {$scenarioId}: counseling");
            $this->assertSame($expected['safety'] !== null, $result['ui']['safety_screen'], "Scenario {$scenarioId}: safety screen");
            if ($expected['acute_hint']) {
                $this->assertSame('Kemungkinan Gangguan Pencernaan Akut', $result['alerts'][0]['title'], "Scenario {$scenarioId}: acute title");
            }
            $this->assertSame('2.2.0', $result['rules_version'], "Scenario {$scenarioId}: rules version");
        }
    }

    public function test_missing_days_break_sleep_streaks_and_do_not_count_as_filled_days(): void
    {
        $today = array_merge($this->normalDay('2026-11-14'), [
            'sleep_hours' => 5.0,
            'stress_level' => 3,
        ]);
        $history = [
            array_merge($this->normalDay('2026-11-12'), ['sleep_hours' => 5.0]),
        ];

        $result = $this->evaluator->evaluate($today, $history);

        $this->assertSame(1, $result['derived_features']['sleep_streak']);
        $this->assertSame(2, $result['derived_features']['low_sleep_days_7']);
        $this->assertSame(2, $result['derived_features']['filled_days_7']);
    }

    public function test_unvalidated_weekly_scores_do_not_change_daily_scores_or_trigger_counseling(): void
    {
        $today = $this->normalDay('2026-11-14');
        $weekly = [
            'interference' => '0',
            'otc_use' => 'tidak',
            'phq2' => 4,
            'gad2' => 1,
        ];

        $result = $this->evaluator->evaluate($today, [], null, $weekly);

        $this->assertSame(0, $result['fatigue_score']);
        $this->assertSame(0, $result['gastric_score']);
        $this->assertSame('NORMAL', $result['final_level']);
        $this->assertFalse($result['counseling_referral']);
    }

    public function test_complaint_patterns_and_weekly_otc_use_can_independently_raise_levels(): void
    {
        $date = '2026-11-14';
        $k2Today = array_merge($this->normalDay($date), [
            'complaints' => ['perih'],
            'severity' => 3,
            'daily_flags' => ['nsaid'],
        ]);
        $k2History = $this->history($date, 4, [
            1 => ['complaints' => ['perih'], 'severity' => 3],
        ]);
        $k2Result = $this->evaluator->evaluate($k2Today, $k2History);

        $this->assertSame(3, $k2Result['gastric_score']);
        $this->assertSame('PERLU_PERHATIAN', $k2Result['gastric_level']);
        $this->assertContains('M-K2', $k2Result['rules_triggered']);

        $hitDay = ['meal_freq' => 2, 'late_eating_hours' => 1, 'stress_level' => 3];
        $mPatternToday = $this->normalDay($date);
        $mPatternHistory = $this->history($date, 4, [
            4 => $hitDay,
            3 => $hitDay,
            2 => $hitDay,
        ]);
        $mPatternResult = $this->evaluator->evaluate($mPatternToday, $mPatternHistory);

        $this->assertSame(3, $mPatternResult['derived_features']['gastric_hit_days_5']);
        $this->assertSame('PERLU_PERHATIAN', $mPatternResult['gastric_level']);
        $this->assertContains('M-P', $mPatternResult['rules_triggered']);

        $weeklyResult = $this->evaluator->evaluate(
            $mPatternToday,
            [],
            null,
            ['interference' => '0', 'otc_use' => 'rutin']
        );

        $this->assertSame('PERHATIAN_MANDIRI', $weeklyResult['weekly_level']);
        $this->assertContains('M-W3', $weeklyResult['rules_triggered']);
    }

    public function test_unknown_red_flag_ids_do_not_trigger_the_safety_layer(): void
    {
        $result = $this->evaluator->evaluate(
            array_merge($this->normalDay('2026-11-14'), [
                'red_flags' => ['RF-99'],
            ])
        );

        $this->assertSame([
            'triggered' => false,
            'urgency' => null,
            'red_flags' => [],
        ], $result['safety']);
        $this->assertSame('NORMAL', $result['final_level']);
    }

    /**
     * @return array<string, array{
     *     today: array,
     *     history: array,
     *     profile: ?UserProfile,
     *     weekly: ?array,
     *     expected: array
     * }>
     */
    private function referenceScenarios(): array
    {
        $date = '2026-11-14';
        $normal = fn (array $overrides = []): array => array_merge($this->normalDay($date), $overrides);
        $sleepFive = ['sleep_hours' => 5.0, 'stress_level' => 3, 'freshness' => 3];
        $case14 = ['meal_freq' => 2, 'food_categories' => ['Pedas', 'High-Caffeine'], 'stress_level' => 3];
        $badM = ['meal_freq' => 2, 'late_eating_hours' => 1, 'stress_level' => 3];
        $repeatedSevereDay = [
            'sleep_hours' => 4.0,
            'meal_freq' => 2,
            'food_categories' => ['Pedas'],
            'late_eating_hours' => 1,
            'stress_level' => 4,
            'freshness' => 1,
            'complaints' => ['lelah', 'perih'],
            'severity' => 3,
        ];

        return [
            '1' => $this->scenario($normal(), $this->history($date, 6), null, null, 0, 0, 'NORMAL', 'NORMAL', 'NORMAL', [], null, false, false),
            '2' => $this->scenario($normal(['sleep_hours' => 5.5, 'freshness' => 3]), $this->history($date, 6), null, null, 2, 0, 'PERHATIAN_MANDIRI', 'PERHATIAN_MANDIRI', 'NORMAL', ['F-01'], null, false, false),
            '3' => $this->scenario(
                $normal($sleepFive),
                $this->history($date, 6, [2 => $sleepFive, 1 => $sleepFive]),
                null,
                null,
                4,
                1,
                'PERHATIAN_MANDIRI',
                'PERHATIAN_MANDIRI',
                'NORMAL',
                ['F-CAP'],
                null,
                false,
                false
            ),
            '3b' => $this->scenario(
                $normal($sleepFive),
                $this->history($date, 6, [3 => $sleepFive, 2 => $sleepFive, 1 => $sleepFive]),
                null,
                null,
                4,
                1,
                'PERLU_PERHATIAN',
                'PERLU_PERHATIAN',
                'NORMAL',
                ['F-02'],
                null,
                false,
                false
            ),
            '4' => $this->scenario(
                $normal([
                    'sleep_hours' => 6.5,
                    'stress_level' => 4,
                    'freshness' => 2,
                    'complaints' => ['lelah'],
                ]),
                [],
                null,
                null,
                4,
                1,
                'PERLU_PERHATIAN',
                'PERLU_PERHATIAN',
                'NORMAL',
                ['F-02'],
                null,
                false,
                false
            ),
            '5' => $this->scenario(
                $normal(['complaints' => ['perih'], 'severity' => 3]),
                [],
                null,
                null,
                0,
                2,
                'PERHATIAN_MANDIRI',
                'NORMAL',
                'PERHATIAN_MANDIRI',
                ['M-K1'],
                null,
                false,
                false
            ),
            '6' => $this->scenario(
                $normal(['complaints' => ['perih'], 'severity' => 3, 'meal_freq' => 2, 'food_categories' => ['Pedas']]),
                [],
                null,
                null,
                0,
                5,
                'PERLU_PERHATIAN',
                'NORMAL',
                'PERLU_PERHATIAN',
                ['M-02'],
                null,
                false,
                false
            ),
            '7' => $this->scenario(
                $normal(['complaints' => ['perih'], 'severity' => 2]),
                $this->history($date, 4, [
                    2 => ['complaints' => ['perih'], 'severity' => 2],
                    1 => ['complaints' => ['perih'], 'severity' => 2],
                ]),
                null,
                null,
                0,
                1,
                'PERLU_PERHATIAN',
                'NORMAL',
                'PERLU_PERHATIAN',
                ['M-K1', 'M-K3'],
                null,
                false,
                false
            ),
            '8' => $this->scenario(
                $normal(['sleep_hours' => 5.0, 'stress_level' => 3, 'freshness' => 3]),
                $this->history($date, 6, [
                    6 => ['sleep_hours' => 4.0],
                    5 => ['sleep_hours' => 8.0],
                    4 => ['sleep_hours' => 4.0],
                    3 => ['sleep_hours' => 8.0],
                    2 => ['sleep_hours' => 4.0],
                    1 => ['sleep_hours' => 8.0],
                ]),
                null,
                null,
                3,
                1,
                'PERHATIAN_MANDIRI',
                'PERHATIAN_MANDIRI',
                'NORMAL',
                ['F-01'],
                null,
                false,
                false
            ),
            '9a' => $this->scenario($normal(['meal_freq' => 2]), [], null, null, 0, 2, 'NORMAL', 'NORMAL', 'NORMAL', [], null, false, false),
            '9b' => $this->scenario(
                $normal(['meal_freq' => 2]),
                [],
                $this->profile(['p1_gastric_history' => 'Ya', 'p3_nsaid_usage' => 'Rutin']),
                null,
                0,
                4,
                'PERHATIAN_MANDIRI',
                'NORMAL',
                'PERHATIAN_MANDIRI',
                ['M-01'],
                null,
                false,
                false
            ),
            '10' => $this->scenario(
                $normal(),
                $this->history($date, 6),
                $this->profile(['p1_gastric_history' => 'Ya', 'p3_nsaid_usage' => 'Rutin']),
                null,
                0,
                0,
                'NORMAL',
                'NORMAL',
                'NORMAL',
                [],
                null,
                false,
                false
            ),
            '11' => $this->scenario(
                $normal($repeatedSevereDay),
                $this->history($date, 6, [
                    4 => $repeatedSevereDay,
                    3 => $repeatedSevereDay,
                    2 => $repeatedSevereDay,
                    1 => $repeatedSevereDay,
                ]),
                null,
                null,
                8,
                8,
                'PERLU_PERHATIAN',
                'PERLU_PERHATIAN',
                'PERLU_PERHATIAN',
                ['F-02', 'M-02'],
                null,
                false,
                false
            ),
            '14' => $this->scenario($normal($case14), $this->history($date, 6), null, null, 0, 3, 'PERHATIAN_MANDIRI', 'NORMAL', 'PERHATIAN_MANDIRI', ['M-01'], null, false, false),
            '15' => $this->scenario(
                $normal($case14 + ['complaints' => ['perih'], 'severity' => 2]),
                $this->history($date, 6),
                null,
                null,
                0,
                5,
                'PERLU_PERHATIAN',
                'NORMAL',
                'PERLU_PERHATIAN',
                ['M-02'],
                null,
                false,
                false
            ),
            '15b' => $this->scenario(
                $normal($case14 + ['complaints' => ['perih'], 'severity' => 4]),
                $this->history($date, 6),
                null,
                null,
                0,
                6,
                'PERLU_PERHATIAN',
                'NORMAL',
                'PERLU_PERHATIAN',
                ['M-02'],
                null,
                false,
                false
            ),
            '16' => $this->scenario(
                $normal($case14 + ['complaints' => ['mual']]),
                $this->history($date, 6),
                null,
                null,
                0,
                4,
                'PERHATIAN_MANDIRI',
                'NORMAL',
                'PERHATIAN_MANDIRI',
                ['M-01'],
                null,
                false,
                false
            ),
            '17a' => $this->scenario(
                $normal($badM),
                $this->history($date, 4, [1 => $badM]),
                null,
                null,
                0,
                5,
                'PERHATIAN_MANDIRI',
                'NORMAL',
                'PERHATIAN_MANDIRI',
                ['M-CAP'],
                null,
                false,
                false
            ),
            '17b' => $this->scenario(
                $normal($badM),
                $this->history($date, 5, [
                    3 => $badM,
                    1 => $badM,
                ]),
                null,
                null,
                0,
                5,
                'PERLU_PERHATIAN',
                'NORMAL',
                'PERLU_PERHATIAN',
                ['M-02'],
                null,
                false,
                false
            ),
            '18' => $this->scenario($normal(['meal_freq' => 2, 'daily_flags' => ['puasa']]), [], null, null, 0, 0, 'NORMAL', 'NORMAL', 'NORMAL', [], null, false, false),
            '19' => $this->scenario($normal(['daily_flags' => ['sarapan_terlewat']]), [], null, null, 0, 1, 'NORMAL', 'NORMAL', 'NORMAL', [], null, false, false),
            '20' => $this->scenario(
                $normal(['complaints' => ['perih'], 'severity' => 2, 'red_flags' => ['RF-01']]),
                [],
                null,
                null,
                0,
                1,
                'PERLU_PERHATIAN',
                'NORMAL',
                'PERHATIAN_MANDIRI',
                ['M-K1'],
                'URGENT',
                false,
                false
            ),
            '21' => $this->scenario(
                $normal([
                    'complaints' => ['heartburn'],
                    'severity' => 2,
                    'complaint_detail' => ['muntah' => 'berulang'],
                ]),
                [],
                null,
                null,
                0,
                1,
                'PERLU_PERHATIAN',
                'NORMAL',
                'PERHATIAN_MANDIRI',
                ['M-K1'],
                'SEGERA',
                false,
                false
            ),
            '22' => $this->scenario(
                $normal(['complaints' => ['heartburn'], 'severity' => 2, 'duration_band' => '1-3 bulan']),
                [],
                null,
                null,
                0,
                1,
                'PERLU_PERHATIAN',
                'NORMAL',
                'PERLU_PERHATIAN',
                ['M-K1', 'M-D'],
                null,
                false,
                false
            ),
            '23' => $this->scenario(
                $normal(['complaints' => ['perih'], 'severity' => 2]),
                $this->history($date, 6, [
                    2 => ['complaints' => ['perih'], 'severity' => 2],
                ]),
                null,
                ['interference' => '1-2', 'otc_use' => 'tidak'],
                0,
                1,
                'PERLU_PERHATIAN',
                'NORMAL',
                'PERLU_PERHATIAN',
                ['M-K1', 'M-W1'],
                null,
                false,
                false
            ),
            '24' => $this->scenario(
                $normal([
                    'complaints' => ['perih'],
                    'severity' => 3,
                    'meal_freq' => 2,
                    'food_categories' => ['Pedas'],
                    'infection_hints' => ['gejala_baru', 'kontak_sakit'],
                ]),
                $this->history($date, 6),
                null,
                null,
                0,
                5,
                'PERLU_PERHATIAN',
                'NORMAL',
                'PERLU_PERHATIAN',
                ['M-02'],
                null,
                true,
                false
            ),
            '25' => $this->scenario(
                $normal(),
                $this->history($date, 6),
                null,
                ['interference' => '0', 'otc_use' => 'tidak', 'phq2' => 4, 'gad2' => 1],
                0,
                0,
                'NORMAL',
                'NORMAL',
                'NORMAL',
                [],
                null,
                false,
                false
            ),
            '26' => $this->scenario(
                $normal(['complaints' => ['perih'], 'severity' => 2]),
                $this->history($date, 6),
                null,
                ['interference' => '0', 'otc_use' => 'rutin', 'otc_improved' => 'belum'],
                0,
                1,
                'PERLU_PERHATIAN',
                'NORMAL',
                'PERLU_PERHATIAN',
                ['M-K1', 'M-W2'],
                null,
                false,
                false
            ),
            '27' => $this->scenario($normal(['daily_flags' => ['merokok', 'nsaid']]), [], null, null, 0, 0, 'NORMAL', 'NORMAL', 'NORMAL', [], null, false, false),
            '28' => $this->scenario(
                $normal(['complaints' => ['perih'], 'severity' => 3, 'daily_flags' => ['nsaid']]),
                [],
                null,
                null,
                0,
                3,
                'PERHATIAN_MANDIRI',
                'NORMAL',
                'PERHATIAN_MANDIRI',
                ['M-01'],
                null,
                false,
                false
            ),
            '29' => $this->scenario(
                $normal(['complaints' => ['perih'], 'severity' => 3, 'daily_flags' => ['rebahan']]),
                [],
                $this->profile([
                    'p2_smoking' => 'Rutin',
                    'p3_nsaid_usage' => 'Rutin',
                    'p5_ulcer_history' => 'Ya',
                ]),
                null,
                0,
                5,
                'PERLU_PERHATIAN',
                'NORMAL',
                'PERLU_PERHATIAN',
                ['M-02'],
                null,
                false,
                false
            ),
            '30' => $this->scenario(
                $normal([
                    'stress_level' => 5,
                    'meal_freq' => 1,
                    'food_categories' => ['Pedas'],
                    'late_eating_hours' => 1,
                    'complaints' => ['perih'],
                    'severity' => 5,
                ]),
                $this->history($date, 6),
                $this->profile([
                    'p1_gastric_history' => 'Ya',
                    'p2_smoking' => 'Rutin',
                    'p3_nsaid_usage' => 'Rutin',
                ]),
                null,
                1,
                11,
                'PERLU_PERHATIAN',
                'NORMAL',
                'PERLU_PERHATIAN',
                ['M-02'],
                null,
                false,
                false
            ),
        ];
    }

    private function scenario(
        array $today,
        array $history,
        ?UserProfile $profile,
        ?array $weekly,
        int $fatigueScore,
        int $gastricScore,
        string $finalLevel,
        string $fatigueLevel,
        string $gastricLevel,
        array $rules,
        ?string $safety,
        bool $acuteHint,
        bool $counselingReferral
    ): array {
        return [
            'today' => $today,
            'history' => $history,
            'profile' => $profile,
            'weekly' => $weekly,
            'expected' => [
                'fatigue_score' => $fatigueScore,
                'gastric_score' => $gastricScore,
                'final_level' => $finalLevel,
                'fatigue_level' => $fatigueLevel,
                'gastric_level' => $gastricLevel,
                'rules' => $rules,
                'safety' => $safety,
                'acute_hint' => $acuteHint,
                'counseling_referral' => $counselingReferral,
            ],
        ];
    }

    private function normalDay(string $date): array
    {
        return [
            'date' => $date,
            'sleep_hours' => 7.5,
            'meal_freq' => 3,
            'food_categories' => ['Netral'],
            'late_eating_hours' => 3,
            'stress_level' => 2,
            'complaints' => ['tidak_ada'],
            'freshness' => 4,
            'severity' => null,
            'daily_flags' => [],
            'complaint_detail' => [],
            'infection_hints' => [],
            'red_flags' => [],
        ];
    }

    private function history(string $todayDate, int $days, array $overrides = []): array
    {
        $history = [];
        for ($daysAgo = $days; $daysAgo >= 1; $daysAgo--) {
            $date = Carbon::parse($todayDate)->subDays($daysAgo)->toDateString();
            $history[] = array_merge(
                $this->normalDay($date),
                $overrides[$daysAgo] ?? []
            );
        }

        return $history;
    }

    private function profile(array $attributes): UserProfile
    {
        return new UserProfile($attributes);
    }
}
