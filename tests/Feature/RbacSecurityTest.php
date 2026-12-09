<?php

namespace Tests\Feature;

use App\Models\ConsultTicket;
use App\Models\Doctor;
use App\Models\HabitLog;
use App\Models\User;
use App\Models\UserProfile;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RbacSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_deactivated_user_cannot_login(): void
    {
        $user = User::factory()->create([
            'email' => 'nonaktif@kampus.ac.id',
            'password' => 'Secret123!',
            'role' => 'student',
            'verification_status' => 'verified',
            'is_active' => false,
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'Secret123!',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_cross_student_and_cross_role_access_is_blocked(): void
    {
        $studentA = User::factory()->create([
            'role' => 'student',
            'verification_status' => 'verified',
        ]);
        $studentB = User::factory()->create([
            'role' => 'student',
            'verification_status' => 'verified',
        ]);
        $doctorA = User::factory()->create(['role' => 'doctor', 'verification_status' => 'verified']);
        $doctorB = User::factory()->create(['role' => 'doctor', 'verification_status' => 'verified']);
        Doctor::create(['user_id' => $doctorA->id, 'is_online' => true]);
        Doctor::create(['user_id' => $doctorB->id, 'is_online' => true]);

        $logA = HabitLog::create([
            'user_id' => $studentA->id,
            'date' => Carbon::today(),
            'sleep_hours' => 7.0,
            'meal_freq' => 3,
            'food_categories' => ['Netral'],
            'stress_level' => 2,
            'complaints' => [],
            'freshness' => 4,
        ]);

        $ticketA = ConsultTicket::create([
            'ticket_number' => 'TKT-SEC-01',
            'student_id' => $studentA->id,
            'doctor_id' => $doctorA->id,
            'source' => 'menu',
            'status' => 'active',
            'consent_share_data' => true,
            'consent_share_profile' => false,
            'requested_at' => now(),
        ]);

        // Student B cannot view Student A's habit log or consultation
        $this->actingAs($studentB)->getJson(route('student.history.show', $logA))->assertNotFound();
        $this->actingAs($studentB)->get(route('student.consultations.show', $ticketA))->assertNotFound();
        $this->actingAs($studentB)->postJson(route('student.consultations.messages.store', $ticketA), ['message' => 'hack'])->assertNotFound();

        // Student cannot access Doctor or Admin routes
        $this->actingAs($studentA)->get(route('doctor.dashboard'))->assertForbidden();
        $this->actingAs($studentA)->get(route('admin.dashboard'))->assertForbidden();

        // Doctor B (unassigned) cannot view Student A in patients or ticket chat
        $this->actingAs($doctorB)->get(route('doctor.patients', ['student_id' => $studentA->id]))->assertForbidden();
        $this->actingAs($doctorB)->getJson(route('doctor.consultation.messages', $ticketA))->assertNotFound();
        $this->actingAs($doctorB)->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_doctor_cannot_see_unconsented_profile_data(): void
    {
        $student = User::factory()->create(['role' => 'student', 'verification_status' => 'verified']);
        UserProfile::create([
            'user_id' => $student->id,
            'p1_gastric_history' => 'Ya',
            'c5_pregnancy_possibility' => ['possibility' => 'Ya'],
            'consent_at' => now(),
        ]);

        $doctor = User::factory()->create(['role' => 'doctor', 'verification_status' => 'verified']);
        Doctor::create(['user_id' => $doctor->id, 'is_online' => true]);

        $ticket = ConsultTicket::create([
            'ticket_number' => 'TKT-PRIV-01',
            'student_id' => $student->id,
            'doctor_id' => $doctor->id,
            'source' => 'menu',
            'status' => 'active',
            'consent_share_data' => true,
            'consent_share_profile' => false,
            'requested_at' => now(),
        ]);

        $this->actingAs($doctor)
            ->get(route('doctor.consultation.show', $ticket))
            ->assertOk()
            ->assertDontSee('Profil Faktor Risiko (P1');
    }
}
