<?php

namespace Tests\Feature;

use App\Models\CdsEvaluation;
use App\Models\ConsultTicket;
use App\Models\HabitLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DoctorSafetyContextTest extends TestCase
{
    use RefreshDatabase;

    public function test_assigned_doctor_views_safety_context_when_student_consents(): void
    {
        [$doctor, $ticket] = $this->createSafetyTicket(consent: true);

        $this->actingAs($doctor)
            ->get(route('doctor.consultation'))
            ->assertOk()
            ->assertSee($ticket->ticket_number)
            ->assertSee(route('doctor.consultation.show', $ticket), false);

        $response = $this->actingAs($doctor)
            ->get(route('doctor.consultation.show', $ticket));

        $response->assertOk();
        $response->assertSee('Konteks tanda keselamatan');
        $response->assertSee('URGENT');
        $response->assertSee('BAB hitam seperti aspal atau berdarah');
        $response->assertSee('Lokasi keluhan');
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $doctor->id,
            'action' => 'SAFETY_CONTEXT_VIEWED_BY_DOCTOR',
            'object_type' => 'consult_tickets',
            'object_id' => $ticket->id,
        ]);
    }

    public function test_doctor_does_not_receive_safety_context_without_student_consent(): void
    {
        [$doctor, $ticket] = $this->createSafetyTicket(consent: false);

        $response = $this->actingAs($doctor)
            ->get(route('doctor.consultation.show', $ticket));

        $response->assertOk();
        $response->assertDontSee('BAB hitam seperti aspal atau berdarah');
        $this->assertDatabaseMissing('audit_logs', [
            'actor_id' => $doctor->id,
            'action' => 'SAFETY_CONTEXT_VIEWED_BY_DOCTOR',
            'object_type' => 'consult_tickets',
            'object_id' => $ticket->id,
        ]);
    }

    public function test_unassigned_doctor_receives_404_for_ticket_safety_context(): void
    {
        [$doctor, $ticket] = $this->createSafetyTicket(consent: true);
        $otherDoctor = User::factory()->create([
            'role' => 'doctor',
            'verification_status' => 'verified',
        ]);

        $this->actingAs($otherDoctor)
            ->get(route('doctor.consultation'))
            ->assertOk()
            ->assertDontSee($ticket->ticket_number);

        $response = $this->actingAs($otherDoctor)
            ->get(route('doctor.consultation.show', $ticket));

        $response->assertNotFound();
        $this->assertDatabaseMissing('audit_logs', [
            'actor_id' => $otherDoctor->id,
            'action' => 'SAFETY_CONTEXT_VIEWED_BY_DOCTOR',
            'object_type' => 'consult_tickets',
            'object_id' => $ticket->id,
        ]);
    }

    /**
     * @return array{0: User, 1: ConsultTicket}
     */
    private function createSafetyTicket(bool $consent): array
    {
        $student = User::factory()->create([
            'role' => 'student',
            'verification_status' => 'verified',
        ]);
        $doctor = User::factory()->create([
            'role' => 'doctor',
            'verification_status' => 'verified',
        ]);
        $habitLog = HabitLog::create([
            'user_id' => $student->id,
            'date' => Carbon::today(),
            'sleep_hours' => 7.5,
            'meal_freq' => 3,
            'food_categories' => ['Netral'],
            'late_eating_hours' => 3,
            'stress_level' => 2,
            'complaints' => ['perih'],
            'freshness' => 4,
            'complaint_detail' => ['lokasi' => 'dada'],
            'red_flags' => ['RF-01'],
        ]);
        $evaluation = CdsEvaluation::create([
            'habit_log_id' => $habitLog->id,
            'user_id' => $student->id,
            'date' => Carbon::today(),
            'final_level' => 'PERLU_PERHATIAN',
            'fatigue_score' => 0,
            'fatigue_level' => 'NORMAL',
            'gastric_score' => 1,
            'gastric_level' => 'PERHATIAN_MANDIRI',
            'safety' => [
                'triggered' => true,
                'urgency' => 'URGENT',
                'red_flags' => ['RF-01'],
            ],
            'rules_version' => '2.2.0',
        ]);
        $ticket = ConsultTicket::create([
            'ticket_number' => 'CW-SAFETY-'.($consent ? 'YES' : 'NO'),
            'student_id' => $student->id,
            'doctor_id' => $doctor->id,
            'evaluation_id' => $evaluation->id,
            'source' => 'alert',
            'status' => 'active',
            'consent_share_data' => $consent,
        ]);

        return [$doctor, $ticket];
    }
}
