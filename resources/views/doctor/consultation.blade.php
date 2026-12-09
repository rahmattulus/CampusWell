<x-layouts.staff>
    <x-slot:title>Ruang Konsultasi - Dokter CampusWell</x-slot:title>
    <x-slot:headerTitle>Ruang Konsultasi Tiga Kolom</x-slot:headerTitle>

    @php
        $initialMessages = $ticket
            ? $ticket->messages->map(fn ($m) => [
                'id' => $m->id,
                'sender_id' => $m->sender_id,
                'is_mine' => $m->sender_id === auth()->id(),
                'message' => $m->message,
                'time' => $m->created_at?->format('H:i') ?? '',
            ])->values()
            : collect();
    @endphp

    @if(session('success') || session('info'))
        <div class="rounded-control bg-status-normal-bg px-4 py-2.5 text-xs font-semibold text-status-normal-fg">
            {{ session('success') ?? session('info') }}
        </div>
    @endif

    @if($ticket === null && $sessions->isEmpty())
        <div class="bg-surface rounded-card-sm border border-line p-8 text-center space-y-3">
            <div class="w-14 h-14 rounded-full bg-lavender text-ink flex items-center justify-center mx-auto shadow-card">
                <i data-lucide="messages-square" class="w-6 h-6"></i>
            </div>
            <h3 class="text-base font-semibold text-ink">Belum Ada Sesi Konsultasi</h3>
            <p class="text-xs text-ink-mute max-w-sm mx-auto">
                Terima permintaan konsultasi dari antrean untuk membuka ruang chat dan panel konteks pasien.
            </p>
            <div class="pt-2">
                <x-button variant="primary" href="{{ route('doctor.requests') }}" class="h-10 text-xs">
                    Buka Antrean Permintaan
                </x-button>
            </div>
        </div>
    @else
        <!-- Layout Tiga Kolom (D-04): Kiri 280px · Tengah Flex · Kanan 360px -->
        <div
            x-data="doctorConsultationRoom({
                ticketId: {{ $ticket?->id ?? 'null' }},
                messagesUrl: {{ \Illuminate\Support\Js::from($ticket ? route('doctor.consultation.messages', $ticket) : '') }},
                sendUrl: {{ \Illuminate\Support\Js::from($ticket ? route('doctor.consultation.messages.store', $ticket) : '') }},
                csrf: {{ \Illuminate\Support\Js::from(csrf_token()) }},
                initialStatus: {{ \Illuminate\Support\Js::from($ticket?->status ?? 'active') }},
                initialMessages: {{ \Illuminate\Support\Js::from($initialMessages) }}
            })"
            class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start"
        >
            <!-- Kolom Kiri: Daftar Sesi -->
            <aside class="lg:col-span-3 bg-surface rounded-card-sm border border-line p-3 space-y-2">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-ink-mute px-1">Sesi Pasien</p>
                @foreach($sessions as $sess)
                    @php
                        $unread = $sess->messages->where('sender_id', '!=', auth()->id())->where('is_read', false)->count();
                    @endphp
                    <a
                        href="{{ route('doctor.consultation.show', $sess) }}"
                        class="block p-3 rounded-control border transition-colors {{ $ticket?->id === $sess->id ? 'bg-sage/60 border-ink' : 'bg-surface-soft border-line hover:bg-surface' }}"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-semibold text-ink truncate">{{ $sess->student?->name }}</span>
                            @if($unread > 0)
                                <span class="px-1.5 py-0.5 rounded-full bg-status-risk-bg text-status-risk-fg text-[10px] font-bold">{{ $unread }}</span>
                            @endif
                        </div>
                        <p class="text-[11px] text-ink-mute mt-0.5">{{ $sess->ticket_number }} · {{ strtoupper($sess->status) }}</p>
                    </a>
                @endforeach
            </aside>

            <!-- Kolom Tengah: Chat & Templat Balasan & Tutup Sesi (D-05) -->
            @if($ticket)
                <section class="lg:col-span-5 bg-surface rounded-card-sm border border-line shadow-card flex flex-col overflow-hidden min-h-[68vh]">
                    <div class="px-4 py-3 border-b border-line flex items-center justify-between gap-2">
                        <div>
                            <h3 class="text-sm font-bold text-ink">{{ $ticket->student?->name }}</h3>
                            <p class="text-[11px] text-ink-mute">{{ $ticket->ticket_number }} · Status: <span x-text="status"></span></p>
                        </div>

                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                @click="contextOpen = !contextOpen"
                                class="lg:hidden px-3 h-8 rounded-full border border-line text-xs font-semibold text-ink cursor-pointer"
                            >Konteks</button>

                            <template x-if="status !== 'closed'">
                                <x-button type="button" variant="danger" class="h-8 px-3 text-xs" @click="closeModalOpen = true">
                                    Tutup Sesi
                                </x-button>
                            </template>
                        </div>
                    </div>

                    <!-- Pesan Chat -->
                    <div x-ref="chatScroll" class="flex-1 overflow-y-auto p-4 space-y-2.5 bg-canvas/40 max-h-[48vh]">
                        @if($ticket->complaint_note)
                            <div class="rounded-control bg-butter/60 border border-line p-2.5 text-xs text-ink">
                                <span class="font-semibold block text-[11px]">Keluhan Awal Mahasiswa:</span>
                                {{ $ticket->complaint_note }}
                            </div>
                        @endif

                        <template x-for="msg in messages" :key="msg.id">
                            <div class="flex flex-col" :class="msg.is_mine ? 'items-end' : 'items-start'">
                                <div
                                    class="px-3.5 py-2 text-xs leading-relaxed max-w-[85%]"
                                    :class="msg.is_mine
                                        ? 'bg-ink text-white rounded-[18px] rounded-br-[4px]'
                                        : 'bg-surface border border-line text-ink rounded-[18px] rounded-bl-[4px]'"
                                >
                                    <p class="whitespace-pre-line" x-text="msg.message"></p>
                                </div>
                                <span class="text-[10px] text-ink-mute mt-0.5" x-text="msg.time"></span>
                            </div>
                        </template>
                    </div>

                    <!-- Templat Balasan Cepat (DR-04) -->
                    <div x-show="status !== 'closed'" class="px-3 pt-2 pb-1 border-t border-line bg-surface-soft flex flex-wrap gap-1.5">
                        <button type="button" @click="insertTemplate('Coba atur jadwal tidur konsisten minimal 7 jam malam ini dan kurangi kafein setelah pukul 15.00.')" class="px-2.5 py-1 rounded-full bg-surface border border-line text-[11px] font-medium text-ink hover:bg-sage/40 cursor-pointer">
                            + Higiene Tidur
                        </button>
                        <button type="button" @click="insertTemplate('Hindari makanan pedas/asam, makan porsi kecil tapi teratur, dan jangan berbaring dalam 3 jam setelah makan.')" class="px-2.5 py-1 rounded-full bg-surface border border-line text-[11px] font-medium text-ink hover:bg-lavender/50 cursor-pointer">
                            + Saran Nutrisi Lambung
                        </button>
                        <button type="button" @click="insertTemplate('Saya anjurkan datang langsung ke Klinik Kampus agar pemeriksaan fisik dapat dilakukan lebih menyeluruh.')" class="px-2.5 py-1 rounded-full bg-surface border border-line text-[11px] font-medium text-ink hover:bg-butter/60 cursor-pointer">
                            + Anjuran ke Klinik
                        </button>
                    </div>

                    <!-- Input Pesan -->
                    <form
                        x-show="status !== 'closed'"
                        @submit.prevent="submitMessage()"
                        class="p-3 border-t border-line bg-surface flex items-end gap-2"
                    >
                        <textarea
                            x-model="draft"
                            @keydown.ctrl.enter.prevent="submitMessage()"
                            rows="2"
                            placeholder="Tulis balasan medis (Ctrl+Enter untuk kirim)..."
                            class="flex-1 rounded-control border border-line bg-surface-soft px-3 py-2 text-xs text-ink focus:outline-none focus:ring-2 focus:ring-ink resize-none"
                        ></textarea>
                        <x-button type="submit" variant="primary" class="h-10 px-4 text-xs" ::disabled="sending || draft.trim() === ''">Kirim</x-button>
                    </form>

                    @if($ticket->medicalRecord)
                        <div class="p-3.5 border-t border-line bg-sage/50 text-xs space-y-1">
                            <p class="font-bold text-ink">Sesi Ditutup — Rekam Medis Tersimpan</p>
                            <p><strong>Diagnosis:</strong> {{ $ticket->medicalRecord->final_diagnosis }}</p>
                            <p><strong>Catatan:</strong> {{ $ticket->medicalRecord->clinical_notes }}</p>
                            <p><strong>Tindak lanjut:</strong> {{ $ticket->medicalRecord->referral_action }}</p>
                        </div>
                    @endif
                </section>

                <!-- Kolom Kanan: Panel Konteks Pasien (Strict Consent Guard!) -->
                <aside :class="contextOpen ? 'block' : 'hidden lg:block'" class="lg:col-span-4 space-y-3">
                    <x-card tone="surface" :bordered="true" rounded="card-sm" class="space-y-3">
                        <div class="border-b border-line pb-2">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-ink-mute">Panel Konteks Pasien</p>
                            <p class="text-[11px] text-ink-mute mt-0.5">Skrining awal CDS (bukan diagnosis).</p>
                        </div>

                        @if(!$ticket->consent_share_data)
                            <div class="rounded-control bg-surface-soft border border-line p-3 text-xs text-ink-soft">
                                Mahasiswa belum menyetujui berbagi data skrining pada tiket ini.
                            </div>
                        @else
                            @if($safetyContext)
                                <section class="space-y-2 rounded-control border-2 border-status-risk-fg/30 bg-status-risk-bg p-3" role="alert">
                                    <p class="text-[11px] font-bold uppercase tracking-wider text-status-risk-fg">Konteks tanda keselamatan</p>
                                    <h4 class="text-sm font-bold text-ink">Urgensi: {{ $safetyContext['safety']['urgency'] }}</h4>
                                    <ul class="list-disc pl-4 text-xs text-ink-soft space-y-0.5">
                                        @foreach($safetyContext['safety']['red_flags'] as $redFlag)
                                            <li>{{ $safetyTexts['red_flag_labels'][$redFlag] }}</li>
                                        @endforeach
                                    </ul>
                                    @if($safetyContext['complaint_detail'] !== [])
                                        <dl class="grid grid-cols-2 gap-2 border-t border-status-risk-fg/20 pt-2 text-[11px]">
                                            @foreach(['lokasi' => 'Lokasi keluhan', 'waktu' => 'Waktu keluhan', 'muntah' => 'Muntah', 'nafsu_makan' => 'Nafsu makan', 'bab' => 'BAB', 'batuk_malam' => 'Batuk / sesak malam'] as $k => $lbl)
                                                @if(!empty($safetyContext['complaint_detail'][$k]))
                                                    <div>
                                                        <dt class="font-semibold text-ink">{{ $lbl }}</dt>
                                                        <dd class="text-ink-soft">{{ $safetyContext['complaint_detail'][$k] }}</dd>
                                                    </div>
                                                @endif
                                            @endforeach
                                        </dl>
                                    @endif
                                </section>
                            @endif

                            @if($ticket->evaluation)
                                <div class="rounded-control bg-surface-soft p-3 text-xs space-y-1.5">
                                    <div class="flex items-center justify-between">
                                        <span class="font-semibold text-ink">Evaluasi CDS</span>
                                        <span class="font-bold text-ink">{{ $ticket->evaluation->final_level }}</span>
                                    </div>
                                    <p class="text-ink-mute">
                                        Skor F: {{ $ticket->evaluation->fatigue_score }} · Skor M: {{ $ticket->evaluation->gastric_score }}
                                        @if(!empty($ticket->evaluation->rules_triggered))
                                            · Aturan: {{ implode(', ', $ticket->evaluation->rules_triggered) }}
                                        @endif
                                    </p>
                                    @foreach($ticket->evaluation->alerts ?? [] as $al)
                                        <p class="text-ink-soft">• <strong>{{ $al['title'] }}:</strong> {{ implode(' ', $al['reasons'] ?? []) }}</p>
                                    @endforeach
                                </div>
                            @endif

                            <div class="space-y-1 text-xs">
                                <p class="font-semibold text-ink">Habit 7 Hari Terakhir ({{ $habitLogs7Days->count() }})</p>
                                @forelse($habitLogs7Days as $hlog)
                                    <div class="flex items-center justify-between border-b border-line/50 py-1 text-[11px]">
                                        <span class="text-ink-soft">{{ $hlog->date->format('d M') }}</span>
                                        <span class="text-ink">{{ $hlog->sleep_hours }}j · {{ $hlog->meal_freq }}x · S{{ $hlog->stress_level }} · F{{ $hlog->freshness }}</span>
                                    </div>
                                @empty
                                    <p class="text-ink-mute">Belum ada log 7 hari.</p>
                                @endforelse
                            </div>
                        @endif

                        @if($ticket->consent_share_profile && $patientProfile)
                            <div class="rounded-control bg-lavender/40 border border-lavender p-3 text-xs space-y-1">
                                <p class="font-semibold text-ink">Profil Risiko (Disetujui Terpisah)</p>
                                <p class="text-ink-soft">Maag/GERD (P1): {{ $patientProfile->p1_gastric_history }} · Merokok (P2): {{ $patientProfile->p2_smoking }}</p>
                                <p class="text-ink-soft">NSAID (P3): {{ $patientProfile->p3_nsaid_usage }} · Tukak (P5): {{ $patientProfile->p5_ulcer_history ?? '-' }}</p>
                                <p class="text-ink-soft">Kortikosteroid (P6): {{ $patientProfile->p6_corticosteroid_usage ?? '-' }} · Alkohol (P7): {{ $patientProfile->p7_alcohol_usage ?? '-' }}</p>
                                @if($patientProfile->c3_family_cancer_history)
                                    <p class="text-status-risk-fg font-semibold">Riwayat Keluarga Ca Lambung/Esofagus: {{ $patientProfile->c3_family_cancer_history }}</p>
                                @endif
                            </div>
                        @else
                            <p class="text-[11px] text-ink-mute italic">Profil klinis belum dibagikan oleh mahasiswa.</p>
                        @endif
                    </x-card>
                </aside>

                <!-- Modal Tutup Sesi & Rekam Medis (D-05) -->
                <div x-show="closeModalOpen" x-cloak @keydown.escape.window="closeModalOpen = false" class="fixed inset-0 z-50 flex items-center justify-center bg-ink/40 p-4">
                    <form
                        method="POST"
                        action="{{ route('doctor.consultation.close', $ticket) }}"
                        class="w-full max-w-lg bg-surface rounded-card-sm border border-line p-5 space-y-3.5 shadow-float max-h-[90vh] overflow-y-auto"
                    >
                        @csrf
                        <div class="flex items-center justify-between border-b border-line pb-2">
                            <h3 class="text-base font-bold text-ink">Tutup Sesi &amp; Rekam Medis</h3>
                            <button type="button" @click="closeModalOpen = false" class="w-8 h-8 rounded-full border border-line flex items-center justify-center cursor-pointer">
                                <i data-lucide="x" class="w-4 h-4"></i>
                            </button>
                        </div>

                        <div class="space-y-1 text-xs">
                            <label for="final_diagnosis" class="font-semibold text-ink block">Diagnosis / Penilaian Akhir</label>
                            <input
                                id="final_diagnosis"
                                name="final_diagnosis"
                                type="text"
                                required
                                placeholder="Mis. Dispepsia Fungsional / Kelelahan Akut"
                                class="w-full h-10 rounded-control border border-line px-3 text-xs text-ink"
                            >
                        </div>

                        <div class="space-y-1 text-xs">
                            <label for="clinical_notes" class="font-semibold text-ink block">Catatan Medis</label>
                            <textarea
                                id="clinical_notes"
                                name="clinical_notes"
                                rows="3"
                                required
                                placeholder="Ringkasan anamnesis chat dan temuan..."
                                class="w-full rounded-control border border-line p-3 text-xs text-ink"
                            ></textarea>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                            <div>
                                <label for="referral_action" class="font-semibold text-ink block mb-1">Rekomendasi Tindak Lanjut</label>
                                <select id="referral_action" name="referral_action" class="w-full h-10 rounded-control border border-line px-3 text-xs text-ink bg-surface">
                                    <option value="Edukasi mandiri">Edukasi mandiri</option>
                                    <option value="Kontrol ulang">Kontrol ulang</option>
                                    <option value="Rujuk ke klinik">Rujuk ke klinik</option>
                                </select>
                            </div>
                            <div>
                                <label for="follow_up_date" class="font-semibold text-ink block mb-1">Tanggal Kontrol (Opsional)</label>
                                <input id="follow_up_date" name="follow_up_date" type="date" class="w-full h-10 rounded-control border border-line px-3 text-xs text-ink">
                            </div>
                        </div>

                        <div class="space-y-1 text-xs">
                            <label for="recommendations" class="font-semibold text-ink block">Detail Saran / Terapi Non-Farmakologi</label>
                            <textarea id="recommendations" name="recommendations" rows="2" class="w-full rounded-control border border-line p-3 text-xs text-ink"></textarea>
                        </div>

                        <label class="flex items-start gap-2 rounded-control bg-surface-soft border border-line p-3 text-xs cursor-pointer">
                            <input type="checkbox" name="learning_flag" value="1" class="mt-0.5 rounded border-line">
                            <span>Tandai valid untuk pembelajaran CBR (disimpan sebagai kasus berstatus <strong>pending_review</strong>).</span>
                        </label>

                        <div class="flex justify-end gap-2 pt-2 border-t border-line">
                            <x-button type="button" variant="secondary" class="h-9 px-4 text-xs" @click="closeModalOpen = false">Batal</x-button>
                            <x-button type="submit" variant="primary" class="h-9 px-4 text-xs">Simpan &amp; Tutup Sesi</x-button>
                        </div>
                    </form>
                </div>
            @endif
        </div>

        @push('scripts')
            <script>
                function doctorConsultationRoom(cfg) {
                    return {
                        messages: cfg.initialMessages || [],
                        status: cfg.initialStatus,
                        draft: '',
                        sending: false,
                        closeModalOpen: false,
                        contextOpen: false,
                        scrollBottom() {
                            this.$nextTick(() => {
                                if (this.$refs.chatScroll) {
                                    this.$refs.chatScroll.scrollTop = this.$refs.chatScroll.scrollHeight;
                                }
                            });
                        },
                        insertTemplate(txt) {
                            this.draft = this.draft ? `${this.draft}\n${txt}` : txt;
                        },
                        async poll() {
                            if (!cfg.messagesUrl) return;
                            const lastId = this.messages.length ? this.messages[this.messages.length - 1].id : 0;
                            try {
                                const res = await fetch(`${cfg.messagesUrl}?after_id=${lastId}`, { headers: { Accept: 'application/json' } });
                                if (!res.ok) return;
                                const data = await res.json();
                                this.status = data.status;
                                if (Array.isArray(data.messages) && data.messages.length > 0) {
                                    const seen = new Set(this.messages.map((m) => m.id));
                                    for (const m of data.messages) {
                                        if (!seen.has(m.id)) this.messages.push(m);
                                    }
                                    this.scrollBottom();
                                }
                            } catch (e) {}
                        },
                        async submitMessage() {
                            const text = this.draft.trim();
                            if (!text || this.sending || !cfg.sendUrl) return;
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
    @endif
</x-layouts.staff>
