<?php

namespace Tests\Unit;

use App\Services\AlertPolicyService;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class AlertPolicyServiceTest extends TestCase
{
    public function test_normal_results_request_a_toast_and_self_care_results_request_a_card(): void
    {
        $service = $this->service();
        $normalDecision = $service->decide(
            $this->evaluation(fatigueLevel: 'NORMAL', fatigueScore: 0),
            [],
            [],
            Carbon::parse('2026-12-01')
        );
        $selfCareDecision = $service->decide(
            $this->evaluation(fatigueLevel: 'PERHATIAN_MANDIRI', fatigueScore: 2),
            [],
            [],
            Carbon::parse('2026-12-02')
        );

        $this->assertTrue($normalDecision['ui']['toast']);
        $this->assertFalse($normalDecision['ui']['card']);
        $this->assertFalse($selfCareDecision['ui']['toast']);
        $this->assertTrue($selfCareDecision['ui']['card']);
    }

    public function test_modal_is_shown_once_while_a_risk_remains_active(): void
    {
        $service = $this->service();
        $states = [];
        $modalByDay = [];

        for ($day = 1; $day <= 6; $day++) {
            $decision = $service->decide(
                $this->evaluation(fatigueScore: 4),
                $states,
                [],
                Carbon::parse("2026-12-{$day}")
            );
            $modalByDay[] = $decision['ui']['modal'];
            $states = $decision['next_alert_states'];
        }

        $this->assertSame([['FATIGUE'], [], [], [], [], []], $modalByDay);
        $this->assertSame(['FATIGUE'], $decision['ui']['banner']);
    }

    public function test_a_two_point_increase_shows_a_new_modal(): void
    {
        $service = $this->service();
        $firstDecision = $service->decide(
            $this->evaluation(fatigueScore: 4),
            [],
            [],
            Carbon::parse('2026-12-01')
        );
        $secondDecision = $service->decide(
            $this->evaluation(fatigueScore: 4),
            $firstDecision['next_alert_states'],
            [],
            Carbon::parse('2026-12-02')
        );
        $thirdDecision = $service->decide(
            $this->evaluation(fatigueScore: 6),
            $secondDecision['next_alert_states'],
            [],
            Carbon::parse('2026-12-03')
        );

        $this->assertSame([], $secondDecision['ui']['modal']);
        $this->assertSame(['FATIGUE'], $thirdDecision['ui']['modal']);
    }

    public function test_a_two_point_increase_bypasses_snooze_and_consultation_suppression(): void
    {
        $service = $this->service();
        $firstDecision = $service->decide(
            $this->evaluation(fatigueScore: 4),
            [],
            [],
            Carbon::parse('2026-12-01')
        );
        $states = $firstDecision['next_alert_states'];
        $states['FATIGUE']['snooze_until'] = '2026-12-10';

        $decision = $service->decide(
            $this->evaluation(fatigueScore: 6),
            $states,
            ['active_types' => ['FATIGUE']],
            Carbon::parse('2026-12-02')
        );

        $this->assertSame(['FATIGUE'], $decision['ui']['modal']);
        $this->assertFalse($decision['cooldown_suppressed']);
    }

    public function test_a_recovered_alert_can_reenter_after_the_first_snooze_expires(): void
    {
        $service = $this->service();
        $firstDecision = $service->decide(
            $this->evaluation(fatigueScore: 4),
            [],
            [],
            Carbon::parse('2026-12-01')
        );
        $states = $firstDecision['next_alert_states'];
        $states['FATIGUE']['dismissals'] = 1;
        $states['FATIGUE']['snooze_until'] = '2026-12-04 00:00:00';

        for ($day = 2; $day <= 4; $day++) {
            $decision = $service->decide(
                $this->evaluation(fatigueLevel: 'PERHATIAN_MANDIRI', fatigueScore: 2),
                $states,
                [],
                Carbon::parse("2026-12-0{$day}")
            );
            $states = $decision['next_alert_states'];
        }

        $returnDecision = $service->decide(
            $this->evaluation(fatigueScore: 4),
            $states,
            [],
            Carbon::parse('2026-12-05')
        );

        $this->assertSame(['FATIGUE'], $returnDecision['ui']['modal']);
        $this->assertTrue($returnDecision['next_alert_states']['FATIGUE']['active']);
        $this->assertSame(0, $returnDecision['next_alert_states']['FATIGUE']['dismissals']);
    }

    public function test_a_second_dismissal_keeps_the_longer_snooze_after_recovery(): void
    {
        $service = $this->service();
        $firstDecision = $service->decide(
            $this->evaluation(fatigueScore: 4),
            [],
            [],
            Carbon::parse('2026-12-09')
        );
        $states = $firstDecision['next_alert_states'];
        $states['FATIGUE']['dismissals'] = 1;
        $states['FATIGUE']['snooze_until'] = '2026-12-12 00:00:00';

        $secondDismissalDecision = $service->decide(
            $this->evaluation(fatigueScore: 4),
            $states,
            [],
            Carbon::parse('2026-12-11')
        );
        $states = $secondDismissalDecision['next_alert_states'];
        $states['FATIGUE']['dismissals'] = 2;
        $states['FATIGUE']['snooze_until'] = '2026-12-18 00:00:00';

        for ($day = 12; $day <= 14; $day++) {
            $decision = $service->decide(
                $this->evaluation(fatigueLevel: 'PERHATIAN_MANDIRI', fatigueScore: 2),
                $states,
                [],
                Carbon::parse("2026-12-{$day}")
            );
            $states = $decision['next_alert_states'];
        }

        $returnDecision = $service->decide(
            $this->evaluation(fatigueScore: 4),
            $states,
            [],
            Carbon::parse('2026-12-15')
        );

        $this->assertSame([], $returnDecision['ui']['modal']);
        $this->assertSame(['FATIGUE'], $returnDecision['ui']['banner']);
        $this->assertTrue($returnDecision['cooldown_suppressed']);
        $this->assertSame(0, $returnDecision['next_alert_states']['FATIGUE']['dismissals']);
    }

    public function test_simultaneous_risks_are_combined_into_one_modal(): void
    {
        $decision = $this->service()->decide(
            $this->evaluation(
                fatigueScore: 4,
                gastricLevel: 'PERLU_PERHATIAN',
                gastricScore: 5
            ),
            [],
            [],
            Carbon::parse('2026-12-01')
        );

        $this->assertSame(['FATIGUE', 'GASTRIC'], $decision['ui']['modal']);
        $this->assertSame(
            $decision['next_alert_states']['FATIGUE']['last_modal_at'],
            $decision['next_alert_states']['GASTRIC']['last_modal_at']
        );
    }

    public function test_an_active_consultation_keeps_an_existing_risk_as_a_banner(): void
    {
        $service = $this->service();
        $firstDecision = $service->decide(
            $this->evaluation(fatigueScore: 4),
            [],
            [],
            Carbon::parse('2026-12-01')
        );
        $decision = $service->decide(
            $this->evaluation(fatigueScore: 4),
            $firstDecision['next_alert_states'],
            ['active_types' => ['FATIGUE']],
            Carbon::parse('2026-12-02')
        );

        $this->assertSame([], $decision['ui']['modal']);
        $this->assertSame(['FATIGUE'], $decision['ui']['banner']);
    }

    public function test_three_below_threshold_days_reactivate_a_new_episode(): void
    {
        $service = $this->service();
        $firstDecision = $service->decide(
            $this->evaluation(fatigueScore: 4),
            [],
            [],
            Carbon::parse('2026-12-01')
        );
        $states = $firstDecision['next_alert_states'];

        for ($day = 2; $day <= 4; $day++) {
            $decision = $service->decide(
                $this->evaluation(fatigueLevel: 'PERHATIAN_MANDIRI', fatigueScore: 2),
                $states,
                [],
                Carbon::parse("2026-12-0{$day}")
            );
            $states = $decision['next_alert_states'];
        }

        $returnDecision = $service->decide(
            $this->evaluation(fatigueScore: 4),
            $states,
            [],
            Carbon::parse('2026-12-05')
        );

        $this->assertSame(['FATIGUE'], $returnDecision['ui']['modal']);
    }

    public function test_two_below_threshold_days_do_not_clear_an_active_episode(): void
    {
        $service = $this->service();
        $riskDecision = $service->decide(
            $this->evaluation(fatigueScore: 4),
            [],
            [],
            Carbon::parse('2026-12-01')
        );
        $states = $riskDecision['next_alert_states'];

        for ($day = 2; $day <= 3; $day++) {
            $decision = $service->decide(
                $this->evaluation(fatigueLevel: 'PERHATIAN_MANDIRI', fatigueScore: 2),
                $states,
                [],
                Carbon::parse("2026-12-0{$day}")
            );
            $states = $decision['next_alert_states'];
        }

        $returnDecision = $service->decide(
            $this->evaluation(fatigueScore: 4),
            $states,
            [],
            Carbon::parse('2026-12-04')
        );

        $this->assertSame([], $returnDecision['ui']['modal']);
        $this->assertSame(['FATIGUE'], $returnDecision['ui']['banner']);
    }

    public function test_a_recent_closed_consultation_suppresses_reentry_until_its_cooldown_ends(): void
    {
        $service = $this->service();
        $suppressedDecision = $service->decide(
            $this->evaluation(fatigueScore: 4),
            [],
            ['suppressed_until' => ['FATIGUE' => '2026-12-10']],
            Carbon::parse('2026-12-06')
        );
        $allowedDecision = $service->decide(
            $this->evaluation(fatigueScore: 4),
            $suppressedDecision['next_alert_states'],
            [],
            Carbon::parse('2026-12-11')
        );

        $this->assertSame([], $suppressedDecision['ui']['modal']);
        $this->assertTrue($suppressedDecision['cooldown_suppressed']);
        $this->assertSame(['FATIGUE'], $allowedDecision['ui']['modal']);
    }

    public function test_a_second_alert_cannot_open_another_modal_on_the_same_day(): void
    {
        $service = $this->service();
        $firstDecision = $service->decide(
            $this->evaluation(fatigueScore: 4),
            [],
            [],
            Carbon::parse('2026-12-01')
        );
        $secondDecision = $service->decide(
            $this->evaluation(
                fatigueLevel: 'NORMAL',
                fatigueScore: 0,
                gastricLevel: 'PERLU_PERHATIAN',
                gastricScore: 5
            ),
            $firstDecision['next_alert_states'],
            [],
            Carbon::parse('2026-12-01')
        );

        $this->assertSame([], $secondDecision['ui']['modal']);
        $this->assertSame(['FATIGUE', 'GASTRIC'], $secondDecision['ui']['banner']);
        $this->assertTrue($secondDecision['cooldown_suppressed']);
    }

    public function test_safety_screen_is_not_suppressed_by_snooze_or_consultation(): void
    {
        $states = [
            'FATIGUE' => [
                'active' => false,
                'snooze_until' => '2026-12-10',
            ],
        ];
        $decision = $this->service()->decide(
            $this->evaluation(fatigueScore: 4, safetyTriggered: true),
            $states,
            ['active_types' => ['FATIGUE']],
            Carbon::parse('2026-12-01')
        );

        $this->assertTrue($decision['ui']['safety_screen']);
        $this->assertSame([], $decision['ui']['modal']);
        $this->assertFalse($decision['cooldown_suppressed']);
    }

    private function service(): AlertPolicyService
    {
        return new AlertPolicyService([
            'alert_policy' => [
                'escalation_delta' => 2,
                'recovery_days' => 3,
                'snooze_days' => [3, 7],
                'consult_suppress_days_after_close' => 7,
                'max_modal_per_day' => 1,
            ],
        ]);
    }

    private function evaluation(
        string $fatigueLevel = 'PERLU_PERHATIAN',
        int $fatigueScore = 4,
        string $gastricLevel = 'NORMAL',
        int $gastricScore = 0,
        bool $safetyTriggered = false
    ): array {
        $finalLevel = in_array('PERLU_PERHATIAN', [$fatigueLevel, $gastricLevel], true)
            ? 'PERLU_PERHATIAN'
            : (in_array('PERHATIAN_MANDIRI', [$fatigueLevel, $gastricLevel], true)
                ? 'PERHATIAN_MANDIRI'
                : 'NORMAL');

        return [
            'final_level' => $finalLevel,
            'fatigue_level' => $fatigueLevel,
            'fatigue_score' => $fatigueScore,
            'gastric_level' => $gastricLevel,
            'gastric_score' => $gastricScore,
            'safety' => [
                'triggered' => $safetyTriggered,
                'red_flags' => $safetyTriggered ? ['RF-01'] : [],
            ],
        ];
    }
}
