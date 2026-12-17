<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\CdsEvaluation;
use App\Models\ChatMessage;
use App\Models\ConsultTicket;
use App\Models\Doctor;
use App\Models\HabitLog;
use App\Models\User;
use App\Models\UserProfile;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class HistoryAndTelemedicineTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_view_history_ranges_detail_and_change_password(): void
    {
        $student = User::factory()->create([
            'role' => 'student',
            'verification_status' => 'verified',
            'password' => 'OldPassword123!',
        ]);
        $otherStudent = User::factory()->create([
            'role' => 'student',
            'verification_status' => 'verified',
        ]);
        UserProfile::create(['user_id' => $student->id]);

        $log = HabitLog::create([
            'user_id' => $student->id,
            'date' => Carbon::today(),
            'sleep_hours' => 6.0,
            'meal_freq' => 3,
            'food_categories' => ['Netral'],
            'late_eating_hours' => 3,
            'stress_level' => 3,
            'complaints' => [],
            'freshness' => 4,
        ]);
        CdsEvaluation::create([
            'habit_log_id' => $log->id,
            'user_id' => $student->id,
            'date' => Carbon::today(),
            'final_level' => 'PERHATIAN_MANDIRI',
            'fatigue_score' => 2,
            'fatigue_level' => 'PERHATIAN_MANDIRI',
            'gastric_score' => 1,
            'gastric_level' => 'NORMAL',
            'safety' => ['triggered' => false, 'urgency' => null, 'red_flags' => []],
            'rules_version' => '2.2.0',
        ]);

        foreach (['day', 'week', 'month'] as $range) {
            $this->actingAs($student)
                ->get(route('student.history', ['range' => $range]))
                ->assertOk()
                ->assertSee('Riwayat Kebiasaan');
        }

        $this->actingAs($student)
            ->getJson(route('student.history.show', $log))
            ->assertOk()
            ->assertJsonPath('evaluation.final_level', 'PERHATIAN_MANDIRI');

        $this->actingAs($otherStudent)
            ->getJson(route('student.history.show', $log))
            ->assertNotFound();

        $this->actingAs($student)
            ->put(route('student.profile.password.update'), [
                'current_password' => 'OldPassword123!',
                'password' => 'NewPassword456!',
                'password_confirmation' => 'NewPassword456!',
            ])
            ->assertRedirect(route('student.profile'));

        $this->assertTrue(Hash::check('NewPassword456!', $student->fresh()->password));
    }

    public function test_student_telemedicine_ticket_consent_waiting_expiry_chat_and_notifications(): void
    {
        $student = User::factory()->create([
            'role' => 'student',
            'verification_status' => 'verified',
        ]);
        $otherStudent = User::factory()->create([
            'role' => 'student',
            'verification_status' => 'verified',
        ]);
        $doctorUser = User::factory()->create([
            'role' => 'doctor',
            'verification_status' => 'verified',
        ]);
        Doctor::create([
            'user_id' => $doctorUser->id,
            'specialization' => 'Dokter Umum Klinik Kampus',
            'is_online' => true,
            'practice_schedule' => json_encode([
                'Senin' => '08:00 - 15:00',
            ], JSON_THROW_ON_ERROR),
        ]);

        $this->actingAs($student)
            ->get(route('student.consultation'))
            ->assertOk()
            ->assertSee($doctorUser->name)
            ->assertSeeText('Senin: 08:00 - 15:00')
            ->assertDontSee('{&quot;Senin&quot;');

        // Wajib consent_share_data
        $this->actingAs($student)
            ->post(route('student.consultations.store'), [
                'doctor_id' => $doctorUser->id,
                'complaint_note' => 'Sulit tidur',
            ])
            ->assertSessionHasErrors('consent_share_data');

        // Buat tiket valid (consent_share_data = true, consent_share_profile = false)
        $response = $this->actingAs($student)
            ->post(route('student.consultations.store'), [
                'doctor_id' => $doctorUser->id,
                'consent_share_data' => '1',
                'consent_share_profile' => '0',
                'complaint_note' => 'Sulit tidur dan perut perih.',
            ]);

        $ticket = ConsultTicket::firstOrFail();
        $response->assertRedirect(route('student.consultations.waiting', $ticket));
        $this->assertSame('requested', $ticket->status);

        Doctor::where('user_id', $doctorUser->id)->update(['is_online' => false]);
        $this->actingAs($student)
            ->get(route('student.consultations.waiting', $ticket))
            ->assertOk()
            ->assertSeeText('Senin: 08:00 - 15:00')
            ->assertDontSee('{&quot;Senin&quot;');
        Doctor::where('user_id', $doctorUser->id)->update(['is_online' => true]);

        // Hanya boleh 1 tiket aktif
        $this->actingAs($student)
            ->post(route('student.consultations.store'), [
                'doctor_id' => $doctorUser->id,
                'consent_share_data' => '1',
            ])
            ->assertRedirect(route('student.consultations.waiting', $ticket));
        $this->assertSame(1, ConsultTicket::count());

        // Simulasikan tiket diterima lalu kirim & polling pesan
        $ticket->update(['status' => 'active', 'accepted_at' => now()]);

        $this->actingAs($student)
            ->postJson(route('student.consultations.messages.store', $ticket), [
                'message' => 'Selamat sore dok, saya sering begadang.',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $chatMessage = ChatMessage::firstOrFail();
        $this->assertSame('Selamat sore dok, saya sering begadang.', $chatMessage->message);
        $storedMessage = (string) DB::table('chat_messages')->where('id', $chatMessage->id)->value('message');
        $this->assertFalse(str_contains($storedMessage, 'Selamat sore dok'));

        $this->actingAs($student)
            ->postJson(route('student.consultations.messages.store', $ticket), [
                'message' => '   ',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('message');

        $this->actingAs($student)
            ->getJson(route('student.consultations.messages', $ticket))
            ->assertOk()
            ->assertJsonCount(1, 'messages');

        // Isolasi mahasiswa lain
        $this->actingAs($otherStudent)
            ->get(route('student.consultations.show', $ticket))
            ->assertNotFound();

        // Notifikasi & riwayat konsultasi
        AppNotification::create([
            'user_id' => $student->id,
            'type' => 'ticket_accepted',
            'title' => 'Konsultasi Diterima',
            'body' => 'Dokter siap melayani.',
            'action_url' => route('student.consultations.show', $ticket, false),
        ]);

        $this->actingAs($student)
            ->get(route('student.notifications'))
            ->assertOk()
            ->assertSee('Konsultasi Diterima');

        $this->actingAs($student)
            ->post(route('student.notifications.read'))
            ->assertSessionHas('success');

        $this->actingAs($student)
            ->get(route('student.consultations.history'))
            ->assertOk()
            ->assertSee($ticket->ticket_number);

        // Tiket requested yang melewati batas waktu otomatis expired
        $stale = ConsultTicket::create([
            'ticket_number' => 'TKT-EXP-002',
            'student_id' => $otherStudent->id,
            'doctor_id' => $doctorUser->id,
            'source' => 'menu',
            'status' => 'requested',
            'consent_share_data' => true,
            'requested_at' => now()->subMinutes(40),
            'expired_at' => now()->subMinutes(5),
        ]);

        $this->actingAs($otherStudent)
            ->getJson(route('student.consultations.status', $stale))
            ->assertOk()
            ->assertJson(['status' => 'expired']);
        $this->assertSame('expired', $stale->fresh()->status);

        $this->actingAs($otherStudent)
            ->get(route('student.consultations.waiting', $stale))
            ->assertRedirect(route('student.consultation'));
    }
}
