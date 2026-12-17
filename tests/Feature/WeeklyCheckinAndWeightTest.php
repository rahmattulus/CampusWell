<?php

namespace Tests\Feature;

use App\Models\BodyWeight;
use App\Models\CdsEvaluation;
use App\Models\HabitLog;
use App\Models\User;
use App\Models\UserProfile;
use App\Models\WeeklyCheckin;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class WeeklyCheckinAndWeightTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->student = User::factory()->create([
            'role' => 'student',
            'verification_status' => 'verified',
        ]);
        UserProfile::create([
            'user_id' => $this->student->id,
            'p1_gastric_history' => 'Tidak',
            'p2_smoking' => 'Tidak',
            'p3_nsaid_usage' => 'Tidak',
            'p5_ulcer_history' => 'Tidak',
            'p6_corticosteroid_usage' => 'Tidak',
            'p7_alcohol_usage' => 'Tidak',
            'consent_at' => now(),
        ]);
    }

    public function test_new_student_does_not_see_weekly_checkin_card_until_seven_days_after_registration(): void
    {
        $this->travelTo(Carbon::parse('2026-12-16 12:00:00'));
        $this->student->forceFill(['created_at' => Carbon::now()->subDay()])->save();

        $this->actingAs($this->student)
            ->get(route('student.home'))
            ->assertOk()
            ->assertDontSee('Check-in mingguan');
    }

    public function test_weekly_checkin_card_is_hidden_before_seven_days_since_last_submission(): void
    {
        $this->travelTo(Carbon::parse('2026-12-16 12:00:00'));
        $this->createWeeklyCheckinAt(Carbon::now()->subDays(6));

        $this->actingAs($this->student)
            ->get(route('student.home'))
            ->assertOk()
            ->assertDontSee('Check-in mingguan');
    }

    public function test_weekly_checkin_card_is_shown_after_seven_days_since_last_submission(): void
    {
        $this->travelTo(Carbon::parse('2026-12-16 12:00:00'));
        $this->createWeeklyCheckinAt(Carbon::now()->subDays(7));

        $this->actingAs($this->student)
            ->get(route('student.home'))
            ->assertOk()
            ->assertSee('Check-in mingguan');
    }

    public function test_weekly_checkin_is_usable_without_unvalidated_phq_and_gad_scores(): void
    {
        $this->travelTo(Carbon::parse('2026-12-16 12:00:00'));
        $this->student->forceFill(['created_at' => Carbon::now()->subDays(8)])->save();

        $this->actingAs($this->student)
            ->get(route('student.home'))
            ->assertOk()
            ->assertSee('Instrumen PHQ-2 dan GAD-2 belum diaktifkan')
            ->assertSee('Kategori pemicu yang dihitung: Pedas, Asam, High-Caffeine, Alkohol.')
            ->assertDontSee('name="phq2"', false)
            ->assertDontSee('name="gad2"', false);

        $this->actingAs($this->student)
            ->postJson(route('student.weekly-checkins.store'), [
                'interference' => '0',
                'otc_use' => 'Tidak',
                'otc_improved' => '',
            ])
            ->assertOk()
            ->assertJsonPath('counseling_referral', false);

        $this->assertDatabaseHas('weekly_checkins', [
            'user_id' => $this->student->id,
            'phq2' => null,
            'gad2' => null,
        ]);
    }

    public function test_daily_log_resave_uses_the_saved_weekly_checkin_answers(): void
    {
        $this->travelTo(Carbon::parse('2026-12-16 12:00:00'));

        foreach (['2026-12-14', '2026-12-15'] as $date) {
            HabitLog::create([
                'user_id' => $this->student->id,
                'date' => $date,
                'sleep_hours' => 7,
                'meal_freq' => 3,
                'food_categories' => ['Netral'],
                'late_eating_hours' => 3,
                'stress_level' => 2,
                'complaints' => ['perih'],
                'freshness' => 4,
            ]);
        }

        $this->actingAs($this->student)
            ->postJson(route('student.weekly-checkins.store'), [
                'interference' => '0',
                'otc_use' => 'Rutin',
                'otc_improved' => 'Belum',
            ])
            ->assertOk();

        $this->assertSame(
            'Belum',
            WeeklyCheckin::where('user_id', $this->student->id)->firstOrFail()->otc_improved
        );

        $this->actingAs($this->student)
            ->postJson(route('student.habit-logs.store'), [
                'sleep_hours' => 7,
                'meal_freq' => 3,
                'food_categories' => ['Netral'],
                'late_eating_hours' => 3,
                'stress_level' => 2,
                'complaints' => ['tidak_ada'],
                'freshness' => 4,
            ])
            ->assertOk()
            ->assertJsonPath('evaluation.rules_triggered.0', 'M-W2');

        $savedLog = HabitLog::where('user_id', $this->student->id)
            ->whereDate('date', '2026-12-16')
            ->firstOrFail();
        $this->assertSame(['Netral'], $savedLog->food_categories);
        $storedCategories = (string) DB::table('habit_logs')->where('id', $savedLog->id)->value('food_categories');
        $this->assertFalse(str_contains($storedCategories, 'Netral'));

        $this->assertSame(
            'M-W2',
            CdsEvaluation::where('user_id', $this->student->id)->firstOrFail()->rule_ids[0]
        );
    }

    public function test_new_student_does_not_see_body_weight_card_until_seven_days_after_registration(): void
    {
        $this->travelTo(Carbon::parse('2026-12-16 12:00:00'));
        $this->student->forceFill(['created_at' => Carbon::now()->subDays(6)])->save();

        $this->actingAs($this->student)
            ->get(route('student.home'))
            ->assertOk()
            ->assertDontSee('Berat badan mingguan');
    }

    public function test_first_body_weight_card_is_shown_after_seven_days_since_registration(): void
    {
        $this->travelTo(Carbon::parse('2026-12-16 12:00:00'));
        $this->student->forceFill(['created_at' => Carbon::now()->subDays(7)])->save();

        $this->actingAs($this->student)
            ->get(route('student.home'))
            ->assertOk()
            ->assertSee('Berat badan mingguan');
    }

    public function test_body_weight_card_is_hidden_before_seven_days_since_last_submission(): void
    {
        $this->travelTo(Carbon::parse('2026-12-16 12:00:00'));
        $this->createBodyWeightAt(
            Carbon::now()->subDays(6),
            Carbon::today()->subDays(30)->toDateString()
        );

        $this->actingAs($this->student)
            ->get(route('student.home'))
            ->assertOk()
            ->assertDontSee('Berat badan mingguan');
    }

    public function test_body_weight_card_is_shown_after_seven_days_since_last_submission(): void
    {
        $this->travelTo(Carbon::parse('2026-12-16 12:00:00'));
        $this->createBodyWeightAt(
            Carbon::now()->subDays(7),
            Carbon::today()->subDays(30)->toDateString()
        );

        $this->actingAs($this->student)
            ->get(route('student.home'))
            ->assertOk()
            ->assertSee('Berat badan mingguan');
    }

    public function test_weekly_checkin_rejects_unvalidated_phq_and_gad_scores(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 12:00:00'));
        $this->actingAs($this->student)
            ->postJson(route('student.weekly-checkins.store'), [
                'interference' => '0',
                'otc_use' => 'Rutin',
                'otc_improved' => 'Belum',
                'phq2' => 3,
                'gad2' => 0,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['phq2', 'gad2']);

        $this->assertDatabaseMissing('weekly_checkins', [
            'user_id' => $this->student->id,
        ]);
    }

    public function test_weight_drop_triggers_rf_05_and_is_not_exposed_as_bmi(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 12:00:00'));

        $this->actingAs($this->student)
            ->postJson(route('student.body-weights.store'), [
                'weight_kg' => 70,
                'recorded_on' => '2026-06-18',
            ])
            ->assertOk();

        $this->actingAs($this->student)
            ->postJson(route('student.body-weights.store'), [
                'weight_kg' => 66,
                'recorded_on' => '2026-12-15',
            ])
            ->assertOk()
            ->assertJsonPath('safety.triggered', true)
            ->assertJsonPath('safety.red_flags.0', 'RF-05')
            ->assertJsonPath('safety_screen', true)
            ->assertJsonMissing(['bmi']);

        $safetyWeight = BodyWeight::where('user_id', $this->student->id)
            ->whereDate('recorded_on', '2026-12-15')
            ->firstOrFail();
        $this->assertSame(['RF-05'], $safetyWeight->safety['red_flags']);
        $storedSafety = (string) DB::table('body_weights')->where('id', $safetyWeight->id)->value('safety');
        $this->assertFalse(str_contains($storedSafety, 'RF-05'));
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $this->student->id,
            'action' => 'SAFETY_RED_FLAG_TRIGGERED',
            'object_type' => 'body_weights',
            'object_id' => $safetyWeight->id,
        ]);

        $this->assertSame(
            '66',
            BodyWeight::where('user_id', $this->student->id)
                ->whereDate('recorded_on', '2026-12-15')
                ->firstOrFail()
                ->weight_kg
        );
        $storedWeight = (string) DB::table('body_weights')->where('id', $safetyWeight->id)->value('weight_kg');
        $this->assertFalse(str_contains($storedWeight, '66.00'));
    }

    public function test_weight_red_flag_opens_the_full_safety_screen_after_form_redirect(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 12:00:00'));
        BodyWeight::create([
            'user_id' => $this->student->id,
            'recorded_on' => '2026-06-18',
            'weight_kg' => 70,
        ]);

        $this->from(route('student.home'))
            ->actingAs($this->student)
            ->post(route('student.body-weights.store'), [
                'weight_kg' => 66,
                'recorded_on' => '2026-12-15',
            ])
            ->assertRedirect(route('student.home'))
            ->assertSessionHas('safety_evaluation.safety.red_flags', ['RF-05']);

        $this->get(route('student.home'))
            ->assertOk()
            ->assertSee('safetyScreenOpen: true', false)
            ->assertSee('Berat badan turun memenuhi ambang tanda bahaya.');
    }

    private function createWeeklyCheckinAt(Carbon $submittedAt): void
    {
        $weeklyCheckin = WeeklyCheckin::create([
            'user_id' => $this->student->id,
            'week_start' => Carbon::today()->startOfWeek(Carbon::MONDAY)->subWeek()->toDateString(),
            'interference' => '0',
            'otc_use' => 'Tidak',
            'phq2' => 0,
            'gad2' => 0,
        ]);
        $weeklyCheckin->forceFill([
            'created_at' => $submittedAt,
            'updated_at' => $submittedAt,
        ])->save();
    }

    private function createBodyWeightAt(Carbon $submittedAt, string $recordedOn): void
    {
        $bodyWeight = BodyWeight::create([
            'user_id' => $this->student->id,
            'recorded_on' => $recordedOn,
            'weight_kg' => 65,
        ]);
        $bodyWeight->forceFill([
            'created_at' => $submittedAt,
            'updated_at' => $submittedAt,
        ])->save();
    }
}
