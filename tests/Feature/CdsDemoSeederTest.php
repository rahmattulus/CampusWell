<?php

namespace Tests\Feature;

use App\Models\CdsEvaluation;
use App\Models\HabitLog;
use App\Models\User;
use App\Models\WeeklyCheckin;
use App\Services\ComplaintEpisodeService;
use Carbon\Carbon;
use Database\Seeders\CdsDemoSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class CdsDemoSeederTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_demo_seed_generates_each_cdss_level_and_a_safety_alert(): void
    {
        $this->travelTo(Carbon::parse('2026-12-16 12:00:00', 'Asia/Jakarta'));
        $this->seed(CdsDemoSeeder::class);

        $expectedEvaluations = [
            'demo.normal@student.ac.id' => ['NORMAL', 0, 0],
            'demo.mandiri@student.ac.id' => ['PERHATIAN_MANDIRI', 2, 0],
            'demo.fatigue@student.ac.id' => ['PERLU_PERHATIAN', 5, 0],
            'demo.safety@student.ac.id' => ['PERLU_PERHATIAN', 0, 8],
        ];
        $evaluations = [];

        foreach ($expectedEvaluations as $email => [$finalLevel, $fatigueScore, $gastricScore]) {
            $student = User::query()->where('email', $email)->firstOrFail();
            $todayLog = HabitLog::query()
                ->where('user_id', $student->id)
                ->whereDate('date', Carbon::today())
                ->firstOrFail();
            $evaluation = CdsEvaluation::query()
                ->where('habit_log_id', $todayLog->id)
                ->firstOrFail();

            $this->assertSame('student', $student->role);
            $this->assertSame($finalLevel, $evaluation->final_level);
            $this->assertSame($fatigueScore, $evaluation->fatigue_score);
            $this->assertSame($gastricScore, $evaluation->gastric_score);
            $evaluations[$email] = $evaluation;
        }

        $this->assertTrue($evaluations['demo.mandiri@student.ac.id']->ui['card']);
        $mandiriStudent = User::query()
            ->where('email', 'demo.mandiri@student.ac.id')
            ->firstOrFail();
        $mandiriCheckin = WeeklyCheckin::query()
            ->where('user_id', $mandiriStudent->id)
            ->firstOrFail();
        $this->assertSame('PERHATIAN_MANDIRI', $evaluations['demo.mandiri@student.ac.id']->weekly_level);
        $this->assertContains('M-W3', $evaluations['demo.mandiri@student.ac.id']->rule_ids);
        $this->assertSame(
            Carbon::today()->startOfWeek(Carbon::MONDAY)->subWeek()->toDateString(),
            $mandiriCheckin->week_start->toDateString()
        );
        $this->assertSame(
            Carbon::today()->startOfWeek(Carbon::MONDAY)->subWeek()->toDateString(),
            $mandiriCheckin->created_at->toDateString()
        );
        $this->assertSame('Rutin', $mandiriCheckin->otc_use);
        $this->assertNull($mandiriCheckin->phq2);
        $this->assertNull($mandiriCheckin->gad2);
        $this->actingAs($mandiriStudent)
            ->get(route('student.home'))
            ->assertOk()
            ->assertSee('Check-in mingguan');
        $this->assertSame(['FATIGUE'], $evaluations['demo.fatigue@student.ac.id']->ui['modal']);
        $safetyEvaluation = $evaluations['demo.safety@student.ac.id'];
        $this->assertSame('SEGERA', $safetyEvaluation->safety['urgency']);
        $this->assertSame(['RF-04'], $safetyEvaluation->safety['red_flags']);
        $this->assertTrue($safetyEvaluation->ui['safety_screen']);

        $followUpStudent = User::query()
            ->where('email', 'demo.followup@student.ac.id')
            ->firstOrFail();
        $today = Carbon::today();
        $followUpLog = HabitLog::query()
            ->where('user_id', $followUpStudent->id)
            ->whereDate('date', $today)
            ->firstOrFail();
        $initialComplaintLog = HabitLog::query()
            ->where('user_id', $followUpStudent->id)
            ->whereDate('date', $today->copy()->subDay())
            ->firstOrFail();
        $episodeAssessment = app(ComplaintEpisodeService::class)->assessment(
            $followUpStudent,
            $today,
            $followUpLog,
            (int) $followUpLog->severity
        );

        $this->assertSame(['perih'], $followUpLog->complaints);
        $this->assertSame('1 kali', $followUpLog->complaint_detail['muntah']);
        $this->assertSame('Ulu hati', $initialComplaintLog->complaint_detail['lokasi']);
        $this->assertFalse($episodeAssessment['requires_full_details']);
        $this->assertFalse($episodeAssessment['requires_duration_band']);
        $this->assertSame('1-2 minggu', $episodeAssessment['duration_band']);
        $this->assertDatabaseHas('complaint_episodes', [
            'user_id' => $followUpStudent->id,
            'started_on' => $today->copy()->subDay()->toDateString(),
            'ended_on' => $today->toDateString(),
            'duration_band' => '1-2 minggu',
            'details_asked_on' => $today->copy()->subDay()->toDateString(),
        ]);
        $this->assertDatabaseHas('cds_evaluations', [
            'habit_log_id' => $followUpLog->id,
            'user_id' => $followUpStudent->id,
        ]);

        $this->seed(CdsDemoSeeder::class);

        $this->assertDatabaseCount('complaint_episodes', 1);
        $this->assertDatabaseCount('weekly_checkins', 1);
    }
}
