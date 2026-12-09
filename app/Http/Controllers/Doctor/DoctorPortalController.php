<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\AuditLog;
use App\Models\CdsCase;
use App\Models\ChatMessage;
use App\Models\ConsultTicket;
use App\Models\HabitLog;
use App\Models\MedicalRecord;
use App\Models\User;
use App\Services\CbrMatcherService;
use App\Services\CdsEvaluatorService;
use App\Services\TicketLifecycleService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DoctorPortalController extends Controller
{
    public function dashboard(Request $request, TicketLifecycleService $lifecycle): View
    {
        $doctorUser = $request->user();
        $lifecycle->expireStaleTickets();

        $pendingQueue = ConsultTicket::with(['student:id,name,nim', 'evaluation'])
            ->where('doctor_id', $doctorUser->id)
            ->where('status', 'requested')
            ->get()
            ->sortByDesc(fn (ConsultTicket $t): array => [
                ($t->evaluation?->safety['triggered'] ?? false) ? 2 : (($t->evaluation?->final_level === 'PERLU_PERHATIAN') ? 1 : 0),
                -($t->requested_at?->timestamp ?? 0),
            ])
            ->values();

        $activeSessions = ConsultTicket::with(['student:id,name,nim', 'messages'])
            ->where('doctor_id', $doctorUser->id)
            ->whereIn('status', ['accepted', 'active'])
            ->orderByDesc('accepted_at')
            ->get();

        $completedTodayCount = ConsultTicket::query()
            ->where('doctor_id', $doctorUser->id)
            ->where('status', 'closed')
            ->whereDate('closed_at', today())
            ->count();

        $riskQueueCount = $pendingQueue
            ->filter(fn (ConsultTicket $t): bool => $t->evaluation?->final_level === 'PERLU_PERHATIAN')
            ->count();

        return view('doctor.dashboard', [
            'doctorProfile' => $doctorUser->doctorProfile,
            'pendingCount' => $pendingQueue->count(),
            'activeCount' => $activeSessions->count(),
            'completedTodayCount' => $completedTodayCount,
            'riskQueueCount' => $riskQueueCount,
            'topPending' => $pendingQueue->take(5),
            'activeSessions' => $activeSessions,
        ]);
    }

    public function requests(
        Request $request,
        TicketLifecycleService $lifecycle,
        CdsEvaluatorService $evaluator
    ): View {
        $doctorUser = $request->user();
        $lifecycle->expireStaleTickets();
        $filter = $request->query('filter', 'all');

        $tickets = ConsultTicket::with(['student:id,name,nim', 'evaluation.habitLog'])
            ->where('doctor_id', $doctorUser->id)
            ->where('status', 'requested')
            ->get()
            ->filter(function (ConsultTicket $ticket) use ($filter): bool {
                if ($filter === 'risk') {
                    return $ticket->evaluation?->final_level === 'PERLU_PERHATIAN';
                }

                return true;
            });

        $tickets = $filter === 'oldest'
            ? $tickets->sortBy('requested_at')->values()
            : $tickets->sortByDesc(fn (ConsultTicket $t): array => [
                ($t->evaluation?->safety['triggered'] ?? false) ? 2 : (($t->evaluation?->final_level === 'PERLU_PERHATIAN') ? 1 : 0),
                -($t->requested_at?->timestamp ?? 0),
            ])->values();

        return view('doctor.requests', [
            'tickets' => $tickets,
            'filter' => $filter,
            'safetyTexts' => $evaluator->safetyTexts(),
        ]);
    }

    public function acceptRequest(Request $request, ConsultTicket $ticket): RedirectResponse
    {
        abort_unless($ticket->doctor_id === $request->user()->id, 404);

        if ($ticket->status !== 'requested') {
            return back()->with('info', 'Tiket ini sudah diproses sebelumnya.');
        }

        $ticket->update([
            'status' => 'active',
            'accepted_at' => now(),
        ]);

        AppNotification::create([
            'user_id' => $ticket->student_id,
            'type' => 'ticket_accepted',
            'title' => 'Konsultasi Diterima Dokter',
            'body' => "{$request->user()->name} telah membuka ruang chat untuk {$ticket->ticket_number}.",
            'action_url' => route('student.consultations.show', $ticket, false),
        ]);

        return redirect()->route('doctor.consultation.show', $ticket)->with('success', 'Sesi konsultasi dibuka.');
    }

    public function declineRequest(Request $request, ConsultTicket $ticket): RedirectResponse
    {
        abort_unless($ticket->doctor_id === $request->user()->id, 404);

        if ($ticket->status !== 'requested') {
            return back()->with('info', 'Tiket ini sudah tidak berstatus menunggu.');
        }

        $validated = $request->validate([
            'decline_reason' => ['required', 'string', 'min:3', 'max:255'],
        ], [
            'decline_reason.required' => 'Alasan singkat wajib diisi saat menolak atau mengalihkan tiket.',
        ]);

        $ticket->update([
            'status' => 'declined',
            'decline_reason' => trim($validated['decline_reason']),
        ]);

        AppNotification::create([
            'user_id' => $ticket->student_id,
            'type' => 'ticket_declined',
            'title' => 'Permintaan Konsultasi Dialihkan',
            'body' => "Tiket {$ticket->ticket_number} belum dapat diterima: {$ticket->decline_reason}. Silakan pilih dokter lain.",
            'action_url' => route('student.consultation', ['list' => 1], false),
        ]);

        return back()->with('success', 'Permintaan telah ditolak/dialihkan dengan alasan tercatat.');
    }

    public function consultation(
        Request $request,
        CdsEvaluatorService $evaluator,
        ?ConsultTicket $ticket = null
    ): View {
        $doctorUser = $request->user();

        $sessions = ConsultTicket::with(['student:id,name,nim', 'evaluation', 'messages'])
            ->where('doctor_id', $doctorUser->id)
            ->whereIn('status', ['accepted', 'active', 'closed'])
            ->orderByDesc('accepted_at')
            ->orderByDesc('id')
            ->get();

        if ($ticket === null) {
            $ticket = $sessions->firstWhere('status', 'active')
                ?? $sessions->firstWhere('status', 'accepted')
                ?? $sessions->first();
        } else {
            abort_unless($ticket->doctor_id === $doctorUser->id, 404);
        }

        $safetyContext = null;
        $habitLogs7Days = collect();
        $patientProfile = null;
        $previousRecords = collect();

        if ($ticket !== null) {
            $ticket->loadMissing(['student.profile', 'evaluation.habitLog', 'medicalRecord', 'messages.sender']);

            ChatMessage::query()
                ->where('ticket_id', $ticket->id)
                ->where('sender_id', '!=', $doctorUser->id)
                ->where('is_read', false)
                ->update(['is_read' => true]);

            if ($ticket->consent_share_data) {
                $habitLogs7Days = HabitLog::query()
                    ->where('user_id', $ticket->student_id)
                    ->orderByDesc('date')
                    ->limit(7)
                    ->get()
                    ->reverse()
                    ->values();

                $safety = $ticket->evaluation?->safety;
                if (is_array($safety) && ($safety['triggered'] ?? false)) {
                    $safetyContext = [
                        'date' => $ticket->evaluation->date->toDateString(),
                        'safety' => $safety,
                        'complaint_detail' => $ticket->evaluation->habitLog?->complaint_detail ?? [],
                    ];

                    AuditLog::create([
                        'actor_id' => $doctorUser->id,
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

                $previousRecords = MedicalRecord::query()
                    ->where('student_id', $ticket->student_id)
                    ->where('doctor_id', $doctorUser->id)
                    ->latest()
                    ->limit(5)
                    ->get();
            }

            if ($ticket->consent_share_profile) {
                $patientProfile = $ticket->student?->profile;
            }
        }

        return view('doctor.consultation', [
            'sessions' => $sessions,
            'ticket' => $ticket,
            'safetyContext' => $safetyContext,
            'habitLogs7Days' => $habitLogs7Days,
            'patientProfile' => $patientProfile,
            'previousRecords' => $previousRecords,
            'safetyTexts' => $evaluator->safetyTexts(),
        ]);
    }

    public function messagesJson(Request $request, ConsultTicket $ticket): JsonResponse
    {
        abort_unless($ticket->doctor_id === $request->user()->id, 404);
        $ticket->refresh();

        ChatMessage::query()
            ->where('ticket_id', $ticket->id)
            ->where('sender_id', '!=', $request->user()->id)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        $afterId = $request->integer('after_id', 0);
        $messages = ChatMessage::with('sender:id,name,role')
            ->where('ticket_id', $ticket->id)
            ->when($afterId > 0, fn ($q) => $q->where('id', '>', $afterId))
            ->orderBy('id', 'asc')
            ->get()
            ->map(fn (ChatMessage $m): array => [
                'id' => $m->id,
                'sender_id' => $m->sender_id,
                'sender_name' => $m->sender?->name ?? 'Pengguna',
                'is_mine' => $m->sender_id === $request->user()->id,
                'message' => $m->message,
                'is_read' => (bool) $m->is_read,
                'time' => $m->created_at?->format('H:i') ?? '',
            ]);

        return response()->json([
            'status' => $ticket->status,
            'messages' => $messages,
        ]);
    }

    public function sendMessage(Request $request, ConsultTicket $ticket): JsonResponse
    {
        abort_unless($ticket->doctor_id === $request->user()->id, 404);

        if (! in_array($ticket->status, ['accepted', 'active'], true)) {
            return response()->json(['success' => false, 'message' => 'Sesi sudah ditutup.'], 422);
        }

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
        ]);

        if ($ticket->status === 'accepted') {
            $ticket->update(['status' => 'active']);
        }

        $msg = ChatMessage::create([
            'ticket_id' => $ticket->id,
            'sender_id' => $request->user()->id,
            'message' => trim($validated['message']),
            'is_read' => false,
            'created_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => [
                'id' => $msg->id,
                'sender_id' => $msg->sender_id,
                'sender_name' => $request->user()->name,
                'is_mine' => true,
                'message' => $msg->message,
                'is_read' => false,
                'time' => $msg->created_at->format('H:i'),
            ],
        ]);
    }

    public function closeSession(
        Request $request,
        ConsultTicket $ticket,
        CbrMatcherService $cbrMatcher,
        CdsEvaluatorService $evaluator
    ): RedirectResponse {
        abort_unless($ticket->doctor_id === $request->user()->id, 404);

        if ($ticket->status === 'closed') {
            return back()->with('info', 'Sesi ini sudah ditutup.');
        }

        $validated = $request->validate([
            'final_diagnosis' => ['required', 'string', 'max:255'],
            'clinical_notes' => ['required', 'string', 'max:3000'],
            'referral_action' => ['required', 'in:Edukasi mandiri,Kontrol ulang,Rujuk ke klinik'],
            'recommendations' => ['nullable', 'string', 'max:2000'],
            'follow_up_date' => ['nullable', 'date'],
            'learning_flag' => ['sometimes', 'boolean'],
        ], [
            'final_diagnosis.required' => 'Diagnosis atau penilaian akhir wajib diisi.',
            'clinical_notes.required' => 'Catatan medis wajib diisi.',
        ]);

        $learningFlag = (bool) ($validated['learning_flag'] ?? false);

        DB::transaction(function () use ($ticket, $validated, $learningFlag, $request, $cbrMatcher): void {
            $record = MedicalRecord::create([
                'ticket_id' => $ticket->id,
                'doctor_id' => $request->user()->id,
                'student_id' => $ticket->student_id,
                'final_diagnosis' => trim($validated['final_diagnosis']),
                'clinical_notes' => trim($validated['clinical_notes']),
                'recommendations' => $validated['recommendations'] ?? null,
                'referral_action' => $validated['referral_action'],
                'follow_up_date' => $validated['follow_up_date'] ?? null,
                'learning_flag' => $learningFlag,
            ]);

            $ticket->update([
                'status' => 'closed',
                'closed_at' => now(),
            ]);

            if ($learningFlag) {
                $logs = HabitLog::query()
                    ->where('user_id', $ticket->student_id)
                    ->orderByDesc('date')
                    ->limit(7)
                    ->get()
                    ->reverse()
                    ->values()
                    ->all();

                $vector = $cbrMatcher->buildFeatureVector($logs);
                $outcome = $ticket->evaluation?->final_level ?? 'PERLU_PERHATIAN';

                CdsCase::create([
                    'case_id' => 'CASE-'.strtoupper(substr(bin2hex(random_bytes(4)), 0, 8)),
                    'source' => 'consultation',
                    'status' => 'pending_review',
                    'features' => $vector,
                    'outcome' => in_array($outcome, ['NORMAL', 'PERHATIAN_MANDIRI', 'PERLU_PERHATIAN'], true)
                        ? $outcome
                        : 'PERLU_PERHATIAN',
                    'expert_label' => trim($validated['final_diagnosis']),
                    'rules_version' => '2.2.0',
                ]);
            }

            AppNotification::create([
                'user_id' => $ticket->student_id,
                'type' => 'ticket_closed',
                'title' => 'Sesi Konsultasi Selesai',
                'body' => "Dokter telah menutup sesi {$ticket->ticket_number}. Lihat catatan dan rekomendasi di riwayat konsultasi.",
                'action_url' => route('student.consultations.history', ['ticket_id' => $ticket->id], false),
            ]);

            AuditLog::create([
                'actor_id' => $request->user()->id,
                'action' => 'MEDICAL_RECORD_CREATED_SESSION_CLOSED',
                'object_type' => 'medical_records',
                'object_id' => $record->id,
                'details' => [
                    'ticket_id' => $ticket->id,
                    'student_id' => $ticket->student_id,
                    'learning_flag' => $learningFlag,
                ],
                'ip_address' => $request->ip(),
                'created_at' => now(),
            ]);
        });

        return redirect()->route('doctor.consultation.show', $ticket)
            ->with('success', 'Sesi ditutup dan rekam medis berhasil disimpan.');
    }

    public function patients(Request $request): View
    {
        $doctorId = $request->user()->id;
        $search = trim((string) $request->query('q', ''));
        $selectedStudentId = $request->integer('student_id');

        // RBAC ketat: hanya mahasiswa yang pernah memiliki tiket dengan dokter ini
        $studentIds = ConsultTicket::query()
            ->where('doctor_id', $doctorId)
            ->distinct()
            ->pluck('student_id');

        $patients = User::query()
            ->whereIn('id', $studentIds)
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($inner) use ($search): void {
                    $inner->where('name', 'like', "%{$search}%")
                        ->orWhere('nim', 'like', "%{$search}%");
                });
            })
            ->withCount(['studentTickets as sessions_count' => fn ($q) => $q->where('doctor_id', $doctorId)])
            ->orderBy('name')
            ->get();

        $selectedPatient = null;
        $patientTickets = collect();
        $patientRecords = collect();
        $patientHabits = collect();
        $patientProfile = null;

        if ($selectedStudentId > 0) {
            abort_unless($studentIds->contains($selectedStudentId), 403);
            $selectedPatient = User::with('profile')->findOrFail($selectedStudentId);
            $patientTickets = ConsultTicket::with('evaluation')
                ->where('doctor_id', $doctorId)
                ->where('student_id', $selectedStudentId)
                ->latest('requested_at')
                ->get();
            $patientRecords = MedicalRecord::query()
                ->where('doctor_id', $doctorId)
                ->where('student_id', $selectedStudentId)
                ->latest()
                ->get();

            $hasDataConsent = $patientTickets->contains('consent_share_data', true);
            $hasProfileConsent = $patientTickets->contains('consent_share_profile', true);

            if ($hasDataConsent) {
                $patientHabits = HabitLog::with('evaluation')
                    ->where('user_id', $selectedStudentId)
                    ->orderByDesc('date')
                    ->limit(30)
                    ->get();
            }

            if ($hasProfileConsent) {
                $patientProfile = $selectedPatient->profile;
            }

            AuditLog::create([
                'actor_id' => $doctorId,
                'action' => 'MEDICAL_RECORD_ACCESSED_BY_DOCTOR',
                'object_type' => 'users',
                'object_id' => $selectedStudentId,
                'details' => ['student_id' => $selectedStudentId],
                'ip_address' => $request->ip(),
                'created_at' => now(),
            ]);
        }

        return view('doctor.patients', [
            'patients' => $patients,
            'search' => $search,
            'selectedPatient' => $selectedPatient,
            'patientTickets' => $patientTickets,
            'patientRecords' => $patientRecords,
            'patientHabits' => $patientHabits,
            'patientProfile' => $patientProfile,
        ]);
    }

    public function schedule(Request $request): View
    {
        return view('doctor.schedule', [
            'doctorProfile' => $request->user()->doctorProfile,
        ]);
    }

    public function toggleStatus(Request $request): RedirectResponse
    {
        $doctor = $request->user()->doctorProfile;
        if ($doctor !== null) {
            $doctor->update(['is_online' => ! $doctor->is_online]);
        }

        return back()->with('success', 'Status ketersediaan diperbarui.');
    }

    public function updateSchedule(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'practice_schedule' => ['required', 'string', 'max:255'],
            'auto_offline' => ['sometimes', 'boolean'],
        ]);

        $doctor = $request->user()->doctorProfile;
        if ($doctor !== null) {
            $doctor->update([
                'practice_schedule' => trim($validated['practice_schedule']),
                'auto_offline' => (bool) ($validated['auto_offline'] ?? false),
            ]);
        }

        return back()->with('success', 'Jadwal praktik diperbarui.');
    }

    public function cases(Request $request): View
    {
        $pendingCases = CdsCase::query()
            ->where('status', 'pending_review')
            ->latest()
            ->get();

        $approvedCount = CdsCase::query()
            ->where('status', 'approved')
            ->count();

        return view('doctor.cases', [
            'pendingCases' => $pendingCases,
            'approvedCount' => $approvedCount,
        ]);
    }

    public function reviewCase(Request $request, CdsCase $cdsCase): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'expert_label' => ['nullable', 'string', 'max:50'],
        ]);

        $cdsCase->update([
            'status' => $validated['decision'],
            'expert_label' => $validated['expert_label'] ?: $cdsCase->expert_label,
            'validated_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Status kasus CBR berhasil diperbarui.');
    }
}
