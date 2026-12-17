<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DoctorProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_doctor_can_view_profile_while_student_is_forbidden(): void
    {
        $doctor = User::factory()->create([
            'role' => 'doctor',
            'verification_status' => 'verified',
        ]);

        $this->actingAs($doctor)
            ->get(route('doctor.profile'))
            ->assertOk()
            ->assertSee('Profil Dokter')
            ->assertSee('Preferensi Notifikasi');

        $this->assertDatabaseHas('doctors', ['user_id' => $doctor->id]);

        $student = User::factory()->create(['role' => 'student']);

        $this->actingAs($student)
            ->get(route('doctor.profile'))
            ->assertForbidden();
    }

    public function test_doctor_can_update_profile_details(): void
    {
        $doctor = User::factory()->create([
            'role' => 'doctor',
            'verification_status' => 'verified',
        ]);
        Doctor::create([
            'user_id' => $doctor->id,
            'specialization' => 'Dokter Umum Klinik',
        ]);

        $this->actingAs($doctor)
            ->put(route('doctor.profile.update'), [
                'name' => 'dr. Sarah Wijaya',
                'specialization' => 'Dokter Penyakit Dalam',
                'sip_number' => 'SIP-2026-001',
                'phone' => '081234567890',
                'bio' => 'Fokus layanan kesehatan mahasiswa.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id' => $doctor->id,
            'name' => 'dr. Sarah Wijaya',
        ]);
        $this->assertDatabaseHas('doctors', [
            'user_id' => $doctor->id,
            'specialization' => 'Dokter Penyakit Dalam',
            'sip_number' => 'SIP-2026-001',
            'phone' => '081234567890',
            'bio' => 'Fokus layanan kesehatan mahasiswa.',
        ]);
    }

    public function test_doctor_can_change_password_after_entering_current_password(): void
    {
        $doctor = User::factory()->create([
            'role' => 'doctor',
            'verification_status' => 'verified',
            'password' => Hash::make('current-password'),
        ]);

        $this->actingAs($doctor)
            ->put(route('doctor.profile.password'), [
                'current_password' => 'current-password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertTrue(Hash::check('new-password', $doctor->fresh()->password));
    }

    public function test_doctor_can_save_notification_preferences(): void
    {
        $doctor = User::factory()->create([
            'role' => 'doctor',
            'verification_status' => 'verified',
        ]);
        $profile = Doctor::create([
            'user_id' => $doctor->id,
            'specialization' => 'Dokter Umum Klinik',
        ]);

        $this->actingAs($doctor)
            ->put(route('doctor.profile.notifications'), [
                'new_request' => '1',
                'red_flag_alert' => '1',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame([
            'new_request' => true,
            'incoming_chat' => false,
            'red_flag_alert' => true,
            'daily_summary' => false,
            'email_alerts' => false,
        ], $profile->fresh()->notification_preferences);
    }
}
