<x-layouts.student>
    <x-slot:title>Konsultasi Dokter - CampusWell</x-slot:title>

    <div
        x-data="{
            confirmOpen: false,
            selectedDoctorId: null,
            selectedDoctorName: '',
            selectedDoctorSpec: '',
            selectedDoctorOnline: false,
            selectedDoctorSchedule: '',
            openConfirm(doc) {
                this.selectedDoctorId = doc.user_id;
                this.selectedDoctorName = doc.name;
                this.selectedDoctorSpec = doc.specialization;
                this.selectedDoctorOnline = doc.is_online;
                this.selectedDoctorSchedule = doc.practice_schedule;
                this.confirmOpen = true;
                document.body.classList.add('overflow-hidden');
                this.$nextTick(() => { window.initIcons && window.initIcons(); });
            },
            closeConfirm() {
                this.confirmOpen = false;
                document.body.classList.remove('overflow-hidden');
            }
        }"
        class="space-y-4 md:space-y-5 lg:space-y-6"
    >
        <div class="flex items-start justify-between gap-3">
            <div>
                <h1 class="text-[28px] leading-[34px] md:text-[30px] md:leading-[38px] lg:text-[32px] lg:leading-[40px] font-semibold text-ink tracking-tight">Konsultasi Dokter</h1>
                <p class="text-xs md:text-sm text-ink-mute mt-0.5">Terhubung langsung dengan tim medis Klinik Kampus.</p>
            </div>
            <a
                href="{{ route('student.consultations.history') }}"
                class="inline-flex items-center gap-1.5 rounded-full bg-surface border border-line px-3 h-9 text-xs font-semibold text-ink hover:bg-surface-soft shrink-0"
            >
                <i data-lucide="history" class="h-3.5 w-3.5"></i>
                <span>Riwayat</span>
            </a>
        </div>

        @if(session('info'))
            <div class="rounded-control bg-sky/70 border border-sky-strong/30 px-3.5 py-2.5 text-xs font-medium text-ink">
                {{ session('info') }}
            </div>
        @endif

        @if($errors->any())
            <div role="alert" class="rounded-control bg-status-risk-bg border border-status-risk-fg/30 px-3.5 py-2.5 text-xs font-medium text-status-risk-fg">
                {{ $errors->first() }}
            </div>
        @endif

        @if($source === 'alert' && $evaluation)
            <div class="p-3.5 rounded-card-sm bg-status-risk-bg/70 border border-status-risk-fg/30 text-xs space-y-1">
                <div class="flex items-center gap-2 font-bold text-status-risk-fg">
                    <i data-lucide="triangle-alert" class="w-4 h-4 shrink-0"></i>
                    <span>Ringkasan habit 7 hari &amp; alert CDS akan dikirim ke dokter</span>
                </div>
                <p class="text-ink-soft leading-relaxed">
                    Skrining terakhir ({{ $evaluation->date?->translatedFormat('d M Y') }}):
                    <strong class="text-ink">{{ $evaluation->final_level }}</strong>
                    — data hanya dikirim setelah kamu menyetujui konfirmasi berbagi.
                </p>
            </div>
        @else
            <div class="p-3.5 rounded-card-sm bg-lavender/60 border border-lavender text-xs space-y-1">
                <div class="flex items-center gap-2 font-semibold text-ink">
                    <i data-lucide="stethoscope" class="w-4 h-4 text-lavender-strong"></i>
                    <span>Layanan Tele-konsultasi Teks</span>
                </div>
                <p class="text-ink-soft leading-relaxed">
                    Dokter Online merespons dalam batas tunggu 30 menit. Dokter Offline tetap dapat menerima permintaan asinkron hingga jam praktik berikutnya.
                </p>
            </div>
        @endif

        @if($activeTicket)
            <div class="p-4 rounded-card border-2 border-ink/20 bg-sage/60 space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-bold text-ink">Tiket Aktif: {{ $activeTicket->ticket_number }}</span>
                    <span class="px-2.5 py-0.5 rounded-full bg-surface text-[11px] font-semibold text-ink">{{ ucfirst($activeTicket->status) }}</span>
                </div>
                <p class="text-xs text-ink-soft">Dokter: <strong class="text-ink">{{ $activeTicket->doctor?->name }}</strong></p>
                <a
                    href="{{ $activeTicket->status === 'requested' ? route('student.consultations.waiting', $activeTicket) : route('student.consultations.show', $activeTicket) }}"
                    class="inline-flex items-center justify-center rounded-full bg-ink text-white px-4 h-9 text-xs font-semibold"
                >
                    Lanjutkan Sesi
                </a>
            </div>
        @endif

        <!-- Daftar Dokter (M-07: 1 / 2 / 3 kolom) -->
        <section class="space-y-3 pt-1">
            <h2 class="text-sm md:text-base font-semibold text-ink">Dokter Klinik Tersedia</h2>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3 md:gap-4 lg:gap-5">
                @forelse($doctors as $doc)
                    <article class="bg-surface p-4 md:p-5 rounded-card border border-line shadow-card flex flex-col justify-between gap-3">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-11 h-11 rounded-full bg-sage flex items-center justify-center font-bold text-sm text-ink shrink-0">
                                    {{ strtoupper(substr($doc->user->name ?? 'D', 0, 2)) }}
                                </div>
                                <div class="min-w-0">
                                    <h3 class="text-sm font-semibold text-ink truncate">{{ $doc->user->name }}</h3>
                                    <p class="text-xs text-ink-mute truncate">{{ $doc->specialization }}</p>
                                    <span class="text-[11px] text-ink-soft block mt-0.5">{{ $doc->practiceScheduleSummary() }}</span>
                                </div>
                            </div>

                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold shrink-0 {{ $doc->is_online ? 'bg-status-normal-bg text-status-normal-fg' : 'bg-surface-soft text-ink-mute border border-line' }}">
                                <span class="w-2 h-2 rounded-full {{ $doc->is_online ? 'bg-status-normal-fg animate-pulse' : 'bg-ink-mute' }}"></span>
                                <span>{{ $doc->is_online ? 'Online' : 'Offline' }}</span>
                            </span>
                        </div>

                        <div class="pt-3 border-t border-line/60 flex items-center justify-between gap-2 flex-wrap">
                            <span class="text-[11px] text-ink-mute">
                                {{ $doc->is_online ? 'Siap chat langsung (tunggu 30 mnt)' : 'Balasan menyusul saat jam praktik' }}
                            </span>
                            <x-button
                                type="button"
                                variant="{{ $doc->is_online ? 'primary' : 'secondary' }}"
                                class="h-10 px-4 text-xs w-full sm:w-auto"
                                @click="openConfirm({
                                    user_id: {{ $doc->user_id }},
                                    name: {{ \Illuminate\Support\Js::from($doc->user->name) }},
                                    specialization: {{ \Illuminate\Support\Js::from($doc->specialization) }},
                                    is_online: {{ $doc->is_online ? 'true' : 'false' }},
                                    practice_schedule: {{ \Illuminate\Support\Js::from($doc->practiceScheduleSummary()) }}
                                })"
                            >
                                <i data-lucide="message-square" class="w-3.5 h-3.5" aria-hidden="true"></i>
                                <span>{{ $doc->is_online ? 'Mulai Konsultasi' : 'Kirim Permintaan' }}</span>
                            </x-button>
                        </div>
                    </article>
                @empty
                    <div class="md:col-span-2 lg:col-span-3">
                        <x-empty-state icon="stethoscope" title="Belum Ada Dokter" description="Jadwal dokter belum terdaftar di sistem." />
                    </div>
                @endforelse
            </div>
        </section>

        <!-- Modal / Bottom Sheet Konfirmasi Sebelum Chat (M-08) -->
        <div
            x-show="confirmOpen"
            x-cloak
            @keydown.escape.window="if (confirmOpen) closeConfirm()"
            class="fixed inset-0 z-50 flex items-end md:items-center justify-center p-0 md:p-4 bg-ink/40 backdrop-blur-[1px] overscroll-contain"
            role="dialog"
            aria-modal="true"
            aria-labelledby="m08-title"
        >
            <div class="absolute inset-0" @click="closeConfirm()"></div>

            <form
                method="POST"
                action="{{ route('student.consultations.store') }}"
                @click.stop
                class="student-modal-panel relative w-full md:max-w-[480px] bg-surface rounded-t-[28px] md:rounded-card shadow-float border border-line flex flex-col max-h-[92dvh] md:max-h-[90dvh] overflow-hidden"
            >
                <div class="md:hidden flex justify-center pt-3 pb-1 shrink-0">
                    <div class="w-10 h-1 bg-line rounded-full"></div>
                </div>
                @csrf
                <input type="hidden" name="doctor_id" :value="selectedDoctorId">
                <input type="hidden" name="source" value="{{ $source }}">
                <input type="hidden" name="evaluation_id" value="{{ $evaluation?->id }}">

                <div class="px-5 py-4 border-b border-line flex items-center justify-between shrink-0">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-ink-mute">Konfirmasi Sebelum Chat</p>
                        <h3 id="m08-title" class="text-base font-bold text-ink" x-text="selectedDoctorName"></h3>
                        <p class="text-xs text-ink-mute" x-text="selectedDoctorSpec"></p>
                    </div>
                    <button
                        type="button"
                        @click="closeConfirm()"
                        class="w-10 h-10 rounded-full bg-surface-soft border border-line flex items-center justify-center text-ink cursor-pointer"
                        aria-label="Tutup konfirmasi"
                    >
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>

                <div class="flex-1 overflow-y-auto p-5 space-y-4 text-xs">
                    <div class="rounded-control bg-surface-soft border border-line p-3.5 space-y-1.5">
                        <p class="font-semibold text-ink">Lampiran yang akan dibagikan ke dokter:</p>
                        <ul class="list-disc pl-4 space-y-1 text-ink-soft">
                            <li>Ringkasan habit 7 hari terakhir ({{ $habitCount }} hari tercatat)</li>
                            <li>Status skrining CDS terbaru ({{ $evaluation?->final_level ?? 'Belum ada evaluasi' }})</li>
                            <li>Detail keluhan &amp; tanda bahaya terakhir (bila ada)</li>
                        </ul>
                    </div>

                    <div x-show="!selectedDoctorOnline" class="rounded-control bg-butter/60 p-3 text-ink-soft">
                        Dokter sedang <strong>Offline</strong> (<span x-text="selectedDoctorSchedule"></span>). Permintaanmu tetap disimpan hingga jam praktik berikutnya.
                    </div>

                    <label class="flex items-start gap-2.5 p-3 rounded-control border border-line bg-surface cursor-pointer">
                        <input type="checkbox" name="consent_share_data" value="1" required class="mt-0.5 h-4 w-4 rounded border-line text-ink focus:ring-ink">
                        <span class="text-ink leading-relaxed">
                            <strong>Wajib:</strong> Saya menyetujui ringkasan habit 7 hari, alert CDS, dan detail keluhan dibagikan kepada dokter ini untuk keperluan konsultasi.
                        </span>
                    </label>

                    <label class="flex items-start gap-2.5 p-3 rounded-control border border-line bg-surface-soft cursor-pointer">
                        <input type="checkbox" name="consent_share_profile" value="1" class="mt-0.5 h-4 w-4 rounded border-line text-ink focus:ring-ink">
                        <span class="text-ink-soft leading-relaxed">
                            <strong>Opsional (terpisah):</strong> Izinkan dokter melihat profil faktor risiko dan profil klinis saya (riwayat maag/obat/keluarga). Data privat kehamilan tetap terlindungi.
                        </span>
                    </label>

                    <div class="space-y-1.5">
                        <label for="complaint_note" class="block font-semibold text-ink">Catatan keluhan singkat (opsional)</label>
                        <textarea
                            id="complaint_note"
                            name="complaint_note"
                            rows="2"
                            maxlength="500"
                            placeholder="Contoh: Ulu hati terasa perih sejak kemarin malam setelah begadang..."
                            class="w-full rounded-control border border-line bg-surface px-3 py-2 text-xs text-ink focus:outline-none focus:ring-2 focus:ring-ink"
                        ></textarea>
                    </div>

                    <p class="text-[11px] text-ink-mute leading-relaxed">
                        Hasil skrining bukan diagnosis. Bila muncul tanda bahaya darurat, segera menuju IGD terdekat tanpa menunggu balasan chat.
                    </p>
                </div>

                <div class="px-5 py-3.5 border-t border-line bg-surface flex items-center justify-end gap-2 shrink-0">
                    <x-button type="button" variant="secondary" class="h-10 px-4 text-xs" @click="closeConfirm()">Batal</x-button>
                    <x-button type="submit" variant="primary" class="h-10 px-5 text-xs">Kirim Permintaan</x-button>
                </div>
            </form>
        </div>
    </div>
</x-layouts.student>
