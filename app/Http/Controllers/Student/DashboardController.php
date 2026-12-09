<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\AlertState;
use App\Models\CdsEvaluation;
use App\Models\Doctor;
use App\Models\HabitLog;
use App\Services\CdsEvaluatorService;
use App\Services\ComplaintEpisodeService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

class DashboardController extends Controller
{
    public function index(
        CdsEvaluatorService $evaluator,
        ComplaintEpisodeService $episodeService
    ): View {
        $user = Auth::user();
        $today = Carbon::today()->toDateString();
        $safetyTexts = $evaluator->safetyTexts();
        $habitInputOptions = $evaluator->habitInputOptions();

        // 1. Ambil log hari ini
        $todayLog = HabitLog::with('evaluation')
            ->where('user_id', $user->id)
            ->where('date', $today)
            ->first();
        $complaintEpisode = $episodeService->assessment(
            $user,
            Carbon::today(),
            $todayLog,
            $todayLog?->severity
        );
        $todayHasGastricComplaint = array_intersect(
            $habitInputOptions['gastric_complaints'],
            $todayLog?->complaints ?? []
        ) !== [];
        $complaintDetailsAskedToday = $todayHasGastricComplaint
            && $complaintEpisode['details_asked_on'] === $today;
        $habitComplaintDetails = $todayLog?->complaint_detail ?? [];
        $habitComplaintDetails = $complaintDetailsAskedToday
            ? $habitComplaintDetails
            : ['muntah' => $habitComplaintDetails['muntah'] ?? null];
        $habitInfectionHints = $complaintDetailsAskedToday
            ? ($todayLog?->infection_hints ?? [])
            : [];
        $habitDurationBand = $complaintDetailsAskedToday
            ? $complaintEpisode['duration_band']
            : null;
        $habitRedFlags = $todayHasGastricComplaint
            ? ($todayLog?->red_flags ?? [])
            : [];

        // 2. Ambil 7 hari terakhir (kemarin ke belakang)
        $historyLogs = HabitLog::where('user_id', $user->id)
            ->where('date', '<', $today)
            ->orderBy('date', 'desc')
            ->take(7)
            ->get();

        // 3. Profil risiko
        $profile = $user->profile;

        // 4. Hitung fitur turunan ringkasan
        $todayArray = $todayLog ? [
            'date' => $todayLog->date->toDateString(),
            'sleep_hours' => $todayLog->sleep_hours,
            'meal_freq' => $todayLog->meal_freq,
            'food_categories' => $todayLog->food_categories,
            'late_eating_hours' => $todayLog->late_eating_hours,
            'stress_level' => $todayLog->stress_level,
            'complaints' => $todayLog->complaints,
            'freshness' => $todayLog->freshness,
            'severity' => $todayLog->severity,
            'daily_flags' => $todayLog->daily_flags,
            'complaint_detail' => $todayLog->complaint_detail,
            'infection_hints' => $todayLog->infection_hints,
            'red_flags' => $todayLog->red_flags,
        ] : [
            'date' => $today,
            'sleep_hours' => 7.0,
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
        ];

        $derived = $evaluator->calculateDerivedFeatures($todayArray, $historyLogs->all(), $profile);

        // 5. Evaluasi aktif hari ini
        $todayEvaluation = $todayLog?->evaluation;
        $latestSafetyEvaluation = CdsEvaluation::query()
            ->where('user_id', $user->id)
            ->whereDate('date', '<=', $today)
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->first(['safety']);
        $safetyBanner = $latestSafetyEvaluation?->safety ?? [];
        $safetyBannerText = null;

        if ($safetyBanner['triggered'] ?? false) {
            $urgency = $safetyBanner['urgency'] ?? null;

            if (! is_string($urgency) || ! isset($safetyTexts[$urgency])) {
                throw new RuntimeException('Stored CDS safety urgency has no configured safety text.');
            }

            $safetyBannerText = $safetyTexts[$urgency];
        }

        $alertStates = AlertState::where('user_id', $user->id)->get()->keyBy('type');
        $storedUi = $todayEvaluation?->ui;
        $bannerTypes = is_array($storedUi) && array_key_exists('banner', $storedUi)
            ? $storedUi['banner']
            : $alertStates->filter(fn (AlertState $state): bool => $state->active)->keys()->all();
        $bannerTypes = array_values(array_filter(
            $bannerTypes,
            fn (string $type): bool => (bool) ($alertStates->get($type)?->active ?? false)
        ));
        $recentRiskEvaluations = $bannerTypes === []
            ? collect()
            : CdsEvaluation::where('user_id', $user->id)
                ->where('final_level', 'PERLU_PERHATIAN')
                ->whereDate('date', '<=', $today)
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->limit(30)
                ->get(['alerts']);
        $recentAlertsByType = [];

        foreach ($recentRiskEvaluations as $evaluation) {
            foreach ($evaluation->alerts ?? [] as $alert) {
                $recentAlertsByType[$alert['type']] ??= $alert;
            }
        }

        $todayAlertsByType = collect($todayEvaluation?->alerts ?? [])->keyBy('type');
        $displayAlerts = [];

        foreach ($bannerTypes as $type) {
            $alert = $todayAlertsByType->get($type) ?? ($recentAlertsByType[$type] ?? []);
            $state = $alertStates->get($type);
            $displayAlerts[] = array_merge($alert, [
                'type' => $type,
                'title' => $alert['title'] ?? ($type === 'FATIGUE'
                    ? 'Risiko Kelelahan Ekstrem & Burnout'
                    : 'Risiko Gangguan Asam Lambung / Maag'),
                'score' => $alert['score'] ?? $state?->last_modal_score ?? 0,
                'reasons' => $alert['reasons'] ?? ['Pola masih berada dalam fase pemantauan.'],
                'rule_ids' => $alert['rule_ids'] ?? [],
            ]);
        }

        // Ambil dokter online / siap konsultasi
        $onlineDoctors = Doctor::with('user')
            ->where('is_online', true)
            ->take(3)
            ->get();

        return view('student.home', compact(
            'user',
            'todayLog',
            'todayEvaluation',
            'habitInputOptions',
            'complaintEpisode',
            'habitComplaintDetails',
            'habitInfectionHints',
            'habitDurationBand',
            'habitRedFlags',
            'safetyBanner',
            'safetyBannerText',
            'safetyTexts',
            'displayAlerts',
            'historyLogs',
            'profile',
            'derived',
            'onlineDoctors'
        ));
    }
}
