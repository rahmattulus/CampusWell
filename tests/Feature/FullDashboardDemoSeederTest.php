<?php

namespace Tests\Feature;

use App\Models\ChatMessage;
use App\Models\HabitLog;
use App\Models\MedicalRecord;
use Database\Seeders\FullDashboardDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FullDashboardDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_dashboard_demo_seeder_populates_the_current_schema_and_is_repeatable(): void
    {
        $this->seed(FullDashboardDemoSeeder::class);
        $this->seed(FullDashboardDemoSeeder::class);

        $this->assertDatabaseCount('users', 12);
        $this->assertDatabaseCount('doctors', 2);
        $this->assertDatabaseCount('habit_logs', 60);
        $this->assertDatabaseCount('cds_evaluations', 9);
        $this->assertDatabaseCount('consult_tickets', 7);
        $this->assertDatabaseCount('medical_records', 2);
        $this->assertDatabaseCount('cds_cases', 2);
        $this->assertDatabaseCount('app_notifications', 1);

        $chatMessage = ChatMessage::firstOrFail();
        $this->assertNotSame(
            $chatMessage->message,
            DB::table('chat_messages')->where('id', $chatMessage->id)->value('message')
        );

        $habitLog = HabitLog::firstOrFail();
        $this->assertSame(['Netral'], $habitLog->food_categories);
        $this->assertNotSame(
            json_encode($habitLog->food_categories, JSON_THROW_ON_ERROR),
            DB::table('habit_logs')->where('id', $habitLog->id)->value('food_categories')
        );

        $medicalRecord = MedicalRecord::firstOrFail();
        $this->assertNotSame(
            $medicalRecord->clinical_notes,
            DB::table('medical_records')->where('id', $medicalRecord->id)->value('clinical_notes')
        );
    }
}
