<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\HabitLog;
use App\Models\WeeklyCheckin;
use App\Services\CdsEvaluationUpdaterService;
use App\Services\CdsEvaluatorService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class WeeklyCheckinController extends Controller
{
    public function store(
        Request $request,
        CdsEvaluatorService $evaluator,
        CdsEvaluationUpdaterService $updater
    ): JsonResponse|RedirectResponse {
        $validated = $request->validate([
            'interference' => ['required', 'in:0,1-2,>=3'],
            'otc_use' => ['required', 'in:Tidak,Kadang,Rutin'],
            'otc_improved' => ['nullable', 'in:Ya,Belum,Tidak'],
            'phq2' => ['prohibited'],
            'gad2' => ['prohibited'],
        ], [
            'interference.required' => 'Pilih seberapa sering keluhan mengganggu aktivitas.',
            'otc_use.required' => 'Pilih pemakaian obat maag bebas.',
            'phq2.prohibited' => 'PHQ-2 belum dapat diisi karena instrumen tervalidasi belum dikonfigurasi.',
            'gad2.prohibited' => 'GAD-2 belum dapat diisi karena instrumen tervalidasi belum dikonfigurasi.',
        ]);

        if ($validated['otc_use'] === 'Rutin' && ! isset($validated['otc_improved'])) {
            throw ValidationException::withMessages([
                'otc_improved' => 'Pilih apakah keluhan membaik saat obat maag bebas dipakai rutin.',
            ]);
        }

        $weekStart = Carbon::today()->startOfWeek(Carbon::MONDAY);
        $weeklyCheckin = WeeklyCheckin::updateOrCreate(
            [
                'user_id' => $request->user()->id,
                'week_start' => $weekStart,
            ],
            [
                'interference' => $validated['interference'],
                'otc_use' => $validated['otc_use'],
                'otc_improved' => $validated['otc_improved'] ?? null,
                'phq2' => null,
                'gad2' => null,
            ]
        );

        $todayLog = HabitLog::query()
            ->where('user_id', $request->user()->id)
            ->whereDate('date', Carbon::today())
            ->first();
        $weeklyData = [
            'interference' => $weeklyCheckin->interference,
            'otc_use' => $weeklyCheckin->otc_use,
            'otc_improved' => $weeklyCheckin->otc_improved,
            'phq2' => null,
            'gad2' => null,
        ];
        $evaluation = $todayLog
            ? $updater->update($request->user(), $todayLog, $weeklyData, $request)
            : $evaluator->evaluate([
                'date' => Carbon::today()->toDateString(),
                'sleep_hours' => 7,
                'meal_freq' => 3,
                'food_categories' => ['Netral'],
                'late_eating_hours' => 3,
                'stress_level' => 2,
                'complaints' => ['tidak_ada'],
                'freshness' => 4,
            ], [], $request->user()->profile, $weeklyData);

        $payload = [
            'success' => true,
            'message' => 'Check-in mingguan berhasil disimpan.',
            'evaluation' => $evaluation,
            'counseling_referral' => $evaluation['counseling_referral'],
        ];

        if ($request->expectsJson()) {
            return response()->json($payload);
        }

        return redirect()
            ->back()
            ->with('success', $payload['message'])
            ->with('counseling_referral', $evaluation['counseling_referral']);
    }

    public function snooze(Request $request): JsonResponse
    {
        $request->session()->put(
            'weekly_checkin_snooze_until',
            Carbon::today()->addDays(3)->toDateString()
        );

        return response()->json([
            'success' => true,
            'message' => 'Check-in mingguan ditunda selama 3 hari.',
        ]);
    }
}
