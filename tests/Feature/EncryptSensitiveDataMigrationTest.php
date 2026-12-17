<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\BodyWeight;
use App\Models\CdsCase;
use App\Models\CdsEvaluation;
use App\Models\ChatMessage;
use App\Models\ConsultTicket;
use App\Models\HabitLog;
use App\Models\MedicalRecord;
use App\Models\User;
use App\Models\WeeklyCheckin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class EncryptSensitiveDataMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_migration_encrypts_existing_health_data_without_losing_values(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $doctor = User::factory()->create(['role' => 'doctor']);
        $timestamp = '2026-12-17 10:00:00';

        $habitLogId = DB::table('habit_logs')->insertGetId([
            'user_id' => $student->id,
            'date' => '2026-12-17',
            'sleep_hours' => 7.5,
            'meal_freq' => 3,
            'food_categories' => '["Pedas"]',
            'late_eating_hours' => 3,
            'stress_level' => 2,
            'complaints' => '["perih"]',
            'freshness' => 4,
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ]);
        $weeklyCheckinId = DB::table('weekly_checkins')->insertGetId([
            'user_id' => $student->id,
            'week_start' => '2026-12-14',
            'interference' => '1-2',
            'otc_use' => 'Rutin',
            'otc_improved' => 'Belum',
            'phq2' => 4,
            'gad2' => 2,
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ]);
        $bodyWeightId = DB::table('body_weights')->insertGetId([
            'user_id' => $student->id,
            'recorded_on' => '2026-12-17',
            'weight_kg' => '70.00',
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ]);
        $ticket = ConsultTicket::create([
            'ticket_number' => 'TKT-ENCRYPTION-MIGRATION',
            'student_id' => $student->id,
            'doctor_id' => $doctor->id,
            'source' => 'menu',
            'status' => 'closed',
            'consent_share_data' => true,
            'requested_at' => $timestamp,
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ]);
        $chatMessageId = DB::table('chat_messages')->insertGetId([
            'ticket_id' => $ticket->id,
            'sender_id' => $student->id,
            'message' => 'Perut terasa perih setelah makan.',
            'is_read' => false,
            'created_at' => $timestamp,
        ]);
        $medicalRecordId = DB::table('medical_records')->insertGetId([
            'ticket_id' => $ticket->id,
            'doctor_id' => $doctor->id,
            'student_id' => $student->id,
            'clinical_notes' => 'Catatan medis lama yang harus tetap dapat dibaca.',
            'recommendations' => 'Makan teratur dan kontrol ulang.',
            'learning_flag' => false,
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ]);
        $evaluationId = DB::table('cds_evaluations')->insertGetId([
            'habit_log_id' => $habitLogId,
            'user_id' => $student->id,
            'date' => '2026-12-17',
            'final_level' => 'PERLU_PERHATIAN',
            'alerts' => json_encode([['title' => 'Tanda evaluasi privat']], JSON_THROW_ON_ERROR),
            'reasons' => json_encode(['Alasan evaluasi privat'], JSON_THROW_ON_ERROR),
            'cbr_result' => json_encode(['similarity' => 0.91], JSON_THROW_ON_ERROR),
            'safety' => json_encode(['triggered' => true, 'red_flags' => ['RF-01']], JSON_THROW_ON_ERROR),
            'ui' => json_encode(['safety_screen' => true], JSON_THROW_ON_ERROR),
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ]);
        DB::table('consult_tickets')
            ->where('id', $ticket->id)
            ->update(['evaluation_id' => $evaluationId]);
        $cdsCaseId = DB::table('cds_cases')->insertGetId([
            'case_id' => 'CASE-ENCRYPTION-MIGRATION',
            'source' => 'consultation',
            'status' => 'pending_review',
            'features' => json_encode(['avg_sleep' => 0.42], JSON_THROW_ON_ERROR),
            'outcome' => 'PERLU_PERHATIAN',
            'doctor_diagnosis' => 'Diagnosis privat untuk uji migrasi',
            'expert_label' => 'Label privat',
            'validated_by' => null,
            'rules_version' => '2.2.0',
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ]);
        $auditLogId = DB::table('audit_logs')->insertGetId([
            'actor_id' => $doctor->id,
            'action' => 'SAFETY_RED_FLAG_TRIGGERED',
            'object_type' => 'cds_evaluations',
            'object_id' => $evaluationId,
            'details' => json_encode(['red_flags' => ['RF-01'], 'private_note' => 'Audit privat'], JSON_THROW_ON_ERROR),
            'ip_address' => '127.0.0.1',
            'created_at' => $timestamp,
        ]);

        Schema::table('body_weights', function ($table): void {
            $table->dropColumn('safety');
        });
        $migration = require database_path(
            'migrations/2026_12_17_200034_encrypt_health_data_and_fix_weekly_checkin_values.php'
        );
        $migration->up();

        $this->assertSame(['Pedas'], HabitLog::findOrFail($habitLogId)->food_categories);
        $this->assertSame('Belum', WeeklyCheckin::findOrFail($weeklyCheckinId)->otc_improved);
        $this->assertSame('1-2', WeeklyCheckin::findOrFail($weeklyCheckinId)->interference);
        $this->assertSame('Rutin', WeeklyCheckin::findOrFail($weeklyCheckinId)->otc_use);
        $this->assertSame('4', WeeklyCheckin::findOrFail($weeklyCheckinId)->phq2);
        $this->assertSame('70.00', BodyWeight::findOrFail($bodyWeightId)->weight_kg);
        $this->assertSame(
            'Perut terasa perih setelah makan.',
            ChatMessage::findOrFail($chatMessageId)->message
        );
        $this->assertSame(
            'Catatan medis lama yang harus tetap dapat dibaca.',
            MedicalRecord::findOrFail($medicalRecordId)->clinical_notes
        );
        $evaluation = CdsEvaluation::findOrFail($evaluationId);
        $this->assertDatabaseHas('consult_tickets', [
            'id' => $ticket->id,
            'evaluation_id' => $evaluationId,
        ]);
        $this->assertSame('Tanda evaluasi privat', $evaluation->alerts[0]['title']);
        $this->assertSame(['Alasan evaluasi privat'], $evaluation->reasons);
        $this->assertSame(['similarity' => 0.91], $evaluation->cbr_result);
        $this->assertSame(['triggered' => true, 'red_flags' => ['RF-01']], $evaluation->safety);
        $this->assertSame(['safety_screen' => true], $evaluation->ui);
        $cdsCase = CdsCase::findOrFail($cdsCaseId);
        $this->assertSame(['avg_sleep' => 0.42], $cdsCase->features);
        $this->assertSame('Diagnosis privat untuk uji migrasi', $cdsCase->doctor_diagnosis);
        $this->assertSame('Label privat', $cdsCase->expert_label);
        $this->assertSame(
            ['red_flags' => ['RF-01'], 'private_note' => 'Audit privat'],
            AuditLog::findOrFail($auditLogId)->details
        );

        $this->assertFalse(str_contains(
            (string) DB::table('chat_messages')->where('id', $chatMessageId)->value('message'),
            'Perut terasa perih'
        ));
        $this->assertFalse(str_contains(
            (string) DB::table('body_weights')->where('id', $bodyWeightId)->value('weight_kg'),
            '70.00'
        ));
        $this->assertFalse(str_contains(
            (string) DB::table('weekly_checkins')->where('id', $weeklyCheckinId)->value('interference'),
            '1-2'
        ));
        $this->assertFalse(str_contains(
            (string) DB::table('cds_evaluations')->where('id', $evaluationId)->value('safety'),
            'RF-01'
        ));
        $this->assertFalse(str_contains(
            (string) DB::table('cds_cases')->where('id', $cdsCaseId)->value('doctor_diagnosis'),
            'Diagnosis privat'
        ));
        $this->assertFalse(str_contains(
            (string) DB::table('audit_logs')->where('id', $auditLogId)->value('details'),
            'Audit privat'
        ));

        $migration->down();

        $this->assertSame(
            '["Pedas"]',
            DB::table('habit_logs')->where('id', $habitLogId)->value('food_categories')
        );
        $this->assertSame(
            'Perut terasa perih setelah makan.',
            DB::table('chat_messages')->where('id', $chatMessageId)->value('message')
        );
        $this->assertSame(
            'Catatan medis lama yang harus tetap dapat dibaca.',
            DB::table('medical_records')->where('id', $medicalRecordId)->value('clinical_notes')
        );
        $this->assertSame(
            'Diagnosis privat untuk uji migrasi',
            DB::table('cds_cases')->where('id', $cdsCaseId)->value('doctor_diagnosis')
        );
        $this->assertDatabaseHas('consult_tickets', [
            'id' => $ticket->id,
            'evaluation_id' => $evaluationId,
        ]);
        $this->assertSame(
            'Audit privat',
            json_decode((string) DB::table('audit_logs')->where('id', $auditLogId)->value('details'), true, 512, JSON_THROW_ON_ERROR)['private_note']
        );
        $this->assertNull(DB::table('weekly_checkins')->where('id', $weeklyCheckinId)->value('otc_improved'));
        $this->assertSame(
            70.0,
            (float) DB::table('body_weights')->where('id', $bodyWeightId)->value('weight_kg')
        );
    }
}
