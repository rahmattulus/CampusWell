<?php

namespace Tests\Feature;

use App\Models\AlertDismissal;
use App\Models\AlertState;
use App\Models\AuditLog;
use App\Models\CdsEvaluation;
use App\Models\ConsultTicket;
use App\Models\HabitLog;
use App\Models\User;
use App\Models\UserProfile;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HabitTrackerTest extends TestCase
{
    use RefreshDatabase;

    protected User $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->student = User::factory()->create([
            'role' => 'student',
            'verification_status' => 'verified',
            'email' => 'student.test@campuswell.ac.id',
        ]);

        UserProfile::create([
            'user_id' => $this->student->id,
            'p1_gastric_history' => 'Tidak',
            'p2_smoking' => 'Tidak',
            'p3_nsaid_usage' => 'Tidak',
            'consent_at' => Carbon::now(),
        ]);
    }

    /** HAB-01: Beranda Mahasiswa dapat diakses */
    public function test_student_can_view_home_dashboard(): void
    {
        $response = $this->actingAs($this->student)->get(route('student.home'));

        $response->assertStatus(200);
        $response->assertSee('Kesehatanmu hari ini');
        $response->assertSee('Log Kebiasaan Hari Ini');
        $response->assertSee('Catatan Hari Ini (D8)');
        $response->assertSee('Asam/pahit naik ke mulut');
        $response->assertSee('Detail Keluhan Lambung (B1)');
        $response->assertSee('Tanda bahaya (B2)');
        $response->assertSee('Panduan keselamatan');
        $response->assertSee('Baca panduan tanda bahaya (tab baru)');
        $response->assertSee('Kapan harus segera ke IGD?');
        $response->assertSee('Skrining awal, bukan diagnosis medis.');
    }

    public function test_student_can_view_static_safety_help_page(): void
    {
        $response = $this->actingAs($this->student)->get(route('student.help'));

        $response->assertOk();
        $response->assertSee('Kapan harus segera ke IGD?');
        $response->assertSee('BAB hitam seperti aspal atau berdarah');
        $response->assertSee('Muntah darah atau seperti ampas kopi');
        $response->assertSee('Nyeri dada disertai sesak');
        $response->assertSee('Nyeri perut hebat dan mendadak');
        $response->assertSee('Sulit menelan atau nyeri saat menelan');
        $response->assertSee('Muntah berulang');
        $response->assertSee('Berat badan turun tanpa sebab lebih dari 5% dalam 6 bulan');
        $response->assertSee('Demam, mata atau kulit kuning, atau diare berat');
        $response->assertSee('Skrining CampusWell adalah pemeriksaan awal');
    }

    /** HAB-03 & CDS-01: Menyimpan log habit harian yang normal */
    public function test_student_can_store_normal_habit_log(): void
    {
        $payload = [
            'sleep_hours' => 7.5,
            'meal_freq' => 3,
            'food_categories' => ['Netral'],
            'late_eating_hours' => 3,
            'stress_level' => 2,
            'complaints' => ['tidak_ada'],
            'freshness' => 4,
        ];

        $response = $this->actingAs($this->student)->postJson(route('student.habit-logs.store'), $payload);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'evaluation' => [
                'final_level' => 'NORMAL',
                'fatigue_score' => 0,
                'gastric_score' => 0,
            ],
        ]);
        $response->assertJsonPath('evaluation.ui.toast', true);
        $response->assertJsonPath('evaluation.ui.card', false);

        $this->assertDatabaseHas('habit_logs', [
            'user_id' => $this->student->id,
            'date' => Carbon::today()->toDateString(),
            'sleep_hours' => 7.5,
        ]);

        $this->assertDatabaseHas('cds_evaluations', [
            'user_id' => $this->student->id,
            'final_level' => 'NORMAL',
        ]);
    }

    public function test_self_care_evaluation_returns_a_card_through_the_habit_endpoint(): void
    {
        $payload = [
            'sleep_hours' => 5.5,
            'meal_freq' => 3,
            'food_categories' => ['Netral'],
            'late_eating_hours' => 3,
            'stress_level' => 2,
            'complaints' => ['tidak_ada'],
            'freshness' => 3,
        ];

        $response = $this->actingAs($this->student)->postJson(route('student.habit-logs.store'), $payload);

        $response->assertOk();
        $response->assertJsonPath('evaluation.final_level', 'PERHATIAN_MANDIRI');
        $response->assertJsonPath('evaluation.ui.card', true);
        $response->assertJsonPath('evaluation.ui.toast', false);
        $this->assertDatabaseHas('cds_evaluations', [
            'user_id' => $this->student->id,
            'final_level' => 'PERHATIAN_MANDIRI',
        ]);
    }

    public function test_habit_log_stores_v22_food_complaint_and_daily_flags(): void
    {
        $payload = array_merge($this->riskPayload(), [
            'food_categories' => ['Berlemak/Gorengan', 'Cokelat'],
            'complaints' => ['regurgitasi', 'mual'],
            'daily_flags' => ['sarapan_terlewat', 'porsi_besar'],
        ]);

        $response = $this->actingAs($this->student)->postJson(route('student.habit-logs.store'), $payload);

        $response->assertOk();
        $habitLog = HabitLog::where('user_id', $this->student->id)->firstOrFail();
        $this->assertSame(['Berlemak/Gorengan', 'Cokelat'], $habitLog->food_categories);
        $this->assertSame(['regurgitasi', 'mual'], $habitLog->complaints);
        $this->assertSame(['sarapan_terlewat', 'porsi_besar'], $habitLog->daily_flags);
    }

    public function test_habit_log_defaults_daily_flags_to_empty_when_omitted(): void
    {
        $response = $this->actingAs($this->student)->postJson(
            route('student.habit-logs.store'),
            $this->riskPayload()
        );

        $response->assertOk();
        $habitLog = HabitLog::where('user_id', $this->student->id)->firstOrFail();
        $this->assertSame([], $habitLog->daily_flags);
    }

    public function test_gastric_complaint_creates_episode_and_stores_full_details(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 12:00:00'));
        $payload = array_merge($this->riskPayload(), [
            'complaints' => ['perih'],
            'severity' => 2,
            'duration_band' => '1-2 minggu',
            'complaint_detail' => [
                'lokasi' => 'Ulu hati',
                'waktu' => 'Sebelum makan',
                'muntah' => 'tidak',
                'nafsu_makan' => 'normal',
                'bab' => 'normal',
                'batuk_malam' => 'tidak',
            ],
            'infection_hints' => ['gejala_baru'],
        ]);

        $response = $this->actingAs($this->student)->postJson(route('student.habit-logs.store'), $payload);

        $response->assertOk();
        $habitLog = HabitLog::where('user_id', $this->student->id)->firstOrFail();
        $this->assertSame(2, $habitLog->severity);
        $this->assertSame('Ulu hati', $habitLog->complaint_detail['lokasi']);
        $this->assertSame(['gejala_baru'], $habitLog->infection_hints);
        $this->assertDatabaseHas('complaint_episodes', [
            'user_id' => $this->student->id,
            'started_on' => '2026-12-01',
            'ended_on' => '2026-12-01',
            'duration_band' => '1-2 minggu',
            'details_asked_on' => '2026-12-01',
        ]);
    }

    public function test_gastric_follow_up_does_not_require_duration_and_keeps_episode_context(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 12:00:00'));
        $initialPayload = array_merge($this->riskPayload(), [
            'complaints' => ['perih'],
            'severity' => 2,
            'duration_band' => '1-2 minggu',
            'complaint_detail' => [
                'lokasi' => 'Ulu hati',
                'waktu' => 'Sebelum makan',
                'muntah' => 'tidak',
            ],
            'infection_hints' => ['gejala_baru'],
        ]);
        $this->actingAs($this->student)->postJson(route('student.habit-logs.store'), $initialPayload)->assertOk();

        $this->travelTo(Carbon::parse('2026-12-02 12:00:00'));
        $followUpPayload = array_merge($this->riskPayload(), [
            'complaints' => ['perih'],
            'severity' => 3,
            'complaint_detail' => ['muntah' => '1 kali'],
        ]);
        unset($followUpPayload['duration_band']);

        $response = $this->actingAs($this->student)->postJson(
            route('student.habit-logs.store'),
            $followUpPayload
        );

        $response->assertOk();
        $habitLog = HabitLog::where('user_id', $this->student->id)
            ->whereDate('date', '2026-12-02')
            ->firstOrFail();
        $this->assertSame('Ulu hati', $habitLog->complaint_detail['lokasi']);
        $this->assertSame('1 kali', $habitLog->complaint_detail['muntah']);
        $this->assertSame(['gejala_baru'], $habitLog->infection_hints);
        $this->assertDatabaseHas('complaint_episodes', [
            'user_id' => $this->student->id,
            'ended_on' => '2026-12-02',
            'duration_band' => '1-2 minggu',
            'details_asked_on' => '2026-12-01',
        ]);
    }

    public function test_severity_increase_of_two_requests_full_details_without_requiring_duration(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 12:00:00'));
        $initialPayload = array_merge($this->riskPayload(), [
            'complaints' => ['perih'],
            'severity' => 2,
            'duration_band' => '1-2 minggu',
            'complaint_detail' => ['lokasi' => 'Ulu hati', 'muntah' => 'tidak'],
        ]);
        $this->actingAs($this->student)->postJson(route('student.habit-logs.store'), $initialPayload)->assertOk();

        $this->travelTo(Carbon::parse('2026-12-02 12:00:00'));
        $followUpPayload = array_merge($this->riskPayload(), [
            'complaints' => ['perih'],
            'severity' => 4,
            'complaint_detail' => ['lokasi' => null, 'muntah' => 'tidak'],
        ]);
        unset($followUpPayload['duration_band']);

        $response = $this->actingAs($this->student)->postJson(
            route('student.habit-logs.store'),
            $followUpPayload
        );

        $response->assertOk();
        $habitLog = HabitLog::where('user_id', $this->student->id)
            ->whereDate('date', '2026-12-02')
            ->firstOrFail();
        $this->assertSame('Ulu hati', $habitLog->complaint_detail['lokasi']);
        $this->assertDatabaseHas('complaint_episodes', [
            'user_id' => $this->student->id,
            'duration_band' => '1-2 minggu',
            'details_asked_on' => '2026-12-02',
        ]);
    }

    public function test_full_details_are_requested_after_seven_days_without_requiring_duration_again(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 12:00:00'));
        $initialPayload = array_merge($this->riskPayload(), [
            'complaints' => ['perih'],
            'severity' => 2,
            'duration_band' => '1-2 minggu',
            'complaint_detail' => ['lokasi' => 'Ulu hati', 'muntah' => 'tidak'],
        ]);
        $this->actingAs($this->student)->postJson(route('student.habit-logs.store'), $initialPayload)->assertOk();

        for ($day = 2; $day <= 7; $day++) {
            $this->travelTo(Carbon::parse(sprintf('2026-12-%02d 12:00:00', $day)));
            $followUpPayload = array_merge($this->riskPayload(), [
                'complaints' => ['perih'],
                'severity' => 3,
                'complaint_detail' => ['muntah' => 'tidak'],
            ]);
            unset($followUpPayload['duration_band']);

            $this->actingAs($this->student)->postJson(
                route('student.habit-logs.store'),
                $followUpPayload
            )->assertOk();
        }

        $this->travelTo(Carbon::parse('2026-12-08 12:00:00'));
        $reviewPayload = array_merge($this->riskPayload(), [
            'complaints' => ['perih'],
            'severity' => 3,
            'complaint_detail' => ['muntah' => 'tidak'],
        ]);
        unset($reviewPayload['duration_band']);

        $response = $this->actingAs($this->student)->postJson(
            route('student.habit-logs.store'),
            $reviewPayload
        );

        $response->assertOk();
        $habitLog = HabitLog::where('user_id', $this->student->id)
            ->whereDate('date', '2026-12-08')
            ->firstOrFail();
        $this->assertSame('Ulu hati', $habitLog->complaint_detail['lokasi']);
        $this->assertDatabaseHas('complaint_episodes', [
            'user_id' => $this->student->id,
            'duration_band' => '1-2 minggu',
            'details_asked_on' => '2026-12-08',
        ]);
    }

    public function test_one_symptom_free_day_keeps_an_episode_but_two_start_a_new_episode(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 12:00:00'));
        $initialPayload = array_merge($this->riskPayload(), [
            'complaints' => ['perih'],
            'severity' => 2,
            'duration_band' => '1-2 minggu',
            'complaint_detail' => ['muntah' => 'tidak'],
        ]);
        $this->actingAs($this->student)->postJson(route('student.habit-logs.store'), $initialPayload)->assertOk();

        $this->travelTo(Carbon::parse('2026-12-03 12:00:00'));
        $followUpPayload = array_merge($this->riskPayload(), [
            'complaints' => ['perih'],
            'severity' => 2,
            'complaint_detail' => ['muntah' => 'tidak'],
        ]);
        unset($followUpPayload['duration_band']);
        $this->actingAs($this->student)->postJson(
            route('student.habit-logs.store'),
            $followUpPayload
        )->assertOk();
        $this->assertDatabaseCount('complaint_episodes', 1);

        $this->travelTo(Carbon::parse('2026-12-06 12:00:00'));
        $newEpisodeResponse = $this->actingAs($this->student)->postJson(
            route('student.habit-logs.store'),
            $followUpPayload
        );

        $newEpisodeResponse->assertUnprocessable();
        $newEpisodeResponse->assertJsonValidationErrors('duration_band');
        $this->assertDatabaseCount('complaint_episodes', 1);
        $this->assertDatabaseMissing('habit_logs', [
            'user_id' => $this->student->id,
            'date' => '2026-12-06',
        ]);

        $followUpPayload['duration_band'] = '<1 minggu';
        $this->actingAs($this->student)->postJson(
            route('student.habit-logs.store'),
            $followUpPayload
        )->assertOk();
        $this->assertDatabaseCount('complaint_episodes', 2);
        $this->assertDatabaseHas('complaint_episodes', [
            'user_id' => $this->student->id,
            'started_on' => '2026-12-06',
            'duration_band' => '<1 minggu',
        ]);
    }

    public function test_new_gastric_episode_returns_422_when_required_b1_answers_are_missing(): void
    {
        $payload = $this->riskPayload();
        unset($payload['severity'], $payload['duration_band'], $payload['complaint_detail']['muntah']);

        $response = $this->actingAs($this->student)->postJson(route('student.habit-logs.store'), $payload);

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors([
            'severity',
            'duration_band',
            'complaint_detail.muntah',
        ]);
        $response->assertJsonPath('errors.severity.0', 'keparahan keluhan wajib diisi.');
        $this->assertDatabaseCount('habit_logs', 0);
        $this->assertDatabaseCount('complaint_episodes', 0);
    }

    public function test_invalid_b1_answers_return_422_without_saving_a_habit_log(): void
    {
        $payload = array_merge($this->riskPayload(), [
            'severity' => 6,
            'complaint_detail' => ['lokasi' => 'Tidak dikenal', 'muntah' => 'tidak'],
            'infection_hints' => ['unknown_hint'],
        ]);

        $response = $this->actingAs($this->student)->postJson(route('student.habit-logs.store'), $payload);

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors([
            'severity',
            'complaint_detail.lokasi',
            'infection_hints.0',
        ]);
        $response->assertJsonPath(
            'errors.severity.0',
            'keparahan keluhan melebihi batas yang diizinkan.'
        );
        $this->assertDatabaseCount('habit_logs', 0);
        $this->assertDatabaseCount('complaint_episodes', 0);
    }

    public function test_habit_log_returns_422_when_default_options_are_combined_with_other_choices(): void
    {
        $payload = array_merge($this->riskPayload(), [
            'food_categories' => ['Netral', 'Pedas'],
            'complaints' => ['tidak_ada', 'perih'],
        ]);

        $response = $this->actingAs($this->student)->postJson(route('student.habit-logs.store'), $payload);

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors(['food_categories', 'complaints']);
        $this->assertDatabaseCount('habit_logs', 0);
    }

    public function test_habit_log_returns_422_when_daily_flag_is_unsupported(): void
    {
        $payload = array_merge($this->riskPayload(), ['daily_flags' => ['unknown_flag']]);

        $response = $this->actingAs($this->student)->postJson(route('student.habit-logs.store'), $payload);

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors('daily_flags.0');
        $this->assertDatabaseCount('habit_logs', 0);
    }

    /** CDS-04: Menyimpan log habit berisiko mencatat log audit */
    public function test_storing_risk_habit_log_creates_audit_log_entry(): void
    {
        // Kondisi ekstrem memicu PERLU_PERHATIAN (Kelelahan + Maag)
        $payload = [
            'sleep_hours' => 3.5,
            'meal_freq' => 1,
            'food_categories' => ['Pedas', 'High-Caffeine'],
            'late_eating_hours' => 1,
            'stress_level' => 4,
            'complaints' => ['lelah', 'perih'],
            'freshness' => 1,
            'severity' => 3,
            'duration_band' => '<1 minggu',
            'complaint_detail' => ['muntah' => 'tidak'],
        ];

        $response = $this->actingAs($this->student)->postJson(route('student.habit-logs.store'), $payload);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'evaluation' => [
                'final_level' => 'PERLU_PERHATIAN',
            ],
        ]);

        // Verifikasi tabel cds_evaluations
        $this->assertDatabaseHas('cds_evaluations', [
            'user_id' => $this->student->id,
            'final_level' => 'PERLU_PERHATIAN',
        ]);

        // Verifikasi tabel audit_logs (CDS-04)
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $this->student->id,
            'action' => 'CDS_EVALUATION_RISK_TRIGGERED',
            'object_type' => 'cds_evaluations',
        ]);
    }

    /** HAB-06: Mengubah log di hari berjalan memperbarui data tanpa duplikasi */
    public function test_updating_log_on_same_day_updates_existing_record(): void
    {
        $payload1 = [
            'sleep_hours' => 7.0,
            'meal_freq' => 3,
            'food_categories' => ['Netral'],
            'late_eating_hours' => 3,
            'stress_level' => 2,
            'complaints' => ['tidak_ada'],
            'freshness' => 4,
        ];

        $this->actingAs($this->student)->postJson(route('student.habit-logs.store'), $payload1);
        $this->assertEquals(1, HabitLog::where('user_id', $this->student->id)->count());

        // Update nilai tidur menjadi 8 jam
        $payload2 = array_merge($payload1, ['sleep_hours' => 8.0]);
        $this->actingAs($this->student)->postJson(route('student.habit-logs.store'), $payload2);

        $this->assertEquals(1, HabitLog::where('user_id', $this->student->id)->count());
        $this->assertDatabaseHas('habit_logs', [
            'user_id' => $this->student->id,
            'sleep_hours' => 8.0,
        ]);
    }

    /** Cooldown / Dismissal: Mahasiswa dapat menolak alert dan tercatat */
    public function test_student_can_dismiss_alert_for_cooldown(): void
    {
        $this->travelTo(Carbon::parse('2026-12-09 12:00:00'));

        $storeResponse = $this->actingAs($this->student)->postJson(
            route('student.habit-logs.store'),
            $this->riskPayload()
        );
        $storeResponse->assertOk();
        $evaluation = $storeResponse->json('evaluation');
        $this->assertContains('FATIGUE', $evaluation['ui']['modal']);

        $payload = [
            'alert_type' => 'FATIGUE',
            'score' => 999,
        ];

        $response = $this->actingAs($this->student)->postJson(route('student.alerts.dismiss'), $payload);

        $response->assertOk();
        $response->assertJson(['success' => true]);
        $response->assertJsonPath('message', 'Alert ditunda selama 3 hari.');

        $this->assertDatabaseHas('alert_dismissals', [
            'user_id' => $this->student->id,
            'alert_type' => 'FATIGUE',
            'score_at_dismissal' => $evaluation['fatigue_score'],
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $this->student->id,
            'action' => 'ALERT_DISMISSED_BY_STUDENT',
        ]);

        $secondResponse = $this->actingAs($this->student)->postJson(
            route('student.alerts.dismiss'),
            ['alert_type' => 'FATIGUE']
        );

        $secondResponse->assertOk();
        $secondResponse->assertJsonPath('message', 'Alert ditunda selama 7 hari.');

        $state = AlertState::where('user_id', $this->student->id)
            ->where('type', 'FATIGUE')
            ->firstOrFail();
        $this->assertSame(2, $state->dismissals);
        $this->assertSame('2026-12-16 12:00:00', $state->snooze_until->toDateTimeString());
        $this->assertSame(2, AlertDismissal::where('user_id', $this->student->id)->count());
    }

    public function test_active_menu_consultation_suppresses_a_new_modal(): void
    {
        $this->travelTo(Carbon::parse('2026-12-09 12:00:00'));
        ConsultTicket::create([
            'ticket_number' => 'CW-TEST-001',
            'student_id' => $this->student->id,
            'source' => 'menu',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->student)->postJson(
            route('student.habit-logs.store'),
            $this->riskPayload()
        );

        $response->assertOk();
        $response->assertJsonPath('evaluation.ui.modal', []);
        $response->assertJsonPath('evaluation.cooldown_suppressed', true);

        $this->assertDatabaseHas('cds_evaluations', [
            'user_id' => $this->student->id,
            'cooldown_suppressed' => true,
        ]);

        $this->assertDatabaseHas('alert_states', [
            'user_id' => $this->student->id,
            'type' => 'FATIGUE',
            'active' => false,
        ]);
    }

    public function test_a_closed_consultation_suppresses_reentry_for_seven_days(): void
    {
        $this->travelTo(Carbon::parse('2026-12-09 12:00:00'));
        ConsultTicket::create([
            'ticket_number' => 'CW-TEST-002',
            'student_id' => $this->student->id,
            'source' => 'menu',
            'status' => 'closed',
            'closed_at' => Carbon::parse('2026-12-03 12:00:00'),
        ]);

        $suppressedResponse = $this->actingAs($this->student)->postJson(
            route('student.habit-logs.store'),
            $this->riskPayload()
        );
        $suppressedResponse->assertOk();
        $suppressedResponse->assertJsonPath('evaluation.ui.modal', []);
        $suppressedResponse->assertJsonPath('evaluation.cooldown_suppressed', true);

        $this->travelTo(Carbon::parse('2026-12-11 12:00:00'));
        $reentryResponse = $this->actingAs($this->student)->postJson(
            route('student.habit-logs.store'),
            $this->riskPayload()
        );

        $reentryResponse->assertOk();
        $this->assertContains('FATIGUE', $reentryResponse->json('evaluation.ui.modal'));
    }

    public function test_an_active_alert_remains_visible_without_a_log_today(): void
    {
        $this->travelTo(Carbon::parse('2026-12-09 12:00:00'));
        $this->actingAs($this->student)->postJson(
            route('student.habit-logs.store'),
            $this->riskPayload()
        )->assertOk();

        $this->travelTo(Carbon::parse('2026-12-10 12:00:00'));
        $response = $this->actingAs($this->student)->get(route('student.home'));

        $response->assertOk();
        $response->assertSee('Risiko Kelelahan Ekstrem & Burnout');
        $response->assertSee('Tutup & Jangan Ingatkan', false);
    }

    public function test_a_student_cannot_dismiss_an_inactive_alert(): void
    {
        $response = $this->actingAs($this->student)->postJson(
            route('student.alerts.dismiss'),
            ['alert_type' => 'FATIGUE']
        );

        $response->assertUnprocessable();
        $this->assertDatabaseCount('alert_dismissals', 0);
    }

    public function test_red_flags_bypass_alert_cooldowns_and_only_repeat_for_new_signs_that_day(): void
    {
        $this->travelTo(Carbon::parse('2026-12-09 12:00:00'));

        ConsultTicket::create([
            'ticket_number' => 'CW-SAFETY-001',
            'student_id' => $this->student->id,
            'source' => 'menu',
            'status' => 'active',
        ]);
        AlertState::create([
            'user_id' => $this->student->id,
            'type' => 'FATIGUE',
            'active' => false,
            'snooze_until' => Carbon::parse('2026-12-15 12:00:00'),
        ]);

        $firstResponse = $this->actingAs($this->student)->postJson(
            route('student.habit-logs.store'),
            array_merge($this->riskPayload(), ['red_flags' => ['RF-01']])
        );

        $firstResponse->assertOk();
        $firstResponse->assertJsonPath('evaluation.safety.urgency', 'URGENT');
        $firstResponse->assertJsonPath('evaluation.ui.safety_screen', true);
        $firstResponse->assertJsonPath('evaluation.ui.modal', []);
        $firstResponse->assertJsonPath('evaluation.cooldown_suppressed', false);

        $sameSignResponse = $this->actingAs($this->student)->postJson(
            route('student.habit-logs.store'),
            array_merge($this->riskPayload(), ['red_flags' => ['RF-01']])
        );

        $sameSignResponse->assertOk();
        $sameSignResponse->assertJsonPath('evaluation.ui.safety_screen', false);

        $newSignResponse = $this->actingAs($this->student)->postJson(
            route('student.habit-logs.store'),
            array_merge($this->riskPayload(), ['red_flags' => ['RF-01', 'RF-02']])
        );

        $newSignResponse->assertOk();
        $newSignResponse->assertJsonPath('evaluation.ui.safety_screen', true);

        $safetyLogs = AuditLog::query()
            ->where('actor_id', $this->student->id)
            ->where('action', 'SAFETY_RED_FLAG_TRIGGERED')
            ->orderBy('id')
            ->get();

        $this->assertSame([true, false, true], $safetyLogs
            ->map(fn (AuditLog $log): bool => $log->details['safety_screen_displayed'])
            ->all());
        $this->assertSame(['RF-01', 'RF-02'], $safetyLogs->last()->details['red_flags']);
        $this->assertSame('2.2.0', $safetyLogs->last()->details['rules_version']);

        $evaluation = CdsEvaluation::where('user_id', $this->student->id)->firstOrFail();
        $this->assertFalse($evaluation->ui['safety_screen']);

        $this->travelTo(Carbon::parse('2026-12-10 12:00:00'));
        $nextDayHome = $this->actingAs($this->student)->get(route('student.home'));
        $nextDayHome->assertOk();
        $nextDayHome->assertSee('Peringatan keselamatan', false);

        $nextDayResponse = $this->actingAs($this->student)->postJson(
            route('student.habit-logs.store'),
            array_merge($this->riskPayload(), ['red_flags' => ['RF-01', 'RF-02']])
        );
        $nextDayResponse->assertOk();
        $nextDayResponse->assertJsonPath('evaluation.ui.safety_screen', true);

        $homeResponse = $this->actingAs($this->student)->get(route('student.home'));
        $homeResponse->assertOk();
        $homeResponse->assertSee('Peringatan keselamatan', false);
        $homeResponse->assertSee('BAB hitam seperti aspal atau berdarah');
    }

    public function test_repeated_vomiting_triggers_the_soon_safety_screen(): void
    {
        $response = $this->actingAs($this->student)->postJson(
            route('student.habit-logs.store'),
            array_merge($this->riskPayload(), [
                'complaint_detail' => ['muntah' => 'berulang'],
            ])
        );

        $response->assertOk();
        $response->assertJsonPath('evaluation.safety.urgency', 'SEGERA');
        $response->assertJsonPath('evaluation.safety.red_flags', ['RF-04']);
        $response->assertJsonPath('evaluation.ui.safety_screen', true);
        $response->assertJsonPath('evaluation.ui.modal', []);
    }

    public function test_unknown_red_flags_are_rejected_without_saving_a_habit_log(): void
    {
        $response = $this->actingAs($this->student)->postJson(
            route('student.habit-logs.store'),
            array_merge($this->riskPayload(), ['red_flags' => ['RF-99']])
        );

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors('red_flags.0');
        $this->assertDatabaseCount('habit_logs', 0);
    }

    private function riskPayload(): array
    {
        return [
            'sleep_hours' => 3.5,
            'meal_freq' => 1,
            'food_categories' => ['Pedas', 'High-Caffeine'],
            'late_eating_hours' => 1,
            'stress_level' => 4,
            'complaints' => ['lelah', 'perih'],
            'freshness' => 1,
            'severity' => 3,
            'duration_band' => '<1 minggu',
            'complaint_detail' => ['muntah' => 'tidak'],
        ];
    }
}
