<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\HabitLog;
use App\Services\CdsEvaluatorService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HistoryController extends Controller
{
    public function index(Request $request, CdsEvaluatorService $evaluator): View
    {
        $user = $request->user();
        $range = in_array($request->query('range'), ['day', 'week', 'month'], true)
            ? (string) $request->query('range')
            : 'week';

        $today = Carbon::today();
        $startDate = match ($range) {
            'day' => $today->copy()->subDays(1),
            'month' => $today->copy()->subDays(29),
            default => $today->copy()->subDays(6),
        };

        $logs = HabitLog::with('evaluation')
            ->where('user_id', $user->id)
            ->whereDate('date', '>=', $startDate->toDateString())
            ->orderBy('date', 'desc')
            ->get();

        $chronological = $logs->reverse()->values();
        $count = $chronological->count();

        $avgSleep = $count > 0 ? round((float) $chronological->avg('sleep_hours'), 2) : 0.0;
        $avgMeal = $count > 0 ? round((float) $chronological->avg('meal_freq'), 1) : 0.0;
        $avgStress = $count > 0 ? round((float) $chronological->avg('stress_level'), 1) : 0.0;
        $avgFreshness = $count > 0 ? round((float) $chronological->avg('freshness'), 1) : 0.0;

        $sleepRange = $count > 0
            ? [
                'min' => (float) $chronological->min('sleep_hours'),
                'max' => (float) $chronological->max('sleep_hours'),
            ]
            : ['min' => 0.0, 'max' => 0.0];

        $sleepHoursWhole = (int) floor($avgSleep);
        $sleepMinutes = (int) round(($avgSleep - $sleepHoursWhole) * 60);
        if ($sleepMinutes === 60) {
            $sleepHoursWhole++;
            $sleepMinutes = 0;
        }

        $periodLabel = match ($range) {
            'day' => '2 hari terakhir',
            'month' => '30 hari terakhir',
            default => 'minggu ini',
        };

        $summarySentence = $count > 0
            ? "Tidurmu rata-rata {$sleepHoursWhole}j {$sleepMinutes}m {$periodLabel} dengan tingkat stres rata-rata {$avgStress}/5."
            : 'Belum ada catatan kebiasaan pada rentang waktu ini. Isi log harian pertamamu dari Beranda.';

        $chartPayload = [
            'labels' => $chronological->map(fn (HabitLog $log): string => Carbon::parse($log->date)->translatedFormat($range === 'month' ? 'd M' : 'D d'))->all(),
            'sleep' => $chronological->map(fn (HabitLog $log): float => (float) $log->sleep_hours)->all(),
            'freshness' => $chronological->map(fn (HabitLog $log): int => (int) $log->freshness)->all(),
            'meals' => $chronological->map(fn (HabitLog $log): int => (int) $log->meal_freq)->all(),
            'stress' => $chronological->map(fn (HabitLog $log): int => (int) $log->stress_level)->all(),
        ];

        $safetyTexts = $evaluator->safetyTexts();
        $logDetails = $logs->mapWithKeys(function (HabitLog $log) use ($safetyTexts, $today): array {
            $eval = $log->evaluation;
            $level = $eval?->final_level ?? 'NORMAL';
            $redFlagLabels = array_map(
                fn (string $rf): string => $safetyTexts['red_flag_labels'][$rf] ?? $rf,
                $log->red_flags ?? []
            );

            return [
                $log->id => [
                    'id' => $log->id,
                    'date_label' => Carbon::parse($log->date)->translatedFormat('l, d F Y'),
                    'is_today' => Carbon::parse($log->date)->isSameDay($today),
                    'sleep_hours' => (float) $log->sleep_hours,
                    'meal_freq' => (int) $log->meal_freq,
                    'food_categories' => $log->food_categories ?? [],
                    'late_eating_hours' => $log->late_eating_hours,
                    'stress_level' => (int) $log->stress_level,
                    'freshness' => (int) $log->freshness,
                    'complaints' => $log->complaints ?? [],
                    'severity' => $log->severity,
                    'daily_flags' => $log->daily_flags ?? [],
                    'complaint_detail' => $log->complaint_detail ?? [],
                    'red_flag_labels' => $redFlagLabels,
                    'final_level' => $level,
                    'fatigue_score' => $eval?->fatigue_score ?? 0,
                    'gastric_score' => $eval?->gastric_score ?? 0,
                    'alerts' => $eval?->alerts ?? [],
                ],
            ];
        });

        return view('student.history', [
            'range' => $range,
            'logs' => $logs,
            'avgSleep' => $avgSleep,
            'avgMeal' => $avgMeal,
            'avgStress' => $avgStress,
            'avgFreshness' => $avgFreshness,
            'sleepRange' => $sleepRange,
            'summarySentence' => $summarySentence,
            'chartPayload' => $chartPayload,
            'logDetails' => $logDetails,
        ]);
    }

    public function show(Request $request, HabitLog $habitLog, CdsEvaluatorService $evaluator): JsonResponse
    {
        abort_unless($habitLog->user_id === $request->user()->id, 404);

        $habitLog->loadMissing('evaluation');
        $safetyTexts = $evaluator->safetyTexts();

        return response()->json([
            'id' => $habitLog->id,
            'date' => Carbon::parse($habitLog->date)->toDateString(),
            'date_label' => Carbon::parse($habitLog->date)->translatedFormat('l, d F Y'),
            'is_read_only' => ! Carbon::parse($habitLog->date)->isToday(),
            'sleep_hours' => (float) $habitLog->sleep_hours,
            'meal_freq' => (int) $habitLog->meal_freq,
            'food_categories' => $habitLog->food_categories ?? [],
            'late_eating_hours' => $habitLog->late_eating_hours,
            'stress_level' => (int) $habitLog->stress_level,
            'freshness' => (int) $habitLog->freshness,
            'complaints' => $habitLog->complaints ?? [],
            'severity' => $habitLog->severity,
            'daily_flags' => $habitLog->daily_flags ?? [],
            'complaint_detail' => $habitLog->complaint_detail ?? [],
            'red_flags' => array_map(
                fn (string $rf): string => $safetyTexts['red_flag_labels'][$rf] ?? $rf,
                $habitLog->red_flags ?? []
            ),
            'evaluation' => [
                'final_level' => $habitLog->evaluation?->final_level ?? 'NORMAL',
                'fatigue_score' => $habitLog->evaluation?->fatigue_score ?? 0,
                'gastric_score' => $habitLog->evaluation?->gastric_score ?? 0,
                'alerts' => $habitLog->evaluation?->alerts ?? [],
            ],
        ]);
    }
}
