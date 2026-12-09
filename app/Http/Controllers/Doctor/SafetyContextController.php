<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\ConsultTicket;
use App\Services\CdsEvaluatorService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class SafetyContextController extends Controller
{
    public function index(Request $request): View
    {
        $tickets = ConsultTicket::query()
            ->where('doctor_id', $request->user()->id)
            ->whereIn('status', ['requested', 'accepted', 'active'])
            ->orderByDesc('requested_at')
            ->get(['id', 'ticket_number', 'status', 'requested_at']);

        return view('doctor.consultation', compact('tickets'));
    }

    public function show(
        Request $request,
        ConsultTicket $ticket,
        CdsEvaluatorService $evaluator
    ): View {
        abort_unless($ticket->doctor_id === $request->user()->id, 404);

        $safetyContext = null;

        if ($ticket->consent_share_data) {
            $ticket->loadMissing(['student', 'evaluation.habitLog']);
            $safety = $ticket->evaluation?->safety;

            if (is_array($safety) && ($safety['triggered'] ?? false)) {
                $safetyContext = [
                    'date' => $ticket->evaluation->date->toDateString(),
                    'safety' => $safety,
                    'complaint_detail' => $ticket->evaluation->habitLog?->complaint_detail ?? [],
                ];

                AuditLog::create([
                    'actor_id' => $request->user()->id,
                    'action' => 'SAFETY_CONTEXT_VIEWED_BY_DOCTOR',
                    'object_type' => 'consult_tickets',
                    'object_id' => $ticket->id,
                    'details' => [
                        'evaluation_id' => $ticket->evaluation_id,
                        'urgency' => $safety['urgency'] ?? null,
                    ],
                    'ip_address' => $request->ip(),
                    'created_at' => now(),
                ]);
            }
        }

        return view('doctor.consultation', [
            'ticket' => $ticket,
            'safetyContext' => $safetyContext,
            'safetyTexts' => $evaluator->safetyTexts(),
        ]);
    }
}
