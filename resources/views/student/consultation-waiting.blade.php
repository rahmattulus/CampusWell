<x-layouts.student>
    <x-slot:title>Menunggu Dokter - CampusWell</x-slot:title>

    @php
        $doctorOnline = (bool) ($ticket->doctor?->doctorProfile?->is_online ?? false);
        $expiresIso = $ticket->expired_at?->toIso8601String();
    @endphp

    <div
        x-data="waitingTicketHandler({
            statusUrl: {{ \Illuminate\Support\Js::from(route('student.consultations.status', $ticket)) }},
            initialStatus: {{ \Illuminate\Support\Js::from($ticket->status) }},
            expiresAt: {{ \Illuminate\Support\Js::from($expiresIso) }},
            doctorOnline: {{ $doctorOnline ? 'true' : 'false' }},
            initialDeclineReason: {{ \Illuminate\Support\Js::from($ticket->decline_reason) }}
        })"
        class="max-w-[480px] mx-auto space-y-4 pt-4 md:pt-10"
    >
        <x-card tone="surface" :bordered="true" class="space-y-4 text-center">
            <div class="w-14 h-14 rounded-full mx-auto flex items-center justify-center shadow-card"
                 :class="status === 'requested' ? 'bg-lavender text-ink' : (status === 'declined' || status === 'expired' ? 'bg-status-risk-bg text-status-risk-fg' : 'bg-status-normal-bg text-status-normal-fg')">
                <i data-lucide="clock" class="w-6 h-6" x-show="status === 'requested'"></i>
                <i data-lucide="x-circle" class="w-6 h-6" x-show="status === 'declined' || status === 'expired'" x-cloak></i>
            </div>

            <div class="space-y-1">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-ink-mute">{{ $ticket->ticket_number }}</span>
                <h1 class="text-xl font-bold text-ink" x-text="headingText"></h1>
                <p class="text-xs text-ink-soft">
                    Dokter: <strong class="text-ink">{{ $ticket->doctor?->name }}</strong>
                    ({{ $doctorOnline ? 'Online' : 'Offline' }})
                </p>
            </div>

            <template x-if="status === 'requested' && doctorOnline">
                <div class="rounded-card-sm bg-sage/60 p-4 space-y-1">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-ink-soft block">Batas Waktu Tunggu</span>
                    <div class="text-4xl font-extrabold tracking-tight text-ink font-mono" x-text="countdownLabel"></div>
                    <p class="text-[11px] text-ink-mute">Tiket otomatis kedaluwarsa setelah 30 menit tanpa respons.</p>
                </div>
            </template>

            <template x-if="status === 'requested' && !doctorOnline">
                <div class="rounded-card-sm bg-butter/60 p-4 space-y-1 text-xs text-ink-soft leading-relaxed">
                    <strong class="text-ink block">Mode Permintaan Asinkron</strong>
                    Dokter sedang Offline. Tiketmu bertahan hingga jam praktik berikutnya ({{ $ticket->doctor?->doctorProfile?->practiceScheduleSummary() ?? 'jadwal klinik' }}) dan balasan akan dikirimkan setelah dokter online.
                </div>
            </template>

            <template x-if="status === 'declined'">
                <div class="rounded-card-sm bg-status-risk-bg p-4 text-xs text-status-risk-fg space-y-1">
                    <strong class="block">Permintaan Dialihkan / Ditolak</strong>
                    <p x-text="declineReason || 'Dokter sedang menangani antrean lain. Silakan pilih dokter lain yang tersedia.'"></p>
                </div>
            </template>

            <template x-if="status === 'expired'">
                <div class="rounded-card-sm bg-status-risk-bg p-4 text-xs text-status-risk-fg space-y-1">
                    <strong class="block">Tiket Melewati Batas Waktu</strong>
                    <p>Permintaan belum mendapat respons hingga batas waktu berakhir. Kamu dapat memilih dokter lain atau mengajukan ulang.</p>
                </div>
            </template>

            <div class="flex flex-col sm:flex-row items-center justify-center gap-2 pt-2">
                <a
                    href="{{ route('student.consultation', ['list' => 1]) }}"
                    class="inline-flex items-center justify-center rounded-full px-5 h-10 text-xs font-semibold w-full sm:w-auto"
                    :class="(status === 'declined' || status === 'expired') ? 'bg-ink text-white' : 'bg-surface border border-line text-ink'"
                >
                    Pilih Dokter Lain
                </a>
                <a href="{{ route('student.home') }}" class="inline-flex items-center justify-center rounded-full bg-surface border border-line px-5 h-10 text-xs font-semibold text-ink w-full sm:w-auto">
                    Kembali ke Beranda
                </a>
            </div>
        </x-card>
    </div>

    @push('scripts')
        <script>
            function waitingTicketHandler(cfg) {
                return {
                    status: cfg.status || cfg.initialStatus,
                    declineReason: cfg.initialDeclineReason,
                    doctorOnline: cfg.doctorOnline,
                    countdownLabel: '30:00',
                    timer: null,
                    poller: null,
                    get headingText() {
                        if (this.status === 'declined') return 'Permintaan Ditolak Dokter';
                        if (this.status === 'expired') return 'Tiket Kedaluwarsa';
                        if (this.status === 'accepted' || this.status === 'active') return 'Dokter Siap! Membuka Chat...';
                        return 'Menunggu Konfirmasi Dokter';
                    },
                    updateCountdown() {
                        if (!cfg.expiresAt) return;
                        const diffMs = Math.max(0, new Date(cfg.expiresAt).getTime() - Date.now());
                        const sec = Math.floor(diffMs / 1000);
                        const m = String(Math.floor(sec / 60)).padStart(2, '0');
                        const s = String(sec % 60).padStart(2, '0');
                        this.countdownLabel = `${m}:${s}`;
                    },
                    async pollStatus() {
                        try {
                            const res = await fetch(cfg.statusUrl, { headers: { Accept: 'application/json' } });
                            if (!res.ok) return;
                            const data = await res.json();
                            this.status = data.status;
                            this.declineReason = data.decline_reason;
                            if (data.redirect_url) {
                                window.location.href = data.redirect_url;
                            }
                        } catch (e) {
                            // Diam dan coba ulang pada siklus berikutnya
                        }
                    },
                    init() {
                        this.updateCountdown();
                        this.timer = setInterval(() => this.updateCountdown(), 1000);
                        this.poller = setInterval(() => this.pollStatus(), 4000);
                    },
                };
            }
        </script>
    @endpush
</x-layouts.student>
