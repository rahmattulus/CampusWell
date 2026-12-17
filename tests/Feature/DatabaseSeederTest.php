<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_database_seeder_can_run_twice_without_duplicate_records(): void
    {
        $this->seed();
        $this->seed();

        $this->assertDatabaseCount('users', 5);
        $this->assertDatabaseCount('doctors', 2);
        $this->assertDatabaseCount('user_profiles', 1);
        $this->assertDatabaseCount('habit_logs', 7);
        $this->assertDatabaseCount('cds_cases', 30);
        $this->assertSame(
            'dr. Sarah Wijaya',
            User::where('role', 'doctor')->orderBy('id')->value('name')
        );
    }
}
