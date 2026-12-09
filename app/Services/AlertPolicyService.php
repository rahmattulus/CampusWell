<?php

namespace App\Services;

use Carbon\Carbon;
use DateTimeInterface;
use RuntimeException;

class AlertPolicyService
{
    /**
     * @var array<string, mixed>
     */
    protected array $config;

    /**
     * @param  array<string, mixed>|null  $config
     */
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

        $this->config = json_decode(
            file_get_contents($configPath),
            true,
            512,
            JSON_THROW_ON_ERROR
        );
    }

    /**
     * @param  array<string, mixed>  $evaluation
     * @param  array<string, array<string, mixed>>  $alertStates
     * @param  array{active_types?: array<string>, suppressed_until?: array<string, string|DateTimeInterface>}  $ticketContext
     * @return array{ui: array{toast: bool, card: bool, modal: array<string>, banner: array<string>, safety_screen: bool}, cooldown_suppressed: bool, next_alert_states: array<string, array<string, mixed>>}
     */
    public function decide(
        array $evaluation,
        array $alertStates,
        array $ticketContext,
        Carbon $today,
        array $shownSafetyFlagsToday = []
    ): array {
        $policy = $this->config['alert_policy'] ?? [];
        $recoveryDays = max(1, (int) ($policy['recovery_days'] ?? 3));
        $escalationDelta = max(1, (int) ($policy['escalation_delta'] ?? 2));
        $maximumModalsPerDay = max(1, (int) ($policy['max_modal_per_day'] ?? 1));
        $safetyTriggered = (bool) ($evaluation['safety']['triggered'] ?? false);
        $safetyRedFlags = is_array($evaluation['safety']['red_flags'] ?? null)
            ? $evaluation['safety']['red_flags']
            : [];
        $hasUnseenSafetyFlag = array_diff($safetyRedFlags, $shownSafetyFlagsToday) !== [];
        $today = $today->copy()->startOfDay();
        $modalCountToday = $this->modalCountForDate($alertStates, $today);
        $nextAlertStates = [];
        $ui = [
            'toast' => ($evaluation['final_level'] ?? null) === 'NORMAL' && ! $safetyTriggered,
            'card' => ($evaluation['final_level'] ?? null) === 'PERHATIAN_MANDIRI',
            'modal' => [],
            'banner' => [],
            'safety_screen' => $safetyTriggered && $hasUnseenSafetyFlag,
        ];
        $cooldownSuppressed = false;

        foreach ([
            'FATIGUE' => ['level' => 'fatigue_level', 'score' => 'fatigue_score'],
            'GASTRIC' => ['level' => 'gastric_level', 'score' => 'gastric_score'],
        ] as $type => $keys) {
            $defaultState = [
                'active' => false,
                'last_modal_score' => null,
                'below_days' => 0,
                'snooze_until' => null,
                'dismissals' => 0,
                'last_modal_at' => null,
            ];
            $state = array_merge(
                $defaultState,
                array_intersect_key($alertStates[$type] ?? [], $defaultState)
            );
            $wasActive = (bool) $state['active'];
            $isAtRisk = ($evaluation[$keys['level']] ?? 'NORMAL') === 'PERLU_PERHATIAN';
            $snoozeUntil = $this->asCarbon($state['snooze_until']);

            if ($snoozeUntil !== null && $today->greaterThan($snoozeUntil->copy()->startOfDay())) {
                $snoozeUntil = null;
                $state['snooze_until'] = null;
            }

            if (! $isAtRisk) {
                if ($wasActive) {
                    $state['below_days'] = (int) $state['below_days'] + 1;

                    if ($state['below_days'] >= $recoveryDays) {
                        $state['active'] = false;
                        $state['below_days'] = 0;
                        $state['dismissals'] = 0;
                    } else {
                        $ui['banner'][] = $type;
                    }
                } else {
                    $state['active'] = false;
                    $state['below_days'] = 0;
                }

                $state['snooze_until'] = $snoozeUntil?->toDateTimeString();
                $state['last_modal_at'] = $this->asCarbon($state['last_modal_at'])?->toDateTimeString();
                $nextAlertStates[$type] = $state;

                continue;
            }

            $score = (int) ($evaluation[$keys['score']] ?? 0);
            $lastModalScore = $state['last_modal_score'] !== null
                ? (int) $state['last_modal_score']
                : null;
            $isNewEpisode = ! $wasActive;
            $isWorsening = $wasActive
                && $lastModalScore !== null
                && $score >= $lastModalScore + $escalationDelta;
            $hasModalCandidate = $isNewEpisode || $isWorsening;
            $isSnoozed = $snoozeUntil !== null;
            $isConsultationSuppressed = $this->isConsultationSuppressed($type, $ticketContext, $today);

            $state['below_days'] = 0;
            $state['active'] = ! ($isNewEpisode && $isConsultationSuppressed && ! $isSnoozed && ! $safetyTriggered);

            if ($state['active']) {
                $ui['banner'][] = $type;
            }

            if ($hasModalCandidate) {
                $isCooldownSuppressed = ! $safetyTriggered
                    && $isNewEpisode
                    && ($isSnoozed || $isConsultationSuppressed);

                if ($safetyTriggered) {
                    $state['active'] = true;
                    $state['last_modal_score'] = $score;
                } elseif ($isCooldownSuppressed) {
                    $cooldownSuppressed = true;
                } elseif (! $safetyTriggered && $modalCountToday >= $maximumModalsPerDay) {
                    $cooldownSuppressed = true;
                } else {
                    $ui['modal'][] = $type;
                    $state['active'] = true;
                    $state['last_modal_score'] = $score;
                    $state['last_modal_at'] = $today->toDateTimeString();
                    $ui['banner'][] = $type;
                }
            }

            $state['snooze_until'] = $snoozeUntil?->toDateTimeString();
            $state['last_modal_at'] = $this->asCarbon($state['last_modal_at'])?->toDateTimeString();
            $nextAlertStates[$type] = $state;
        }

        $ui['modal'] = array_values(array_unique($ui['modal']));
        $ui['banner'] = array_values(array_unique($ui['banner']));

        return [
            'ui' => $ui,
            'cooldown_suppressed' => $cooldownSuppressed,
            'next_alert_states' => $nextAlertStates,
        ];
    }

    public function snoozeDaysForDismissal(int $dismissals): int
    {
        $snoozeDays = array_values($this->config['alert_policy']['snooze_days'] ?? [3, 7]);

        return (int) ($snoozeDays[$dismissals > 1 ? 1 : 0] ?? 3);
    }

    public function consultationSuppressionDaysAfterClose(): int
    {
        return (int) ($this->config['alert_policy']['consult_suppress_days_after_close'] ?? 7);
    }

    /**
     * @param  array<string, array<string, mixed>>  $alertStates
     */
    private function modalCountForDate(array $alertStates, Carbon $today): int
    {
        foreach ($alertStates as $state) {
            $lastModalAt = $this->asCarbon($state['last_modal_at'] ?? null);

            if ($lastModalAt?->isSameDay($today)) {
                return 1;
            }
        }

        return 0;
    }

    /**
     * @param  array{active_types?: array<string>, suppressed_until?: array<string, string|DateTimeInterface>}  $ticketContext
     */
    private function isConsultationSuppressed(string $type, array $ticketContext, Carbon $today): bool
    {
        if (in_array($type, $ticketContext['active_types'] ?? [], true)) {
            return true;
        }

        $suppressedUntil = $this->asCarbon($ticketContext['suppressed_until'][$type] ?? null);

        return $suppressedUntil !== null
            && $today->lessThanOrEqualTo($suppressedUntil->copy()->startOfDay());
    }

    private function asCarbon(mixed $value): ?Carbon
    {
        if ($value instanceof Carbon) {
            return $value->copy();
        }

        if ($value instanceof DateTimeInterface) {
            return Carbon::instance($value);
        }

        if (is_string($value) && trim($value) !== '') {
            return Carbon::parse($value);
        }

        return null;
    }
}
