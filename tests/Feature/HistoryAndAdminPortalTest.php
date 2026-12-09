<?php

namespace Tests\Feature;

use App\Models\CdsConfigVersion;
use App\Models\CdsEvaluation;
use App\Models\HabitLog;
use App\Models\User;
use App\Models\UserProfile;
use App\Services\TicketLifecycleService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class HistoryAndAdminPortalTest extends TestCase
{
    use RefreshDatabase;

    private string $originalCdsConfig = '';

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalCdsConfig = (string) file_get_contents(config_path('cds_config.json'));
    }

    protected function tearDown(): void
    {
        if ($this->originalCdsConfig !== '') {
            file_put_contents(config_path('cds_config.json'), $this->originalCdsConfig);
        }
        parent::tearDown();
    }

    public function test_student_can_view_history_ranges_and_json_detail_and_change_password(): void
    {
        $student = User::factory()->create([
            'role' => 'student',
            'verification_status' => 'verified',
            'password' => 'OldPassword123!',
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
            ->assertJsonPath('evaluation.final_level', 'PERHATIAN_MANDIRI')
            ->assertJsonPath('sleep_hours', 6);

        $this->actingAs($student)
            ->put(route('student.profile.password.update'), [
                'current_password' => 'OldPassword123!',
                'password' => 'NewPassword456!',
                'password_confirmation' => 'NewPassword456!',
            ])
            ->assertRedirect(route('student.profile'));

        $this->assertTrue(Hash::check('NewPassword456!', $student->fresh()->password));
    }

    public function test_admin_can_manage_users_cds_rules_audit_csv_and_system_settings(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'verification_status' => 'verified',
        ]);

        $pendingStudent = User::factory()->create([
            'role' => 'student',
            'nim' => '230999888',
            'verification_status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Metrik Anti-Alert-Fatigue');

        // Verify pending student
        $this->actingAs($admin)
            ->post(route('admin.users.verify', $pendingStudent), [
                'decision' => 'verified',
            ])
            ->assertSessionHas('success');
        $this->assertSame('verified', $pendingStudent->fresh()->verification_status);

        // Create doctor account
        $this->actingAs($admin)
            ->post(route('admin.users.doctors.store'), [
                'name' => 'dr. Baru Klinik',
                'email' => 'baru.dokter@kampus.ac.id',
                'specialization' => 'Dokter Umum',
                'password' => 'DokterPass123!',
                'password_confirmation' => 'DokterPass123!',
            ])
            ->assertRedirect(route('admin.users', ['tab' => 'doctor']));

        $this->assertDatabaseHas('users', [
            'email' => 'baru.dokter@kampus.ac.id',
            'role' => 'doctor',
        ]);

        // Update CDS rules + Rollback
        $this->actingAs($admin)
            ->put(route('admin.cds-rules.update'), [
                'sleep_lt_hours' => 6,
                'sleep_severe_hours' => 4.5,
                'fatigue_stress_min' => 4,
                'fresh_max' => 2,
                'late_eating_lt_hours' => 2,
                'gastric_stress_min' => 3,
                'fatigue_mandiri_min' => 2,
                'fatigue_perlu_min' => 5,
                'gastric_mandiri_min' => 3,
                'gastric_perlu_min' => 6,
                'cbr_enabled' => '1',
                'cbr_min_approved_cases' => 30,
                'cbr_similarity_min' => 0.80,
                'notes' => 'Uji perubahan threshold via panel admin',
            ])
            ->assertRedirect(route('admin.cds-rules'));

        $version = CdsConfigVersion::firstOrFail();
        $this->assertSame('2.2.1', $version->version);

        $this->actingAs($admin)
            ->post(route('admin.cds-rules.rollback', $version))
            ->assertRedirect(route('admin.cds-rules'));
        $this->assertSame(2, CdsConfigVersion::count());

        // Export Audit CSV
        $csvResponse = $this->actingAs($admin)
            ->get(route('admin.audit-log.export'));
        $csvResponse->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csvResponse->headers->get('content-type'));

        // Update System Expiry
        $this->actingAs($admin)
            ->put(route('admin.system.update'), [
                'ticket_online_expiry_minutes' => 45,
                'ticket_offline_expiry_minutes' => 180,
                'maintenance_notice' => 'Pemeliharaan rutin minggu malam.',
            ])
            ->assertSessionHas('success');

        $this->assertSame(45, app(TicketLifecycleService::class)->onlineExpiryMinutes());
    }
}
