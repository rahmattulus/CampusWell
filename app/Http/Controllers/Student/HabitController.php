<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\AlertDismissal;
use App\Models\AlertState;
use App\Models\AuditLog;
use App\Models\CdsEvaluation;
use App\Models\ConsultTicket;
use App\Models\HabitLog;
use App\Models\User;
use App\Models\WeeklyCheckin;
use App\Services\AlertPolicyService;
use App\Services\CbrMatcherService;
use App\Services\CdsEvaluatorService;
use App\Services\ComplaintEpisodeService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class HabitController extends Controller
{
    /**
     * Simpan atau perbarui log habit hari ini dan jalankan evaluasi CDS.
     */
    public function store(
        Request $request,
        CdsEvaluatorService $evaluator,
        AlertPolicyService $alertPolicy,
        CbrMatcherService $cbrMatcher,
        ComplaintEpisodeService $episodeService
    ): JsonResponse {
        $habitInputOptions = $evaluator->habitInputOptions();
        $user = Auth::user();
        $today = Carbon::today();
        $todayDate = $today->toDateString();
        $todayLog = HabitLog::query()
            ->where('user_id', $user->id)
            ->whereDate('date', $todayDate)
            ->first();

        $complaintDetailInput = $request->input('complaint_detail');

        if (
            is_array($complaintDetailInput)
            && array_key_exists('vomiting', $complaintDetailInput)
            && ! array_key_exists('muntah', $complaintDetailInput)
        ) {
            $complaintDetailInput['muntah'] = $complaintDetailInput['vomiting'];
            $request->merge(['complaint_detail' => $complaintDetailInput]);
        }

        $validated = $request->validate([
            'sleep_hours' => ['required', 'numeric', 'min:0', 'max:24'],
            'meal_freq' => ['required', 'integer', 'min:0', 'max:5'],
            'food_categories' => ['required', 'array'],
            'food_categories.*' => ['string', 'distinct', Rule::in($habitInputOptions['food_categories'])],
            'late_eating_hours' => ['nullable', 'integer', 'min:0', 'max:6'],
            'stress_level' => ['required', 'integer', 'min:1', 'max:5'],
            'complaints' => ['required', 'array'],
            'complaints.*' => ['string', 'distinct', Rule::in($habitInputOptions['complaints'])],
            'freshness' => ['required', 'integer', 'min:1', 'max:5'],
            'daily_flags' => ['sometimes', 'array'],
            'daily_flags.*' => ['string', 'distinct', Rule::in($habitInputOptions['daily_flags'])],
        ], [
            'required' => ':attribute wajib diisi.',
            'numeric' => ':attribute harus berupa angka.',
            'integer' => ':attribute harus berupa angka bulat.',
            'min' => ':attribute berada di bawah batas yang diizinkan.',
            'max' => ':attribute melebihi batas yang diizinkan.',
            'array' => ':attribute tidak valid.',
            'in' => ':attribute memiliki pilihan yang tidak valid.',
            'distinct' => ':attribute tidak boleh dipilih lebih dari sekali.',
        ], [
            'sleep_hours' => 'durasi tidur semalam',
            'meal_freq' => 'frekuensi makan',
            'food_categories' => 'kategori makanan/minuman',
            'food_categories.*' => 'kategori makanan/minuman',
            'late_eating_hours' => 'jarak makan ke tidur',
            'stress_level' => 'tingkat stres',
            'complaints' => 'keluhan harian',
            'complaints.*' => 'keluhan harian',
            'freshness' => 'kesegaran saat bangun',
            'daily_flags' => 'catatan hari ini',
            'daily_flags.*' => 'catatan hari ini',
        ]);

        $validationErrors = [];

        if (count($validated['food_categories']) > 1 && in_array('Netral', $validated['food_categories'], true)) {
            $validationErrors['food_categories'] = 'Pilih Netral saja atau kategori lain, bukan keduanya.';
        }

        if (count($validated['complaints']) > 1 && in_array('tidak_ada', $validated['complaints'], true)) {
            $validationErrors['complaints'] = 'Pilih Tidak ada keluhan saja atau keluhan lain.';
        }

        if ($validationErrors !== []) {
            throw ValidationException::withMessages($validationErrors);
        }

        $hasGastricComplaint = array_intersect(
            $habitInputOptions['gastric_complaints'],
            $validated['complaints']
        ) !== [];
        $rawSeverity = $request->input('severity');
        $candidateSeverity = is_numeric($rawSeverity) ? (int) $rawSeverity : null;
        $episodeAssessment = $episodeService->assessment(
            $user,
            $today,
            $todayLog,
            $candidateSeverity
        );
        $complaintDetails = $request->validate([
            'severity' => [
                Rule::requiredIf($hasGastricComplaint),
                'nullable',
                'integer',
                'min:1',
                'max:5',
            ],
            'duration_band' => [
                Rule::requiredIf($hasGastricComplaint && $episodeAssessment['requires_duration_band']),
                'nullable',
                Rule::in($habitInputOptions['duration_bands']),
            ],
            'complaint_detail' => [
                'sometimes',
                'array:lokasi,waktu,muntah,nafsu_makan,bab,batuk_malam,vomiting',
            ],
            'complaint_detail.lokasi' => [
                'sometimes',
                'nullable',
                Rule::in($habitInputOptions['complaint_locations']),
            ],
            'complaint_detail.waktu' => [
                'sometimes',
                'nullable',
                Rule::in($habitInputOptions['complaint_times']),
            ],
            'complaint_detail.muntah' => [
                Rule::requiredIf($hasGastricComplaint),
                'nullable',
                Rule::in($habitInputOptions['vomiting_options']),
            ],
            'complaint_detail.vomiting' => [
                'sometimes',
                'nullable',
                Rule::in($habitInputOptions['vomiting_options']),
            ],
            'complaint_detail.nafsu_makan' => [
                'sometimes',
                'nullable',
                Rule::in($habitInputOptions['appetite_options']),
            ],
            'complaint_detail.bab' => [
                'sometimes',
                'nullable',
                Rule::in($habitInputOptions['stool_options']),
            ],
            'complaint_detail.batuk_malam' => [
                'sometimes',
                'nullable',
                Rule::in($habitInputOptions['night_throat_options']),
            ],
            'infection_hints' => ['sometimes', 'array'],
            'infection_hints.*' => [
                'string',
                'distinct',
                Rule::in($habitInputOptions['infection_hints']),
            ],
            'red_flags' => ['sometimes', 'array'],
            'red_flags.*' => [
                'string',
                'distinct',
                Rule::in($habitInputOptions['red_flag_options']),
            ],
        ], [
            'required' => ':attribute wajib diisi.',
            'integer' => ':attribute harus berupa angka bulat.',
            'min' => ':attribute berada di bawah batas yang diizinkan.',
            'max' => ':attribute melebihi batas yang diizinkan.',
            'array' => ':attribute tidak valid.',
            'in' => ':attribute memiliki pilihan yang tidak valid.',
            'distinct' => ':attribute tidak boleh dipilih lebih dari sekali.',
        ], [
            'severity' => 'keparahan keluhan',
            'duration_band' => 'durasi keluhan',
            'complaint_detail.lokasi' => 'lokasi keluhan',
            'complaint_detail.waktu' => 'waktu muncul keluhan',
            'complaint_detail.muntah' => 'frekuensi muntah',
            'complaint_detail.nafsu_makan' => 'nafsu makan',
            'complaint_detail.bab' => 'kondisi BAB',
            'complaint_detail.batuk_malam' => 'keluhan malam',
            'infection_hints.*' => 'penanda infeksi',
            'red_flags.*' => 'tanda bahaya',
        ]);

        $providedComplaintDetails = array_filter(
            $complaintDetails['complaint_detail'] ?? [],
            fn (mixed $value): bool => $value !== null && $value !== ''
        );

        if (
            ! $hasGastricComplaint
            && (
                ($complaintDetails['severity'] ?? null) !== null
                || ($complaintDetails['duration_band'] ?? null) !== null
                || $providedComplaintDetails !== []
                || ($complaintDetails['infection_hints'] ?? []) !== []
                || ($complaintDetails['red_flags'] ?? []) !== []
            )
        ) {
            throw ValidationException::withMessages([
                'complaints' => 'Pilih keluhan lambung sebelum mengisi detail atau tanda bahaya.',
            ]);
        }

        $validated['daily_flags'] ??= [];
        $validated = array_merge($validated, $complaintDetails);
        $validated['red_flags'] ??= [];
        $durationBand = null;

        if ($hasGastricComplaint) {
            $previousDetails = $episodeService->latestDetails($user, $today, $todayLog);
            $complaintDetail = $complaintDetails['complaint_detail'] ?? [];
            $vomiting = $complaintDetail['muntah'] ?? null;
            unset($complaintDetail['vomiting']);

            if (! is_string($vomiting)) {
                throw ValidationException::withMessages([
                    'complaint_detail.muntah' => 'Frekuensi muntah wajib dipilih.',
                ]);
            }

            if ($episodeAssessment['requires_full_details']) {
                $complaintDetail = array_merge(
                    $previousDetails['complaint_detail'],
                    array_filter($complaintDetail, fn (mixed $value): bool => $value !== null && $value !== '')
                );
                $validated['infection_hints'] = $complaintDetails['infection_hints'] ?? [];
                $durationBand = $complaintDetails['duration_band'] ?? $episodeAssessment['duration_band'];
            } else {
                $complaintDetail = array_merge(
                    $previousDetails['complaint_detail'],
                    ['muntah' => $vomiting]
                );
                $validated['infection_hints'] = $previousDetails['infection_hints'];
                $durationBand = $episodeAssessment['duration_band'];
            }

            $validated['complaint_detail'] = $complaintDetail;
            $validated['red_flags'] = $complaintDetails['red_flags'] ?? [];

            if ($vomiting === 'berulang') {
                $validated['red_flags'][] = 'RF-04';
            }

            $validated['red_flags'] = array_values(array_unique($validated['red_flags']));
            $validated['severity'] = $complaintDetails['severity'];
        } else {
            $validated['severity'] = null;
            $validated['complaint_detail'] = [];
            $validated['infection_hints'] = [];
            $validated['red_flags'] = [];
        }

        $validated['duration_band'] = $durationBand;
        $habitLogAttributes = $validated;
        unset($habitLogAttributes['duration_band']);

        // Ambil riwayat 7 hari sebelumnya
        $historyLogs = HabitLog::where('user_id', $user->id)
            ->where('date', '<', $todayDate)
            ->whereDate('date', '>=', $today->copy()->subDays(6)->toDateString())
            ->orderBy('date', 'desc')
            ->take(6)
            ->get();
        $weeklyCheckin = WeeklyCheckin::query()
            ->where('user_id', $user->id)
            ->latest('created_at')
            ->latest('id')
            ->first();
        $weeklyData = $weeklyCheckin === null ? null : [
            'interference' => $weeklyCheckin->interference,
            'otc_use' => $weeklyCheckin->otc_use,
            'otc_improved' => $weeklyCheckin->otc_improved,
            'phq2' => null,
            'gad2' => null,
        ];

        // Profil risiko
        $profile = $user->profile;

        // Jalankan evaluasi CDS v2.2
        $evaluationResult = $evaluator->evaluate(
            array_merge($validated, ['date' => $todayDate]),
            $historyLogs->all(),
            $profile,
            $weeklyData
        );
        $evaluationResult = $cbrMatcher->evaluate(
            $evaluationResult,
            array_merge(array_reverse($historyLogs->take(6)->all()), [
                array_merge($validated, ['date' => $todayDate]),
            ]),
            $evaluator->cbrConfig()
        );

        $habitLog = null;
        $cdsEvaluation = null;

        DB::transaction(function () use (
            $user,
            $today,
            $todayDate,
            $habitLogAttributes,
            $hasGastricComplaint,
            $episodeAssessment,
            $durationBand,
            &$evaluationResult,
            $alertPolicy,
            $episodeService,
            $request,
            &$habitLog,
            &$cdsEvaluation
        ) {
            User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();

            // 1. Simpan atau perbarui HabitLog
            $habitLog = HabitLog::updateOrCreate(
                [
                    'user_id' => $user->id,
                    'date' => $today,
                ],
                $habitLogAttributes
            );

            if ($hasGastricComplaint) {
                $episodeService->record(
                    $user,
                    $today,
                    $episodeAssessment['requires_full_details'],
                    $durationBand
                );
            }

            foreach (['FATIGUE', 'GASTRIC'] as $type) {
                AlertState::firstOrCreate([
                    'user_id' => $user->id,
                    'type' => $type,
                ]);
            }

            $alertStates = AlertState::where('user_id', $user->id)
                ->lockForUpdate()
                ->get()
                ->mapWithKeys(fn (AlertState $state): array => [$state->type => $state->getAttributes()])
                ->all();
            $shownSafetyFlagsToday = $this->shownSafetyFlagsToday($user, $today);
            $decision = $alertPolicy->decide(
                $evaluationResult,
                $alertStates,
                $this->ticketContext($user, $today, $alertPolicy),
                $today,
                $shownSafetyFlagsToday
            );
            $evaluationResult['ui'] = $decision['ui'];
            $evaluationResult['cooldown_suppressed'] = $decision['cooldown_suppressed'];

            foreach ($decision['next_alert_states'] as $type => $state) {
                AlertState::updateOrCreate(
                    ['user_id' => $user->id, 'type' => $type],
                    $state
                );
            }

            // 2. Simpan atau perbarui CdsEvaluation
            $cdsEvaluation = CdsEvaluation::updateOrCreate(
                [
                    'habit_log_id' => $habitLog->id,
                ],
                [
                    'user_id' => $user->id,
                    'date' => $todayDate,
                    'final_level' => $evaluationResult['final_level'],
                    'fatigue_score' => $evaluationResult['fatigue_score'],
                    'fatigue_level' => $evaluationResult['fatigue_level'],
                    'gastric_score' => $evaluationResult['gastric_score'],
                    'gastric_level' => $evaluationResult['gastric_level'],
                    'alerts' => $evaluationResult['alerts'],
                    'rule_ids' => $evaluationResult['rules_triggered'],
                    'reasons' => $evaluationResult['reasons'],
                    'cbr_result' => $evaluationResult['cbr'],
                    'safety' => $evaluationResult['safety'],
                    'ui' => array_merge($evaluationResult['ui'], ['safety_screen' => false]),
                    'acute_hint' => $evaluationResult['acute_hint'],
                    'weekly_level' => $evaluationResult['weekly_level'],
                    'rules_version' => $evaluationResult['rules_version'],
                    'cooldown_suppressed' => $evaluationResult['cooldown_suppressed'],
                ]
            );

            if ($evaluationResult['safety']['triggered']) {
                AuditLog::create([
                    'actor_id' => $user->id,
                    'action' => 'SAFETY_RED_FLAG_TRIGGERED',
                    'object_type' => 'cds_evaluations',
                    'object_id' => $cdsEvaluation->id,
                    'details' => [
                        'date' => $todayDate,
                        'red_flags' => $evaluationResult['safety']['red_flags'],
                        'urgency' => $evaluationResult['safety']['urgency'],
                        'rules_version' => $evaluationResult['rules_version'],
                        'safety_screen_displayed' => $evaluationResult['ui']['safety_screen'],
                    ],
                    'ip_address' => $request->ip(),
                    'created_at' => now(),
                ]);
            }

            // 3. CDS-04: Pencatatan Log Audit jika evaluasi PERLU_PERHATIAN
            if ($evaluationResult['final_level'] === 'PERLU_PERHATIAN') {
                AuditLog::create([
                    'actor_id' => $user->id,
                    'action' => 'CDS_EVALUATION_RISK_TRIGGERED',
                    'object_type' => 'cds_evaluations',
                    'object_id' => $cdsEvaluation->id,
                    'details' => [
                        'date' => $todayDate,
                        'final_level' => $evaluationResult['final_level'],
                        'fatigue_score' => $evaluationResult['fatigue_score'],
                        'gastric_score' => $evaluationResult['gastric_score'],
                        'rules_triggered' => $evaluationResult['rules_triggered'],
                        'alerts_count' => count($evaluationResult['alerts']),
                        'safety' => $evaluationResult['safety'],
                        'acute_hint' => $evaluationResult['acute_hint'],
                        'cooldown_suppressed' => $evaluationResult['cooldown_suppressed'],
                        'input_summary' => [
                            'sleep_hours' => $habitLogAttributes['sleep_hours'],
                            'meal_freq' => $habitLogAttributes['meal_freq'],
                            'stress_level' => $habitLogAttributes['stress_level'],
                            'complaints' => $habitLogAttributes['complaints'],
                        ],
                    ],
                    'ip_address' => $request->ip(),
                    'created_at' => Carbon::now(),
                ]);
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Log kebiasaan sehat hari ini berhasil disimpan.',
            'habit_log' => $habitLog,
            'evaluation' => $evaluationResult,
        ]);
    }

    /**
     * Catat penolakan / dismissal alert oleh mahasiswa untuk periode cooldown 3 hari.
     */
    public function dismissAlert(Request $request, AlertPolicyService $alertPolicy): JsonResponse
    {
        $validated = $request->validate([
            'alert_type' => ['required', 'string', 'in:FATIGUE,GASTRIC'],
            'score' => ['sometimes', 'integer', 'min:0'],
        ]);

        $user = Auth::user();
        $today = Carbon::today();
        $alertType = $validated['alert_type'];

        $snoozeDays = DB::transaction(function () use ($user, $today, $alertType, $request, $alertPolicy): int {
            $state = AlertState::where('user_id', $user->id)
                ->where('type', $alertType)
                ->lockForUpdate()
                ->first();

            if ($state === null || ! $state->active) {
                throw ValidationException::withMessages([
                    'alert_type' => 'Alert aktif tidak ditemukan atau sudah tidak berlaku.',
                ]);
            }

            $dismissals = $state->dismissals + 1;
            $snoozeDays = $alertPolicy->snoozeDaysForDismissal($dismissals);
            $latestEvaluation = CdsEvaluation::where('user_id', $user->id)
                ->whereDate('date', '<=', $today->toDateString())
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->first();
            $score = $alertType === 'FATIGUE'
                ? (int) ($latestEvaluation?->fatigue_score ?? $state->last_modal_score ?? 0)
                : (int) ($latestEvaluation?->gastric_score ?? $state->last_modal_score ?? 0);

            $dismissal = AlertDismissal::create([
                'user_id' => $user->id,
                'alert_type' => $alertType,
                'score_at_dismissal' => $score,
                'dismissed_at' => now(),
            ]);

            $state->update([
                'dismissals' => $dismissals,
                'snooze_until' => now()->addDays($snoozeDays),
            ]);

            AuditLog::create([
                'actor_id' => $user->id,
                'action' => 'ALERT_DISMISSED_BY_STUDENT',
                'object_type' => 'alert_dismissals',
                'object_id' => $dismissal->id,
                'details' => [
                    'alert_type' => $alertType,
                    'score_at_dismissal' => $score,
                    'dismissals' => $dismissals,
                    'snooze_days' => $snoozeDays,
                ],
                'ip_address' => $request->ip(),
                'created_at' => now(),
            ]);

            return $snoozeDays;
        });

        return response()->json([
            'success' => true,
            'message' => "Alert ditunda selama {$snoozeDays} hari.",
        ]);
    }

    /**
     * @return array<int, string>
     */
    private function shownSafetyFlagsToday(User $user, Carbon $today): array
    {
        return AuditLog::query()
            ->where('actor_id', $user->id)
            ->where('action', 'SAFETY_RED_FLAG_TRIGGERED')
            ->whereBetween('created_at', [
                $today->copy()->startOfDay(),
                $today->copy()->endOfDay(),
            ])
            ->get(['details'])
            ->filter(fn (AuditLog $log): bool => ($log->details['safety_screen_displayed'] ?? false) === true)
            ->flatMap(fn (AuditLog $log): array => $log->details['red_flags'] ?? [])
            ->filter(fn (mixed $flag): bool => is_string($flag))
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @return array{active_types: array<string>, suppressed_until: array<string, string>}
     */
    private function ticketContext(User $user, Carbon $today, AlertPolicyService $alertPolicy): array
    {
        $suppressionDays = $alertPolicy->consultationSuppressionDaysAfterClose();
        $tickets = ConsultTicket::with('evaluation:id,alerts')
            ->where('student_id', $user->id)
            ->where(function ($query) use ($today, $suppressionDays): void {
                $query->whereIn('status', ['requested', 'accepted', 'active'])
                    ->orWhere(function ($query) use ($today, $suppressionDays): void {
                        $query->where('status', 'closed')
                            ->where('closed_at', '>=', $today->copy()->subDays($suppressionDays)->startOfDay());
                    });
            })
            ->get(['id', 'evaluation_id', 'source', 'status', 'closed_at']);
        $activeTypes = [];
        $suppressedUntil = [];

        foreach ($tickets as $ticket) {
            $types = $ticket->source === 'menu'
                ? ['FATIGUE', 'GASTRIC']
                : collect($ticket->evaluation?->alerts ?? [])
                    ->pluck('type')
                    ->filter(fn (mixed $type): bool => in_array($type, ['FATIGUE', 'GASTRIC'], true))
                    ->values()
                    ->all();

            if ($ticket->status !== 'closed') {
                $activeTypes = array_merge($activeTypes, $types);

                continue;
            }

            $until = $ticket->closed_at->copy()->addDays($suppressionDays)->toDateString();

            foreach ($types as $type) {
                if (! isset($suppressedUntil[$type]) || $until > $suppressedUntil[$type]) {
                    $suppressedUntil[$type] = $until;
                }
            }
        }

        return [
            'active_types' => array_values(array_unique($activeTypes)),
            'suppressed_until' => $suppressedUntil,
        ];
    }
}
