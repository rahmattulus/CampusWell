<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\AuditLog;
use App\Models\ConsultTicket;
use App\Models\Doctor;
use App\Models\SystemSetting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class TicketLifecycleService
{
    public const DEFAULT_ONLINE_EXPIRY_MINUTES = 30;

    public function onlineExpiryMinutes(): int
    {
        $configured = (int) SystemSetting::getValue(
            'ticket_online_expiry_minutes',
            self::DEFAULT_ONLINE_EXPIRY_MINUTES
        );

        return max(5, min(180, $configured));
    }

    public function computeExpiryForDoctor(Doctor $doctor, ?Carbon $from = null): Carbon
    {
        $from ??= now();

        if ($doctor->is_online) {
            return $from->copy()->addMinutes($this->onlineExpiryMinutes());
        }

        // Dokter Offline: bertahan sampai jam praktik berikutnya (default besok pukul 08:00 WIB).
        $nextPractice = $from->copy()->addDay()->setTime(8, 0, 0);

        return $nextPractice;
    }

    /**
     * Tandai tiket requested yang melewati batas expired_at menjadi expired.
     */
    public function expireStaleTickets(?User $student = null): int
    {
        $now = now();
        $query = ConsultTicket::query()
            ->where('status', 'requested')
            ->whereNotNull('expired_at')
            ->where('expired_at', '<=', $now);

        if ($student !== null) {
            $query->where('student_id', $student->id);
        }

        $expiredTickets = $query->get();

        if ($expiredTickets->isEmpty()) {
            return 0;
        }

        DB::transaction(function () use ($expiredTickets): void {
            foreach ($expiredTickets as $ticket) {
                $ticket->update(['status' => 'expired']);

                AppNotification::create([
                    'user_id' => $ticket->student_id,
                    'type' => 'ticket_expired',
                    'title' => 'Tiket Konsultasi Kedaluwarsa',
                    'body' => "Permintaan {$ticket->ticket_number} melewati batas waktu respons. Silakan pilih dokter lain yang tersedia.",
                    'action_url' => route('student.consultation', [], false),
                ]);

                AuditLog::create([
                    'actor_id' => $ticket->student_id,
                    'action' => 'TICKET_EXPIRED',
                    'object_type' => 'consult_tickets',
                    'object_id' => $ticket->id,
                    'details' => [
                        'ticket_number' => $ticket->ticket_number,
                        'doctor_id' => $ticket->doctor_id,
                    ],
                    'created_at' => now(),
                ]);
            }
        });

        return $expiredTickets->count();
    }
}
