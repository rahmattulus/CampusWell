<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BodyWeight;
use App\Models\CdsEvaluation;
use App\Services\CdsEvaluatorService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BodyWeightController extends Controller
{
    public function store(
        Request $request,
        CdsEvaluatorService $evaluator
    ): JsonResponse|RedirectResponse {
        $validated = $request->validate([
            'weight_kg' => ['required', 'numeric', 'min:1', 'max:400'],
            'recorded_on' => ['nullable', 'date', 'before_or_equal:today'],
        ], [
            'weight_kg.required' => 'Berat badan wajib diisi.',
            'recorded_on.before_or_equal' => 'Tanggal pencatatan tidak boleh di masa depan.',
        ]);

        $recordedOn = isset($validated['recorded_on'])
            ? Carbon::parse($validated['recorded_on'])->startOfDay()
            : Carbon::today();

        $result = DB::transaction(function () use ($request, $validated, $recordedOn, $evaluator): array {
            $weight = BodyWeight::updateOrCreate(
                [
                    'user_id' => $request->user()->id,
                    'recorded_on' => $recordedOn,
                ],
                ['weight_kg' => $validated['weight_kg']]
            );

            $baseline = BodyWeight::query()
                ->where('user_id', $request->user()->id)
                ->whereDate('recorded_on', '>=', $recordedOn->copy()->subDays(
                    (int) ($evaluator->safetyConfig()['weight_window_days'] ?? 180)
                ))
                ->whereDate('recorded_on', '<=', $recordedOn)
                ->orderBy('recorded_on')
                ->first();
            $dropPct = $baseline !== null && (float) $baseline->weight_kg > 0
                ? ((float) $baseline->weight_kg - (float) $weight->weight_kg)
                    / (float) $baseline->weight_kg * 100
                : 0;
            $threshold = (float) ($evaluator->safetyConfig()['weight_loss_pct'] ?? 5);
            $triggered = $dropPct >= $threshold;
            $safety = [
                'triggered' => $triggered,
                'urgency' => $triggered ? 'SEGERA' : null,
                'red_flags' => $triggered ? ['RF-05'] : [],
            ];

            $weight->safety = $triggered ? $safety : null;
            $weight->save();

            if ($triggered) {
                $evaluation = CdsEvaluation::query()
                    ->where('user_id', $request->user()->id)
                    ->whereDate('date', '<=', $recordedOn)
                    ->latest('date')
                    ->first();

                if ($evaluation !== null) {
                    $evaluation->update([
                        'final_level' => 'PERLU_PERHATIAN',
                        'safety' => $safety,
                        'ui' => array_merge($evaluation->ui ?? [], ['safety_screen' => true]),
                        'reasons' => array_values(array_unique([
                            ...($evaluation->reasons ?? []),
                            'Penurunan berat badan memenuhi ambang tanda bahaya.',
                        ])),
                    ]);
                }

                AuditLog::create([
                    'actor_id' => $request->user()->id,
                    'action' => 'SAFETY_RED_FLAG_TRIGGERED',
                    'object_type' => 'body_weights',
                    'object_id' => $weight->id,
                    'details' => [
                        'source' => 'body_weight',
                        'red_flags' => $safety['red_flags'],
                        'urgency' => $safety['urgency'],
                        'safety_screen_displayed' => true,
                    ],
                    'ip_address' => $request->ip(),
                    'created_at' => now(),
                ]);
            }

            return [
                'weight' => $weight,
                'drop_percentage' => $dropPct,
                'safety' => $safety,
            ];
        });

        /** @var BodyWeight $weight */
        $weight = $result['weight'];
        $safety = $result['safety'];
        $triggered = $safety['triggered'];
        $evaluation = [
            'safety' => $safety,
            'ui' => ['safety_screen' => $triggered],
        ];
        $payload = [
            'success' => true,
            'message' => $triggered
                ? 'Berat badan dicatat. Ikuti arahan keselamatan untuk tanda bahaya.'
                : 'Berat badan berhasil dicatat.',
            'weight_kg' => (float) $weight->weight_kg,
            'drop_percentage' => round($result['drop_percentage'], 1),
            'safety' => $safety,
            'safety_screen' => $triggered,
            'evaluation' => $evaluation,
        ];

        if ($request->expectsJson()) {
            return response()->json($payload);
        }

        $redirect = redirect()->back()->with(
            $triggered ? 'error' : 'success',
            $triggered
                ? 'Berat badan turun memenuhi ambang tanda bahaya. Ikuti arahan keselamatan.'
                : $payload['message']
        );

        if ($triggered) {
            $redirect->with('safety_evaluation', $evaluation);
        }

        return $redirect;
    }
}
