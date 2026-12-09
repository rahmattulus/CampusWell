<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\AuditLog;
use App\Models\CdsEvaluation;
use App\Models\ChatMessage;
use App\Models\ConsultTicket;
use App\Models\Doctor;
use App\Models\HabitLog;
use App\Services\CdsEvaluatorService;
use App\Services\TicketLifecycleService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ConsultationController extends Controller
{
    public function index(
        Request $request,
        TicketLifecycleService $lifecycle,
        CdsEvaluatorService $evaluator
    ): View|RedirectResponse {
        $user = $request->user();
        $lifecycle->expireStaleTickets($user);

        // Jika sudah ada tiket aktif / menunggu, langsung arahkan ke statusnya kecuali diminta lihat daftar
        $activeTicket = ConsultTicket::with(['doctor.doctorProfile', 'evaluation'])
            ->where('student_id', $user->id)
            ->whereIn('status', ['requested', 'accepted', 'active'])
            ->latest('requested_at')
            ->first();

        if ($activeTicket !== null && ! $request->boolean('list')) {
            if ($activeTicket->status === 'requested') {
                return redirect()->route('student.consultations.waiting', $activeTicket);
            }

            return redirect()->route('student.consultations.show', $activeTicket);
        }

        $doctors = Doctor::with('user')
            ->whereHas('user', fn ($q) => $q->where('is_active', true))
            ->orderByDesc('is_online')
            ->get();

        $evaluation = null;
        $evalId = $request->integer('evaluation_id');
        if ($evalId > 0) {
            $evaluation = CdsEvaluation::query()
                ->where('user_id', $user->id)
                ->find($evalId);
        }

        if ($evaluation === null) {
            $evaluation = CdsEvaluation::query()
                ->where('user_id', $user->id)
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->first();
        }

        $source = ($request->query('source') === 'alert' || $request->filled('alert') || $evalId > 0) ? 'alert' : 'menu';
        $habitLogs = HabitLog::query()
            ->where('user_id', $user->id)
            ->orderByDesc('date')
            ->limit(7)
            ->get();

        $pastTickets = ConsultTicket::with(['doctor', 'medicalRecord'])
            ->where('student_id', $user->id)
            ->whereIn('status', ['closed', 'declined', 'expired'])
            ->latest('requested_at')
            ->limit(5)
            ->get();

        return view('student.consultation', [
            'doctors' => $doctors,
            'activeTicket' => $activeTicket,
            'evaluation' => $evaluation,
            'source' => $source,
            'habitCount' => $habitLogs->count(),
            'pastTickets' => $pastTickets,
            'safetyTexts' => $evaluator->safetyTexts(),
        ]);
    }

    public function store(Request $request, TicketLifecycleService $lifecycle): RedirectResponse
    {
        $user = $request->user();
        $lifecycle->expireStaleTickets($user);

        $validated = $request->validate([
            'doctor_id' => ['required', 'integer', 'exists:users,id'],
            'source' => ['nullable', 'in:menu,alert'],
            'evaluation_id' => ['nullable', 'integer'],
            'consent_share_data' => ['accepted'],
            'consent_share_profile' => ['sometimes', 'boolean'],
            'complaint_note' => ['nullable', 'string', 'max:500'],
        ], [
            'consent_share_data.accepted' => 'Persetujuan berbagi ringkasan 7 hari dan skrining CDS wajib dicentang sebelum konsultasi.',
        ]);

        $doctor = Doctor::with('user')
            ->where('user_id', $validated['doctor_id'])
            ->whereHas('user', fn ($q) => $q->where('role', 'doctor')->where('is_active', true))
            ->firstOrFail();

        $existingActive = ConsultTicket::query()
            ->where('student_id', $user->id)
            ->whereIn('status', ['requested', 'accepted', 'active'])
            ->first();

        if ($existingActive !== null) {
            return redirect()
                ->route(
                    $existingActive->status === 'requested'
                        ? 'student.consultations.waiting'
                        : 'student.consultations.show',
                    $existingActive
                )
                ->with('info', 'Kamu sudah memiliki satu tiket konsultasi yang aktif.');
        }

        $evaluationId = null;
        if (! empty($validated['evaluation_id'])) {
            $eval = CdsEvaluation::query()
                ->where('user_id', $user->id)
                ->find($validated['evaluation_id']);
            $evaluationId = $eval?->id;
        }

        if ($evaluationId === null) {
            $evaluationId = CdsEvaluation::query()
                ->where('user_id', $user->id)
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->value('id');
        }

        $ticket = DB::transaction(function () use ($user, $doctor, $validated, $evaluationId, $lifecycle, $request): ConsultTicket {
            $now = now();
            $ticketNumber = 'TKT-'.$now->format('Ymd').'-'.strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));

            $created = ConsultTicket::create([
                'ticket_number' => $ticketNumber,
                'student_id' => $user->id,
                'doctor_id' => $doctor->user_id,
                'evaluation_id' => $evaluationId,
                'source' => $validated['source'] ?? ($evaluationId ? 'alert' : 'menu'),
                'status' => 'requested',
                'consent_share_data' => true,
                'consent_share_profile' => (bool) ($validated['consent_share_profile'] ?? false),
                'complaint_note' => $validated['complaint_note'] ?? null,
                'requested_at' => $now,
                'expired_at' => $lifecycle->computeExpiryForDoctor($doctor, $now),
            ]);

            AppNotification::create([
                'user_id' => $doctor->user_id,
                'type' => 'ticket_requested',
                'title' => 'Permintaan Konsultasi Baru',
                'body' => "{$user->name} ({$user->nim}) mengajukan konsultasi ({$ticketNumber}).",
                'action_url' => route('doctor.requests', [], false),
            ]);

            AuditLog::create([
                'actor_id' => $user->id,
                'action' => 'CONSULT_TICKET_CREATED',
                'object_type' => 'consult_tickets',
                'object_id' => $created->id,
                'details' => [
                    'ticket_number' => $ticketNumber,
                    'doctor_id' => $doctor->user_id,
                    'source' => $created->source,
                    'consent_share_data' => $created->consent_share_data,
                    'consent_share_profile' => $created->consent_share_profile,
                ],
                'ip_address' => $request->ip(),
                'created_at' => $now,
            ]);

            return $created;
        });

        return redirect()->route('student.consultations.waiting', $ticket);
    }

    public function waiting(Request $request, ConsultTicket $ticket, TicketLifecycleService $lifecycle): View|RedirectResponse
    {
        abort_unless($ticket->student_id === $request->user()->id, 404);
        $lifecycle->expireStaleTickets($request->user());
        $ticket->refresh()->loadMissing('doctor.doctorProfile');

        if (in_array($ticket->status, ['accepted', 'active', 'closed'], true)) {
            return redirect()->route('student.consultations.show', $ticket);
        }

        return view('student.consultation-waiting', [
            'ticket' => $ticket,
        ]);
    }

    public function statusJson(Request $request, ConsultTicket $ticket, TicketLifecycleService $lifecycle): JsonResponse
    {
        abort_unless($ticket->student_id === $request->user()->id, 404);
        $lifecycle->expireStaleTickets($request->user());
        $ticket->refresh();

        $redirectUrl = null;
        if (in_array($ticket->status, ['accepted', 'active'], true)) {
            $redirectUrl = route('student.consultations.show', $ticket);
        }

        return response()->json([
            'status' => $ticket->status,
            'decline_reason' => $ticket->decline_reason,
            'expired_at' => $ticket->expired_at?->toIso8601String(),
            'redirect_url' => $redirectUrl,
        ]);
    }

    public function show(
        Request $request,
        ConsultTicket $ticket,
        CdsEvaluatorService $evaluator
    ): View|RedirectResponse {
        abort_unless($ticket->student_id === $request->user()->id, 404);

        if ($ticket->status === 'requested') {
            return redirect()->route('student.consultations.waiting', $ticket);
        }

        $ticket->loadMissing(['doctor.doctorProfile', 'evaluation.habitLog', 'medicalRecord', 'messages.sender']);

        // Tandai pesan dari dokter sebagai dibaca
        ChatMessage::query()
            ->where('ticket_id', $ticket->id)
            ->where('sender_id', '!=', $request->user()->id)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        $habitLogs7Days = HabitLog::query()
            ->where('user_id', $request->user()->id)
            ->orderByDesc('date')
            ->limit(7)
            ->get()
            ->reverse()
            ->values();

        return view('student.consultation-chat', [
            'ticket' => $ticket,
            'habitLogs7Days' => $habitLogs7Days,
            'safetyTexts' => $evaluator->safetyTexts(),
        ]);
    }

    public function messagesJson(Request $request, ConsultTicket $ticket): JsonResponse
    {
        abort_unless($ticket->student_id === $request->user()->id, 404);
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
            'doctor_online' => (bool) ($ticket->doctor?->doctorProfile?->is_online ?? false),
            'messages' => $messages,
        ]);
    }

    public function sendMessage(Request $request, ConsultTicket $ticket): JsonResponse
    {
        abort_unless($ticket->student_id === $request->user()->id, 404);

        if (! in_array($ticket->status, ['accepted', 'active'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi chat sudah tidak aktif.',
            ], 422);
        }

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
        ], [
            'message.required' => 'Pesan tidak boleh kosong.',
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

    public function history(Request $request): View
    {
        $tickets = ConsultTicket::with(['doctor.doctorProfile', 'medicalRecord', 'evaluation'])
            ->where('student_id', $request->user()->id)
            ->latest('requested_at')
            ->get();

        $selectedId = $request->integer('ticket_id');
        $selectedTicket = $selectedId > 0
            ? $tickets->firstWhere('id', $selectedId)
            : $tickets->first();

        if ($selectedTicket !== null) {
            $selectedTicket->loadMissing(['messages.sender', 'medicalRecord']);
        }

        return view('student.consultation-history', [
            'tickets' => $tickets,
            'selectedTicket' => $selectedTicket,
        ]);
    }

    public function notifications(Request $request): View
    {
        $notifications = AppNotification::query()
            ->where('user_id', $request->user()->id)
            ->latest()
            ->limit(50)
            ->get();

        return view('student.notifications', [
            'notifications' => $notifications,
        ]);
    }

    public function markNotificationsRead(Request $request): RedirectResponse
    {
        AppNotification::query()
            ->where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
