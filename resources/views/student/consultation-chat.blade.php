<x-layouts.student>
    <x-slot:title>Ruang Chat Konsultasi - CampusWell</x-slot:title>

    @php
        $initialMessages = $ticket->messages->map(fn ($m) => [
            'id' => $m->id,
            'sender_id' => $m->sender_id,
            'sender_name' => $m->sender?->name ?? 'Pengguna',
            'is_mine' => $m->sender_id === auth()->id(),
            'message' => $m->message,
            'is_read' => (bool) $m->is_read,
            'time' => $m->created_at?->format('H:i') ?? '',
        ])->values();
    @endphp

    <div
        x-data="studentChatRoom({
            messagesUrl: {{ \Illuminate\Support\Js::from(route('student.consultations.messages', $ticket)) }},
            sendUrl: {{ \Illuminate\Support\Js::from(route('student.consultations.messages.store', $ticket)) }},
            csrf: {{ \Illuminate\Support\Js::from(csrf_token()) }},
            initialStatus: {{ \Illuminate\Support\Js::from($ticket->status) }},
            initialMessages: {{ \Illuminate\Support\Js::from($initialMessages) }}
        })"
        class="grid grid-cols-1 lg:grid-cols-12 gap-4"
    >
        <!-- Area Chat Utama -->
        <div class="lg:col-span-8 flex flex-col bg-surface rounded-card border border-line shadow-card overflow-hidden min-h-[70vh]">
            <!-- Header Chat -->
            <div class="px-4 py-3 border-b border-line flex items-center justify-between gap-3 bg-surface">
                <div class="flex items-center gap-2.5 min-w-0">
                    <a href="{{ route('student.consultations.history') }}" class="w-9 h-9 rounded-full bg-surface-soft border border-line flex items-center justify-center text-ink shrink-0" aria-label="Kembali">
                        <i data-lucide="arrow-left" class="w-4 h-4"></i>
                    </a>
                    <div class="min-w-0">
                        <h1 class="text-sm font-bold text-ink truncate">{{ $ticket->doctor?->name }}</h1>
                        <div class="flex items-center gap-1.5 text-[11px] text-ink-mute">
                            <span class="w-2 h-2 rounded-full" :class="doctorOnline ? 'bg-status-normal-fg' : 'bg-ink-mute'"></span>
                            <span x-text="doctorOnline ? 'Online' : 'Offline'">{{ $ticket->doctor?->doctorProfile?->is_online ? 'Online' : 'Offline' }}</span>
                            <span>·</span>
                            <span>{{ $ticket->ticket_number }}</span>
                        </div>
                    </div>
                </div>

                <button
                    type="button"
                    @click="summaryOpen = !summaryOpen"
                    class="lg:hidden inline-flex items-center gap-1 rounded-full bg-lavender px-3 h-8 text-[11px] font-semibold text-ink cursor-pointer"
                >
                    <i data-lucide="file-text" class="w-3.5 h-3.5"></i>
                    <span>Ringkasan</span>
                </button>
            </div>

            <!-- Reconnecting Indicator -->
            <div x-show="reconnecting" x-cloak class="px-4 py-1.5 bg-status-self-bg text-status-self-fg text-[11px] font-semibold text-center">
                Koneksi terputus sementara — menyambung kembali...
            </div>

            <!-- Kartu Ringkasan Terlampir Lipat (Mobile & Tablet) -->
            <div x-show="summaryOpen" x-cloak class="lg:hidden p-3.5 border-b border-line bg-surface-soft text-xs space-y-2">
                <p class="font-semibold text-ink">Lampiran Terbagi ke Dokter</p>
                @if($ticket->evaluation)
                    <p class="text-ink-soft">
                        Status CDS: <strong class="text-ink">{{ $ticket->evaluation->final_level }}</strong>
                        (F: {{ $ticket->evaluation->fatigue_score }}, M: {{ $ticket->evaluation->gastric_score }})
                    </p>
                @endif
                <p class="text-ink-mute">Riwayat 7 hari: {{ $habitLogs7Days->count() }} log tersimpan.</p>
            </div>

            <!-- Daftar Pesan -->
            <div x-ref="chatScroll" class="flex-1 overflow-y-auto p-4 space-y-3 bg-canvas/50 max-h-[52vh] lg:max-h-[60vh]">
                @if($ticket->complaint_note)
                    <div class="rounded-control bg-butter/60 border border-line p-3 text-xs text-ink">
                        <span class="font-semibold block text-[11px] text-ink-soft mb-0.5">Keluhan awalmu:</span>
                        {{ $ticket->complaint_note }}
                    </div>
                @endif

                <template x-for="msg in messages" :key="msg.id">
                    <div class="flex flex-col" :class="msg.is_mine ? 'items-end' : 'items-start'">
                        <div
                            class="px-4 py-2.5 text-sm leading-relaxed shadow-card max-w-[82%] lg:max-w-[560px]"
                            :class="msg.is_mine
                                ? 'bg-ink text-white rounded-[20px] rounded-br-[6px]'
                                : 'bg-surface border border-line text-ink rounded-[20px] rounded-bl-[6px]'"
                        >
                            <p class="whitespace-pre-line" x-text="msg.message"></p>
                        </div>
                        <span class="text-[11px] text-ink-mute mt-1 px-1">
                            <span x-text="msg.time"></span>
                            <template x-if="msg.is_mine">
                                <span x-text="msg.is_read ? ' · Dibaca' : ' · Terkirim'"></span>
                            </template>
                        </span>
                    </div>
                </template>

                <template x-if="messages.length === 0">
                    <p class="text-center text-xs text-ink-mute py-6">Sesi chat siap dimulai. Sampaikan keluhanmu kepada dokter.</p>
                </template>
            </div>

            <!-- Sesi Selesai Banner + Catatan Medis Dokter -->
            <template x-if="status === 'closed'">
                <div class="p-4 border-t border-line bg-sage/50 space-y-2 text-xs">
                    <div class="flex items-center gap-2 font-bold text-ink">
                        <i data-lucide="check-circle-2" class="w-4 h-4 text-status-normal-fg"></i>
                        <span>Sesi Konsultasi Selesai</span>
                    </div>
                    @if($ticket->medicalRecord)
                        <div class="rounded-control bg-surface border border-line p-3 space-y-1.5">
                            @if($ticket->medicalRecord->final_diagnosis)
                                <p><strong class="text-ink">Penilaian Akhir:</strong> {{ $ticket->medicalRecord->final_diagnosis }}</p>
                            @endif
                            <p><strong class="text-ink">Catatan Dokter:</strong> {{ $ticket->medicalRecord->clinical_notes }}</p>
                            @if($ticket->medicalRecord->recommendations)
                                <p><strong class="text-ink">Rekomendasi ({{ $ticket->medicalRecord->referral_action }}):</strong> {{ $ticket->medicalRecord->recommendations }}</p>
                            @endif
                        </div>
                    @endif
                </div>
            </template>

            <!-- Input Pesan (Aktif hanya jika sesi belum ditutup) -->
            <form
                x-show="status === 'accepted' || status === 'active'"
                @submit.prevent="submitMessage()"
                class="p-3 border-t border-line bg-surface flex items-end gap-2"
            >
                <textarea
                    x-model="draft"
                    @keydown.enter.prevent="if (!$event.shiftKey) submitMessage(); else draft += '\n';"
                    rows="1"
                    maxlength="2000"
                    placeholder="Tulis pesan untuk dokter..."
                    class="flex-1 rounded-control border border-line bg-surface-soft px-3.5 py-2.5 text-sm text-ink focus:outline-none focus:ring-2 focus:ring-ink resize-none"
                ></textarea>
                <button
                    type="submit"
                    :disabled="sending || draft.trim() === ''"
                    class="w-11 h-11 rounded-full bg-ink text-white flex items-center justify-center shrink-0 disabled:opacity-40 cursor-pointer"
                    aria-label="Kirim pesan"
                >
                    <i data-lucide="send" class="w-4 h-4"></i>
                </button>
            </form>
        </div>

        <!-- Panel Ringkasan Terlampir (Layar Luas ≥ lg) -->
        <aside class="hidden lg:block lg:col-span-4 space-y-3">
            <x-card tone="surface" :bordered="true" rounded="card-sm" class="space-y-3">
                <h2 class="text-sm font-bold text-ink">Ringkasan Terlampir ke Dokter</h2>

                @if($ticket->evaluation)
                    <div class="rounded-control bg-surface-soft p-3 text-xs space-y-1">
                        <span class="font-semibold text-ink block">Hasil Skrining CDS</span>
                        <p class="text-ink-soft">Level: <strong>{{ $ticket->evaluation->final_level }}</strong></p>
                        <p class="text-ink-mute">Kelelahan: {{ $ticket->evaluation->fatigue_score }} · Lambung: {{ $ticket->evaluation->gastric_score }}</p>
                    </div>
                @endif

                <div class="space-y-1.5 text-xs">
                    <span class="font-semibold text-ink block">Log Kebiasaan 7 Hari ({{ $habitLogs7Days->count() }})</span>
                    @foreach($habitLogs7Days as $hlog)
                        <div class="flex items-center justify-between border-b border-line/50 py-1 text-[11px]">
                            <span class="text-ink-soft">{{ $hlog->date->format('d M') }}</span>
                            <span class="text-ink">Tidur {{ $hlog->sleep_hours }}j · Makan {{ $hlog->meal_freq }}x · Stres {{ $hlog->stress_level }}</span>
                        </div>
                    @endforeach
                </div>

                <p class="border-t border-line pt-2 text-[11px] leading-relaxed text-ink-mute">
                    Hasil ini merupakan skrining awal dan bukan diagnosis. Keputusan diagnosis dan terapi ditentukan oleh dokter.
                </p>
            </x-card>
        </aside>
    </div>

    @push('scripts')
        <script>
            function studentChatRoom(cfg) {
                return {
                    messages: cfg.initialMessages || [],
                    status: cfg.initialStatus,
                    doctorOnline: {{ $ticket->doctor?->doctorProfile?->is_online ? 'true' : 'false' }},
                    draft: '',
                    sending: false,
                    reconnecting: false,
                    summaryOpen: false,
                    scrollBottom() {
                        this.$nextTick(() => {
                            if (this.$refs.chatScroll) {
                                this.$refs.chatScroll.scrollTop = this.$refs.chatScroll.scrollHeight;
                            }
                        });
                    },
                    async poll() {
                        const lastId = this.messages.length ? this.messages[this.messages.length - 1].id : 0;
                        try {
                            const res = await fetch(`${cfg.messagesUrl}?after_id=${lastId}`, {
                                headers: { Accept: 'application/json' },
                            });
                            if (!res.ok) throw new Error('poll error');
                            this.reconnecting = false;
                            const data = await res.json();
                            this.status = data.status;
                            this.doctorOnline = data.doctor_online;
                            if (Array.isArray(data.messages) && data.messages.length > 0) {
                                const seen = new Set(this.messages.map((m) => m.id));
                                for (const m of data.messages) {
                                    if (!seen.has(m.id)) this.messages.push(m);
                                }
                                this.scrollBottom();
                            }
                        } catch (e) {
                            this.reconnecting = true;
                        }
                    },
                    async submitMessage() {
                        const text = this.draft.trim();
                        if (!text || this.sending) return;
                        this.sending = true;
                        try {
                            const res = await fetch(cfg.sendUrl, {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': cfg.csrf,
                                },
                                body: JSON.stringify({ message: text }),
                            });
                            const data = await res.json();
                            if (res.ok && data.success) {
                                this.messages.push(data.message);
                                this.draft = '';
                                this.scrollBottom();
                            }
                        } finally {
                            this.sending = false;
                        }
                    },
                    init() {
                        this.scrollBottom();
                        setInterval(() => this.poll(), 4000);
                    },
                };
            }
        </script>
    @endpush
</x-layouts.student>
