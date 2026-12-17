<x-layouts.student>
    <x-slot:title>Beranda - CampusWell Mahasiswa</x-slot:title>

    <div x-data="studentHomeHandler()" class="space-y-4">
        <div
            x-show="toastMessage"
            x-cloak
            role="status"
            class="fixed top-4 left-1/2 z-[60] -translate-x-1/2 rounded-full bg-ink px-5 py-3 text-xs font-semibold text-white shadow-float"
            x-text="toastMessage"
        ></div>
        <p x-show="alertErrorMessage" x-cloak role="alert" class="text-xs font-medium text-status-risk-fg" x-text="alertErrorMessage"></p>

        <!-- Header Greeting & Quick Log Trigger -->
        <div class="flex items-center justify-between gap-4 pt-1">
            <div class="min-w-0">
                <h1 class="text-[28px] leading-[34px] md:text-[30px] md:leading-[38px] lg:text-[32px] lg:leading-[40px] font-semibold text-ink tracking-tight">Kesehatanmu hari ini</h1>
                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 mt-1">
                    <p class="text-xs text-ink-mute md:hidden">{{ now()->translatedFormat('l, d F Y') }}</p>
                    <a href="{{ route('student.help') }}" class="inline-flex min-h-11 md:min-h-9 items-center gap-1.5 text-xs font-semibold text-ink underline underline-offset-2">
                        <i data-lucide="shield-alert" class="h-4 w-4" aria-hidden="true"></i>
                        Panduan keselamatan
                    </a>
                </div>
            </div>

            {{-- Ringkas (< md): FAB lingkaran hitam --}}
            <button 
                type="button"
                @click="openFormModal()"
                class="md:hidden w-14 h-14 rounded-full bg-ink text-white flex items-center justify-center shadow-float hover:scale-105 active:scale-95 transition-all shrink-0 cursor-pointer" 
                title="{{ $todayLog ? 'Ubah Log Hari Ini' : 'Isi Log Hari Ini' }}"
                aria-label="{{ $todayLog ? 'Ubah Log Hari Ini' : 'Isi Log Hari Ini' }}"
            >
                <i data-lucide="{{ $todayLog ? 'edit-3' : 'plus' }}" class="w-5 h-5" aria-hidden="true"></i>
            </button>

            {{-- Menengah & Luas (>= md): Tombol pil berlabel --}}
            <button 
                type="button"
                @click="openFormModal()"
                class="hidden md:inline-flex items-center justify-center gap-2 h-11 px-5 rounded-full bg-ink text-white text-xs font-semibold shadow-card hover:bg-black active:scale-[0.98] transition-all shrink-0 cursor-pointer"
            >
                <i data-lucide="{{ $todayLog ? 'edit-3' : 'plus' }}" class="w-4 h-4" aria-hidden="true"></i>
                <span>{{ $todayLog ? 'Ubah log hari ini' : 'Isi log hari ini' }}</span>
            </button>
        </div>

        @php
            $trendDays = $historyLogs->reverse()->values();
            if ($todayLog) {
                $trendDays = $trendDays->push($todayLog)->take(-7)->values();
            }
        @endphp

        <x-page-grid>
            {{-- Kolom Kiri (Luas: 8 col) / Flow langsung di Ringkas & Menengah --}}
            <div class="contents lg:flex lg:flex-col lg:col-span-8 lg:gap-6">
                <!-- 1. Kartu Kesejahteraan (Sage) -->
                <x-card tone="sage" class="md:col-span-2 md:order-2 lg:order-none space-y-4 relative overflow-hidden">
                    <div class="flex items-center justify-between gap-2 flex-wrap">
                        @if($todayEvaluation)
                            @php
                                $evaluationUi = $todayEvaluation->ui ?? [];
                                $hasActiveAlert = !empty($todayEvaluation->safety['triggered'])
                                    || !empty($evaluationUi['safety_screen'])
                                    || !empty($evaluationUi['modal'])
                                    || !empty($evaluationUi['banner']);
                                $badgeLevel = $hasActiveAlert ? 'risk' : (!empty($evaluationUi['card']) ? 'self_care' : 'normal');
                                $badgeLabel = $hasActiveAlert
                                    ? 'Perlu Perhatian Klinis'
                                    : (!empty($evaluationUi['card'])
                                        ? 'Perhatian Mandiri'
                                        : (!empty($evaluationUi['toast'])
                                            ? 'Status Terjaga Baik'
                                            : 'Sedang Dalam Pemantauan'));
                            @endphp
                            <x-badge-status :level="$badgeLevel" :label="$badgeLabel" />
                        @else
                            <x-badge-status level="normal" label="Belum Ada Log Hari Ini" />
                        @endif

                        <span class="text-[11px] font-semibold text-ink-mute">
                            {{ $todayLog ? 'Tercatat ' . $todayLog->updated_at->format('H:i') : 'Rekomendasi Harian' }}
                        </span>
                    </div>

                    <div class="grid grid-cols-2 gap-4 items-end">
                        <div>
                            <span class="text-[11px] font-medium text-ink-soft block uppercase tracking-wider">Durasi Tidur</span>
                            <div class="flex items-baseline gap-1.5 mt-0.5">
                                <span class="text-[44px] leading-none md:text-[56px] lg:text-[64px] font-medium tracking-tight text-ink">
                                    {{ $todayLog ? number_format($todayLog->sleep_hours, 1) : '-' }}
                                </span>
                                <span class="text-xs md:text-sm text-ink-soft font-semibold">jam</span>
                            </div>
                        </div>

                        <div class="text-right">
                            <span class="text-[11px] font-medium text-ink-soft block uppercase tracking-wider">Streak Kurang Tidur</span>
                            <div class="flex items-baseline justify-end gap-1 mt-0.5">
                                <span class="text-2xl md:text-3xl font-bold {{ ($derived['sleep_streak'] ?? 0) >= 2 ? 'text-status-risk-fg' : 'text-ink' }}">
                                    {{ $derived['sleep_streak'] ?? 0 }}
                                </span>
                                <span class="text-xs text-ink-soft font-medium">hari (&lt;6j)</span>
                            </div>
                        </div>
                    </div>

                    {{-- Mini Grafik 7 Hari (lebih detail pada layar menengah/luas) --}}
                    @if($trendDays->isNotEmpty())
                        <div class="rounded-card-sm bg-surface/65 border border-white/70 p-3 space-y-2">
                            <div class="flex items-center justify-between text-[11px] font-semibold text-ink-soft">
                                <span>Tren Tidur {{ $trendDays->count() }} Hari Terakhir</span>
                                <a href="{{ route('student.history') }}" class="text-ink hover:underline">Lihat detail &rarr;</a>
                            </div>
                            <div class="grid grid-cols-7 gap-1.5 sm:gap-2 items-end h-16 md:h-20 pt-2">
                                @foreach($trendDays as $dayLog)
                                    @php
                                        $hours = (float) $dayLog->sleep_hours;
                                        $pct = max(14, min(100, (int) round(($hours / 10) * 100)));
                                        $isLowSleep = $hours < 6;
                                    @endphp
                                    <div class="flex flex-col items-center justify-end h-full gap-1">
                                        <span class="hidden md:block text-[10px] font-semibold text-ink-soft leading-none">{{ number_format($hours, 1) }}</span>
                                        <div class="w-full max-w-[28px] bg-surface rounded-full h-10 md:h-12 flex items-end overflow-hidden border border-line/40">
                                            <div
                                                class="w-full rounded-full transition-all {{ $isLowSleep ? 'bg-status-risk-fg/75' : 'bg-sage-strong' }}"
                                                style="height: {{ $pct }}%;"
                                                title="{{ \Carbon\Carbon::parse($dayLog->date)->translatedFormat('d M') }}: {{ number_format($hours, 1) }} jam"
                                            ></div>
                                        </div>
                                        <span class="text-[10px] text-ink-mute leading-none">{{ \Carbon\Carbon::parse($dayLog->date)->translatedFormat('D') }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <p class="text-xs md:text-sm text-ink-soft leading-relaxed pt-1 border-t border-line/40 max-w-prose">
                        @if($todayEvaluation && !empty($todayEvaluation->safety['triggered']))
                            Tanda keselamatan terdeteksi. Ikuti arahan pada peringatan keselamatan dan jangan menunggu balasan chat bila perlu bantuan segera.
                        @elseif($todayEvaluation && (!empty($evaluationUi['modal']) || !empty($evaluationUi['banner']) || !empty($evaluationUi['safety_screen'])))
                            Terdapat indikasi kelelahan atau gangguan lambung berulang. Konsultasi dokter klinik dianjurkan.
                        @elseif($todayEvaluation && !empty($evaluationUi['card']))
                            Kondisi fisikmu memerlukan pemulihan mandiri: atur jadwal tidur lebih awal dan hindari pemicu asam lambung.
                        @elseif($todayEvaluation && $todayEvaluation->cooldown_suppressed)
                            Evaluasi tersimpan. Pemberitahuan modal ditunda karena masa jeda atau konsultasi yang sedang berlangsung.
                        @elseif($todayEvaluation && !empty($evaluationUi['toast']))
                            Pola istirahat dan nutrisimu terjaga seimbang. Terus pertahankan pola hidup sehat ini!
                        @elseif($todayLog)
                            Evaluasi hari ini tersimpan. Lanjutkan pencatatan untuk memantau perubahan kondisi.
                        @else
                            Luangkan waktu 45 detik untuk mengisi log kebiasaan agar sistem skrining dapat mendeteksi risiko sedini mungkin.
                        @endif
                    </p>
                </x-card>

                <!-- 2. Grid 4 Mini Cards -->
                <div class="md:col-span-2 md:order-3 lg:order-none grid grid-cols-2 md:grid-cols-4 gap-2.5 md:gap-4">
                    <!-- Tidur Mini Card -->
                    <div class="bg-surface p-3.5 md:p-4 rounded-card border border-line/60 shadow-card flex flex-col justify-between gap-2">
                        <div class="flex items-center justify-between text-ink-mute">
                            <span class="text-[11px] font-bold uppercase tracking-wider">Tidur</span>
                            <div class="w-7 h-7 rounded-full bg-sage/60 text-ink flex items-center justify-center">
                                <i data-lucide="moon" class="w-3.5 h-3.5" aria-hidden="true"></i>
                            </div>
                        </div>
                        <div>
                            <div class="text-xl font-bold text-ink">
                                {{ $todayLog ? number_format($todayLog->sleep_hours, 1) . ' jam' : 'Belum diisi' }}
                            </div>
                            <span class="text-[11px] text-ink-mute">
                                {{ ($derived['sleep_streak'] ?? 0) > 1 ? ($derived['sleep_streak'] . ' hr beruntun <6j') : 'Target: 7-9 jam' }}
                            </span>
                        </div>
                    </div>

                    <!-- Pola Makan Mini Card -->
                    <div class="bg-surface p-3.5 md:p-4 rounded-card border border-line/60 shadow-card flex flex-col justify-between gap-2">
                        <div class="flex items-center justify-between text-ink-mute">
                            <span class="text-[11px] font-bold uppercase tracking-wider">Makan</span>
                            <div class="w-7 h-7 rounded-full bg-lavender/60 text-ink flex items-center justify-center">
                                <i data-lucide="utensils" class="w-3.5 h-3.5" aria-hidden="true"></i>
                            </div>
                        </div>
                        <div>
                            <div class="text-xl font-bold text-ink">
                                {{ $todayLog ? $todayLog->meal_freq . 'x sehari' : 'Belum diisi' }}
                            </div>
                            <span class="text-[11px] text-ink-mute truncate block">
                                {{ $todayLog && !empty($todayLog->food_categories) ? implode(', ', array_slice($todayLog->food_categories, 0, 2)) : 'Teratur 3x' }}
                            </span>
                        </div>
                    </div>

                    <!-- Stres Mini Card -->
                    <div class="bg-surface p-3.5 md:p-4 rounded-card border border-line/60 shadow-card flex flex-col justify-between gap-2">
                        <div class="flex items-center justify-between text-ink-mute">
                            <span class="text-[11px] font-bold uppercase tracking-wider">Stres</span>
                            <div class="w-7 h-7 rounded-full bg-butter/60 text-ink flex items-center justify-center">
                                <i data-lucide="activity" class="w-3.5 h-3.5" aria-hidden="true"></i>
                            </div>
                        </div>
                        <div>
                            <div class="text-xl font-bold text-ink">
                                {{ $todayLog ? 'Skala ' . $todayLog->stress_level . '/5' : 'Belum diisi' }}
                            </div>
                            <span class="text-[11px] text-ink-mute">
                                @php
                                    $stressLabels = [1 => 'Tenang', 2 => 'Ringan', 3 => 'Menekan', 4 => 'Berat', 5 => 'Kewalahan'];
                                @endphp
                                {{ $todayLog ? ($stressLabels[$todayLog->stress_level] ?? 'Terkendali') : 'Terkendali' }}
                            </span>
                        </div>
                    </div>

                    <!-- Kesegaran Mini Card -->
                    <div class="bg-surface p-3.5 md:p-4 rounded-card border border-line/60 shadow-card flex flex-col justify-between gap-2">
                        <div class="flex items-center justify-between text-ink-mute">
                            <span class="text-[11px] font-bold uppercase tracking-wider">Kesegaran</span>
                            <div class="w-7 h-7 rounded-full bg-sky/60 text-ink flex items-center justify-center">
                                <i data-lucide="sun" class="w-3.5 h-3.5" aria-hidden="true"></i>
                            </div>
                        </div>
                        <div>
                            <div class="text-xl font-bold text-ink">
                                {{ $todayLog ? 'Skala ' . $todayLog->freshness . '/5' : 'Belum diisi' }}
                            </div>
                            <span class="text-[11px] text-ink-mute">
                                {{ $todayLog ? ($todayLog->freshness >= 4 ? 'Segar bugar' : ($todayLog->freshness <= 2 ? 'Lelah/Kurang segar' : 'Cukup segar')) : 'Bangun pagi' }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Kolom Kanan (Luas: 4 col) / Terintegrasi di Ringkas & Menengah --}}
            <div class="contents lg:flex lg:flex-col lg:col-span-4 lg:gap-6">
                @if($safetyBanner['triggered'] ?? false)
                    <section role="alert" class="md:col-span-2 md:order-1 lg:order-none space-y-3 rounded-card border-2 border-status-risk-fg/30 bg-status-risk-bg p-4 shadow-card">
                        <div class="flex items-start gap-3">
                            <i data-lucide="shield-alert" class="mt-0.5 h-5 w-5 shrink-0 text-status-risk-fg" aria-hidden="true"></i>
                            <div class="space-y-1">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-status-risk-fg">Peringatan keselamatan</p>
                                <h2 class="text-sm font-bold text-ink">{{ $safetyBannerText['title'] }}</h2>
                                <p class="text-xs leading-relaxed text-ink-soft">{{ $safetyBannerText['message'] }}</p>
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @if($safetyBannerText['clinic_phone'] !== '')
                                <a href="tel:{{ $safetyBannerText['clinic_phone'] }}" class="inline-flex min-h-10 items-center justify-center rounded-full bg-surface px-4 text-xs font-semibold text-ink">
                                    Telepon {{ $safetyBannerText['clinic_name'] !== '' ? $safetyBannerText['clinic_name'] : 'Klinik kampus' }}
                                </a>
                            @endif
                            @if($safetyBannerText['emergency_phone'] !== '')
                                <a href="tel:{{ $safetyBannerText['emergency_phone'] }}" class="inline-flex min-h-10 items-center justify-center rounded-full bg-status-risk-fg px-4 text-xs font-semibold text-white">
                                    Hubungi bantuan darurat
                                </a>
                            @endif
                            @if($safetyBannerText['clinic_phone'] === '' && $safetyBannerText['emergency_phone'] === '')
                                <p class="text-[11px] leading-relaxed text-status-risk-fg">
                                    Nomor layanan belum dikonfigurasi. Segera hubungi fasilitas kesehatan terdekat.
                                </p>
                            @endif
                        </div>
                    </section>
                @endif

                <!-- Active alert banners follow AlertPolicyService state. -->
                @foreach($displayAlerts as $alert)
                    <div x-data="{ dismissed: false }" x-show="!dismissed" x-transition class="md:col-span-2 md:order-1 lg:order-none space-y-2">
                        <x-alert-cds
                            level="risk"
                            :title="$alert['title']"
                            :description="implode(' ', $alert['reasons'])"
                            :score="$alert['score']"
                            :ruleIds="$alert['rule_ids']"
                            actionLabel="Konsultasi ke Dokter"
                            actionRoute="{{ route('student.consultation') }}?alert={{ $alert['type'] }}"
                        />
                        <div class="flex justify-end px-1">
                            <button
                                type="button"
                                @click="dismissAlert('{{ $alert['type'] }}').then(success => { if (success) dismissed = true; })"
                                :disabled="dismissingAlertTypes.length > 0"
                                class="text-[11px] font-medium text-ink-mute hover:text-ink hover:underline cursor-pointer flex items-center gap-1"
                            >
                                <i data-lucide="bell-off" class="w-3 h-3" aria-hidden="true"></i>
                                <span>Tutup & Jangan Ingatkan</span>
                            </button>
                        </div>
                    </div>
                @endforeach

                <!-- 3. Kartu Aksi "Log Hari Ini" (Butter) -->
                <x-card tone="butter" class="md:col-span-1 md:order-4 lg:order-none space-y-3 flex flex-col justify-between">
                    <div class="space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2 min-w-0">
                                <div class="w-7 h-7 rounded-full {{ $todayLog ? 'bg-status-normal-bg text-status-normal-fg' : 'bg-ink text-white' }} flex items-center justify-center shrink-0">
                                    <i data-lucide="{{ $todayLog ? 'check' : 'check-circle' }}" class="w-4 h-4" aria-hidden="true"></i>
                                </div>
                                <h3 class="text-sm font-bold text-ink truncate">
                                    {{ $todayLog ? 'Log Hari Ini Selesai' : 'Log Kebiasaan Hari Ini' }}
                                </h3>
                            </div>
                            <span class="text-[11px] font-bold {{ $todayLog ? 'text-status-normal-fg bg-status-normal-bg' : 'text-ink bg-surface' }} px-2.5 py-0.5 rounded-full border border-line/40 shrink-0">
                                {{ $todayLog ? 'Sudah Tercatat' : 'Belum Diisi' }}
                            </span>
                        </div>

                        <p class="text-xs text-ink-soft leading-relaxed">
                            @if($todayLog)
                                Kamu telah memperbarui log kebiasaan sehat hari ini pada pukul {{ $todayLog->updated_at->format('H:i') }} WIB. Kamu dapat mengubah nilai kapan saja jika ada perubahan.
                            @else
                                Catat durasi tidur semalam, frekuensi makan, stres, dan keluhan fisik harianmu untuk menjaga kebugaran akademik.
                            @endif
                        </p>
                    </div>

                    <div class="pt-1">
                        @if($todayLog)
                            <button 
                                type="button" 
                                @click="openFormModal()"
                                class="w-full h-11 rounded-full bg-surface border border-line text-ink font-semibold text-xs flex items-center justify-center gap-2 hover:bg-surface-soft active:scale-[0.99] transition-all shadow-xs cursor-pointer"
                            >
                                <i data-lucide="edit-3" class="w-3.5 h-3.5" aria-hidden="true"></i>
                                <span>Ubah Log Hari Ini</span>
                            </button>
                        @else
                            <button 
                                type="button" 
                                @click="openFormModal()"
                                class="w-full h-11 rounded-full bg-ink text-white font-semibold text-xs flex items-center justify-center gap-2 hover:bg-ink/90 active:scale-[0.99] transition-all shadow-card cursor-pointer"
                            >
                                <i data-lucide="plus" class="w-4 h-4" aria-hidden="true"></i>
                                <span>Isi Log Sekarang (≤ 45 dtk)</span>
                            </button>
                        @endif
                    </div>
                </x-card>

                @if($weeklyCheckinDue)
                    <x-card tone="sage" class="md:col-span-2 md:order-5 lg:order-none space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-wider text-ink-mute">Check-in mingguan</p>
                                <h3 class="text-sm font-bold text-ink mt-1">Bagaimana aktivitasmu minggu ini?</h3>
                                <p class="text-xs text-ink-soft mt-1">Tidak memblokir log harian dan dapat ditunda 3 hari.</p>
                            </div>
                            <i data-lucide="check-circle" class="h-5 w-5 text-sage-strong" aria-hidden="true"></i>
                        </div>

                        <form method="POST" action="{{ route('student.weekly-checkins.store') }}" class="space-y-3">
                            @csrf
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <label class="text-xs font-semibold text-ink">
                                    K1. Keluhan mengganggu aktivitas
                                    <select name="interference" required class="mt-1 w-full h-10 rounded-control border border-line bg-surface px-3 text-xs">
                                        <option value="0">0 hari</option>
                                        <option value="1-2">1–2 hari</option>
                                        <option value=">=3">≥ 3 hari</option>
                                    </select>
                                </label>
                                <label class="text-xs font-semibold text-ink">
                                    K2. Obat maag bebas
                                    <select name="otc_use" required class="mt-1 w-full h-10 rounded-control border border-line bg-surface px-3 text-xs">
                                        <option value="Tidak">Tidak</option>
                                        <option value="Kadang">Kadang</option>
                                        <option value="Rutin">Rutin</option>
                                    </select>
                                </label>
                                <label class="text-xs font-semibold text-ink">
                                    K3. Apakah keluhan membaik?
                                    <select name="otc_improved" class="mt-1 w-full h-10 rounded-control border border-line bg-surface px-3 text-xs">
                                        <option value="">Tidak berlaku</option>
                                        <option value="Ya">Ya</option>
                                        <option value="Belum">Belum</option>
                                        <option value="Tidak">Tidak</option>
                                    </select>
                                </label>
                            </div>
                            <p class="text-[11px] leading-relaxed text-ink-mute">
                                Instrumen PHQ-2 dan GAD-2 belum diaktifkan karena versi bahasa Indonesia tervalidasi dan rujukan konseling belum dikonfirmasi.
                            </p>
                            <div class="flex flex-wrap gap-2">
                                <button type="submit" class="h-10 rounded-full bg-ink px-4 text-xs font-semibold text-white">Simpan check-in</button>
                                <button
                                    type="submit"
                                    formaction="{{ route('student.weekly-checkins.snooze') }}"
                                    class="h-10 rounded-full border border-line bg-surface px-4 text-xs font-semibold text-ink"
                                >
                                    Tunda 3 hari
                                </button>
                            </div>
                        </form>
                    </x-card>
                @endif

                @if($counselingReferral)
                    <section role="status" class="md:col-span-2 md:order-5 lg:order-none rounded-card border border-status-self-fg/30 bg-status-self-bg p-4">
                        <h3 class="text-sm font-bold text-ink">Arahan layanan konseling kampus</h3>
                        <p class="text-xs leading-relaxed text-ink-soft mt-1">
                            Skor PHQ-2 atau GAD-2 menunjukkan perlu dukungan tambahan. Hasil ini bukan diagnosis kondisi jiwa.
                        </p>
                        <p class="text-xs font-semibold text-ink mt-2">Hubungi layanan konseling kampus yang tersedia untuk dukungan lebih lanjut.</p>
                    </section>
                @endif

                @if($bodyWeightDue)
                    <x-card tone="lavender" class="md:col-span-2 md:order-5 lg:order-none space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-wider text-ink-mute">Berat badan mingguan</p>
                                <h3 class="text-sm font-bold text-ink mt-1">Catatan opsional tanpa target berat badan</h3>
                                <p class="text-xs text-ink-soft mt-1">
                                    {{ $latestBodyWeight ? 'Terakhir: ' . number_format((float) $latestBodyWeight->weight_kg, 1) . ' kg pada ' . $latestBodyWeight->recorded_on->translatedFormat('d M Y') : 'Belum ada catatan berat badan.' }}
                                </p>
                                <p class="text-xs text-ink-soft mt-1">Pencatatan tersedia setiap 7 hari.</p>
                            </div>
                            <i data-lucide="activity" class="h-5 w-5 text-lavender-strong" aria-hidden="true"></i>
                        </div>
                        <form method="POST" action="{{ route('student.body-weights.store') }}" class="flex flex-wrap items-end gap-2">
                            @csrf
                            <label class="text-xs font-semibold text-ink flex-1 min-w-[150px]">
                                Berat badan (kg)
                                <input name="weight_kg" type="number" step="0.1" min="1" max="400" required class="mt-1 w-full h-10 rounded-control border border-line bg-surface px-3 text-xs">
                            </label>
                            <label class="text-xs font-semibold text-ink">
                                Tanggal
                                <input name="recorded_on" type="date" value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}" class="mt-1 h-10 rounded-control border border-line bg-surface px-3 text-xs">
                            </label>
                            <button type="submit" class="h-10 rounded-full bg-ink px-4 text-xs font-semibold text-white">Simpan</button>
                        </form>
                    </x-card>
                @endif

                <!-- 5. Kartu Konsultasi Klinik Kampus (Lavender) -->
                <x-card tone="lavender" class="md:col-span-1 md:order-5 lg:order-none space-y-3 flex flex-col justify-between">
                    <div class="space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2 min-w-0">
                                <div class="w-7 h-7 rounded-full bg-ink text-white flex items-center justify-center shrink-0">
                                    <i data-lucide="stethoscope" class="w-4 h-4 text-lavender" aria-hidden="true"></i>
                                </div>
                                <h3 class="text-sm font-bold text-ink truncate">Layanan Klinik Kampus</h3>
                            </div>

                            @if($onlineDoctors->isNotEmpty())
                                <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-status-normal-fg bg-status-normal-bg px-2.5 py-0.5 rounded-full shrink-0">
                                    <span class="w-1.5 h-1.5 rounded-full bg-status-normal-fg animate-pulse"></span>
                                    <span>{{ $onlineDoctors->count() }} Dokter Online</span>
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-ink-mute bg-surface px-2.5 py-0.5 rounded-full border border-line/40 shrink-0">
                                    <span>Jadwal Asinkron</span>
                                </span>
                            @endif
                        </div>

                        <p class="text-xs text-ink-soft leading-relaxed">
                            Butuh saran medis langsung dari tenaga kesehatan kampus? Mulai konsultasi tele-medis dengan data skrining 7 hari terlampir.
                        </p>
                    </div>

                    <div class="pt-1">
                        <a 
                            href="{{ route('student.consultation') }}" 
                            class="w-full h-11 rounded-full bg-surface border border-line text-ink font-semibold text-xs flex items-center justify-center gap-2 hover:bg-surface-soft active:scale-[0.99] transition-all shadow-xs"
                        >
                            <i data-lucide="message-square" class="w-3.5 h-3.5" aria-hidden="true"></i>
                            <span>Buka Ruang Konsultasi</span>
                        </a>
                    </div>
                </x-card>
            </div>
        </x-page-grid>

        <!-- ========================================================================= -->
        <!-- MODAL M-04: FORM HABIT TRACKER (Bottom Sheet Mobile / Center Modal Desktop) -->
        <!-- ========================================================================= -->
        <div 
            x-show="formModalOpen" 
            x-cloak
            @keydown.escape.window="if (formModalOpen) confirmCloseFormModal()"
            class="fixed inset-0 z-50 overflow-y-auto overscroll-contain"
            role="dialog" 
            aria-modal="true"
            aria-labelledby="habit-modal-title"
        >
            <!-- Backdrop -->
            <div 
                x-show="formModalOpen"
                x-transition:enter="ease-out duration-200"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="ease-in duration-150"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                class="fixed inset-0 bg-ink/40 backdrop-blur-xs"
                @click="confirmCloseFormModal()"
            ></div>

            <div class="min-h-full flex items-end md:items-center justify-center p-0 md:p-4 text-center">
                <div 
                    x-show="formModalOpen"
                    x-transition:enter="ease-out duration-250"
                    x-transition:enter-start="translate-y-full md:translate-y-0 md:scale-95 opacity-0"
                    x-transition:enter-end="translate-y-0 md:scale-100 opacity-100"
                    x-transition:leave="ease-in duration-200"
                    x-transition:leave-start="translate-y-0 md:scale-100 opacity-100"
                    x-transition:leave-end="translate-y-full md:translate-y-0 md:scale-95 opacity-0"
                    class="student-modal-panel w-full md:max-w-[480px] bg-canvas text-left rounded-t-[28px] md:rounded-[28px] shadow-float overflow-hidden flex flex-col max-h-[92dvh] md:max-h-[90dvh] border border-line/60 relative"
                    @click.stop
                >
                    <!-- Drag Handle (Mobile) -->
                    <div class="md:hidden flex justify-center pt-3 pb-1 bg-surface shrink-0">
                        <div class="w-12 h-1.5 bg-line rounded-full"></div>
                    </div>

                    <!-- Modal Header -->
                    <div class="px-5 py-3.5 bg-surface border-b border-line/50 flex items-center justify-between shrink-0">
                        <div>
                            <h2 id="habit-modal-title" class="text-base font-bold text-ink">Log Kebiasaan Hari Ini</h2>
                            <p class="text-[11px] text-ink-mute">{{ now()->translatedFormat('l, d F Y') }}</p>
                        </div>
                        <button 
                            type="button" 
                            @click="confirmCloseFormModal()" 
                            aria-label="Tutup form log harian"
                            class="w-9 h-9 rounded-full bg-surface-soft border border-line flex items-center justify-center text-ink-mute hover:text-ink cursor-pointer"
                        >
                            <i data-lucide="x" class="w-4 h-4" aria-hidden="true"></i>
                        </button>
                    </div>

                    <!-- Modal Scrollable Body -->
                    <form id="habitForm" @submit.prevent="submitHabitLog()" class="overflow-y-auto overscroll-contain p-4 space-y-4 flex-1">
                        <!-- Error Banner (If Any) -->
                        <div x-show="errorMessage" x-cloak class="p-3 rounded-control bg-status-risk-bg text-status-risk-fg text-xs flex items-center gap-2">
                            <i data-lucide="alert-circle" class="w-4 h-4 shrink-0"></i>
                            <span x-text="errorMessage"></span>
                        </div>

                        <a href="{{ route('student.help') }}" target="_blank" rel="noopener" class="inline-flex min-h-11 items-center gap-2 text-xs font-semibold text-ink underline underline-offset-2">
                            <i data-lucide="shield-alert" class="h-4 w-4"></i>
                            Baca panduan tanda bahaya (tab baru)
                        </a>

                        <!-- 1. D1: Durasi Tidur (Sage Block) -->
                        <div class="p-4 rounded-card-sm bg-sage/40 border border-sage/60 space-y-2">
                            <div class="flex items-center justify-between">
                                <label class="text-xs font-bold text-ink uppercase tracking-wider flex items-center gap-1.5">
                                    <i data-lucide="moon" class="w-3.5 h-3.5 text-sage-strong"></i>
                                    <span>Durasi Tidur Semalam (D1)</span>
                                </label>
                                <div class="flex items-baseline gap-1">
                                    <span class="text-2xl font-extrabold text-ink" x-text="formData.sleep_hours"></span>
                                    <span class="text-xs text-ink-mute font-semibold">jam</span>
                                </div>
                            </div>
                            
                            <input 
                                type="range" 
                                min="0" 
                                max="14" 
                                step="0.5" 
                                x-model.number="formData.sleep_hours"
                                class="w-full h-2 bg-white/80 rounded-lg appearance-none cursor-pointer accent-ink focus:outline-none"
                            >
                            <p x-show="fieldError('sleep_hours')" x-text="fieldError('sleep_hours')" class="text-[11px] text-status-risk-fg"></p>

                            <div class="flex justify-between text-[11px] text-ink-mute">
                                <span>Kurang (&lt;6j)</span>
                                <span>Ideal (7-9j)</span>
                                <span>Panjang (&gt;10j)</span>
                            </div>
                        </div>

                        <!-- 2. D2, D3, D4: Pola Makan (Lavender Block) -->
                        <div class="p-4 rounded-card-sm bg-lavender/40 border border-lavender/60 space-y-3.5">
                            <label class="text-xs font-bold text-ink uppercase tracking-wider flex items-center gap-1.5">
                                <i data-lucide="utensils" class="w-3.5 h-3.5 text-lavender-strong"></i>
                                <span>Pola Makan & Nutrisi</span>
                            </label>

                            <!-- D2: Frekuensi Makan -->
                            <div class="space-y-1.5">
                                <span class="text-xs font-semibold text-ink-soft block">Frekuensi Makan Utama (D2)</span>
                                <div class="grid grid-cols-6 gap-1 bg-surface p-1 rounded-control border border-line/60">
                                    <template x-for="n in [0, 1, 2, 3, 4, 5]" :key="n">
                                        <button 
                                            type="button" 
                                            @click="formData.meal_freq = n"
                                            :class="formData.meal_freq === n ? 'bg-ink text-white shadow-xs font-bold' : 'text-ink hover:bg-surface-soft font-medium'"
                                            class="h-9 rounded-lg text-xs transition-all flex items-center justify-center cursor-pointer"
                                            x-text="n === 5 ? '5+' : n"
                                        ></button>
                                    </template>
                                </div>
                                <p x-show="fieldError('meal_freq')" x-text="fieldError('meal_freq')" class="text-[11px] text-status-risk-fg"></p>
                            </div>

                            <!-- D3: Kategori Makanan Pemicu -->
                            <div class="space-y-1.5">
                                <span class="text-xs font-semibold text-ink-soft block">Makanan / Minuman Hari Ini (D3)</span>
                                <div class="flex flex-wrap gap-1.5">
                                    <template x-for="cat in foodCategoryOptions" :key="cat">
                                        <button 
                                            type="button" 
                                            @click="toggleFoodCategory(cat)"
                                            :class="formData.food_categories.includes(cat) ? 'bg-ink text-white font-semibold' : 'bg-surface text-ink border border-line/60 font-medium hover:bg-surface-soft'"
                                            class="px-3 py-1.5 rounded-full text-xs transition-all cursor-pointer select-none"
                                            x-text="foodCategoryLabel(cat)"
                                        ></button>
                                    </template>
                                </div>
                                <p class="text-[10px] text-ink-mute">Kategori pemicu yang dihitung: {{ implode(', ', $foodTriggerCategories) }}. Kategori lain tetap dicatat tanpa menambah skor.</p>
                                <p x-show="fieldError('food_categories')" x-text="fieldError('food_categories')" class="text-[11px] text-status-risk-fg"></p>
                            </div>

                            <!-- D4: Jarak Makan Terakhir ke Tidur -->
                            <div class="space-y-1.5 pt-1">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-semibold text-ink-soft">Jarak Makan Malam ke Tidur (D4)</span>
                                    <span class="text-xs font-bold text-ink" x-text="formData.no_late_eating ? 'Tidak makan malam' : formData.late_eating_hours + ' jam'"></span>
                                </div>

                                <div x-show="!formData.no_late_eating" class="py-1">
                                    <input 
                                        type="range" 
                                        min="0" 
                                        max="6" 
                                        step="1" 
                                        x-model.number="formData.late_eating_hours"
                                        class="w-full h-2 bg-white/80 rounded-lg appearance-none cursor-pointer accent-ink focus:outline-none"
                                    >
                                    <div class="flex justify-between text-[10px] text-ink-mute mt-1">
                                        <span>0j (Langsung tidur)</span>
                                        <span>&ge; 2j (Aman)</span>
                                        <span>6j+</span>
                                    </div>
                                </div>

                                <label class="flex items-center gap-2 cursor-pointer pt-1">
                                    <input 
                                        type="checkbox" 
                                        x-model="formData.no_late_eating" 
                                        class="rounded text-ink focus:ring-ink"
                                    >
                                    <span class="text-xs text-ink-soft">Tidak makan malam hari ini</span>
                                </label>
                                <p x-show="fieldError('late_eating_hours')" x-text="fieldError('late_eating_hours')" class="text-[11px] text-status-risk-fg"></p>
                            </div>

                            <!-- D8: Catatan Hari Ini -->
                            <div class="space-y-1.5 border-t border-line/50 pt-3">
                                <span class="text-xs font-semibold text-ink-soft block">Catatan Hari Ini (D8)</span>
                                <div class="flex flex-wrap gap-1.5">
                                    <template x-for="flag in dailyFlagOptions" :key="flag">
                                        <button
                                            type="button"
                                            @click="toggleDailyFlag(flag)"
                                            :class="formData.daily_flags.includes(flag) ? 'bg-ink text-white font-semibold' : 'bg-surface text-ink border border-line/60 font-medium hover:bg-surface-soft'"
                                            class="px-2.5 py-1.5 rounded-full text-xs transition-all cursor-pointer select-none"
                                            x-text="dailyFlagLabels[flag]"
                                        ></button>
                                    </template>
                                </div>
                                <p class="text-[10px] text-ink-mute">Boleh pilih beberapa; kosongkan jika tidak ada.</p>
                                <p x-show="fieldError('daily_flags')" x-text="fieldError('daily_flags')" class="text-[11px] text-status-risk-fg"></p>
                            </div>
                        </div>

                        <!-- 3. D5, D6, D7: Stres, Keluhan, Kesegaran (Butter Block) -->
                        <div class="p-4 rounded-card-sm bg-butter/40 border border-butter/60 space-y-3.5">
                            <label class="text-xs font-bold text-ink uppercase tracking-wider flex items-center gap-1.5">
                                <i data-lucide="activity" class="w-3.5 h-3.5 text-butter-strong"></i>
                                <span>Kondisi Fisik & Beban Mental</span>
                            </label>

                            <!-- D5: Tingkat Stres (1-5) -->
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-semibold text-ink-soft">Tingkat Stres Akademik / Harian (D5)</span>
                                    <span class="text-xs font-bold text-ink" x-text="'Level ' + formData.stress_level"></span>
                                </div>
                                <div class="grid grid-cols-5 gap-1 bg-surface p-1 rounded-control border border-line/60">
                                    <template x-for="s in [1, 2, 3, 4, 5]" :key="s">
                                        <button 
                                            type="button" 
                                            @click="formData.stress_level = s"
                                            :class="formData.stress_level === s ? 'bg-ink text-white font-bold' : 'text-ink hover:bg-surface-soft font-medium'"
                                            class="h-9 rounded-lg text-xs transition-all flex items-center justify-center cursor-pointer"
                                            x-text="s"
                                        ></button>
                                    </template>
                                </div>
                                <p x-show="fieldError('stress_level')" x-text="fieldError('stress_level')" class="text-[11px] text-status-risk-fg"></p>
                                <p class="text-[11px] text-ink-soft italic" x-text="getStressDescription(formData.stress_level)"></p>
                            </div>

                            <!-- D6: Chip Keluhan Harian -->
                            <div class="space-y-1.5 pt-1">
                                <span class="text-xs font-semibold text-ink-soft block">Keluhan Fisik Hari Ini (D6)</span>
                                <div class="flex flex-wrap gap-1.5">
                                    <template x-for="item in complaintOptions" :key="item">
                                        <button 
                                            type="button" 
                                            @click="toggleComplaint(item)"
                                            :class="formData.complaints.includes(item) ? 'bg-ink text-white font-semibold' : 'bg-surface text-ink border border-line/60 font-medium hover:bg-surface-soft'"
                                            class="px-2.5 py-1.5 rounded-full text-xs transition-all cursor-pointer select-none"
                                            x-text="complaintLabels[item]"
                                        ></button>
                                    </template>
                                </div>
                                <p x-show="fieldError('complaints')" x-text="fieldError('complaints')" class="text-[11px] text-status-risk-fg"></p>
                            </div>

                            <div
                                x-show="hasGastricComplaint"
                                x-cloak
                                class="space-y-4 rounded-control border border-line/60 bg-surface p-3"
                            >
                                <div class="space-y-1">
                                    <span class="text-xs font-bold text-ink">Detail Keluhan Lambung (B1)</span>
                                    <p class="text-[11px] leading-relaxed text-ink-soft">
                                        Isian ini membantu skrining dan memberi konteks keluhan kepada dokter.
                                    </p>
                                    <p
                                        x-show="!requiresFullComplaintDetails"
                                        class="text-[11px] leading-relaxed text-ink-mute"
                                    >
                                        Untuk episode yang sama, hari ini cukup perbarui keparahan, muntah, dan tanda bahaya.
                                    </p>
                                    <p x-show="fieldError('complaint_detail')" x-text="fieldError('complaint_detail')" class="text-[11px] text-status-risk-fg"></p>
                                </div>

                                <div class="space-y-1.5">
                                    <div class="flex items-center justify-between">
                                        <span class="text-xs font-semibold text-ink-soft">Keparahan keluhan (B1.1, wajib)</span>
                                        <span class="text-xs font-bold text-ink" x-text="formData.severity ? 'Level ' + formData.severity : 'Pilih 1–5'"></span>
                                    </div>
                                    <div class="grid grid-cols-5 gap-1 rounded-control border border-line/60 bg-canvas p-1">
                                        <template x-for="level in [1, 2, 3, 4, 5]" :key="level">
                                            <button
                                                type="button"
                                                @click="formData.severity = level"
                                                :aria-pressed="formData.severity === level"
                                                :class="formData.severity === level ? 'bg-ink text-white font-bold' : 'text-ink hover:bg-surface-soft font-medium'"
                                                class="h-9 rounded-lg text-xs transition-all"
                                                x-text="level"
                                            ></button>
                                        </template>
                                    </div>
                                    <p x-show="fieldError('severity')" x-text="fieldError('severity')" class="text-[11px] text-status-risk-fg"></p>
                                </div>

                                <div x-show="requiresFullComplaintDetails" x-cloak class="space-y-3">
                                    <label x-show="requiresDurationBand" class="block space-y-1.5">
                                        <span class="text-xs font-semibold text-ink-soft">Lama keluhan (B1.2, wajib di awal episode)</span>
                                        <select x-model="formData.duration_band" class="w-full rounded-control border border-line/60 bg-canvas px-3 py-2 text-xs text-ink">
                                            <option value="">Pilih durasi</option>
                                            <template x-for="duration in habitInputOptions.duration_bands" :key="duration">
                                                <option :value="duration" x-text="duration"></option>
                                            </template>
                                        </select>
                                        <span x-show="fieldError('duration_band')" x-text="fieldError('duration_band')" class="block text-[11px] text-status-risk-fg"></span>
                                    </label>

                                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                        <label class="block space-y-1.5">
                                            <span class="text-xs font-semibold text-ink-soft">Lokasi keluhan (B1.3)</span>
                                            <select x-model="formData.complaint_detail.lokasi" class="w-full rounded-control border border-line/60 bg-canvas px-3 py-2 text-xs text-ink">
                                                <option value="">Pilih lokasi (opsional)</option>
                                                <template x-for="location in habitInputOptions.complaint_locations" :key="location">
                                                    <option :value="location" x-text="location"></option>
                                                </template>
                                            </select>
                                            <span x-show="fieldError('complaint_detail.lokasi')" x-text="fieldError('complaint_detail.lokasi')" class="block text-[11px] text-status-risk-fg"></span>
                                        </label>

                                        <label class="block space-y-1.5">
                                            <span class="text-xs font-semibold text-ink-soft">Waktu muncul (B1.4)</span>
                                            <select x-model="formData.complaint_detail.waktu" class="w-full rounded-control border border-line/60 bg-canvas px-3 py-2 text-xs text-ink">
                                                <option value="">Pilih waktu (opsional)</option>
                                                <template x-for="time in habitInputOptions.complaint_times" :key="time">
                                                    <option :value="time" x-text="time"></option>
                                                </template>
                                            </select>
                                            <span x-show="fieldError('complaint_detail.waktu')" x-text="fieldError('complaint_detail.waktu')" class="block text-[11px] text-status-risk-fg"></span>
                                        </label>

                                        <label class="block space-y-1.5">
                                            <span class="text-xs font-semibold text-ink-soft">Nafsu makan (B1.6)</span>
                                            <select x-model="formData.complaint_detail.nafsu_makan" class="w-full rounded-control border border-line/60 bg-canvas px-3 py-2 text-xs text-ink">
                                                <option value="">Pilih (opsional)</option>
                                                <template x-for="appetite in habitInputOptions.appetite_options" :key="appetite">
                                                    <option :value="appetite" x-text="appetite === 'normal' ? 'Normal' : 'Menurun'"></option>
                                                </template>
                                            </select>
                                            <span x-show="fieldError('complaint_detail.nafsu_makan')" x-text="fieldError('complaint_detail.nafsu_makan')" class="block text-[11px] text-status-risk-fg"></span>
                                        </label>

                                        <label class="block space-y-1.5">
                                            <span class="text-xs font-semibold text-ink-soft">Kondisi BAB (B1.7)</span>
                                            <select x-model="formData.complaint_detail.bab" class="w-full rounded-control border border-line/60 bg-canvas px-3 py-2 text-xs text-ink">
                                                <option value="">Pilih (opsional)</option>
                                                <template x-for="stool in habitInputOptions.stool_options" :key="stool">
                                                    <option :value="stool" x-text="stool === 'normal' ? 'Normal' : (stool === 'diare' ? 'Diare' : 'Sembelit')"></option>
                                                </template>
                                            </select>
                                            <span x-show="fieldError('complaint_detail.bab')" x-text="fieldError('complaint_detail.bab')" class="block text-[11px] text-status-risk-fg"></span>
                                        </label>

                                        <label class="block space-y-1.5 sm:col-span-2">
                                            <span class="text-xs font-semibold text-ink-soft">Batuk malam, suara serak, atau rasa mengganjal di tenggorokan (B1.8)</span>
                                            <select x-model="formData.complaint_detail.batuk_malam" class="w-full rounded-control border border-line/60 bg-canvas px-3 py-2 text-xs text-ink">
                                                <option value="">Pilih (opsional)</option>
                                                <template x-for="answer in habitInputOptions.night_throat_options" :key="answer">
                                                    <option :value="answer" x-text="answer === 'ya' ? 'Ya' : 'Tidak'"></option>
                                                </template>
                                            </select>
                                            <span x-show="fieldError('complaint_detail.batuk_malam')" x-text="fieldError('complaint_detail.batuk_malam')" class="block text-[11px] text-status-risk-fg"></span>
                                        </label>
                                    </div>

                                    <fieldset class="space-y-2">
                                        <legend class="text-xs font-semibold text-ink-soft">Penanda infeksi akut (B1.9)</legend>
                                        <div class="space-y-2">
                                            <template x-for="hint in habitInputOptions.infection_hints" :key="hint">
                                                <label class="flex cursor-pointer items-start gap-2 text-xs text-ink">
                                                    <input type="checkbox" :value="hint" x-model="formData.infection_hints" class="mt-0.5 rounded border-line text-ink focus:ring-ink">
                                                    <span x-text="infectionHintLabels[hint]"></span>
                                                </label>
                                            </template>
                                        </div>
                                        <p x-show="fieldError('infection_hints')" x-text="fieldError('infection_hints')" class="text-[11px] text-status-risk-fg"></p>
                                    </fieldset>
                                </div>

                                <label class="block space-y-1.5">
                                    <span class="text-xs font-semibold text-ink-soft">Muntah hari ini (B1.5, wajib)</span>
                                    <select x-model="formData.complaint_detail.muntah" class="w-full rounded-control border border-line/60 bg-canvas px-3 py-2 text-xs text-ink">
                                        <option value="">Pilih frekuensi</option>
                                        <template x-for="vomiting in habitInputOptions.vomiting_options" :key="vomiting">
                                            <option :value="vomiting" x-text="vomiting === 'tidak' ? 'Tidak' : vomiting"></option>
                                        </template>
                                    </select>
                                    <span x-show="fieldError('complaint_detail.muntah')" x-text="fieldError('complaint_detail.muntah')" class="block text-[11px] text-status-risk-fg"></span>
                                </label>

                                <fieldset class="space-y-2 border-t border-line/50 pt-3">
                                    <legend class="text-xs font-semibold text-ink-soft">Tanda bahaya (B2) — pilih jika dialami</legend>
                                    <div class="space-y-2">
                                        <template x-for="flag in habitInputOptions.red_flag_options" :key="flag">
                                            <label class="flex cursor-pointer items-start gap-2 text-xs leading-relaxed text-ink">
                                                <input type="checkbox" :value="flag" x-model="formData.red_flags" class="mt-0.5 rounded border-line text-ink focus:ring-ink">
                                                <span x-text="safetyTexts.red_flag_labels[flag]"></span>
                                            </label>
                                        </template>
                                    </div>
                                    <p x-show="fieldError('red_flags')" x-text="fieldError('red_flags')" class="text-[11px] text-status-risk-fg"></p>
                                </fieldset>
                            </div>

                            <!-- D7: Kesegaran Saat Bangun -->
                            <div class="space-y-1.5 pt-1">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-semibold text-ink-soft">Kesegaran Saat Bangun Tidur (D7)</span>
                                    <span class="text-xs font-bold text-ink" x-text="getFreshnessLabel(formData.freshness)"></span>
                                </div>
                                <div class="grid grid-cols-5 gap-1 bg-surface p-1 rounded-control border border-line/60">
                                    <template x-for="f in [1, 2, 3, 4, 5]" :key="f">
                                        <button 
                                            type="button" 
                                            @click="formData.freshness = f"
                                            :class="formData.freshness === f ? 'bg-ink text-white font-bold' : 'text-ink hover:bg-surface-soft font-medium'"
                                            class="h-9 rounded-lg text-xs transition-all flex items-center justify-center cursor-pointer"
                                            x-text="f"
                                        ></button>
                                    </template>
                                </div>
                                <p x-show="fieldError('freshness')" x-text="fieldError('freshness')" class="text-[11px] text-status-risk-fg"></p>
                            </div>
                        </div>

                    </form>

                    <!-- Sticky Submit Footer -->
                    <div class="px-4 py-3 bg-surface border-t border-line/60 shrink-0">
                        <button 
                            type="submit" 
                            form="habitForm"
                            :disabled="isSubmitting"
                            class="w-full h-12 rounded-full bg-ink text-white font-semibold text-sm flex items-center justify-center gap-2 hover:bg-ink/90 active:scale-[0.99] transition-all shadow-card cursor-pointer disabled:opacity-50"
                        >
                            <template x-if="!isSubmitting">
                                <span class="flex items-center gap-2">
                                    <i data-lucide="check-circle" class="w-4 h-4" aria-hidden="true"></i>
                                    <span>Simpan & Lihat Hasil Skrining</span>
                                </span>
                            </template>
                            <template x-if="isSubmitting">
                                <span class="flex items-center gap-2">
                                    <svg class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                    </svg>
                                    <span>Mengevaluasi Aturan Klinis...</span>
                                </span>
                            </template>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- ========================================================================= -->
        <!-- HASIL EVALUASI CDS: kartu mandiri atau modal alert risiko -->
        <!-- ========================================================================= -->
        <div 
            x-show="resultModalOpen" 
            x-cloak
            @keydown.escape.window="if (resultModalOpen && !evaluationResult?.ui?.modal?.length) closeResultModal()"
            class="fixed inset-0 z-50 overflow-y-auto overscroll-contain"
            role="dialog" 
            aria-modal="true"
        >
            <!-- Backdrop: Tidak bisa diklik jika level PERLU_PERHATIAN -->
            <div 
                x-show="resultModalOpen"
                x-transition:enter="ease-out duration-200"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="ease-in duration-150"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                class="fixed inset-0 bg-ink/40 backdrop-blur-xs"
                @click="if (!evaluationResult?.ui?.modal?.length) closeResultModal()"
            ></div>

            <div class="min-h-full flex items-end md:items-center justify-center p-0 md:p-4 text-center">
                <div 
                    x-show="resultModalOpen"
                    x-transition:enter="ease-out duration-250"
                    x-transition:enter-start="translate-y-full md:translate-y-0 md:scale-95 opacity-0"
                    x-transition:enter-end="translate-y-0 md:scale-100 opacity-100"
                    x-transition:leave="ease-in duration-200"
                    x-transition:leave-start="translate-y-0 md:scale-100 opacity-100"
                    x-transition:leave-end="translate-y-full md:translate-y-0 md:scale-95 opacity-0"
                    class="student-modal-panel w-full md:max-w-[440px] bg-canvas text-left rounded-t-[28px] md:rounded-[28px] shadow-float overflow-y-auto overscroll-contain flex flex-col max-h-[92dvh] md:max-h-[90dvh] border border-line/60 relative p-5 space-y-4"
                    @click.stop
                >
                    <!-- Drag Handle Mobile (Only if dismissible) -->
                    <template x-if="!evaluationResult?.ui?.modal?.length">
                        <div class="md:hidden flex justify-center -mt-2 pb-1">
                            <div class="w-12 h-1.5 bg-line rounded-full"></div>
                        </div>
                    </template>

                    <!-- Kartu hasil mandiri -->
                    <template x-if="evaluationResult?.ui?.card">
                        <div class="space-y-4 py-1">
                            <div class="flex items-center gap-3">
                                <div class="w-12 h-12 rounded-full bg-status-self-bg text-status-self-fg flex items-center justify-center shrink-0">
                                    <i data-lucide="info" class="w-6 h-6"></i>
                                </div>
                                <div>
                                    <span class="text-[11px] font-bold uppercase tracking-wider text-status-self-fg">Saran Pemulihan</span>
                                    <h3 class="text-base font-bold text-ink">Perhatian Mandiri Diperlukan</h3>
                                </div>
                            </div>

                            <div class="p-3.5 rounded-card-sm bg-butter/40 border border-butter/60 space-y-2 text-xs text-ink-soft">
                                <span class="font-bold text-ink block">Catatan Klinis Terpantau:</span>
                                <ul class="list-disc list-inside space-y-1 text-[11px] leading-relaxed">
                                    <template x-for="(reason, idx) in evaluationResult?.reasons" :key="idx">
                                        <li x-text="reason"></li>
                                    </template>
                                </ul>
                            </div>

                            <div class="pt-2 space-y-2">
                                <button 
                                    type="button" 
                                    @click="closeResultModal()"
                                    class="w-full h-11 rounded-full bg-ink text-white font-semibold text-xs flex items-center justify-center shadow-card cursor-pointer hover:bg-ink/90"
                                >
                                    Pahami & Selesai
                                </button>
                                <a 
                                    href="{{ route('student.history') }}" 
                                    class="w-full h-10 rounded-full bg-surface border border-line text-ink font-semibold text-xs flex items-center justify-center hover:bg-surface-soft"
                                >
                                    Lihat Grafik Riwayat
                                </a>
                            </div>
                        </div>
                    </template>

                    <!-- Modal alert risiko yang dipilih AlertPolicyService -->
                    <template x-if="evaluationResult?.ui?.modal?.length">
                        <div class="space-y-4 py-1">
                            <div class="flex items-center gap-3">
                                <div class="w-12 h-12 rounded-full bg-status-risk-bg text-status-risk-fg flex items-center justify-center shrink-0">
                                    <i data-lucide="alert-triangle" class="w-6 h-6"></i>
                                </div>
                                <div>
                                    <span class="text-[11px] font-bold uppercase tracking-wider text-status-risk-fg">Skrining Risiko Terdeteksi</span>
                                    <h3 class="text-base font-bold text-ink">Perlu Perhatian Tenaga Kesehatan</h3>
                                </div>
                            </div>

                            <!-- List of alerts -->
                            <div class="space-y-2">
                                <template x-for="(al, i) in evaluationResult?.alerts" :key="i">
                                    <div class="p-3 rounded-card-sm bg-status-risk-bg/40 border border-status-risk-fg/20 space-y-1.5">
                                        <div class="flex items-center justify-between">
                                            <span class="text-xs font-bold text-status-risk-fg" x-text="al.title"></span>
                                            <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-status-risk-bg text-status-risk-fg" x-text="'Skor: ' + al.score"></span>
                                        </div>
                                        <ul class="text-[11px] text-ink-soft list-disc list-inside space-y-0.5">
                                            <template x-for="(rsn, rIdx) in al.reasons" :key="rIdx">
                                                <li x-text="rsn"></li>
                                            </template>
                                        </ul>
                                    </div>
                                </template>
                            </div>

                            <p class="text-[11px] text-ink-mute leading-relaxed">
                                Kamu sangat dianjurkan untuk berkonsultasi dengan dokter klinik kampus. Data habit 7 hari dan alert ini akan otomatis dilampirkan agar dokter dapat memberikan arahan tepat.
                            </p>

                            <div class="pt-2 space-y-2">
                                <p x-show="alertErrorMessage" role="alert" class="text-xs font-medium text-status-risk-fg" x-text="alertErrorMessage"></p>
                                <a 
                                    :href="'{{ route('student.consultation') }}?alert=' + (evaluationResult?.alerts?.[0]?.type || 'GENERAL')"
                                    class="w-full h-11 rounded-full bg-status-risk-fg text-white font-bold text-xs flex items-center justify-center gap-2 shadow-card cursor-pointer hover:bg-status-risk-fg/90"
                                >
                                    <i data-lucide="stethoscope" class="w-4 h-4"></i>
                                    <span>Rekomendasi Konsultasi Dokter</span>
                                </a>
                                <button 
                                    type="button" 
                                    @click="dismissModalAlerts()"
                                    :disabled="dismissingAlertTypes.length > 0"
                                    class="w-full h-10 rounded-full bg-surface border border-line text-ink font-semibold text-xs flex items-center justify-center hover:bg-surface-soft cursor-pointer"
                                >
                                    Tutup & Ingatkan Lagi Nanti
                                </button>
                            </div>
                        </div>
                    </template>

                    <!-- Clinical Disclaimer (Standar Spesifikasi) -->
                    <div class="pt-2 border-t border-line/50 text-center">
                        <p class="text-[10px] text-ink-mute leading-relaxed">
                            <span class="font-semibold text-ink-soft">Disclaimer Klinis:</span> Hasil ini merupakan skrining awal dan bukan diagnosis medis. Keputusan diagnosis dan terapi ditentukan oleh dokter.
                        </p>
                        <a href="{{ route('student.help') }}" class="mt-2 inline-flex min-h-11 items-center justify-center gap-1.5 text-[11px] font-semibold text-ink underline underline-offset-2">
                            <i data-lucide="shield-alert" class="h-3.5 w-3.5"></i>
                            Kapan harus segera ke IGD?
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div
            x-show="safetyScreenOpen"
            x-cloak
            class="fixed inset-0 z-[70] overflow-y-auto bg-canvas"
            role="alertdialog"
            aria-modal="true"
            aria-labelledby="safety-screen-title"
        >
            <div class="mx-auto flex min-h-full w-full max-w-2xl flex-col justify-center gap-5 px-5 py-8 sm:px-8">
                <div class="flex items-start gap-4 rounded-card border-2 border-status-risk-fg/30 bg-status-risk-bg p-5 shadow-float">
                    <i data-lucide="shield-alert" class="mt-1 h-7 w-7 shrink-0 text-status-risk-fg"></i>
                    <div class="space-y-2">
                        <p class="text-xs font-bold uppercase tracking-wider text-status-risk-fg">
                            Tindakan keselamatan <span x-text="evaluationResult?.safety?.urgency"></span>
                        </p>
                        <h1 id="safety-screen-title" class="text-xl font-extrabold text-ink" x-text="safetyContent.title"></h1>
                        <p class="text-sm leading-relaxed text-ink-soft" x-text="safetyContent.message"></p>
                    </div>
                </div>

                <section class="space-y-3 rounded-card border border-line bg-surface p-5">
                    <h2 class="text-sm font-bold text-ink">Tanda yang kamu laporkan</h2>
                    <ul class="space-y-2 text-sm text-ink-soft">
                        <template x-for="redFlag in (evaluationResult?.safety?.red_flags || [])" :key="redFlag">
                            <li class="flex items-start gap-2">
                                <span class="mt-1 text-status-risk-fg" aria-hidden="true">•</span>
                                <span x-text="safetyTexts.red_flag_labels[redFlag]"></span>
                            </li>
                        </template>
                    </ul>
                </section>

                <section class="space-y-3 rounded-card border border-line bg-surface p-5">
                    <h2 class="text-sm font-bold text-ink">Kontak layanan</h2>
                    <div class="flex flex-col gap-2 sm:flex-row">
                        <template x-if="safetyContent.emergency_phone">
                            <a
                                :href="'tel:' + sanitizePhone(safetyContent.emergency_phone)"
                                class="flex min-h-11 items-center justify-center rounded-full bg-status-risk-fg px-5 text-xs font-bold text-white"
                                x-text="'Hubungi bantuan darurat: ' + safetyContent.emergency_phone"
                            ></a>
                        </template>
                        <template x-if="safetyContent.clinic_phone">
                            <a
                                :href="'tel:' + sanitizePhone(safetyContent.clinic_phone)"
                                class="flex min-h-11 items-center justify-center rounded-full border border-line bg-surface-soft px-5 text-xs font-semibold text-ink"
                                x-text="'Telepon ' + (safetyContent.clinic_name || 'Klinik kampus') + ': ' + safetyContent.clinic_phone"
                            ></a>
                        </template>
                    </div>
                    <p
                        x-show="!safetyContent.emergency_phone || !safetyContent.clinic_phone"
                        class="text-xs leading-relaxed text-status-risk-fg"
                    >
                        Nomor layanan belum dikonfigurasi. Segera hubungi fasilitas kesehatan terdekat.
                    </p>
                </section>

                <div class="space-y-2">
                    <a
                        x-show="evaluationResult?.safety?.urgency === 'SEGERA'"
                        href="{{ route('student.consultation') }}?alert=safety"
                        class="flex min-h-11 items-center justify-center rounded-full bg-ink px-5 text-xs font-bold text-white"
                    >
                        Konsultasi chat sebagai pelengkap
                    </a>
                    <button
                        type="button"
                        @click="closeSafetyScreen()"
                        class="flex min-h-11 w-full items-center justify-center rounded-full border border-line bg-surface px-5 text-xs font-semibold text-ink"
                    >
                        Saya memahami arahan keselamatan
                    </button>
                </div>

                <p class="text-center text-[11px] leading-relaxed text-ink-mute">
                    Skrining ini bukan diagnosis dan tidak menggantikan pemeriksaan atau layanan gawat darurat.
                </p>
                <a href="{{ route('student.help') }}" class="mx-auto inline-flex min-h-11 items-center gap-2 text-xs font-semibold text-ink underline underline-offset-2">
                    <i data-lucide="book-open" class="h-4 w-4"></i>
                    Buka panduan keselamatan
                </a>
            </div>
        </div>

    </div>

    <!-- Alpine.js Page Logic Handler -->
    <script>
        function studentHomeHandler() {
            return {
                formModalOpen: false,
                resultModalOpen: false,
                safetyScreenOpen: {{ $safetyEvaluation !== null ? 'true' : 'false' }},
                isSubmitting: false,
                errorMessage: '',
                alertErrorMessage: '',
                dismissingAlertTypes: [],
                toastMessage: '',
                toastTimer: null,
                foodCategoryOptions: {{ \Illuminate\Support\Js::from($habitInputOptions['food_categories']) }},
                complaintOptions: {{ \Illuminate\Support\Js::from($habitInputOptions['complaints']) }},
                dailyFlagOptions: {{ \Illuminate\Support\Js::from($habitInputOptions['daily_flags']) }},
                habitInputOptions: {{ \Illuminate\Support\Js::from($habitInputOptions) }},
                complaintEpisode: {{ \Illuminate\Support\Js::from($complaintEpisode) }},
                infectionHintLabels: {
                    gejala_baru: 'Gejala baru (kurang dari 1 minggu)',
                    kontak_sakit: 'Kontak dengan orang yang mengalami keluhan serupa',
                    tempat_baru: 'Makan di tempat baru'
                },
                complaintLabels: {
                    perih: 'Perih/nyeri ulu hati',
                    heartburn: 'Dada terasa terbakar',
                    regurgitasi: 'Asam/pahit naik ke mulut',
                    cepat_kenyang: 'Cepat kenyang/begah',
                    mual: 'Mual',
                    kembung: 'Kembung',
                    lelah: 'Lelah berat',
                    konsentrasi: 'Sulit konsentrasi/mengantuk',
                    tidak_ada: 'Tidak ada keluhan'
                },
                dailyFlagLabels: {
                    sarapan_terlewat: 'Sarapan terlewat',
                    puasa: 'Puasa',
                    porsi_besar: 'Porsi besar',
                    rebahan: 'Rebahan ≤ 3 jam setelah makan',
                    merokok: 'Merokok/vape',
                    nsaid: 'Minum obat nyeri (NSAID)'
                },
                formData: {
                    sleep_hours: {{ $todayLog ? $todayLog->sleep_hours : 7.0 }},
                    meal_freq: {{ $todayLog ? $todayLog->meal_freq : 3 }},
                    food_categories: {{ \Illuminate\Support\Js::from($todayLog?->food_categories ?? ['Netral']) }},
                    late_eating_hours: {{ $todayLog && $todayLog->late_eating_hours !== null ? $todayLog->late_eating_hours : 3 }},
                    no_late_eating: {{ $todayLog && $todayLog->late_eating_hours === null ? 'true' : 'false' }},
                    stress_level: {{ $todayLog ? $todayLog->stress_level : 2 }},
                    complaints: {{ \Illuminate\Support\Js::from($todayLog?->complaints ?? ['tidak_ada']) }},
                    freshness: {{ $todayLog ? $todayLog->freshness : 4 }},
                    daily_flags: {{ \Illuminate\Support\Js::from($todayLog?->daily_flags ?? []) }},
                    severity: {{ \Illuminate\Support\Js::from($todayLog?->severity) }},
                    duration_band: {{ \Illuminate\Support\Js::from($habitDurationBand) }},
                    complaint_detail: {{ \Illuminate\Support\Js::from($habitComplaintDetails) }},
                    infection_hints: {{ \Illuminate\Support\Js::from($habitInfectionHints) }},
                    red_flags: {{ \Illuminate\Support\Js::from($habitRedFlags) }},
                },
                fieldErrors: {},
                evaluationResult: {{ \Illuminate\Support\Js::from($safetyEvaluation ?? ($todayEvaluation ? [
                    'final_level' => $todayEvaluation->final_level,
                    'fatigue_score' => $todayEvaluation->fatigue_score,
                    'fatigue_level' => $todayEvaluation->fatigue_level,
                    'gastric_score' => $todayEvaluation->gastric_score,
                    'gastric_level' => $todayEvaluation->gastric_level,
                    'alerts' => $todayEvaluation->alerts ?? [],
                    'reasons' => $todayEvaluation->reasons ?? [],
                    'rules_triggered' => $todayEvaluation->rule_ids ?? [],
                    'safety' => $todayEvaluation->safety ?? [],
                    'ui' => $todayEvaluation->ui ?? [],
                    'cooldown_suppressed' => $todayEvaluation->cooldown_suppressed,
                ] : null)) }},
                safetyTexts: {{ \Illuminate\Support\Js::from($safetyTexts) }},

                init() {
                    if (this.safetyScreenOpen) {
                        document.body.classList.add('overflow-hidden');
                    }
                },

                get safetyContent() {
                    return this.safetyTexts[this.evaluationResult?.safety?.urgency] || {};
                },

                get hasGastricComplaint() {
                    return this.formData.complaints.some(complaint =>
                        this.habitInputOptions.gastric_complaints.includes(complaint)
                    );
                },

                get requiresFullComplaintDetails() {
                    if (!this.hasGastricComplaint) {
                        return false;
                    }

                    const severity = Number(this.formData.severity);
                    const previousSeverity = this.complaintEpisode.previous_severity;
                    const severityIncreased = previousSeverity !== null
                        && Number.isInteger(severity)
                        && severity >= previousSeverity + 2;

                    return this.complaintEpisode.requires_full_details || severityIncreased;
                },

                get requiresDurationBand() {
                    return this.complaintEpisode.requires_duration_band;
                },

                sanitizePhone(phone) {
                    return String(phone).replace(/[^\d+]/g, '');
                },

                openFormModal() {
                    this.errorMessage = '';
                    this.fieldErrors = {};
                    this.formModalOpen = true;
                    document.body.classList.add('overflow-hidden');
                    this.$nextTick(() => { window.initIcons && window.initIcons(); });
                },

                confirmCloseFormModal() {
                    this.formModalOpen = false;
                    document.body.classList.remove('overflow-hidden');
                },

                closeResultModal() {
                    this.resultModalOpen = false;
                    document.body.classList.remove('overflow-hidden');
                    // Muat ulang beranda agar status terbaru tampil
                    window.location.reload();
                },

                closeSafetyScreen() {
                    this.safetyScreenOpen = false;
                    document.body.classList.remove('overflow-hidden');
                    window.location.reload();
                },

                showToast(message) {
                    this.toastMessage = message;
                    window.clearTimeout(this.toastTimer);
                    this.toastTimer = window.setTimeout(() => window.location.reload(), 3000);
                },

                toggleFoodCategory(cat) {
                    if (cat === 'Netral') {
                        this.formData.food_categories = ['Netral'];
                        return;
                    }
                    this.formData.food_categories = this.formData.food_categories.filter(c => c !== 'Netral');
                    if (this.formData.food_categories.includes(cat)) {
                        this.formData.food_categories = this.formData.food_categories.filter(c => c !== cat);
                        if (this.formData.food_categories.length === 0) {
                            this.formData.food_categories = ['Netral'];
                        }
                    } else {
                        this.formData.food_categories.push(cat);
                    }
                },

                foodCategoryLabel(category) {
                    return category === 'High-Caffeine' ? 'Kafein tinggi (kopi/energi)' : category;
                },

                toggleComplaint(comp) {
                    if (comp === 'tidak_ada') {
                        this.formData.complaints = ['tidak_ada'];
                        return;
                    }
                    this.formData.complaints = this.formData.complaints.filter(c => c !== 'tidak_ada');
                    if (this.formData.complaints.includes(comp)) {
                        this.formData.complaints = this.formData.complaints.filter(c => c !== comp);
                        if (this.formData.complaints.length === 0) {
                            this.formData.complaints = ['tidak_ada'];
                        }
                    } else {
                        this.formData.complaints.push(comp);
                    }
                },

                toggleDailyFlag(flag) {
                    if (this.formData.daily_flags.includes(flag)) {
                        this.formData.daily_flags = this.formData.daily_flags.filter(item => item !== flag);
                    } else {
                        this.formData.daily_flags.push(flag);
                    }
                },

                fieldError(field) {
                    return this.fieldErrors[field] ? this.fieldErrors[field][0] : '';
                },

                getStressDescription(lvl) {
                    const desc = {
                        1: '1: Santai / Tenang tanpa tekanan berarti.',
                        2: '2: Ringan, tugas normal dan terkendali.',
                        3: '3: Cukup menekan tapi masih terkendali.',
                        4: '4: Berat, mulai mengganggu tidur, makan, atau fokus.',
                        5: '5: Kewalahan, sulit berkonsentrasi atau tidur nyenyak.'
                    };
                    return desc[lvl] || '';
                },

                getFreshnessLabel(lvl) {
                    const labels = {
                        1: '1: Sangat tidak segar / lemas',
                        2: '2: Kurang segar',
                        3: '3: Cukup segar',
                        4: '4: Segar bugar',
                        5: '5: Sangat berenergi'
                    };
                    return labels[lvl] || '';
                },

                async submitHabitLog() {
                    this.isSubmitting = true;
                    this.errorMessage = '';
                    this.fieldErrors = {};

                    const payload = {
                        sleep_hours: parseFloat(this.formData.sleep_hours),
                        meal_freq: parseInt(this.formData.meal_freq),
                        food_categories: this.formData.food_categories,
                        late_eating_hours: this.formData.no_late_eating ? null : parseInt(this.formData.late_eating_hours),
                        stress_level: parseInt(this.formData.stress_level),
                        complaints: this.formData.complaints,
                        freshness: parseInt(this.formData.freshness),
                        daily_flags: this.formData.daily_flags,
                    };

                    if (this.hasGastricComplaint) {
                        payload.severity = this.formData.severity === null || this.formData.severity === ''
                            ? null
                            : Number(this.formData.severity);
                        payload.complaint_detail = {
                            muntah: this.formData.complaint_detail.muntah,
                        };
                        payload.red_flags = this.formData.red_flags;

                        if (this.requiresDurationBand) {
                            payload.duration_band = this.formData.duration_band;
                        }

                        if (this.requiresFullComplaintDetails) {
                            payload.complaint_detail = {
                                ...this.formData.complaint_detail,
                            };
                            payload.infection_hints = this.formData.infection_hints;
                        }
                    }

                    try {
                        const response = await fetch('{{ route('student.habit-logs.store') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                            },
                            body: JSON.stringify(payload)
                        });

                        const data = await response.json();

                        if (!response.ok) {
                            this.fieldErrors = Object.entries(data.errors || {}).reduce((errors, [field, messages]) => {
                                const fieldName = field.startsWith('complaint_detail.')
                                    ? field
                                    : field.split('.')[0];
                                errors[fieldName] = [...(errors[fieldName] || []), ...messages];
                                return errors;
                            }, {});

                            if (Object.keys(this.fieldErrors).length > 0) {
                                throw new Error('Periksa isian yang ditandai.');
                            }

                            throw new Error(data.message || 'Gagal menyimpan data habit harian.');
                        }

                        // Berhasil simpan
                        this.evaluationResult = data.evaluation;
                        this.formModalOpen = false;

                        const ui = data.evaluation?.ui || {};
                        if (ui.safety_screen) {
                            this.safetyScreenOpen = true;
                            document.body.classList.add('overflow-hidden');
                            this.$nextTick(() => { window.initIcons && window.initIcons(); });
                        } else if (ui.modal?.length || ui.card) {
                            this.resultModalOpen = true;
                            document.body.classList.add('overflow-hidden');
                            this.$nextTick(() => { window.initIcons && window.initIcons(); });
                        } else if (ui.toast) {
                            this.showToast('Log tersimpan; kondisi hari ini dalam rentang normal. Skrining awal, bukan diagnosis medis.');
                        } else {
                            window.location.reload();
                        }

                    } catch (err) {
                        this.errorMessage = err.message || 'Terjadi kesalahan sistem, silakan coba lagi.';
                    } finally {
                        this.isSubmitting = false;
                    }
                },

                async dismissAlert(alertType) {
                    if (this.dismissingAlertTypes.includes(alertType)) {
                        return false;
                    }

                    this.alertErrorMessage = '';
                    this.dismissingAlertTypes.push(alertType);

                    try {
                        const response = await fetch('{{ route('student.alerts.dismiss') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                            },
                            body: JSON.stringify({ alert_type: alertType })
                        });
                        const data = await response.json();

                        if (!response.ok) {
                            throw new Error(data.message || 'Alert gagal ditunda. Silakan coba lagi.');
                        }

                        return true;
                    } catch (e) {
                        this.alertErrorMessage = e.message || 'Alert gagal ditunda. Silakan coba lagi.';
                        return false;
                    } finally {
                        this.dismissingAlertTypes = this.dismissingAlertTypes.filter(type => type !== alertType);
                    }
                },

                async dismissModalAlerts() {
                    const alertTypes = this.evaluationResult?.ui?.modal || [];

                    for (const alertType of alertTypes) {
                        const dismissed = await this.dismissAlert(alertType);
                        if (!dismissed) {
                            return;
                        }
                    }

                    this.closeResultModal();
                }
            };
        }
    </script>
</x-layouts.student>
