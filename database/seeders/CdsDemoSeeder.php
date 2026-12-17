<?php

namespace Database\Seeders;

use App\Models\AlertState;
use App\Models\CdsEvaluation;
use App\Models\HabitLog;
use App\Models\User;
use App\Models\UserProfile;
use App\Models\WeeklyCheckin;
use App\Services\AlertPolicyService;
use App\Services\CdsEvaluatorService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class CdsDemoSeeder extends Seeder
{
    public function run(CdsEvaluatorService $evaluator, AlertPolicyService $alertPolicy): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('CDS demo data may only be seeded outside production.');
        }

        $today = Carbon::today();

        foreach ($this->scenarios() as $scenario) {
            $student = User::updateOrCreate(
                ['email' => $scenario['email']],
                [
                    'name' => $scenario['name'],
                    'nim' => $scenario['nim'],
                    'password' => Hash::make('password'),
                    'role' => 'student',
                    'verification_status' => 'verified',
                ]
            );

            $profile = UserProfile::updateOrCreate(
                ['user_id' => $student->id],
                array_merge($scenario['profile'], ['consent_at' => $today])
            );

            $todayLog = null;
            $historyLogs = [];

            foreach ($scenario['logs'] as $log) {
                $date = $today->copy()->subDays($log['days_ago']);
                $habitLog = HabitLog::query()
                    ->where('user_id', $student->id)
                    ->whereDate('date', $date->toDateString())
                    ->first();

                if ($habitLog === null) {
                    $habitLog = new HabitLog([
                        'user_id' => $student->id,
                        'date' => $date->toDateString(),
                    ]);
                }

                $habitLog->fill(array_merge([
                    'sleep_hours' => 7.5,
                    'meal_freq' => 3,
                    'food_categories' => ['Netral'],
                    'late_eating_hours' => 3,
                    'stress_level' => 2,
                    'complaints' => ['tidak_ada'],
                    'freshness' => 4,
                    'severity' => null,
                    'daily_flags' => [],
                    'complaint_detail' => [],
                    'infection_hints' => [],
                    'red_flags' => [],
                ], $log['data']));
                $habitLog->save();

                if ($log['days_ago'] === 0) {
                    $todayLog = $habitLog;
                } elseif ($log['days_ago'] <= 7) {
                    $historyLogs[] = $habitLog;
                }
            }

            if (! $todayLog instanceof HabitLog) {
                throw new RuntimeException("Demo scenario {$scenario['email']} is missing today's habit log.");
            }

            if (isset($scenario['complaint_episode'])) {
                $episode = $scenario['complaint_episode'];
                $startedOn = $today->copy()->subDays($episode['started_days_ago']);
                $detailsAskedOn = $today->copy()->subDays($episode['details_asked_days_ago']);

                DB::table('complaint_episodes')->updateOrInsert(
                    [
                        'user_id' => $student->id,
                        'started_on' => $startedOn->toDateString(),
                    ],
                    [
                        'ended_on' => $today->toDateString(),
                        'duration_band' => $episode['duration_band'],
                        'details_asked_on' => $detailsAskedOn->toDateString(),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }

            $weeklyCheckin = $scenario['weekly_checkin'] ?? null;

            if ($weeklyCheckin !== null) {
                $checkinDate = $today->copy()
                    ->startOfWeek(Carbon::MONDAY)
                    ->subWeek();
                $weekStart = $checkinDate->toDateString();
                $weeklyCheckinRecord = WeeklyCheckin::query()
                    ->where('user_id', $student->id)
                    ->whereDate('week_start', $weekStart)
                    ->first();

                if ($weeklyCheckinRecord === null) {
                    $weeklyCheckinRecord = new WeeklyCheckin([
                        'user_id' => $student->id,
                        'week_start' => $weekStart,
                    ]);
                }

                $weeklyCheckinRecord->fill($weeklyCheckin);
                $weeklyCheckinRecord->created_at = $checkinDate;
                $weeklyCheckinRecord->updated_at = $checkinDate;
                $weeklyCheckinRecord->save();
            }

            $evaluation = $evaluator->evaluate(
                $todayLog->toArray(),
                array_map(
                    static fn (HabitLog $historyLog): array => $historyLog->toArray(),
                    $historyLogs
                ),
                $profile,
                $weeklyCheckin
            );

            $alertStates = [];
            foreach (['FATIGUE', 'GASTRIC'] as $type) {
                $state = AlertState::updateOrCreate(
                    ['user_id' => $student->id, 'type' => $type],
                    [
                        'active' => false,
                        'last_modal_score' => null,
                        'last_modal_at' => null,
                        'below_days' => 0,
                        'snooze_until' => null,
                        'dismissals' => 0,
                    ]
                );
                $alertStates[$type] = $state->getAttributes();
            }

            $decision = $alertPolicy->decide($evaluation, $alertStates, [], $today);
            $evaluation['ui'] = $decision['ui'];
            $evaluation['cooldown_suppressed'] = $decision['cooldown_suppressed'];

            foreach ($decision['next_alert_states'] as $type => $state) {
                AlertState::updateOrCreate(
                    ['user_id' => $student->id, 'type' => $type],
                    $state
                );
            }

            CdsEvaluation::updateOrCreate(
                ['habit_log_id' => $todayLog->id],
                [
                    'user_id' => $student->id,
                    'date' => $today->toDateString(),
                    'final_level' => $evaluation['final_level'],
                    'fatigue_score' => $evaluation['fatigue_score'],
                    'fatigue_level' => $evaluation['fatigue_level'],
                    'gastric_score' => $evaluation['gastric_score'],
                    'gastric_level' => $evaluation['gastric_level'],
                    'alerts' => $evaluation['alerts'],
                    'rule_ids' => $evaluation['rules_triggered'],
                    'reasons' => $evaluation['reasons'],
                    'cbr_result' => $evaluation['cbr'],
                    'safety' => $evaluation['safety'],
                    'ui' => $evaluation['ui'],
                    'acute_hint' => $evaluation['acute_hint'],
                    'weekly_level' => $evaluation['weekly_level'],
                    'rules_version' => $evaluation['rules_version'],
                    'cooldown_suppressed' => $evaluation['cooldown_suppressed'],
                ]
            );
        }
    }

    /**
     * @return list<array{
     *     name: string,
     *     nim: string,
     *     email: string,
     *     profile: array<string, string>,
     *     logs: list<array{days_ago: int, data: array<string, mixed>}>,
     *     complaint_episode?: array{
     *         started_days_ago: int,
     *         details_asked_days_ago: int,
     *         duration_band: string
     *     },
     *     weekly_checkin?: array{
     *         interference: string,
     *         otc_use: string,
     *         otc_improved: ?string,
     *         phq2: ?int,
     *         gad2: ?int
     *     }
     * }>
     */
    private function scenarios(): array
    {
        return [
            [
                'name' => 'Demo Pola Sehat',
                'nim' => 'DEMO-CW-001',
                'email' => 'demo.normal@student.ac.id',
                'profile' => $this->neutralProfile(),
                'logs' => [
                    ['days_ago' => 0, 'data' => []],
                ],
            ],
            [
                'name' => 'Demo Perhatian Mandiri',
                'nim' => 'DEMO-CW-002',
                'email' => 'demo.mandiri@student.ac.id',
                'profile' => $this->neutralProfile(),
                'logs' => [
                    [
                        'days_ago' => 0,
                        'data' => ['sleep_hours' => 5.5, 'freshness' => 3],
                    ],
                ],
                'weekly_checkin' => [
                    'interference' => '0',
                    'otc_use' => 'Rutin',
                    'otc_improved' => null,
                    'phq2' => null,
                    'gad2' => null,
                ],
            ],
            [
                'name' => 'Demo Risiko Kelelahan',
                'nim' => 'DEMO-CW-003',
                'email' => 'demo.fatigue@student.ac.id',
                'profile' => $this->neutralProfile(),
                'logs' => [
                    ['days_ago' => 4, 'data' => ['sleep_hours' => 5.0]],
                    ['days_ago' => 3, 'data' => ['sleep_hours' => 5.0]],
                    ['days_ago' => 2, 'data' => ['sleep_hours' => 5.0]],
                    ['days_ago' => 1, 'data' => ['sleep_hours' => 5.0]],
                    [
                        'days_ago' => 0,
                        'data' => ['sleep_hours' => 4.0],
                    ],
                ],
            ],
            [
                'name' => 'Demo Tanda Bahaya',
                'nim' => 'DEMO-CW-004',
                'email' => 'demo.safety@student.ac.id',
                'profile' => $this->neutralProfile(),
                'logs' => [
                    [
                        'days_ago' => 0,
                        'data' => [
                            'meal_freq' => 2,
                            'food_categories' => ['Pedas', 'High-Caffeine'],
                            'late_eating_hours' => 1,
                            'stress_level' => 3,
                            'complaints' => ['perih'],
                            'severity' => 4,
                            'complaint_detail' => [
                                'lokasi' => 'Ulu hati',
                                'waktu' => 'Sesudah makan',
                                'muntah' => 'berulang',
                            ],
                            'red_flags' => ['RF-04'],
                        ],
                    ],
                ],
            ],
            [
                'name' => 'Demo Tindak Lanjut Keluhan',
                'nim' => 'DEMO-CW-005',
                'email' => 'demo.followup@student.ac.id',
                'profile' => $this->neutralProfile(),
                'logs' => [
                    [
                        'days_ago' => 1,
                        'data' => [
                            'complaints' => ['perih'],
                            'severity' => 2,
                            'complaint_detail' => [
                                'lokasi' => 'Ulu hati',
                                'waktu' => 'Sesudah makan',
                                'muntah' => 'tidak',
                                'nafsu_makan' => 'normal',
                                'bab' => 'normal',
                                'batuk_malam' => 'tidak',
                            ],
                        ],
                    ],
                    [
                        'days_ago' => 0,
                        'data' => [
                            'complaints' => ['perih'],
                            'severity' => 3,
                            'complaint_detail' => ['muntah' => '1 kali'],
                        ],
                    ],
                ],
                'complaint_episode' => [
                    'started_days_ago' => 1,
                    'details_asked_days_ago' => 1,
                    'duration_band' => '1-2 minggu',
                ],
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function neutralProfile(): array
    {
        return [
            'p1_gastric_history' => 'Tidak',
            'p2_smoking' => 'Tidak',
            'p3_nsaid_usage' => 'Tidak',
            'p5_ulcer_history' => 'Tidak',
            'p6_corticosteroid_usage' => 'Tidak',
            'p7_alcohol_usage' => 'Tidak',
        ];
    }
}
