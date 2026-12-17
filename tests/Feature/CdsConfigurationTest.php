<?php

namespace Tests\Feature;

use App\Models\CdsConfigVersion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CdsConfigurationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_and_activate_a_valid_versioned_cds_configuration(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'verification_status' => 'verified',
        ]);
        $config = json_decode(file_get_contents(config_path('cds_config.json')), true, 512, JSON_THROW_ON_ERROR);
        $config['rules_version'] = '2.2.1';
        $config['cbr']['enabled'] = false;

        $this->actingAs($admin)
            ->post(route('admin.cds-rules.update'), [
                'version' => '2.2.1',
                'notes' => 'Kalibrasi pengujian',
                'config_json' => json_encode($config, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR),
            ])
            ->assertRedirect(route('admin.cds-rules', ['tab' => 'config']))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('cds_config_versions', [
            'version' => '2.2.1',
            'changed_by' => $admin->id,
            'approved_by_expert' => false,
        ]);
        $this->assertSame('2.2.1', CdsConfigVersion::latest('id')->firstOrFail()->version);
    }

    public function test_admin_cannot_activate_invalid_cds_configuration(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'verification_status' => 'verified',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.cds-rules.update'), [
                'version' => '2.2.1',
                'notes' => 'Konfigurasi rusak',
                'config_json' => '{"levels":',
            ])
            ->assertSessionHasErrors('config_json');

        $this->assertDatabaseMissing('cds_config_versions', ['version' => '2.2.1']);
    }

    public function test_admin_rule_matrix_uses_descriptions_from_the_active_configuration(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'verification_status' => 'verified',
        ]);
        $config = json_decode(file_get_contents(config_path('cds_config.json')), true, 512, JSON_THROW_ON_ERROR);
        $config['rules_version'] = '2.2.1';
        $config['rule_catalog'][0]['rules'][0]['name'] = 'Label aturan dari konfigurasi aktif';

        $this->actingAs($admin)
            ->post(route('admin.cds-rules.update'), [
                'version' => '2.2.1',
                'notes' => 'Uji matriks dinamis',
                'config_json' => json_encode($config, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR),
            ])
            ->assertRedirect(route('admin.cds-rules', ['tab' => 'config']));

        $this->actingAs($admin)
            ->get(route('admin.cds-rules', ['tab' => 'rules']))
            ->assertOk()
            ->assertSee('Label aturan dari konfigurasi aktif');
    }
}
