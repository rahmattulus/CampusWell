<?php

namespace Tests\Feature;

use App\Models\CdsCase;
use App\Models\ConsultTicket;
use App\Models\Doctor;
use App\Models\HabitLog;
use App\Models\MedicalRecord;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DoctorPhaseCoverageTest extends TestCase
{
    use RefreshDatabase;

    public function test_doctor_dashboard_can_be_rendered(): void
    {
        $doctor = User::factory()->create([
            'role' => 'doctor',
            'verification_status' => 'verified',
        ]);

        $response = $this->actingAs($doctor)->get(route('doctor.dashboard'));

        $response->assertOk();
        $response->assertSee('Dashboard Dokter');
    }

    public function test_doctor_acceptance_moves_a_request_to_accepted_and_expired_requests_are_rejected(): void
    {
        $doctor = $this->createDoctor();
        $student = User::factory()->create([
            'role' => 'student',
            'verification_status' => 'verified',
        ]);
        $ticket = $this->createTicket($student, $doctor);

        $this->actingAs($doctor)
            ->post(route('doctor.requests.accept', $ticket))
            ->assertRedirect(route('doctor.consultation.show', $ticket));

        $this->assertSame('accepted', $ticket->fresh()->status);

        $expiredTicket = $this->createTicket($student, $doctor, [
            'ticket_number' => 'TKT-EXPIRED',
            'expired_at' => now()->subMinute(),
        ]);

        $this->actingAs($doctor)
            ->post(route('doctor.requests.accept', $expiredTicket))
            ->assertRedirect(route('doctor.requests'))
            ->assertSessionHas('error');

        $this->assertSame('expired', $expiredTicket->fresh()->status);
    }

    public function test_doctor_cannot_send_or_close_a_request_before_it_is_active(): void
    {
        $doctor = $this->createDoctor();
        $student = User::factory()->create([
            'role' => 'student',
            'verification_status' => 'verified',
        ]);
        $ticket = $this->createTicket($student, $doctor);

        $this->actingAs($doctor)
            ->postJson(route('doctor.consultation.messages.store', $ticket), [
                'message' => 'Halo',
            ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Sesi konsultasi belum aktif.');

        $this->actingAs($doctor)
            ->post(route('doctor.consultation.close', $ticket), $this->closePayload())
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('medical_records', ['ticket_id' => $ticket->id]);
        $this->assertSame('requested', $ticket->fresh()->status);
    }

    public function test_doctor_decline_saves_the_reason_and_active_session_can_be_closed(): void
    {
        $doctor = $this->createDoctor();
        $student = User::factory()->create([
            'role' => 'student',
            'verification_status' => 'verified',
        ]);
        $ticket = $this->createTicket($student, $doctor);

        $this->actingAs($doctor)
            ->post(route('doctor.requests.decline', $ticket), [
                'reason' => 'Jadwal klinik tidak tersedia.',
            ])
            ->assertRedirect(route('doctor.requests'));

        $this->assertSame('declined', $ticket->fresh()->status);
        $this->assertSame('Jadwal klinik tidak tersedia.', $ticket->fresh()->decline_reason);

        $activeTicket = $this->createTicket($student, $doctor, [
            'ticket_number' => 'TKT-ACTIVE',
            'status' => 'active',
        ]);
        HabitLog::create([
            'user_id' => $student->id,
            'date' => now()->toDateString(),
            'sleep_hours' => 7,
            'meal_freq' => 3,
            'food_categories' => ['Netral'],
            'late_eating_hours' => 3,
            'stress_level' => 2,
            'complaints' => ['perih'],
            'freshness' => 4,
        ]);

        $this->actingAs($doctor)
            ->post(route('doctor.consultation.close', $activeTicket), $this->closePayload())
            ->assertRedirect(route('doctor.consultation.show', $activeTicket))
            ->assertSessionHas('success');

        $this->assertSame('closed', $activeTicket->fresh()->status);
        $this->assertDatabaseHas('medical_records', [
            'ticket_id' => $activeTicket->id,
            'doctor_id' => $doctor->id,
            'student_id' => $student->id,
        ]);
        $medicalRecord = MedicalRecord::where('ticket_id', $activeTicket->id)->firstOrFail();
        $this->assertStringContainsString('anamnesis', $medicalRecord->clinical_notes);
        $this->assertFalse(str_contains(
            (string) DB::table('medical_records')->where('id', $medicalRecord->id)->value('clinical_notes'),
            'anamnesis'
        ));
        $cdsCase = CdsCase::query()
            ->where('case_id', 'CONS-'.$activeTicket->ticket_number)
            ->firstOrFail();
        $this->assertSame('consultation', $cdsCase->source);
        $this->assertSame('pending_review', $cdsCase->status);
        $this->assertSame('NORMAL', $cdsCase->outcome);
        $this->assertSame('Dispepsia', $cdsCase->doctor_diagnosis);
        $this->assertFalse(str_contains(
            (string) DB::table('cds_cases')->where('id', $cdsCase->id)->value('doctor_diagnosis'),
            'Dispepsia'
        ));
    }

    public function test_doctor_cannot_create_a_cbr_case_from_an_empty_timeline(): void
    {
        $doctor = $this->createDoctor();
        $student = User::factory()->create([
            'role' => 'student',
            'verification_status' => 'verified',
        ]);
        $ticket = $this->createTicket($student, $doctor, [
            'ticket_number' => 'TKT-NO-HISTORY',
            'status' => 'active',
        ]);

        $this->actingAs($doctor)
            ->post(route('doctor.consultation.close', $ticket), $this->closePayload())
            ->assertRedirect(route('doctor.consultation.show', $ticket))
            ->assertSessionHas('success', 'Sesi ditutup, tetapi kasus tidak dikirim untuk pembelajaran karena tidak ada catatan harian.');

        $this->assertSame('closed', $ticket->fresh()->status);
        $this->assertDatabaseHas('medical_records', [
            'ticket_id' => $ticket->id,
            'learning_flag' => false,
        ]);
        $this->assertDatabaseMissing('cds_cases', [
            'case_id' => 'CONS-'.$ticket->ticket_number,
        ]);
    }

    public function test_doctor_does_not_create_a_cbr_case_without_ticket_data_consent(): void
    {
        $doctor = $this->createDoctor();
        $student = User::factory()->create([
            'role' => 'student',
            'verification_status' => 'verified',
        ]);
        $ticket = $this->createTicket($student, $doctor, [
            'ticket_number' => 'TKT-NO-CONSENT',
            'status' => 'active',
            'consent_share_data' => false,
        ]);
        HabitLog::create([
            'user_id' => $student->id,
            'date' => now()->toDateString(),
            'sleep_hours' => 7,
            'meal_freq' => 3,
            'food_categories' => ['Netral'],
            'late_eating_hours' => 3,
            'stress_level' => 2,
            'complaints' => ['perih'],
            'freshness' => 4,
        ]);

        $this->actingAs($doctor)
            ->post(route('doctor.consultation.close', $ticket), $this->closePayload())
            ->assertRedirect(route('doctor.consultation.show', $ticket))
            ->assertSessionHas(
                'success',
                'Sesi ditutup, tetapi kasus tidak dikirim untuk pembelajaran karena persetujuan berbagi data tidak diberikan.'
            );

        $this->assertDatabaseHas('medical_records', [
            'ticket_id' => $ticket->id,
            'learning_flag' => false,
        ]);
        $this->assertDatabaseMissing('cds_cases', [
            'case_id' => 'CONS-'.$ticket->ticket_number,
        ]);
    }

    public function test_doctor_schedule_rejects_an_end_time_before_the_start_time(): void
    {
        $doctor = $this->createDoctor();

        $this->actingAs($doctor)
            ->put(route('doctor.schedule.update'), [
                'days' => [
                    'Senin' => [
                        'active' => true,
                        'start' => '15:00',
                        'end' => '08:00',
                    ],
                ],
            ])
            ->assertSessionHasErrors('days.Senin.end');

        $this->assertDatabaseHas('doctors', [
            'user_id' => $doctor->id,
            'practice_schedule' => 'Senin - Jumat, 08:00 - 15:00 WIB',
        ]);
    }

    public function test_patient_page_uses_consent_from_the_latest_ticket_only(): void
    {
        $doctor = $this->createDoctor();
        $student = User::factory()->create([
            'role' => 'student',
            'verification_status' => 'verified',
        ]);
        UserProfile::create([
            'user_id' => $student->id,
            'p1_gastric_history' => 'Ya',
            'p2_smoking' => 'Tidak',
            'p3_nsaid_usage' => 'Tidak',
            'consent_at' => now(),
        ]);
        $this->createTicket($student, $doctor, [
            'ticket_number' => 'TKT-OLD-CONSENT',
            'status' => 'closed',
            'consent_share_data' => true,
            'consent_share_profile' => true,
            'requested_at' => now()->subDays(2),
        ]);
        $latestTicket = $this->createTicket($student, $doctor, [
            'ticket_number' => 'TKT-LATEST-NO-CONSENT',
            'status' => 'closed',
            'consent_share_data' => false,
            'consent_share_profile' => false,
            'requested_at' => now()->subDay(),
        ]);

        $this->actingAs($doctor)
            ->get(route('doctor.patients.show', $student))
            ->assertOk()
            ->assertViewHas('hasDataConsent', false)
            ->assertViewHas('hasProfileConsent', false)
            ->assertViewHas('profileSummary', null);

        $this->assertSame($latestTicket->id, ConsultTicket::where('student_id', $student->id)->latest('requested_at')->value('id'));
    }

    public function test_doctor_can_approve_a_pending_cbr_case(): void
    {
        $doctor = $this->createDoctor();
        $case = CdsCase::create([
            'case_id' => 'CONS-TKT-CBR-REVIEW',
            'source' => 'consultation',
            'status' => 'pending_review',
            'features' => [
                'avg_sleep' => 0.5,
                'max_sleep_streak' => 0.2,
                'avg_meal_freq' => 0.4,
                'trigger_day_ratio' => 0.6,
                'late_eating_ratio' => 0.7,
                'avg_stress' => 0.8,
                'gastric_complaint_ratio' => 0.5,
                'avg_freshness' => 0.3,
            ],
            'outcome' => 'PERLU_PERHATIAN',
            'doctor_diagnosis' => 'Diagnosis dokter sebelumnya',
            'rules_version' => '2.2.0',
        ]);

        $this->actingAs($doctor)
            ->post(route('doctor.cbr-cases.approve', $case), [
                'expert_label' => 'Kasus sesuai',
                'outcome' => 'PERHATIAN_MANDIRI',
            ])
            ->assertRedirect();

        $this->assertSame('approved', $case->fresh()->status);
        $this->assertSame('PERHATIAN_MANDIRI', $case->fresh()->outcome);
        $this->assertSame('Diagnosis dokter sebelumnya', $case->fresh()->doctor_diagnosis);
        $this->assertSame($doctor->id, $case->fresh()->validated_by);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $doctor->id,
            'action' => 'CBR_CASE_APPROVED',
            'object_id' => $case->id,
        ]);
    }

    public function test_doctor_cannot_approve_a_cbr_case_without_an_outcome(): void
    {
        $doctor = $this->createDoctor();
        $case = CdsCase::create([
            'case_id' => 'CONS-TKT-CBR-MISSING-OUTCOME',
            'source' => 'consultation',
            'status' => 'pending_review',
            'features' => [],
            'outcome' => 'NORMAL',
            'rules_version' => '2.2.0',
        ]);

        $this->actingAs($doctor)
            ->post(route('doctor.cbr-cases.approve', $case), [])
            ->assertSessionHasErrors('outcome');

        $this->assertSame('pending_review', $case->fresh()->status);
    }

    public function test_cbr_cases_screen_distinguishes_synthetic_data_and_shows_explicit_outcome_choice(): void
    {
        $doctor = $this->createDoctor();
        CdsCase::create([
            'case_id' => 'SYNTHETIC-DEMO-CASE',
            'source' => 'synthetic',
            'status' => 'approved',
            'features' => [],
            'outcome' => 'PERLU_PERHATIAN',
            'expert_label' => 'Label sintetis: risiko simulasi; bukan hasil tinjauan klinis',
            'rules_version' => '2.2.0',
        ]);
        CdsCase::create([
            'case_id' => 'CONS-PENDING-CASE',
            'source' => 'consultation',
            'status' => 'pending_review',
            'features' => [],
            'outcome' => 'NORMAL',
            'doctor_diagnosis' => 'Dispepsia',
            'rules_version' => '2.2.0',
        ]);

        $this->actingAs($doctor)
            ->get(route('doctor.cbr-cases'))
            ->assertOk()
            ->assertSee('Data sintetis — bukan data klinis')
            ->assertSee('Label sintetis (demo)')
            ->assertSeeText('Diagnosis Dokter')
            ->assertSeeText('Dispepsia')
            ->assertSee('Klasifikasi hasil skrining setelah tinjauan dokter')
            ->assertSee('Pilih klasifikasi skrining');
    }

    private function createDoctor(): User
    {
        $doctor = User::factory()->create([
            'role' => 'doctor',
            'verification_status' => 'verified',
        ]);

        Doctor::create([
            'user_id' => $doctor->id,
            'specialization' => 'Dokter Umum',
            'practice_schedule' => 'Senin - Jumat, 08:00 - 15:00 WIB',
        ]);

        return $doctor;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createTicket(User $student, User $doctor, array $attributes = []): ConsultTicket
    {
        return ConsultTicket::create(array_merge([
            'ticket_number' => 'TKT-TEST',
            'student_id' => $student->id,
            'doctor_id' => $doctor->id,
            'source' => 'menu',
            'status' => 'requested',
            'consent_share_data' => true,
            'requested_at' => now(),
            'expired_at' => now()->addMinutes(30),
        ], $attributes));
    }

    /**
     * @return array<string, mixed>
     */
    private function closePayload(): array
    {
        return [
            'diagnosis_preset' => 'Dispepsia',
            'clinical_notes' => 'Gejala dinilai dari anamnesis dan pemeriksaan awal.',
            'recommendation_type' => 'edukasi_mandiri',
            'recommendation_notes' => 'Pertahankan pola makan teratur dan pantau gejala.',
            'learning_flag' => true,
        ];
    }
}
