<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('habit_logs', function (Blueprint $table) {
            $table->smallInteger('severity')->nullable();
            $table->json('daily_flags')->nullable();
            $table->json('complaint_detail')->nullable();
            $table->json('infection_hints')->nullable();
            $table->json('red_flags')->nullable();
        });

        Schema::table('user_profiles', function (Blueprint $table) {
            $table->renameColumn('p4_chronic_conditions', 'c4_comorbidities');
            $table->string('p5_ulcer_history', 20)->nullable();
            $table->string('p6_corticosteroid_usage', 20)->nullable();
            $table->string('p7_alcohol_usage', 20)->nullable();
            $table->text('c1_height_weight')->nullable();
            $table->text('c2_h_pylori_history')->nullable();
            $table->text('c3_family_cancer_history')->nullable();
            $table->text('c5_pregnancy_possibility')->nullable();
            $table->text('c6_medication_allergies')->nullable();
            $table->text('c7_other_medications')->nullable();
            $table->text('c8_pain_medications')->nullable();
            $table->text('c9_otc_acid_suppressants')->nullable();
            $table->timestamp('consent_clinical_at')->nullable();
        });

        $this->encryptLegacyComorbidities();
        $this->replaceComplaintValue('asam_naik', 'heartburn');

        Schema::table('cds_evaluations', function (Blueprint $table) {
            $table->json('safety')->nullable();
            $table->json('ui')->nullable();
            $table->boolean('acute_hint')->default(false);
            $table->string('weekly_level', 50)->nullable();
            $table->string('rules_version', 20)->default('2.2.0')->change();
        });

        Schema::table('cds_cases', function (Blueprint $table) {
            $table->string('rules_version', 20)->default('2.2.0')->change();
        });

        Schema::create('complaint_episodes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('started_on');
            $table->date('ended_on')->nullable();
            $table->string('duration_band', 30);
            $table->date('details_asked_on')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'started_on']);
        });

        Schema::create('weekly_checkins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('week_start');
            $table->string('interference', 20)->nullable();
            $table->string('otc_use', 20)->nullable();
            $table->boolean('otc_improved')->nullable();
            $table->unsignedTinyInteger('phq2')->nullable();
            $table->unsignedTinyInteger('gad2')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'week_start']);
        });

        Schema::create('body_weights', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('recorded_on');
            $table->decimal('weight_kg', 5, 2);
            $table->timestamps();

            $table->unique(['user_id', 'recorded_on']);
        });

        Schema::create('alert_states', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->boolean('active')->default(false);
            $table->unsignedTinyInteger('last_modal_score')->nullable();
            $table->unsignedTinyInteger('below_days')->default(0);
            $table->timestamp('snooze_until')->nullable();
            $table->unsignedTinyInteger('dismissals')->default(0);
            $table->timestamps();

            $table->unique(['user_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::table('user_profiles', function (Blueprint $table) {
            $table->text('p4_chronic_conditions')->nullable();
        });

        $this->restoreLegacyComorbidities();

        Schema::table('user_profiles', function (Blueprint $table) {
            $table->dropColumn([
                'p5_ulcer_history',
                'p6_corticosteroid_usage',
                'p7_alcohol_usage',
                'c1_height_weight',
                'c2_h_pylori_history',
                'c3_family_cancer_history',
                'c4_comorbidities',
                'c5_pregnancy_possibility',
                'c6_medication_allergies',
                'c7_other_medications',
                'c8_pain_medications',
                'c9_otc_acid_suppressants',
                'consent_clinical_at',
            ]);
        });

        Schema::table('cds_evaluations', function (Blueprint $table) {
            $table->string('rules_version', 20)->default('2.1.0')->change();
            $table->dropColumn(['safety', 'ui', 'acute_hint', 'weekly_level']);
        });

        Schema::table('cds_cases', function (Blueprint $table) {
            $table->string('rules_version', 20)->default('2.1.0')->change();
        });

        Schema::dropIfExists('alert_states');
        Schema::dropIfExists('body_weights');
        Schema::dropIfExists('weekly_checkins');
        Schema::dropIfExists('complaint_episodes');

        $this->replaceComplaintValue('heartburn', 'asam_naik');

        Schema::table('habit_logs', function (Blueprint $table) {
            $table->dropColumn([
                'severity',
                'daily_flags',
                'complaint_detail',
                'infection_hints',
                'red_flags',
            ]);
        });
    }

    private function encryptLegacyComorbidities(): void
    {
        DB::table('user_profiles')
            ->select(['id', 'c4_comorbidities'])
            ->whereNotNull('c4_comorbidities')
            ->orderBy('id')
            ->chunkById(100, function ($profiles): void {
                foreach ($profiles as $profile) {
                    $value = trim($profile->c4_comorbidities);

                    if ($value === '') {
                        continue;
                    }

                    DB::table('user_profiles')
                        ->where('id', $profile->id)
                        ->update([
                            'c4_comorbidities' => Crypt::encryptString(
                                json_encode([$value], JSON_THROW_ON_ERROR)
                            ),
                        ]);
                }
            });
    }

    private function restoreLegacyComorbidities(): void
    {
        DB::table('user_profiles')
            ->select(['id', 'c4_comorbidities'])
            ->whereNotNull('c4_comorbidities')
            ->orderBy('id')
            ->chunkById(100, function ($profiles): void {
                foreach ($profiles as $profile) {
                    $values = json_decode(
                        Crypt::decryptString($profile->c4_comorbidities),
                        true,
                        512,
                        JSON_THROW_ON_ERROR
                    );

                    DB::table('user_profiles')
                        ->where('id', $profile->id)
                        ->update([
                            'p4_chronic_conditions' => implode(', ', $values),
                        ]);
                }
            });
    }

    private function replaceComplaintValue(string $from, string $to): void
    {
        DB::table('habit_logs')
            ->select(['id', 'complaints'])
            ->orderBy('id')
            ->chunkById(100, function ($logs) use ($from, $to): void {
                foreach ($logs as $log) {
                    $complaints = json_decode($log->complaints, true, 512, JSON_THROW_ON_ERROR);

                    if (! is_array($complaints)) {
                        throw new UnexpectedValueException('Habit log complaints must be a JSON array.');
                    }

                    $updatedComplaints = array_map(
                        fn (mixed $complaint): mixed => $complaint === $from ? $to : $complaint,
                        $complaints
                    );

                    if ($updatedComplaints !== $complaints) {
                        DB::table('habit_logs')
                            ->where('id', $log->id)
                            ->update([
                                'complaints' => json_encode($updatedComplaints, JSON_THROW_ON_ERROR),
                            ]);
                    }
                }
            });
    }
};
