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
        Schema::withoutForeignKeyConstraints(function (): void {
            // SQLite stores JSON in text columns; avoid rebuilding parent tables and breaking existing foreign keys.
            if (DB::getDriverName() !== 'sqlite') {
                Schema::table('habit_logs', function (Blueprint $table): void {
                    $table->text('food_categories')->change();
                    $table->text('complaints')->change();
                    $table->text('daily_flags')->nullable()->change();
                    $table->text('complaint_detail')->nullable()->change();
                    $table->text('infection_hints')->nullable()->change();
                    $table->text('red_flags')->nullable()->change();
                });
            }

            Schema::table('weekly_checkins', function (Blueprint $table): void {
                $table->text('interference')->nullable()->change();
                $table->text('otc_use')->nullable()->change();
                $table->text('otc_improved')->nullable()->change();
                $table->text('phq2')->nullable()->change();
                $table->text('gad2')->nullable()->change();
            });

            if (DB::getDriverName() !== 'sqlite') {
                Schema::table('cds_evaluations', function (Blueprint $table): void {
                    $table->text('alerts')->nullable()->change();
                    $table->text('reasons')->nullable()->change();
                    $table->text('cbr_result')->nullable()->change();
                    $table->text('safety')->nullable()->change();
                    $table->text('ui')->nullable()->change();
                });
            }

            Schema::table('cds_cases', function (Blueprint $table): void {
                $table->text('features')->change();
                $table->text('doctor_diagnosis')->nullable()->change();
                $table->text('expert_label')->nullable()->change();
            });

            Schema::table('audit_logs', function (Blueprint $table): void {
                $table->text('details')->nullable()->change();
            });

            Schema::table('body_weights', function (Blueprint $table): void {
                $table->text('weight_kg')->change();
                $table->text('safety')->nullable();
            });
        });

        // The previous boolean cast collapsed Ya, Belum, and Tidak into 0/1, so old answers cannot be reconstructed reliably.
        DB::table('weekly_checkins')
            ->whereIn('otc_improved', ['0', '1'])
            ->update(['otc_improved' => null]);

        $this->encryptColumns('habit_logs', [
            'food_categories',
            'complaints',
            'daily_flags',
            'complaint_detail',
            'infection_hints',
            'red_flags',
        ], jsonValues: true);
        $this->encryptColumns('weekly_checkins', [
            'interference',
            'otc_use',
            'otc_improved',
            'phq2',
            'gad2',
        ]);
        $this->encryptColumns('cds_evaluations', [
            'alerts',
            'reasons',
            'cbr_result',
            'safety',
            'ui',
        ], jsonValues: true);
        $this->encryptColumns('cds_cases', ['features'], jsonValues: true);
        $this->encryptColumns('cds_cases', [
            'doctor_diagnosis',
            'expert_label',
        ]);
        $this->encryptColumns('audit_logs', ['details'], jsonValues: true);
        $this->encryptColumns('body_weights', ['weight_kg']);
        $this->encryptColumns('chat_messages', ['message']);
        $this->encryptColumns('medical_records', ['clinical_notes', 'recommendations']);
    }

    public function down(): void
    {
        $this->decryptColumns('habit_logs', [
            'food_categories',
            'complaints',
            'daily_flags',
            'complaint_detail',
            'infection_hints',
            'red_flags',
        ]);
        $this->decryptColumns('weekly_checkins', [
            'interference',
            'otc_use',
            'otc_improved',
            'phq2',
            'gad2',
        ]);
        $this->decryptColumns('cds_evaluations', [
            'alerts',
            'reasons',
            'cbr_result',
            'safety',
            'ui',
        ]);
        $this->decryptColumns('cds_cases', ['features']);
        $this->decryptColumns('cds_cases', [
            'doctor_diagnosis',
            'expert_label',
        ]);
        $this->decryptColumns('audit_logs', ['details']);

        $this->decryptColumns('body_weights', ['weight_kg']);
        $this->decryptColumns('chat_messages', ['message']);
        $this->decryptColumns('medical_records', ['clinical_notes', 'recommendations']);

        DB::table('weekly_checkins')->where('otc_improved', 'Ya')->update(['otc_improved' => true]);
        DB::table('weekly_checkins')->where('otc_improved', 'Tidak')->update(['otc_improved' => false]);
        DB::table('weekly_checkins')->where('otc_improved', 'Belum')->update(['otc_improved' => null]);

        Schema::withoutForeignKeyConstraints(function (): void {
            Schema::table('weekly_checkins', function (Blueprint $table): void {
                $table->string('interference', 20)->nullable()->change();
                $table->string('otc_use', 20)->nullable()->change();
            });

            if (DB::getDriverName() !== 'sqlite') {
                Schema::table('cds_evaluations', function (Blueprint $table): void {
                    $table->json('alerts')->nullable()->change();
                    $table->json('reasons')->nullable()->change();
                    $table->json('cbr_result')->nullable()->change();
                    $table->json('safety')->nullable()->change();
                    $table->json('ui')->nullable()->change();
                });
            }

            Schema::table('cds_cases', function (Blueprint $table): void {
                $table->json('features')->change();
                $table->string('doctor_diagnosis', 255)->nullable()->change();
                $table->string('expert_label', 255)->nullable()->change();
            });

            Schema::table('audit_logs', function (Blueprint $table): void {
                $table->json('details')->nullable()->change();
            });

            if (DB::getDriverName() !== 'sqlite') {
                Schema::table('habit_logs', function (Blueprint $table): void {
                    $table->json('food_categories')->change();
                    $table->json('complaints')->change();
                    $table->json('daily_flags')->nullable()->change();
                    $table->json('complaint_detail')->nullable()->change();
                    $table->json('infection_hints')->nullable()->change();
                    $table->json('red_flags')->nullable()->change();
                });
            }

            Schema::table('weekly_checkins', function (Blueprint $table): void {
                $table->boolean('otc_improved')->nullable()->change();
                $table->unsignedTinyInteger('phq2')->nullable()->change();
                $table->unsignedTinyInteger('gad2')->nullable()->change();
            });

            Schema::table('body_weights', function (Blueprint $table): void {
                $table->decimal('weight_kg', 5, 2)->change();
            });
        });

        // Keep encrypted safety events on body_weights rather than dropping recorded red flags.
    }

    /**
     * @param  list<string>  $columns
     */
    private function encryptColumns(string $table, array $columns, bool $jsonValues = false): void
    {
        DB::table($table)
            ->select(array_merge(['id'], $columns))
            ->where(function ($query) use ($columns): void {
                foreach ($columns as $column) {
                    $query->orWhereNotNull($column);
                }
            })
            ->orderBy('id')
            ->chunkById(100, function ($rows) use ($table, $columns, $jsonValues): void {
                foreach ($rows as $row) {
                    $updates = [];

                    foreach ($columns as $column) {
                        $value = $row->{$column};

                        if ($value === null) {
                            continue;
                        }

                        $plainText = (string) $value;

                        if ($jsonValues && ! is_array(json_decode($plainText, true, 512, JSON_THROW_ON_ERROR))) {
                            throw new UnexpectedValueException("{$table}.{$column} must contain valid JSON.");
                        }

                        $updates[$column] = Crypt::encryptString($plainText);
                    }

                    if ($updates !== []) {
                        DB::table($table)->where('id', $row->id)->update($updates);
                    }
                }
            });
    }

    /**
     * @param  list<string>  $columns
     */
    private function decryptColumns(string $table, array $columns): void
    {
        DB::table($table)
            ->select(array_merge(['id'], $columns))
            ->where(function ($query) use ($columns): void {
                foreach ($columns as $column) {
                    $query->orWhereNotNull($column);
                }
            })
            ->orderBy('id')
            ->chunkById(100, function ($rows) use ($table, $columns): void {
                foreach ($rows as $row) {
                    $updates = [];

                    foreach ($columns as $column) {
                        $value = $row->{$column};

                        if ($value !== null) {
                            $updates[$column] = Crypt::decryptString($value);
                        }
                    }

                    if ($updates !== []) {
                        DB::table($table)->where('id', $row->id)->update($updates);
                    }
                }
            });
    }
};
