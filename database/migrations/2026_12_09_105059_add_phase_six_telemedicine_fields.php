<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('doctors', function (Blueprint $table) {
            $table->boolean('auto_offline')->default(false)->after('is_online');
            $table->json('weekly_schedule')->nullable()->after('practice_schedule');
        });

        Schema::table('consult_tickets', function (Blueprint $table) {
            $table->text('complaint_note')->nullable()->after('consent_share_profile');
            $table->string('decline_reason')->nullable()->after('complaint_note');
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
    }

    public function down(): void
    {
        Schema::dropIfExists('app_notifications');

        Schema::table('consult_tickets', function (Blueprint $table) {
            $table->dropColumn(['complaint_note', 'decline_reason']);
        });

        Schema::table('doctors', function (Blueprint $table) {
            $table->dropColumn(['auto_offline', 'weekly_schedule']);
        });
    }
};
