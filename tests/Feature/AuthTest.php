<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertSee('Masuk ke Akun');
        $response->assertSee('Alamat Email');
    }

    public function test_staff_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login/staff');

        $response->assertStatus(200);
        $response->assertSee('Masuk Staf Klinik');
        $response->assertDontSee('Akun Demo Staf');
    }

    public function test_login_screen_does_not_show_demo_account_fill_buttons(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertDontSee('Akun Uji Coba Cepat');
    }

    public function test_authenticated_student_cannot_create_a_login_page_redirect_loop(): void
    {
        $student = User::factory()->create([
            'role' => 'student',
            'verification_status' => 'verified',
        ]);

        $this->actingAs($student)
            ->followingRedirects()
            ->get('/login/staff')
            ->assertOk()
            ->assertSee('Kesehatanmu hari ini');
    }

    public function test_verified_student_can_login_and_redirects_to_home(): void
    {
        $student = User::factory()->create([
            'email' => 'student@test.com',
            'role' => 'student',
            'verification_status' => 'verified',
            'password' => bcrypt('password123'),
        ]);

        $response = $this->post('/login', [
            'email' => 'student@test.com',
            'password' => 'password123',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('student.home'));
    }

    public function test_pending_student_is_redirected_to_verification_notice(): void
    {
        $student = User::factory()->create([
            'email' => 'pending@test.com',
            'role' => 'student',
            'verification_status' => 'pending',
            'password' => bcrypt('password123'),
        ]);

        $response = $this->post('/login', [
            'email' => 'pending@test.com',
            'password' => 'password123',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('verification.notice'));
    }

    public function test_doctor_is_redirected_to_doctor_dashboard(): void
    {
        $doctor = User::factory()->create([
            'email' => 'doctor@test.com',
            'role' => 'doctor',
            'verification_status' => 'verified',
            'password' => bcrypt('password123'),
        ]);

        $response = $this->post('/login', [
            'email' => 'doctor@test.com',
            'password' => 'password123',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('doctor.dashboard'));
    }

    public function test_admin_is_redirected_to_admin_dashboard(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@test.com',
            'role' => 'admin',
            'verification_status' => 'verified',
            'password' => bcrypt('password123'),
        ]);

        $response = $this->post('/login', [
            'email' => 'admin@test.com',
            'password' => 'password123',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('admin.dashboard'));
    }

    public function test_users_cannot_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create([
            'email' => 'user@test.com',
            'password' => bcrypt('password123'),
        ]);

        $this->post('/login', [
            'email' => 'user@test.com',
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_login_attempts_are_rate_limited_by_email_and_ip(): void
    {
        $user = User::factory()->create([
            'email' => 'limited@test.com',
            'password' => bcrypt('password123'),
        ]);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/login', [
                'email' => $user->email,
                'password' => 'wrong-password',
            ]);
        }

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertStatus(429);

        $this->assertGuest();
    }

    public function test_rejected_student_and_pending_doctor_cannot_login(): void
    {
        $student = User::factory()->create([
            'email' => 'rejected@test.com',
            'role' => 'student',
            'verification_status' => 'rejected',
            'password' => bcrypt('password123'),
        ]);

        $this->post('/login', [
            'email' => $student->email,
            'password' => 'password123',
        ])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $doctor = User::factory()->create([
            'email' => 'pending-doctor@test.com',
            'role' => 'doctor',
            'verification_status' => 'pending',
            'password' => bcrypt('password123'),
        ]);

        $this->post('/login', [
            'email' => $doctor->email,
            'password' => 'password123',
        ])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/login');
    }

    public function test_deactivated_staff_is_logged_out_when_using_an_existing_session(): void
    {
        $doctor = User::factory()->create([
            'role' => 'doctor',
            'verification_status' => 'verified',
        ]);

        $this->actingAs($doctor)
            ->get(route('doctor.dashboard'))
            ->assertOk();

        $doctor->update(['verification_status' => 'rejected']);

        $this->get(route('doctor.dashboard'))
            ->assertRedirect(route('login.staff'));

        $this->assertGuest();

        $admin = User::factory()->create([
            'role' => 'admin',
            'verification_status' => 'verified',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk();

        $admin->update(['verification_status' => 'rejected']);

        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('login.staff'));

        $this->assertGuest();
    }

    public function test_rejected_student_is_logged_out_when_using_an_existing_session(): void
    {
        $student = User::factory()->create([
            'role' => 'student',
            'verification_status' => 'rejected',
        ]);

        $this->actingAs($student)
            ->get(route('student.home'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_student_can_register_with_two_step_profile_and_consent(): void
    {
        $response = $this->get('/register');
        $response->assertStatus(200);

        $postData = [
            'name' => 'Budi Pratama',
            'nim' => '2201011099',
            'email' => 'budi.pratama@student.ac.id',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'p1_gastric_history' => 'Ya',
            'p2_smoking' => 'Tidak',
            'p3_nsaid_usage' => 'Kadang',
            'p5_ulcer_history' => 'Ya',
            'p6_corticosteroid_usage' => 'Tidak',
            'p7_alcohol_usage' => 'Kadang',
            'consent' => '1',
        ];

        $postResponse = $this->post('/register', $postData);

        $this->assertAuthenticated();
        $postResponse->assertRedirect(route('verification.notice'));

        // Check user created with pending status
        $this->assertDatabaseHas('users', [
            'email' => 'budi.pratama@student.ac.id',
            'nim' => '2201011099',
            'role' => 'student',
            'verification_status' => 'pending',
        ]);

        // Check profile created
        $user = User::where('email', 'budi.pratama@student.ac.id')->first();
        $this->assertNotNull($user->profile);
        $this->assertEquals('Ya', $user->profile->p1_gastric_history);
        $this->assertEquals('Tidak', $user->profile->p2_smoking);
        $this->assertEquals('Kadang', $user->profile->p3_nsaid_usage);
        $this->assertSame('Ya', $user->profile->p5_ulcer_history);
        $this->assertSame('Tidak', $user->profile->p6_corticosteroid_usage);
        $this->assertSame('Kadang', $user->profile->p7_alcohol_usage);
        $this->assertNull($user->profile->c4_comorbidities);
        $this->assertNotNull($user->profile->consent_at);
    }

    public function test_registration_requires_all_additional_risk_factors(): void
    {
        $response = $this->post('/register', [
            'name' => 'Budi Pratama',
            'nim' => '2201011088',
            'email' => 'budi.missing-profile@student.ac.id',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'p1_gastric_history' => 'Tidak',
            'p2_smoking' => 'Tidak',
            'p3_nsaid_usage' => 'Tidak',
            'consent' => '1',
        ]);

        $response->assertSessionHasErrors([
            'p5_ulcer_history' => 'Pilih riwayat tukak/perdarahan lambung atau endoskopi.',
            'p6_corticosteroid_usage' => 'Pilih pemakaian kortikosteroid.',
            'p7_alcohol_usage' => 'Pilih kebiasaan konsumsi alkohol.',
        ]);
        $this->assertDatabaseMissing('users', ['email' => 'budi.missing-profile@student.ac.id']);
    }

    public function test_registration_rejects_an_invalid_risk_factor_option(): void
    {
        $response = $this->post('/register', [
            'name' => 'Budi Pratama',
            'nim' => '2201011077',
            'email' => 'budi.invalid-profile@student.ac.id',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'p1_gastric_history' => 'Tidak',
            'p2_smoking' => 'Tidak',
            'p3_nsaid_usage' => 'Tidak',
            'p5_ulcer_history' => 'Tidak',
            'p6_corticosteroid_usage' => 'Sering',
            'p7_alcohol_usage' => 'Tidak',
            'consent' => '1',
        ]);

        $response->assertSessionHasErrors([
            'p6_corticosteroid_usage' => 'Pilihan pemakaian kortikosteroid tidak valid.',
        ]);
        $this->assertDatabaseMissing('users', ['email' => 'budi.invalid-profile@student.ac.id']);
    }

    public function test_registration_requires_consent_before_saving_health_profile(): void
    {
        $response = $this->post('/register', [
            'name' => 'Budi Pratama',
            'nim' => '2201011066',
            'email' => 'budi.no-consent@student.ac.id',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'p1_gastric_history' => 'Tidak',
            'p2_smoking' => 'Tidak',
            'p3_nsaid_usage' => 'Tidak',
            'p5_ulcer_history' => 'Tidak',
            'p6_corticosteroid_usage' => 'Tidak',
            'p7_alcohol_usage' => 'Tidak',
        ]);

        $response->assertSessionHasErrors([
            'consent' => 'Persetujuan pemrosesan data kesehatan wajib dicentang.',
        ]);
        $this->assertDatabaseMissing('users', ['email' => 'budi.no-consent@student.ac.id']);
    }

    public function test_student_can_view_and_update_all_required_profile_factors(): void
    {
        $student = User::factory()->create([
            'role' => 'student',
            'verification_status' => 'verified',
        ]);
        $consentAt = now()->subDays(2);
        $clinicalConsentAt = now()->subDays(10);

        $profile = UserProfile::create([
            'user_id' => $student->id,
            'p1_gastric_history' => 'Tidak',
            'p2_smoking' => 'Tidak',
            'p3_nsaid_usage' => 'Tidak',
            'consent_at' => $consentAt,
            'consent_clinical_at' => $clinicalConsentAt,
            'c2_h_pylori_history' => ['history' => 'positif'],
            'c4_comorbidities' => ['asma'],
        ]);

        $this->actingAs($student)
            ->get(route('student.profile'))
            ->assertOk()
            ->assertSee("activeSection: 'bagian-akun'", false)
            ->assertSee("x-show=\"activeSection === 'bagian-akun'\"", false)
            ->assertSee("x-show=\"activeSection === 'bagian-risiko'\"", false)
            ->assertSee("x-show=\"activeSection === 'bagian-klinis'\"", false)
            ->assertSee("x-show=\"activeSection === 'bagian-keamanan'\"", false)
            ->assertSee("x-show=\"activeSection === 'bagian-privasi'\"", false)
            ->assertSee('P7. Konsumsi alkohol')
            ->assertSee('Pilih jawaban')
            ->assertSee('Edit Profil Faktor Risiko')
            ->assertSee('Edit Profil Klinis')
            ->assertSee('Pernah dites positif')
            ->assertSee('Asma')
            ->assertDontSee('<details open', false);

        $response = $this->put(route('student.profile.update'), [
            'p1_gastric_history' => 'Ya',
            'p2_smoking' => 'Kadang',
            'p3_nsaid_usage' => 'Rutin',
            'p5_ulcer_history' => 'Tidak tahu',
            'p6_corticosteroid_usage' => 'Kadang',
            'p7_alcohol_usage' => 'Rutin',
            'consent' => '1',
        ]);

        $response->assertRedirect(route('student.profile'));
        $this->assertDatabaseHas('user_profiles', [
            'id' => $profile->id,
            'p1_gastric_history' => 'Ya',
            'p2_smoking' => 'Kadang',
            'p3_nsaid_usage' => 'Rutin',
            'p5_ulcer_history' => 'Tidak tahu',
            'p6_corticosteroid_usage' => 'Kadang',
            'p7_alcohol_usage' => 'Rutin',
        ]);

        $updatedProfile = $profile->fresh();
        $this->assertTrue($updatedProfile->consent_at->greaterThan($consentAt));
        $this->assertSame(
            $clinicalConsentAt->format('Y-m-d H:i:s'),
            $updatedProfile->consent_clinical_at->format('Y-m-d H:i:s')
        );
    }

    public function test_invalid_profile_update_does_not_change_saved_risk_factors(): void
    {
        $student = User::factory()->create([
            'role' => 'student',
            'verification_status' => 'verified',
        ]);
        $profile = UserProfile::create([
            'user_id' => $student->id,
            'p1_gastric_history' => 'Tidak',
            'p2_smoking' => 'Tidak',
            'p3_nsaid_usage' => 'Tidak',
            'p5_ulcer_history' => 'Tidak',
            'p6_corticosteroid_usage' => 'Tidak',
            'p7_alcohol_usage' => 'Tidak',
            'consent_at' => now(),
        ]);

        $response = $this->actingAs($student)
            ->from(route('student.profile'))
            ->followingRedirects()
            ->put(route('student.profile.update'), [
                'p1_gastric_history' => 'Ya',
                'p2_smoking' => 'Kadang',
                'p3_nsaid_usage' => 'Rutin',
                'p5_ulcer_history' => 'Tidak tahu',
                'p7_alcohol_usage' => 'Rutin',
            ]);

        $response->assertSee('Pilih pemakaian kortikosteroid.')
            ->assertSee('Persetujuan pemrosesan data kesehatan wajib dicentang.')
            ->assertSee("activeSection: 'bagian-risiko'", false);

        $this->assertDatabaseHas('user_profiles', [
            'id' => $profile->id,
            'p1_gastric_history' => 'Tidak',
            'p6_corticosteroid_usage' => 'Tidak',
        ]);

    }

    public function test_clinical_profile_fields_are_encrypted_and_decrypted(): void
    {
        $user = User::factory()->create();
        $clinicalProfile = ['asma', 'diabetes'];

        $profile = UserProfile::create([
            'user_id' => $user->id,
            'c4_comorbidities' => $clinicalProfile,
        ]);

        $storedValue = DB::table('user_profiles')
            ->where('id', $profile->id)
            ->value('c4_comorbidities');

        $this->assertNotSame(json_encode($clinicalProfile), $storedValue);
        $this->assertSame($clinicalProfile, $profile->fresh()->c4_comorbidities);
    }

    public function test_student_can_save_encrypted_clinical_profile_with_separate_consent(): void
    {
        $student = User::factory()->create([
            'role' => 'student',
            'verification_status' => 'verified',
        ]);
        $consentAt = now()->subDays(3);
        $profile = UserProfile::create([
            'user_id' => $student->id,
            'p1_gastric_history' => 'Tidak',
            'p2_smoking' => 'Tidak',
            'p3_nsaid_usage' => 'Tidak',
            'p5_ulcer_history' => 'Tidak',
            'p6_corticosteroid_usage' => 'Tidak',
            'p7_alcohol_usage' => 'Tidak',
            'consent_at' => $consentAt,
        ]);

        $response = $this->actingAs($student)->put(route('student.profile.clinical.update'), [
            'height_cm' => '168',
            'weight_kg' => '63',
            'c2_h_pylori_history' => 'positif',
            'c3_family_cancer_history' => 'Tidak tahu',
            'c4_comorbidities' => ['asma', 'diabetes'],
            'c5_pregnancy_possibility' => 'Tidak tahu',
            'c6_allergy_status' => 'Ya',
            'c6_allergy_details' => 'Penisilin: ruam',
            'c7_other_medications' => ['ssri', 'lainnya'],
            'c7_medication_details' => 'Suplemen vitamin',
            'c8_pain_medications' => ['ibuprofen'],
            'c9_otc_acid_suppressants' => ['ppi'],
            'clinical_consent' => '1',
        ]);

        $response->assertRedirect(route('student.profile'));

        $updatedProfile = $profile->fresh();
        $this->assertSame(['height_cm' => '168', 'weight_kg' => '63'], $updatedProfile->c1_height_weight);
        $this->assertSame(['history' => 'positif'], $updatedProfile->c2_h_pylori_history);
        $this->assertSame(['asma', 'diabetes'], $updatedProfile->c4_comorbidities);
        $this->assertSame(['possibility' => 'Tidak tahu'], $updatedProfile->c5_pregnancy_possibility);
        $this->assertSame(
            ['status' => 'Ya', 'details' => 'Penisilin: ruam'],
            $updatedProfile->c6_medication_allergies
        );
        $this->assertSame(['medications' => ['ssri', 'lainnya'], 'details' => 'Suplemen vitamin'], $updatedProfile->c7_other_medications);
        $this->assertSame(['ibuprofen'], $updatedProfile->c8_pain_medications);
        $this->assertSame(['ppi'], $updatedProfile->c9_otc_acid_suppressants);
        $this->assertTrue($updatedProfile->consent_clinical_at->isToday());
        $this->assertSame($consentAt->format('Y-m-d H:i:s'), $updatedProfile->consent_at->format('Y-m-d H:i:s'));
        $this->assertSame('Tidak', $updatedProfile->p1_gastric_history);

        $storedProfile = DB::table('user_profiles')->where('id', $profile->id)->first();
        $this->assertNotSame(json_encode(['possibility' => 'Tidak tahu']), $storedProfile->c5_pregnancy_possibility);
        $this->assertNotSame(json_encode(['status' => 'Ya', 'details' => 'Penisilin: ruam']), $storedProfile->c6_medication_allergies);
    }

    public function test_clinical_profile_requires_consent_and_complete_related_values(): void
    {
        $student = User::factory()->create([
            'role' => 'student',
            'verification_status' => 'verified',
        ]);
        $profile = UserProfile::create(['user_id' => $student->id]);

        $response = $this->actingAs($student)->put(route('student.profile.clinical.update'), [
            'height_cm' => '168',
            'c6_allergy_status' => 'Ya',
            'clinical_consent' => '1',
        ]);

        $response->assertSessionHasErrors(['height_cm', 'c6_allergy_details']);
        $this->assertNull($profile->fresh()->consent_clinical_at);
        $this->assertNull($profile->fresh()->c1_height_weight);
        $this->assertNull($profile->fresh()->c6_medication_allergies);

        $response = $this->actingAs($student)->put(route('student.profile.clinical.update'), [
            'c5_pregnancy_possibility' => 'Ya',
        ]);

        $response->assertSessionHasErrors(['clinical_consent']);
        $this->assertNull($profile->fresh()->c5_pregnancy_possibility);
        $this->assertNull($profile->fresh()->consent_clinical_at);
    }

    public function test_rbac_middleware_restricts_unauthorized_roles(): void
    {
        $student = User::factory()->create([
            'role' => 'student',
            'verification_status' => 'verified',
        ]);

        // Student accessing doctor dashboard should be forbidden
        $response = $this->actingAs($student)->get('/doctor/dashboard');
        $response->assertStatus(403);

        // Student accessing admin dashboard should be forbidden
        $response = $this->actingAs($student)->get('/admin/dashboard');
        $response->assertStatus(403);

        $doctor = User::factory()->create([
            'role' => 'doctor',
            'verification_status' => 'verified',
        ]);

        // Doctor accessing student home should be forbidden
        $response = $this->actingAs($doctor)->get('/student/home');
        $response->assertStatus(403);
    }

    public function test_pending_student_cannot_access_student_home(): void
    {
        $pendingStudent = User::factory()->create([
            'role' => 'student',
            'verification_status' => 'pending',
        ]);

        $response = $this->actingAs($pendingStudent)->get('/student/home');
        $response->assertRedirect(route('verification.notice'));
    }
}
