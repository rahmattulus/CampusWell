<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('verification_status');
            $table->string('rejected_reason')->nullable()->after('is_active');
        });

        Schema::table('doctors', function (Blueprint $table) {
            $table->boolean('auto_offline')->default(false)->after('is_online');
            $table->json('weekly_schedule')->nullable()->after('practice_schedule');
        });

        Schema::table('consult_tickets', function (Blueprint $table) {
            $table->text('complaint_note')->nullable()->after('consent_share_profile');
            $table->string('decline_reason')->nullable()->after('complaint_note');
        });

        Schema::table('medical_records', function (Blueprint $table) {
            $table->string('final_diagnosis')->nullable()->after('student_id');
            $table->string('referral_action', 60)->default('Edukasi mandiri')->after('recommendations');
            $table->date('follow_up_date')->nullable()->after('referral_action');
        });

        Schema::create('app_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 50);
            $table->string('title');
            $table->text('body');
            $table->string('action_url')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'read_at']);
        });

        Schema::create('system_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_settings');
        Schema::dropIfExists('app_notifications');

        Schema::table('medical_records', function (Blueprint $table) {
            $table->dropColumn(['final_diagnosis', 'referral_action', 'follow_up_date']);
        });

        Schema::table('consult_tickets', function (Blueprint $table) {
            $table->dropColumn(['complaint_note', 'decline_reason']);
        });

        Schema::table('doctors', function (Blueprint $table) {
            $table->dropColumn(['auto_offline', 'weekly_schedule']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['is_active', 'rejected_reason']);
        });
    }
};
