<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CdsCase;
use App\Models\ChatMessage;
use App\Models\ConsultTicket;
use App\Models\HabitLog;
use App\Models\MedicalRecord;
use App\Services\CbrMatcherService;
use App\Services\CdsEvaluatorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ConsultationController extends Controller
{
    public function messages(Request $request, ConsultTicket $ticket): JsonResponse
    {
        $doctorUser = $request->user();
        abort_unless($ticket->doctor_id === $doctorUser->id, 403);

        // Tandai pesan baru dari mahasiswa sebagai dibaca
        $ticket->messages()
            ->where('sender_id', '!=', $doctorUser->id)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        $afterId = (int) $request->query('after_id', 0);

        $newMessages = $ticket->messages()
            ->with('sender:id,name,role')
            ->when($afterId > 0, fn ($q) => $q->where('id', '>', $afterId))
            ->get()
            ->map(fn (ChatMessage $msg) => [
                'id' => $msg->id,
                'is_me' => $msg->sender_id === $doctorUser->id,
                'sender_name' => $msg->sender?->name ?? 'Pengguna',
                'message' => $msg->message,
                'time' => $msg->created_at?->format('H:i') ?? '',
            ]);

        return response()->json([
            'status' => $ticket->status,
            'messages' => $newMessages,
        ]);
    }

    public function sendMessage(Request $request, ConsultTicket $ticket): JsonResponse|RedirectResponse
    {
        $doctorUser = $request->user();
        abort_unless($ticket->doctor_id === $doctorUser->id, 403);

        if (! in_array($ticket->status, ['accepted', 'active'], true)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Sesi konsultasi belum aktif.'], 422);
            }

            return back()->with('error', 'Sesi konsultasi belum aktif.');
        }

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
        ], [
            'message.required' => 'Pesan tidak boleh kosong.',
        ]);

        $chatMessage = DB::transaction(function () use ($ticket, $doctorUser, $validated): ChatMessage {
            $lockedTicket = ConsultTicket::query()
                ->whereKey($ticket->id)
                ->whereIn('status', ['accepted', 'active'])
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedTicket->status === 'accepted') {
                $lockedTicket->update(['status' => 'active']);
            }

            return ChatMessage::create([
                'ticket_id' => $lockedTicket->id,
                'sender_id' => $doctorUser->id,
                'message' => trim($validated['message']),
                'is_read' => false,
                'created_at' => now(),
            ]);
        });

        if ($request->expectsJson()) {
            return response()->json([
                'message' => [
                    'id' => $chatMessage->id,
                    'is_me' => true,
                    'sender_name' => $doctorUser->name,
                    'message' => $chatMessage->message,
                    'time' => $chatMessage->created_at->format('H:i'),
                ],
            ]);
        }

        return redirect()->route('doctor.consultation.show', $ticket);
    }

    public function closeSession(
        Request $request,
        ConsultTicket $ticket,
        CbrMatcherService $cbrMatcher,
        CdsEvaluatorService $evaluator
    ): RedirectResponse {
        $doctorUser = $request->user();
        abort_unless($ticket->doctor_id === $doctorUser->id, 403);

        if ($ticket->status !== 'active') {
            return redirect()
                ->route('doctor.consultation.show', $ticket)
                ->with('error', 'Sesi ini belum aktif atau sudah ditutup.');
        }

        $validated = $request->validate([
            'diagnosis_preset' => ['required', 'string', 'max:120'],
            'diagnosis_custom' => ['nullable', 'string', 'max:200', 'required_if:diagnosis_preset,Lainnya'],
            'clinical_notes' => ['required', 'string', 'min:5', 'max:3000'],
            'recommendation_type' => ['required', 'in:edukasi_mandiri,kontrol_ulang,rujuk_klinik'],
            'recommendation_notes' => ['required', 'string', 'min:5', 'max:2000'],
            'follow_up_date' => ['nullable', 'date', 'after_or_equal:today'],
            'learning_flag' => ['nullable', 'boolean'],
        ], [
            'diagnosis_custom.required_if' => 'Tulis diagnosis akhir jika memilih opsi Lainnya.',
            'clinical_notes.required' => 'Catatan medis wajib diisi sebelum menutup sesi.',
            'recommendation_notes.required' => 'Detail rekomendasi wajib diisi.',
        ]);

        $finalDiagnosis = $validated['diagnosis_preset'] === 'Lainnya'
            ? trim((string) $validated['diagnosis_custom'])
            : $validated['diagnosis_preset'];

        $recLabel = match ($validated['recommendation_type']) {
            'edukasi_mandiri' => 'Edukasi Mandiri',
            'kontrol_ulang' => 'Kontrol Ulang',
            'rujuk_klinik' => 'Rujuk ke Klinik / Pemeriksaan Langsung',
        };

        $formattedNotes = "Diagnosis Akhir: {$finalDiagnosis}\n\nCatatan Medis:\n".trim($validated['clinical_notes']);
        $formattedRecommendations = "Tindak Lanjut: {$recLabel}"
            .(! empty($validated['follow_up_date']) ? " (Jadwal Kontrol: {$validated['follow_up_date']})" : '')
            ."\n".trim($validated['recommendation_notes']);
        $learningUnavailableReason = null;

        DB::transaction(function () use ($ticket, $doctorUser, $validated, $finalDiagnosis, $recLabel, $formattedNotes, $formattedRecommendations, $request, $cbrMatcher, $evaluator, &$learningUnavailableReason) {
            $lockedTicket = ConsultTicket::query()
                ->whereKey($ticket->id)
                ->where('status', 'active')
                ->lockForUpdate()
                ->firstOrFail();
            $learningRequested = (bool) ($validated['learning_flag'] ?? false);
            $timeline = $learningRequested && $lockedTicket->consent_share_data
                ? HabitLog::query()
                    ->where('user_id', $lockedTicket->student_id)
                    ->orderByDesc('date')
                    ->take(7)
                    ->get()
                    ->reverse()
                    ->values()
                : collect();
            $learningFlag = $learningRequested && $lockedTicket->consent_share_data && $timeline->isNotEmpty();

            if ($learningRequested && ! $lockedTicket->consent_share_data) {
                $learningUnavailableReason = 'kasus tidak dikirim untuk pembelajaran karena persetujuan berbagi data tidak diberikan.';
            } elseif ($learningRequested && $timeline->isEmpty()) {
                $learningUnavailableReason = 'kasus tidak dikirim untuk pembelajaran karena tidak ada catatan harian.';
            }

            MedicalRecord::updateOrCreate(
                ['ticket_id' => $lockedTicket->id],
                [
                    'doctor_id' => $doctorUser->id,
                    'student_id' => $lockedTicket->student_id,
                    'clinical_notes' => $formattedNotes,
                    'recommendations' => $formattedRecommendations,
                    'learning_flag' => $learningFlag,
                ]
            );

            $lockedTicket->update([
                'status' => 'closed',
                'closed_at' => now(),
            ]);

            ChatMessage::create([
                'ticket_id' => $lockedTicket->id,
                'sender_id' => $doctorUser->id,
                'message' => "[Sesi Ditutup Dokter]\nDiagnosis Akhir: {$finalDiagnosis}\nRekomendasi ({$recLabel}): ".trim($validated['recommendation_notes']),
                'is_read' => false,
                'created_at' => now(),
            ]);

            if ($learningFlag) {
                $evaluation = $lockedTicket->evaluation()->first();

                CdsCase::updateOrCreate(
                    ['case_id' => 'CONS-'.$lockedTicket->ticket_number],
                    [
                        'source' => 'consultation',
                        'status' => 'pending_review',
                        'features' => $cbrMatcher->featureVector($timeline->all(), $evaluator->cbrConfig()),
                        'outcome' => $evaluation?->final_level ?? 'NORMAL',
                        'doctor_diagnosis' => $finalDiagnosis,
                        'validated_by' => null,
                        'rules_version' => $evaluation?->rules_version ?? '2.2.0',
                    ]
                );
            }

            AuditLog::create([
                'actor_id' => $doctorUser->id,
                'action' => 'SESSION_CLOSED_BY_DOCTOR',
                'object_type' => 'consult_tickets',
                'object_id' => $lockedTicket->id,
                'details' => [
                    'ticket_number' => $lockedTicket->ticket_number,
                    'final_diagnosis' => $finalDiagnosis,
                    'recommendation_type' => $validated['recommendation_type'],
                    'follow_up_date' => $validated['follow_up_date'] ?? null,
                    'learning_flag' => $learningFlag,
                ],
                'ip_address' => $request->ip(),
                'created_at' => now(),
            ]);
        });

        return redirect()
            ->route('doctor.consultation.show', $ticket)
            ->with(
                'success',
                $learningUnavailableReason === null
                    ? 'Sesi konsultasi berhasil ditutup dan rekam medis telah disimpan.'
                    : 'Sesi ditutup, tetapi '.$learningUnavailableReason
            );
    }
}
