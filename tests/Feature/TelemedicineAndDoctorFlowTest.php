<?php

namespace Tests\Feature;

use App\Models\CdsCase;
use App\Models\CdsEvaluation;
use App\Models\ConsultTicket;
use App\Models\Doctor;
use App\Models\HabitLog;
use App\Models\User;
use App\Models\UserProfile;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TelemedicineAndDoctorFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_end_to_end_telemedicine_flow_and_medical_record_learning_case(): void
    {
        [$student, $doctorUser, $doctor, $eval] = $this->seedStudentAndDoctor();

        // Mandatory data-sharing consent must be accepted
        $this->actingAs($student)
            ->post(route('student.consultations.store'), [
                'doctor_id' => $doctorUser->id,
                'source' => 'alert',
                'evaluation_id' => $eval->id,
                'complaint_note' => 'Perih ulu hati dan pusing.',
            ])
            ->assertSessionHasErrors('consent_share_data');

        // Submit valid consultation ticket
        $storeResponse = $this->actingAs($student)
            ->post(route('student.consultations.store'), [
                'doctor_id' => $doctorUser->id,
                'source' => 'alert',
                'evaluation_id' => $eval->id,
                'consent_share_data' => '1',
                'consent_share_profile' => '0',
                'complaint_note' => 'Perih ulu hati dan sulit tidur 3 hari.',
            ]);

        $ticket = ConsultTicket::firstOrFail();
        $storeResponse->assertRedirect(route('student.consultations.waiting', $ticket));
        $this->assertSame('requested', $ticket->status);
        $this->assertTrue($ticket->consent_share_data);
        $this->assertFalse($ticket->consent_share_profile);

        // One active ticket invariant
        $this->actingAs($student)
            ->post(route('student.consultations.store'), [
                'doctor_id' => $doctorUser->id,
                'consent_share_data' => '1',
            ])
            ->assertRedirect(route('student.consultations.waiting', $ticket));
        $this->assertSame(1, ConsultTicket::count());

        // Student polls waiting status
        $this->actingAs($student)
            ->getJson(route('student.consultations.status', $ticket))
            ->assertOk()
            ->assertJson(['status' => 'requested']);

        // Doctor sees ticket in queue and accepts it
        $this->actingAs($doctorUser)
            ->get(route('doctor.requests'))
            ->assertOk()
            ->assertSee($ticket->ticket_number);

        $this->actingAs($doctorUser)
            ->post(route('doctor.requests.accept', $ticket))
            ->assertRedirect(route('doctor.consultation.show', $ticket));

        $ticket->refresh();
        $this->assertSame('active', $ticket->status);

        // Student status reflects active after doctor acceptance
        $this->actingAs($student)
            ->getJson(route('student.consultations.status', $ticket))
            ->assertOk()
            ->assertJson(['status' => 'active']);

        $this->actingAs($student)
            ->postJson(route('student.consultations.messages.store', $ticket), [
                'message' => 'Halo dok, perut saya perih setiap pagi.',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertSame('active', $ticket->fresh()->status);

        $this->actingAs($doctorUser)
            ->postJson(route('doctor.consultation.messages.store', $ticket), [
                'message' => 'Baik, hindari makanan pedas dan atur pola makan.',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->actingAs($student)
            ->getJson(route('student.consultations.messages', $ticket))
            ->assertOk()
            ->assertJsonCount(2, 'messages');

        // Doctor closes session with medical record + learning case flag
        $this->actingAs($doctorUser)
            ->post(route('doctor.consultation.close', $ticket), [
                'final_diagnosis' => 'Dispepsia fungsional ringan',
                'clinical_notes' => 'Dipicu begadang dan telat makan.',
                'referral_action' => 'Edukasi mandiri',
                'recommendations' => 'Tidur 7 jam dan makan teratur.',
                'learning_flag' => '1',
            ])
            ->assertRedirect(route('doctor.consultation.show', $ticket));

        $this->assertSame('closed', $ticket->fresh()->status);
        $this->assertDatabaseHas('medical_records', [
            'ticket_id' => $ticket->id,
            'final_diagnosis' => 'Dispepsia fungsional ringan',
        ]);
        $this->assertDatabaseHas('cds_cases', [
            'source' => 'consultation',
            'status' => 'pending_review',
            'expert_label' => 'Dispepsia fungsional ringan',
        ]);

        // Student receives notification and sees medical record in history
        $this->actingAs($student)
            ->get(route('student.consultations.history'))
            ->assertOk()
            ->assertSee('Dispepsia fungsional ringan');

        $this->actingAs($student)
            ->get(route('student.notifications'))
            ->assertOk()
            ->assertSee($ticket->ticket_number);
    }

    public function test_doctor_can_decline_ticket_and_toggle_schedule_and_review_case(): void
    {
        [$student, $doctorUser, $doctor, $eval] = $this->seedStudentAndDoctor();

        $ticket = ConsultTicket::create([
            'ticket_number' => 'TKT-DEC-001',
            'student_id' => $student->id,
            'doctor_id' => $doctorUser->id,
            'evaluation_id' => $eval->id,
            'source' => 'menu',
            'status' => 'requested',
            'consent_share_data' => true,
            'requested_at' => now(),
            'expired_at' => now()->addMinutes(30),
        ]);

        $this->actingAs($doctorUser)
            ->post(route('doctor.requests.decline', $ticket), [
                'decline_reason' => 'Sedang menangani pasien darurat di klinik.',
            ])
            ->assertSessionHas('success');

        $this->assertSame('declined', $ticket->fresh()->status);
        $this->assertDatabaseHas('app_notifications', [
            'user_id' => $student->id,
            'type' => 'ticket_declined',
        ]);

        $this->actingAs($doctorUser)
            ->post(route('doctor.status.toggle'))
            ->assertSessionHas('success');
        $this->assertFalse($doctor->fresh()->is_online);

        $pendingCase = CdsCase::create([
            'case_id' => 'CBR-TST-01',
            'source' => 'clinical_consult',
            'status' => 'pending_review',
            'features' => ['avg_sleep' => 0.5],
            'outcome' => 'PERLU_PERHATIAN',
            'expert_label' => 'GASTRIC_RISK',
            'rules_version' => '2.2.0',
        ]);

        $this->actingAs($doctorUser)
            ->post(route('doctor.cases.review', $pendingCase), [
                'decision' => 'approved',
                'expert_label' => 'GASTRIC_RISK',
            ])
            ->assertSessionHas('success');

        $this->assertSame('approved', $pendingCase->fresh()->status);
        $this->assertSame($doctorUser->id, $pendingCase->fresh()->validated_by);
    }

    public function test_stale_requested_tickets_expire_automatically(): void
    {
        [$student, $doctorUser, $doctor, $eval] = $this->seedStudentAndDoctor();

        $staleTicket = ConsultTicket::create([
            'ticket_number' => 'TKT-EXP-001',
            'student_id' => $student->id,
            'doctor_id' => $doctorUser->id,
            'evaluation_id' => $eval->id,
            'source' => 'menu',
            'status' => 'requested',
            'consent_share_data' => true,
            'requested_at' => now()->subMinutes(45),
            'expired_at' => now()->subMinutes(10),
        ]);

        $this->actingAs($student)
            ->getJson(route('student.consultations.status', $staleTicket))
            ->assertOk()
            ->assertJson(['status' => 'expired']);

        $this->assertSame('expired', $staleTicket->fresh()->status);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'TICKET_EXPIRED',
            'object_id' => $staleTicket->id,
        ]);
    }

    /**
     * @return array{0: User, 1: User, 2: Doctor, 3: CdsEvaluation}
     */
    private function seedStudentAndDoctor(): array
    {
        $student = User::factory()->create([
            'role' => 'student',
            'verification_status' => 'verified',
            'is_active' => true,
        ]);
        UserProfile::create([
            'user_id' => $student->id,
            'p1_gastric_history' => 'Ya',
            'consent_at' => now(),
        ]);

        $doctorUser = User::factory()->create([
            'role' => 'doctor',
            'verification_status' => 'verified',
            'is_active' => true,
        ]);
        $doctor = Doctor::create([
            'user_id' => $doctorUser->id,
            'specialization' => 'Dokter Umum Klinik Kampus',
            'is_online' => true,
            'auto_offline' => true,
        ]);

        $log = HabitLog::create([
            'user_id' => $student->id,
            'date' => Carbon::today(),
            'sleep_hours' => 4.5,
            'meal_freq' => 2,
            'food_categories' => ['Pedas'],
            'late_eating_hours' => 1,
            'stress_level' => 4,
            'complaints' => ['perih', 'lelah'],
            'freshness' => 2,
        ]);

        $eval = CdsEvaluation::create([
            'habit_log_id' => $log->id,
            'user_id' => $student->id,
            'date' => Carbon::today(),
            'final_level' => 'PERLU_PERHATIAN',
            'fatigue_score' => 5,
            'fatigue_level' => 'PERLU_PERHATIAN',
            'gastric_score' => 5,
            'gastric_level' => 'PERLU_PERHATIAN',
            'safety' => ['triggered' => false, 'urgency' => null, 'red_flags' => []],
            'rules_version' => '2.2.0',
        ]);

        return [$student, $doctorUser, $doctor, $eval];
    }
}
