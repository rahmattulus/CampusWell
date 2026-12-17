<?php

namespace App\Services;

use App\Models\CdsConfigVersion;
use App\Models\UserProfile;
use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Traversable;

class CdsEvaluatorService
{
    protected array $config;

    public function __construct(?array $config = null)
    {
        if ($config !== null) {
            $this->config = $config;

            return;
        }

        $configPath = function_exists('config_path') && app()->bound('path.config')
            ? config_path('cds_config.json')
            : dirname(__DIR__, 2).DIRECTORY_SEPARATOR.'config'.DIRECTORY_SEPARATOR.'cds_config.json';

        if (! is_file($configPath)) {
            throw new RuntimeException("CDS configuration file not found: {$configPath}");
        }

        $activeConfig = function_exists('app')
            && app()->bound('path.config')
            && Schema::hasTable('cds_config_versions')
            ? CdsConfigVersion::query()->latest('id')->value('config_json')
            : null;

        $this->config = is_array($activeConfig)
            ? $activeConfig
            : json_decode(file_get_contents($configPath), true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * @return array<string, mixed>
     */
    public function safetyTexts(): array
    {
        $texts = $this->config['safety_texts'] ?? null;

        if (! is_array($texts) || ! is_array($texts['URGENT'] ?? null) || ! is_array($texts['SEGERA'] ?? null)) {
            throw new RuntimeException('CDS safety text configuration is missing an urgency section.');
        }

        foreach (['URGENT', 'SEGERA'] as $urgency) {
            foreach (['title', 'message', 'clinic_name', 'clinic_phone', 'emergency_phone'] as $key) {
                if (! is_string($texts[$urgency][$key] ?? null)) {
                    throw new RuntimeException("CDS safety text configuration is missing {$urgency}.{$key}.");
                }
            }

            foreach (['clinic_phone', 'emergency_phone'] as $key) {
                $phone = $texts[$urgency][$key];

                if ($phone !== '' && preg_match('/^\+?[0-9][0-9 ()-]*$/', $phone) !== 1) {
                    throw new RuntimeException("CDS safety text configuration has an invalid {$urgency}.{$key}.");
                }
            }

            if (trim($texts[$urgency]['title']) === '' || trim($texts[$urgency]['message']) === '') {
                throw new RuntimeException("CDS safety text configuration is empty for {$urgency}.");
            }
        }

        $redFlagLabels = $texts['red_flag_labels'] ?? null;
        if (! is_array($redFlagLabels)) {
            throw new RuntimeException('CDS safety text configuration is missing red-flag labels.');
        }

        foreach (['RF-01', 'RF-02', 'RF-03', 'RF-04', 'RF-05', 'RF-06', 'RF-07', 'RF-08'] as $redFlag) {
            if (! is_string($redFlagLabels[$redFlag] ?? null) || trim($redFlagLabels[$redFlag]) === '') {
                throw new RuntimeException("CDS safety text configuration is missing the {$redFlag} label.");
            }
        }

        return $texts;
    }

    /**
     * @return array<int, array{code: string, symptom: string, urgency: string, action: string}>
     */
    public function safetyRules(): array
    {
        $texts = $this->safetyTexts();
        $safety = $this->config['safety'] ?? null;

        if (! is_array($safety) || ! is_array($safety['urgent'] ?? null) || ! is_array($safety['soon'] ?? null)) {
            throw new RuntimeException('CDS safety rule configuration is missing urgency lists.');
        }

        $rules = [];

        foreach ($texts['red_flag_labels'] as $code => $symptom) {
            if (! is_string($code) || ! is_string($symptom)) {
                throw new RuntimeException('CDS safety rule labels must use string keys and values.');
            }

            $urgency = in_array($code, $safety['urgent'], true)
                ? 'URGENT'
                : (in_array($code, $safety['soon'], true) ? 'SEGERA' : null);

            if ($urgency === null) {
                throw new RuntimeException("CDS safety rule {$code} is not assigned to an urgency.");
            }

            $rules[] = [
                'code' => $code,
                'symptom' => $symptom,
                'urgency' => $urgency,
                'action' => $urgency === 'URGENT'
                    ? 'Layar keselamatan penuh; arahkan segera ke IGD atau fasilitas darurat terdekat.'
                    : 'Layar keselamatan penuh; arahkan untuk pemeriksaan langsung hari ini atau besok.',
            ];
        }

        return $rules;
    }

    /**
     * @return array<int, array{domain: string, badge: string, rules: array<int, array{id: string, name: string, condition: string, impact: string}>}>
     */
    public function ruleGroups(): array
    {
        $groups = $this->config['rule_catalog'] ?? null;

        if ($groups === null) {
            $configPath = function_exists('config_path') && app()->bound('path.config')
                ? config_path('cds_config.json')
                : dirname(__DIR__, 2).DIRECTORY_SEPARATOR.'config'.DIRECTORY_SEPARATOR.'cds_config.json';
            $defaultConfig = json_decode(file_get_contents($configPath), true, 512, JSON_THROW_ON_ERROR);
            $groups = $defaultConfig['rule_catalog'] ?? null;
        }

        if (! is_array($groups) || ! array_is_list($groups) || $groups === []) {
            throw new RuntimeException('CDS rule catalog is missing or invalid.');
        }

        foreach ($groups as $group) {
            if (
                ! is_array($group)
                || ! is_string($group['domain'] ?? null)
                || ! is_string($group['badge'] ?? null)
                || ! is_array($group['rules'] ?? null)
                || ! array_is_list($group['rules'])
            ) {
                throw new RuntimeException('CDS rule catalog group is invalid.');
            }

            foreach ($group['rules'] as $rule) {
                if (! is_array($rule)) {
                    throw new RuntimeException('CDS rule catalog entry is invalid.');
                }

                foreach (['id', 'name', 'condition', 'impact'] as $field) {
                    if (! is_string($rule[$field] ?? null) || trim($rule[$field]) === '') {
                        throw new RuntimeException("CDS rule catalog entry is missing {$field}.");
                    }
                }
            }
        }

        foreach ($groups as &$group) {
            foreach ($group['rules'] as &$rule) {
                foreach (['condition', 'impact'] as $field) {
                    $resolvedText = preg_replace_callback(
                        '/\{\{([a-zA-Z0-9_.]+)\}\}/',
                        function (array $matches): string {
                            $value = data_get($this->config, $matches[1]);

                            if (! is_scalar($value)) {
                                throw new RuntimeException("CDS rule catalog references missing configuration {$matches[1]}.");
                            }

                            return (string) $value;
                        },
                        $rule[$field]
                    );

                    if (! is_string($resolvedText)) {
                        throw new RuntimeException('CDS rule catalog text could not be resolved.');
                    }

                    $rule[$field] = $resolvedText;
                }
            }
        }
        unset($group, $rule);

        return $groups;
    }

    /**
     * @return list<string>
     */
    public function gastricTriggerFoods(): array
    {
        $triggerFoods = $this->configValue(['gastric', 'trigger_foods'], null);

        if (
            ! is_array($triggerFoods)
            || ! array_is_list($triggerFoods)
            || count(array_filter($triggerFoods, 'is_string')) !== count($triggerFoods)
        ) {
            throw new RuntimeException('CDS gastric trigger food configuration is invalid.');
        }

        return $triggerFoods;
    }

    /**
     * @return array<string, list<string>>
     */
    public function habitInputOptions(): array
    {
        $options = $this->config['habit_inputs'] ?? null;

        if (! is_array($options)) {
            throw new RuntimeException('CDS habit input options are missing.');
        }

        foreach ([
            'food_categories',
            'complaints',
            'daily_flags',
            'gastric_complaints',
            'red_flag_options',
            'duration_bands',
            'complaint_locations',
            'complaint_times',
            'vomiting_options',
            'appetite_options',
            'stool_options',
            'night_throat_options',
            'infection_hints',
        ] as $key) {
            $values = $options[$key] ?? null;

            if (
                ! is_array($values)
                || ! array_is_list($values)
                || $values === []
                || count(array_filter($values, 'is_string')) !== count($values)
            ) {
                throw new RuntimeException("CDS habit input options are invalid for {$key}.");
            }
        }

        return $options;
    }

    /**
     * @return array<string, mixed>
     */
    public function cbrConfig(): array
    {
        $cbr = is_array($this->config['cbr'] ?? null) ? $this->config['cbr'] : [];
        $specificComplaints = $this->configValue(['gastric', 'complaint', 'specific_chips'], []);
        $nonspecificComplaints = $this->configValue(['gastric', 'complaint', 'nonspecific_chips'], []);

        return array_merge($cbr, [
            'trigger_foods' => $this->configValue(['gastric', 'trigger_foods'], []),
            'trigger_flags' => $this->configValue(['gastric', 'trigger_flags'], []),
            'specific_complaints' => $specificComplaints,
            'gastric_complaints' => array_values(array_unique(array_merge(
                $specificComplaints,
                $nonspecificComplaints
            ))),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function safetyConfig(): array
    {
        return is_array($this->config['safety'] ?? null) ? $this->config['safety'] : [];
    }

    public function evaluate(
        array $todayLog,
        array $historyLogs7Days = [],
        ?UserProfile $profile = null,
        ?array $weeklyCheckin = null
    ): array {
        $timeline = $this->buildTimeline($todayLog, $historyLogs7Days);
        $today = $timeline[array_key_last($timeline)];
        $derived = $this->deriveFeatures($timeline, $profile);
        $fatigue = $this->scoreFatigue($today, $derived);
        $gastricScore = $this->scoreGastric($today, $profile);
        $derived['fatigue_minimum_evidence'] = $fatigue['has_evidence'];
        $derived['gastric_specific_complaint_today'] = $gastricScore['specific_complaint'];
        $gastricLevel = $this->levelForScore(
            $gastricScore['score'],
            'gastric'
        );
        $gastricRules = [];

        if ($gastricLevel === 'PERLU_PERHATIAN') {
            $hasMinimumEvidence = $gastricScore['specific_complaint']
                || (
                    $derived['gastric_hit_days_5'] >= (int) $this->configValue(
                        ['gastric', 'evidence', 'hit_days_min'],
                        3
                    )
                    && $derived['filled_days_5'] >= (int) $this->configValue(
                        ['gastric', 'evidence', 'min_filled_days'],
                        3
                    )
                );

            if ($hasMinimumEvidence) {
                $gastricRules[] = 'M-02';
            } else {
                $gastricLevel = 'PERHATIAN_MANDIRI';
                $gastricRules[] = 'M-CAP';
                $gastricScore['reasons'][] = 'Skor tinggi belum didukung bukti minimum untuk tingkat risiko.';
            }
        } elseif ($gastricLevel === 'PERHATIAN_MANDIRI') {
            $gastricRules[] = 'M-01';
        }

        $complaintRules = $this->configValue(['gastric', 'complaint_rules'], []);
        $hasPatternEvidence = $derived['filled_days_5'] >= (int) $this->configValue(
            ['gastric', 'evidence', 'min_filled_days'],
            3
        );

        if (
            $gastricScore['specific_complaint']
            && $this->levelValue($gastricLevel) < $this->levelValue('PERHATIAN_MANDIRI')
        ) {
            $gastricLevel = 'PERHATIAN_MANDIRI';
            $gastricRules[] = 'M-K1';
        }

        if (
            $gastricLevel !== 'PERLU_PERHATIAN'
            && $hasPatternEvidence
            && $derived['gastric_complaint_days_5'] >= (int) ($complaintRules['k2_min_days'] ?? 2)
            && $gastricScore['score'] >= (int) ($complaintRules['k2_score_min'] ?? 3)
        ) {
            $gastricLevel = 'PERLU_PERHATIAN';
            $gastricRules[] = 'M-K2';
            $gastricScore['reasons'][] = 'Keluhan lambung berulang disertai pemicu.';
        }

        if (
            $gastricLevel !== 'PERLU_PERHATIAN'
            && $hasPatternEvidence
            && $derived['gastric_complaint_days_5'] >= (int) ($complaintRules['k3_min_days'] ?? 3)
        ) {
            $gastricLevel = 'PERLU_PERHATIAN';
            $gastricRules[] = 'M-K3';
            $gastricScore['reasons'][] = 'Keluhan lambung berulang dalam lima hari terakhir.';
        }

        if (
            $gastricLevel !== 'PERLU_PERHATIAN'
            && $hasPatternEvidence
            && $derived['gastric_hit_days_5'] >= (int) $this->configValue(
                ['gastric', 'evidence', 'hit_days_min'],
                3
            )
        ) {
            $gastricLevel = 'PERLU_PERHATIAN';
            $gastricRules[] = 'M-P';
            $gastricScore['reasons'][] = 'Pola skor lambung tinggi berulang dalam lima hari terakhir.';
        }

        $longDurationBands = $this->configValue(['gastric', 'duration_rule', 'long_bands'], []);
        $durationBand = $this->normalizeText($this->value($today, 'duration_band'));

        if (
            $gastricLevel !== 'PERLU_PERHATIAN'
            && $gastricScore['specific_complaint']
            && in_array($durationBand, array_map($this->normalizeText(...), $longDurationBands), true)
        ) {
            $gastricLevel = 'PERLU_PERHATIAN';
            $gastricRules[] = 'M-D';
            $gastricScore['reasons'][] = 'Keluhan lambung berlangsung selama lebih dari satu bulan.';
        }

        $weekly = $this->evaluateWeeklyCheckin($weeklyCheckin, $derived['complaint_days_7']);
        $gastricLevel = $this->higherLevel($gastricLevel, $weekly['level']);
        $gastricRules = array_merge($gastricRules, $weekly['rules']);
        $gastricReasons = array_merge($gastricScore['reasons'], $weekly['reasons']);

        $acuteHint = $this->hasAcuteHint($today);
        $safety = $this->evaluateSafety($today);
        $fatigueLevel = $fatigue['level'];
        $finalLevel = $this->higherLevel($fatigueLevel, $gastricLevel);

        if ($safety['triggered']) {
            $finalLevel = 'PERLU_PERHATIAN';
        }

        $rules = array_values(array_unique(array_merge(
            $fatigue['rules'],
            $gastricRules
        )));
        $reasons = array_values(array_unique(array_merge(
            $fatigue['reasons'],
            $gastricReasons
        )));

        if ($acuteHint) {
            $reasons[] = 'Gejala lambung baru disertai kemungkinan paparan infeksi.';
        }
        if ($safety['triggered']) {
            $reasons[] = 'Terdapat tanda bahaya yang memerlukan pemeriksaan segera.';
        }

        $alerts = [];
        if ($fatigueLevel === 'PERLU_PERHATIAN') {
            $alerts[] = [
                'type' => 'FATIGUE',
                'title' => 'Risiko Kelelahan Ekstrem & Burnout',
                'score' => $fatigue['score'],
                'rule_ids' => $fatigue['rules'],
                'reasons' => $fatigue['reasons'],
            ];
        }

        if ($gastricLevel === 'PERLU_PERHATIAN') {
            $alerts[] = [
                'type' => 'GASTRIC',
                'title' => $acuteHint
                    ? 'Kemungkinan Gangguan Pencernaan Akut'
                    : 'Risiko Gangguan Asam Lambung / Maag',
                'score' => $gastricScore['score'],
                'rule_ids' => $gastricRules,
                'reasons' => $gastricReasons,
            ];
        }

        return [
            'final_level' => $finalLevel,
            'fatigue_score' => $fatigue['score'],
            'fatigue_level' => $fatigueLevel,
            'gastric_score' => $gastricScore['score'],
            'gastric_level' => $gastricLevel,
            'weekly_level' => $weekly['level'],
            'rules_triggered' => $rules,
            'alerts' => $alerts,
            'reasons' => $reasons,
            'safety' => $safety,
            'acute_hint' => $acuteHint,
            'counseling_referral' => $weekly['counseling_referral'],
            'ui' => [
                'toast' => false,
                'card' => false,
                'modal' => [],
                'banner' => [],
                'safety_screen' => $safety['triggered'],
            ],
            'cbr' => [
                'enabled' => false,
                'result' => null,
                'top_similarity' => null,
            ],
            'rules_version' => $this->configValue(['rules_version'], '2.2.0'),
            'cooldown_suppressed' => false,
            'derived_features' => $derived,
        ];
    }

    public function calculateDerivedFeatures(
        array $todayLog,
        array $historyLogs7Days = [],
        ?UserProfile $profile = null
    ): array {
        return $this->deriveFeatures(
            $this->buildTimeline($todayLog, $historyLogs7Days),
            $profile
        );
    }

    private function scoreFatigue(array|object|null $today, array $derived): array
    {
        $sleepHours = (float) $this->value($today, 'sleep_hours', 7.5);
        $stressLevel = (int) $this->value($today, 'stress_level', 2);
        $freshness = (int) $this->value($today, 'freshness', 4);
        $complaints = $this->listValue($this->value($today, 'complaints', []));

        $sleepPoints = 0;
        foreach ($this->configValue(['fatigue', 'sleep_points'], []) as $threshold) {
            if ($sleepHours < (float) $threshold['lt']) {
                $sleepPoints = (int) $threshold['pts'];
                break;
            }
        }

        $streakRules = $this->configValue(['fatigue', 'streak'], []);
        $streak = $derived['sleep_streak'];
        if ($streak >= 3) {
            $streakPoints = (int) $streakRules['ge3'];
        } elseif ($streak === 2) {
            $streakPoints = (int) $streakRules['eq2'];
        } else {
            $nonConsecutive = $this->configValue(['fatigue', 'streak_non_consecutive'], []);
            $streakPoints = $streak < 2
                && $derived['low_sleep_days_7'] >= (int) ($nonConsecutive['min_low_days'] ?? 3)
                    ? (int) ($nonConsecutive['points'] ?? 1)
                    : 0;
        }

        $stressPoints = $stressLevel >= (int) $this->configValue(['fatigue', 'stress', 'min'], 4)
            ? (int) $this->configValue(['fatigue', 'stress', 'points'], 1)
            : 0;

        $subjectiveConfig = $this->configValue(['fatigue', 'subjective'], []);
        $lowFreshness = $freshness <= (int) ($subjectiveConfig['fresh_max'] ?? 2);
        $fatigueChip = count(array_intersect(
            $this->listValue($subjectiveConfig['complaint_chips'] ?? []),
            $complaints
        )) > 0;
        $subjectivePoints = $lowFreshness && $fatigueChip
            ? (int) ($subjectiveConfig['points_both'] ?? 2)
            : ($lowFreshness || $fatigueChip ? (int) ($subjectiveConfig['points_one'] ?? 1) : 0);

        $score = $sleepPoints + $streakPoints + $stressPoints + $subjectivePoints;
        $level = $this->levelForScore($score, 'fatigue');
        $evidence = $this->configValue(['fatigue', 'evidence'], []);
        $hasEvidence = $subjectivePoints >= (int) ($evidence['subjective_min'] ?? 1)
            || $streak >= (int) ($evidence['streak_persistent'] ?? 4)
            || (
                $streak >= (int) ($evidence['streak_extreme'] ?? 3)
                && $sleepHours < (float) ($evidence['extreme_sleep_lt'] ?? 4.5)
            );
        $rules = [];

        if ($level === 'PERLU_PERHATIAN') {
            if ($hasEvidence) {
                $rules[] = 'F-02';
            } else {
                $level = 'PERHATIAN_MANDIRI';
                $rules[] = 'F-CAP';
            }
        } elseif ($level === 'PERHATIAN_MANDIRI') {
            $rules[] = 'F-01';
        }

        $reasons = [];
        if ($sleepPoints > 0) {
            $reasons[] = "Durasi tidur kurang ({$sleepHours} jam).";
        }
        if ($streakPoints > 0) {
            $reasons[] = "Pola tidur kurang terjadi selama {$derived['low_sleep_days_7']} hari dalam seminggu terakhir.";
        }
        if ($stressPoints > 0) {
            $reasons[] = 'Tingkat stres cukup tinggi.';
        }
        if ($subjectivePoints > 0) {
            $reasons[] = 'Kesegaran bangun rendah atau terdapat keluhan lelah/konsentrasi.';
        }
        if (in_array('F-CAP', $rules, true)) {
            $reasons[] = 'Skor tinggi belum didukung bukti minimum untuk tingkat risiko.';
        }

        return [
            'score' => $score,
            'level' => $level,
            'has_evidence' => $hasEvidence,
            'rules' => $rules,
            'reasons' => $reasons,
        ];
    }

    private function scoreGastric(array|object|null $day, ?UserProfile $profile): array
    {
        $mealFrequency = (int) $this->value($day, 'meal_freq', 3);
        $foods = $this->listValue($this->value($day, 'food_categories', ['Netral']));
        $flags = $this->listValue($this->value($day, 'daily_flags', []));
        $complaints = $this->listValue($this->value($day, 'complaints', []));
        $lateEating = $this->value($day, 'late_eating_hours');
        $stressLevel = (int) $this->value($day, 'stress_level', 2);
        $complaintDetail = $this->value($day, 'complaint_detail', []);
        $complaintDetail = is_array($complaintDetail) ? $complaintDetail : [];
        $severity = $this->value($day, 'severity')
            ?? ($complaintDetail['severity'] ?? 3);

        $specificChips = $this->listValue($this->configValue(
            ['gastric', 'complaint', 'specific_chips'],
            ['perih', 'heartburn', 'regurgitasi', 'cepat_kenyang']
        ));
        $nonspecificChips = $this->listValue($this->configValue(
            ['gastric', 'complaint', 'nonspecific_chips'],
            ['mual', 'kembung']
        ));
        $specificComplaint = count(array_intersect($specificChips, $complaints)) > 0;
        $nonspecificComplaint = count(array_intersect($nonspecificChips, $complaints)) > 0;

        $mealConfig = $this->configValue(['gastric', 'meal_points'], []);
        $mealPoints = 0;
        if (! in_array('puasa', $flags, true)) {
            if ($mealFrequency <= 1) {
                $mealPoints = (int) ($mealConfig['le1'] ?? 3);
            } elseif ($mealFrequency === 2) {
                $mealPoints = (int) ($mealConfig['eq2'] ?? 2);
            } else {
                $mealPoints = (int) ($mealConfig['ge3'] ?? 0);
            }

            if (in_array('sarapan_terlewat', $flags, true)) {
                $mealPoints = max($mealPoints, (int) ($mealConfig['breakfast_skipped_min'] ?? 1));
            }
        }

        $triggerMatches = $specificComplaint && (
            count(array_intersect(
                $this->listValue($this->configValue(['gastric', 'trigger_foods'], [])),
                $foods
            )) > 0
            || count(array_intersect(
                $this->listValue($this->configValue(['gastric', 'trigger_flags'], [])),
                $flags
            )) > 0
        );
        $triggerPoints = $triggerMatches
            ? (int) $this->configValue(['gastric', 'trigger_points', 'points'], 1)
            : 0;

        $lateEatingPoints = $lateEating !== null
            && (float) $lateEating < (float) $this->configValue(['gastric', 'late_eating', 'lt_hours'], 2)
                ? (int) $this->configValue(['gastric', 'late_eating', 'points'], 2)
                : 0;
        $stressPoints = $stressLevel >= (int) $this->configValue(['gastric', 'stress', 'min'], 3)
            ? (int) $this->configValue(['gastric', 'stress', 'points'], 1)
            : 0;

        $complaintConfig = $this->configValue(['gastric', 'complaint'], []);
        $specificPoints = $specificComplaint
            ? (
                (int) $severity <= (int) ($complaintConfig['severity_mild_max'] ?? 2)
                    ? (int) ($complaintConfig['points_mild'] ?? 1)
                    : (int) ($complaintConfig['points_moderate'] ?? 2)
            )
            : 0;
        $nonspecificPoints = $nonspecificComplaint
            ? (int) ($complaintConfig['points_nonspecific'] ?? 1)
            : 0;
        $complaintPoints = max($specificPoints, $nonspecificPoints);

        $baseScore = $mealPoints + $triggerPoints + $lateEatingPoints + $stressPoints + $complaintPoints;
        $profileBoost = $this->profileBooster($profile, $baseScore);
        $reasons = [];

        if ($mealPoints > 0) {
            $reasons[] = 'Frekuensi makan rendah atau sarapan terlewat.';
        }
        if ($triggerPoints > 0) {
            $reasons[] = 'Keluhan lambung muncul bersama makanan atau kebiasaan pemicu.';
        }
        if ($lateEatingPoints > 0) {
            $reasons[] = 'Jarak makan terakhir ke waktu tidur kurang dari dua jam.';
        }
        if ($stressPoints > 0) {
            $reasons[] = 'Tingkat stres dapat memperberat keluhan lambung.';
        }
        if ($complaintPoints > 0) {
            $reasons[] = 'Terdapat keluhan lambung hari ini.';
        }
        if ($profileBoost > 0) {
            $reasons[] = 'Terdapat faktor profil yang dapat memperberat keluhan lambung.';
        }

        return [
            'score' => $baseScore + $profileBoost,
            'base_score' => $baseScore,
            'specific_complaint' => $specificComplaint,
            'reasons' => $reasons,
        ];
    }

    private function profileBooster(?UserProfile $profile, int $baseScore): int
    {
        if ($profile === null || $baseScore < (int) $this->configValue(
            ['gastric', 'profile_booster', 'requires_base_min'],
            1
        )) {
            return 0;
        }

        $conditions = $this->configValue(['gastric', 'profile_booster', 'conditions'], []);
        $fields = [
            'p1_yes' => ['p1_gastric_history', 'ya'],
            'p2_regular' => ['p2_smoking', 'rutin'],
            'p3_regular' => ['p3_nsaid_usage', 'rutin'],
            'p5_yes' => ['p5_ulcer_history', 'ya'],
            'p6_regular' => ['p6_corticosteroid_usage', 'rutin'],
            'p7_regular' => ['p7_alcohol_usage', 'rutin'],
        ];
        $boost = 0;

        foreach ($conditions as $condition) {
            if (! isset($fields[$condition])) {
                continue;
            }

            [$field, $expected] = $fields[$condition];
            if ($this->normalizeText($profile->getAttribute($field)) === $expected) {
                $boost++;
            }
        }

        return min($boost, (int) $this->configValue(['gastric', 'profile_booster', 'max'], 2));
    }

    private function evaluateWeeklyCheckin(?array $weeklyCheckin, int $complaintDays7): array
    {
        $level = 'NORMAL';
        $rules = [];
        $reasons = [];
        $counselingReferral = false;

        if ($weeklyCheckin === null) {
            return [
                'level' => $level,
                'rules' => $rules,
                'reasons' => $reasons,
                'counseling_referral' => false,
            ];
        }

        $weeklyConfig = $this->configValue(['gastric', 'weekly'], []);
        $interference = $this->normalizeInterference($weeklyCheckin['interference'] ?? null);
        $interferenceValues = $this->listValue($weeklyConfig['w1_interference'] ?? ['1-2', '>=3']);
        $interferenceValues = array_map($this->normalizeInterference(...), $interferenceValues);
        $otcUse = $this->normalizeText($weeklyCheckin['otc_use'] ?? null);
        $improved = $this->normalizeText($weeklyCheckin['otc_improved'] ?? null);
        $routineUse = $otcUse === $this->normalizeText($weeklyConfig['w2_otc'] ?? 'rutin');

        if (
            $complaintDays7 >= (int) ($weeklyConfig['w1_min_days'] ?? 2)
            && in_array($interference, $interferenceValues, true)
        ) {
            $level = 'PERLU_PERHATIAN';
            $rules[] = 'M-W1';
            $reasons[] = 'Keluhan lambung sering mengganggu aktivitas.';
        } elseif (
            $routineUse
            && $improved !== 'ya'
            && $complaintDays7 >= 1
        ) {
            $level = 'PERLU_PERHATIAN';
            $rules[] = 'M-W2';
            $reasons[] = 'Keluhan belum membaik meskipun obat maag bebas digunakan rutin.';
        } elseif ($routineUse) {
            $level = 'PERHATIAN_MANDIRI';
            $rules[] = 'M-W3';
            $reasons[] = 'Pemakaian obat maag bebas rutin sebaiknya dibahas dengan tenaga kesehatan.';
        }

        return [
            'level' => $level,
            'rules' => $rules,
            'reasons' => $reasons,
            'counseling_referral' => $counselingReferral,
        ];
    }

    private function deriveFeatures(array $timeline, ?UserProfile $profile): array
    {
        $today = $timeline[array_key_last($timeline)];
        $window7 = array_slice($timeline, -7);
        $window5 = array_slice($timeline, -5);
        $lowSleepDays7 = 0;
        $complaintDays7 = 0;
        $complaintDays5 = 0;
        $gastricHitDays5 = 0;
        $filledDays5 = 0;
        $sleepStreak = 0;

        foreach ($window7 as $day) {
            if ($day !== null && (float) $this->value($day, 'sleep_hours', 7.5) < 6) {
                $lowSleepDays7++;
            }

            if ($day !== null && $this->hasSpecificComplaint($day)) {
                $complaintDays7++;
            }
        }

        foreach (array_reverse($window7) as $day) {
            if ($day === null) {
                break;
            }
            if ((float) $this->value($day, 'sleep_hours', 7.5) >= 6) {
                break;
            }

            $sleepStreak++;
        }

        foreach ($window5 as $day) {
            if ($day === null) {
                continue;
            }

            $filledDays5++;
            if ($this->hasSpecificComplaint($day)) {
                $complaintDays5++;
            }
            if ($this->scoreGastric($day, $profile)['score'] >= (int) $this->configValue(
                ['gastric', 'evidence', 'hit_score_min'],
                5
            )) {
                $gastricHitDays5++;
            }
        }

        return [
            'sleep_streak' => $sleepStreak,
            'low_sleep_days_7' => $lowSleepDays7,
            'gastric_hit_days_5' => $gastricHitDays5,
            'gastric_complaint_days_5' => $complaintDays5,
            'complaint_days_7' => $complaintDays7,
            'filled_days_5' => $filledDays5,
            'filled_days_7' => count(array_filter($window7, static fn ($day): bool => $day !== null)),
        ];
    }

    private function buildTimeline(array $todayLog, array $historyLogs): array
    {
        $datedHistory = [];
        $undatedHistory = [];

        foreach ($historyLogs as $historyLog) {
            if ($historyLog === null) {
                $undatedHistory[] = null;

                continue;
            }

            $date = $this->dateKey($historyLog);
            if ($date === null) {
                $undatedHistory[] = $historyLog;

                continue;
            }

            $datedHistory[$date] = $historyLog;
        }

        $todayDate = $this->dateKey($todayLog);
        if ($todayDate === null && $datedHistory !== []) {
            $latestHistoryDate = max(array_keys($datedHistory));
            $todayDate = Carbon::parse($latestHistoryDate)->addDay()->toDateString();
        }

        if ($todayDate === null) {
            return array_merge(array_slice($historyLogs, -6), [$todayLog]);
        }

        $today = Carbon::parse($todayDate);
        if ($datedHistory === []) {
            $recentHistory = array_slice($historyLogs, -6);
            $firstDate = $today->copy()->subDays(count($recentHistory));

            foreach ($recentHistory as $index => $historyLog) {
                $datedHistory[$firstDate->copy()->addDays($index)->toDateString()] = $historyLog;
            }
        } else {
            $dateCursor = $today->copy()->subDay();
            foreach ($undatedHistory as $historyLog) {
                while (isset($datedHistory[$dateCursor->toDateString()])) {
                    $dateCursor->subDay();
                }

                $datedHistory[$dateCursor->toDateString()] = $historyLog;
                $dateCursor->subDay();
            }
        }

        $timeline = [];
        for ($daysAgo = 6; $daysAgo >= 0; $daysAgo--) {
            $date = $today->copy()->subDays($daysAgo)->toDateString();
            $timeline[] = $daysAgo === 0 ? $todayLog : ($datedHistory[$date] ?? null);
        }

        return $timeline;
    }

    private function evaluateSafety(array|object|null $today): array
    {
        $redFlags = $this->listValue($this->value($today, 'red_flags', []));
        $detail = $this->value($today, 'complaint_detail', []);
        if (is_array($detail)) {
            $vomiting = $this->normalizeText($detail['vomiting'] ?? $detail['muntah'] ?? null);
            if ($vomiting === 'berulang') {
                $redFlags[] = 'RF-04';
            }
        }

        $urgentFlags = $this->listValue($this->configValue(
            ['safety', 'urgent'],
            ['RF-01', 'RF-02', 'RF-06', 'RF-07']
        ));
        $soonFlags = $this->listValue($this->configValue(
            ['safety', 'soon'],
            ['RF-03', 'RF-04', 'RF-05', 'RF-08']
        ));
        $redFlags = array_values(array_unique(array_intersect(
            $redFlags,
            array_merge($urgentFlags, $soonFlags)
        )));
        $urgency = $redFlags === []
            ? null
            : (count(array_intersect($urgentFlags, $redFlags)) > 0 ? 'URGENT' : 'SEGERA');

        return [
            'triggered' => $redFlags !== [],
            'urgency' => $urgency,
            'red_flags' => $redFlags,
        ];
    }

    private function hasAcuteHint(array|object|null $today): bool
    {
        $hints = $this->listValue($this->value($today, 'infection_hints', []));
        $acuteConfig = $this->configValue(['gastric', 'acute_hint'], []);
        $required = $this->listValue($acuteConfig['required'] ?? ['gejala_baru']);
        $anyOf = $this->listValue($acuteConfig['any_of'] ?? ['kontak_sakit', 'tempat_baru']);
        $complaints = $this->listValue($this->value($today, 'complaints', []));
        $gastricChips = array_merge(
            $this->listValue($this->configValue(['gastric', 'complaint', 'specific_chips'], [])),
            $this->listValue($this->configValue(['gastric', 'complaint', 'nonspecific_chips'], []))
        );

        return count(array_diff($required, $hints)) === 0
            && count(array_intersect($anyOf, $hints)) > 0
            && count(array_intersect($gastricChips, $complaints)) > 0;
    }

    private function hasSpecificComplaint(array|object $day): bool
    {
        $complaints = $this->listValue($this->value($day, 'complaints', []));
        $specificChips = $this->listValue($this->configValue(
            ['gastric', 'complaint', 'specific_chips'],
            ['perih', 'heartburn', 'regurgitasi', 'cepat_kenyang']
        ));

        return count(array_intersect($specificChips, $complaints)) > 0;
    }

    private function levelForScore(int $score, string $group): string
    {
        $levels = $this->configValue(['levels', $group], []);
        if ($score >= (int) ($levels['perlu_min'] ?? PHP_INT_MAX)) {
            return 'PERLU_PERHATIAN';
        }
        if ($score >= (int) ($levels['mandiri_min'] ?? PHP_INT_MAX)) {
            return 'PERHATIAN_MANDIRI';
        }

        return 'NORMAL';
    }

    private function higherLevel(string $left, string $right): string
    {
        return $this->levelValue($left) >= $this->levelValue($right) ? $left : $right;
    }

    private function levelValue(string $level): int
    {
        return match ($level) {
            'PERHATIAN_MANDIRI' => 1,
            'PERLU_PERHATIAN' => 2,
            default => 0,
        };
    }

    private function normalizeInterference(mixed $value): ?string
    {
        $normalized = $this->normalizeText($value);

        return match ($normalized) {
            '≥3', '3+', '3 atau lebih' => '>=3',
            '1–2', '1 sampai 2' => '1-2',
            default => $normalized === '' ? null : $normalized,
        };
    }

    private function normalizeText(mixed $value): string
    {
        return is_string($value) ? mb_strtolower(trim($value)) : '';
    }

    private function dateKey(array|object $record): ?string
    {
        $date = $this->value($record, 'date');
        if ($date === null) {
            return null;
        }

        return $date instanceof DateTimeInterface
            ? Carbon::instance($date)->toDateString()
            : Carbon::parse((string) $date)->toDateString();
    }

    private function value(array|object|null $record, string $key, mixed $default = null): mixed
    {
        if ($record === null) {
            return $default;
        }

        if (is_array($record)) {
            return $record[$key] ?? $default;
        }

        if ($record instanceof Model) {
            return $record->getAttribute($key) ?? $default;
        }

        return $record->{$key} ?? $default;
    }

    private function listValue(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }
        if ($value instanceof Collection) {
            return $value->all();
        }
        if ($value instanceof Traversable) {
            return iterator_to_array($value, false);
        }
        if (is_string($value) && $value !== '') {
            return [$value];
        }

        return [];
    }

    private function configValue(array $path, mixed $default = null): mixed
    {
        $value = $this->config;
        foreach ($path as $key) {
            if (! is_array($value) || ! array_key_exists($key, $value)) {
                return $default;
            }

            $value = $value[$key];
        }

        return $value;
    }
}
