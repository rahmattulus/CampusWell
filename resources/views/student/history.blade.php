<x-layouts.student>
    <x-slot:title>Riwayat & Grafik - CampusWell</x-slot:title>

    <div
        x-data="studentHistoryPage({{ \Illuminate\Support\Js::from($chartPayload) }}, {{ \Illuminate\Support\Js::from($logDetails) }})"
        class="space-y-4"
    >
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-ink tracking-tight">Riwayat Kebiasaan</h1>
                <p class="text-xs text-ink-mute mt-0.5">Pantau tren tidur, pola makan, stres, dan hasil skriningmu.</p>
            </div>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-surface px-3 py-1.5 text-[11px] font-medium text-ink-mute border border-line self-start">
                <i data-lucide="lock" class="h-3.5 w-3.5"></i>
                Hari lampau bersifat hanya-baca
            </span>
        </div>

        <!-- Ringkasan Otomatis -->
        <x-card tone="butter" class="space-y-1">
            <div class="flex items-center gap-2 text-xs font-semibold text-ink">
                <i data-lucide="sparkles" class="h-4 w-4 text-butter-strong"></i>
                <span>Ringkasan Otomatis</span>
            </div>
            <p class="text-sm leading-relaxed text-ink">{{ $summarySentence }}</p>
        </x-card>

        <!-- Tab Segmented Hari / Minggu / Bulan (M-06) -->
        <nav aria-label="Rentang waktu riwayat" class="grid grid-cols-3 gap-1.5 p-1 bg-surface-soft rounded-control border border-line">
            <a
                href="{{ route('student.history', ['range' => 'day']) }}"
                class="flex items-center justify-center min-h-10 rounded-lg text-xs font-semibold transition-colors {{ $range === 'day' ? 'bg-ink text-white shadow-card' : 'text-ink-soft hover:bg-surface' }}"
            >Hari</a>
            <a
                href="{{ route('student.history', ['range' => 'week']) }}"
                class="flex items-center justify-center min-h-10 rounded-lg text-xs font-semibold transition-colors {{ $range === 'week' ? 'bg-ink text-white shadow-card' : 'text-ink-soft hover:bg-surface' }}"
            >Minggu</a>
            <a
                href="{{ route('student.history', ['range' => 'month']) }}"
                class="flex items-center justify-center min-h-10 rounded-lg text-xs font-semibold transition-colors {{ $range === 'month' ? 'bg-ink text-white shadow-card' : 'text-ink-soft hover:bg-surface' }}"
            >Bulan</a>
        </nav>

        <!-- Dua Kartu Grafik Chart.js (Responsif: 1 col -> 2 col) -->
        @if($logs->isNotEmpty())
            <div class="grid grid-cols-1 gap-3 md:grid-cols-2 md:gap-4">
                <x-card tone="sky" class="space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <span class="text-xs font-bold text-ink uppercase tracking-wider block">Tidur &amp; Kesegaran</span>
                            <span class="text-[11px] text-ink-soft">
                                Rentang {{ number_format($sleepRange['min'], 1) }}–{{ number_format($sleepRange['max'], 1) }}j · Rata-rata {{ number_format($avgSleep, 1) }}j
                            </span>
                        </div>
                        <span class="rounded-full bg-surface px-2.5 py-1 text-[11px] font-semibold text-ink">
                            Segar {{ number_format($avgFreshness, 1) }}/5
                        </span>
                    </div>
                    <div class="relative h-40 md:h-48 lg:h-56 bg-surface/90 rounded-control p-2.5 border border-line/60">
                        <canvas id="sleepFreshChart" aria-label="Grafik tren tidur dan kesegaran" role="img"></canvas>
                    </div>
                </x-card>

                <x-card tone="lavender" class="space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <span class="text-xs font-bold text-ink uppercase tracking-wider block">Pola Makan &amp; Stres</span>
                            <span class="text-[11px] text-ink-soft">
                                Rata-rata {{ number_format($avgMeal, 1) }}x/hari · Stres {{ number_format($avgStress, 1) }}/5
                            </span>
                        </div>
                        <span class="rounded-full bg-surface px-2.5 py-1 text-[11px] font-semibold text-ink">
                            {{ $logs->count() }} log
                        </span>
                    </div>
                    <div class="relative h-40 md:h-48 lg:h-56 bg-surface/90 rounded-control p-2.5 border border-line/60">
                        <canvas id="mealStressChart" aria-label="Grafik tren pola makan dan stres" role="img"></canvas>
                    </div>
                </x-card>
            </div>
        @endif

        <!-- Daftar Log Harian -->
        <section class="space-y-2.5 pt-1">
            <h2 class="text-sm font-semibold text-ink">Catatan Tersimpan</h2>

            @forelse($logs as $log)
                @php
                    $rawLevel = $log->evaluation?->final_level ?? 'NORMAL';
                    $badgeLevel = match ($rawLevel) {
                        'PERLU_PERHATIAN' => 'risk',
                        'PERHATIAN_MANDIRI' => 'self_care',
                        default => 'normal',
                    };
                    $badgeText = match ($rawLevel) {
                        'PERLU_PERHATIAN' => 'Perlu Perhatian',
                        'PERHATIAN_MANDIRI' => 'Perhatian Mandiri',
                        default => 'Normal',
                    };
                @endphp
                <button
                    type="button"
                    @click="openDetail({{ $log->id }})"
                    class="w-full text-left bg-surface p-4 rounded-card-sm border border-line shadow-card hover:bg-surface-soft transition-colors flex items-center justify-between gap-3 cursor-pointer"
                >
                    <div class="min-w-0 space-y-1">
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-bold text-ink">
                                {{ \Carbon\Carbon::parse($log->date)->translatedFormat('l, d F Y') }}
                            </span>
                            @if(\Carbon\Carbon::parse($log->date)->isToday())
                                <span class="rounded-full bg-sage px-2 py-0.5 text-[10px] font-semibold text-ink">Hari ini</span>
                            @endif
                        </div>
                        <p class="text-[11px] text-ink-mute truncate">
                            Tidur {{ number_format($log->sleep_hours, 1) }}j · Makan {{ $log->meal_freq }}x · Stres {{ $log->stress_level }}/5 · Segar {{ $log->freshness }}/5
                        </p>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <x-badge-status :level="$badgeLevel" :label="$badgeText" size="sm" />
                        <i data-lucide="chevron-right" class="h-4 w-4 text-ink-mute"></i>
                    </div>
                </button>
            @empty
                <x-empty-state icon="activity" title="Belum Ada Log" description="Kamu belum mencatat habit harian pada rentang waktu ini." />
            @endforelse
        </section>

        <!-- Detail Log Modal / Drawer (Responsif: bottom sheet mobile, drawer/modal desktop) -->
        <div
            x-show="selectedLog"
            x-cloak
            @keydown.escape.window="selectedLog = null"
            class="fixed inset-0 z-50 flex items-end md:items-center md:justify-end bg-ink/40 backdrop-blur-[1px]"
            role="dialog"
            aria-modal="true"
            aria-labelledby="detail-log-title"
        >
            <div class="absolute inset-0" @click="selectedLog = null"></div>

            <div class="relative w-full md:w-[420px] md:h-full max-h-[90vh] md:max-h-full bg-surface rounded-t-[28px] md:rounded-none md:border-l md:border-line shadow-float flex flex-col overflow-hidden">
                <div class="px-5 py-4 border-b border-line flex items-center justify-between shrink-0">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-ink-mute">Detail Catatan Harian</p>
                        <h3 id="detail-log-title" class="text-base font-bold text-ink" x-text="selectedLog?.date_label"></h3>
                    </div>
                    <button
                        type="button"
                        @click="selectedLog = null"
                        class="w-10 h-10 rounded-full bg-surface-soft border border-line flex items-center justify-center text-ink hover:bg-line/40 cursor-pointer"
                        aria-label="Tutup detail log"
                    >
                        <i data-lucide="x" class="h-4 w-4"></i>
                    </button>
                </div>

                <div class="flex-1 overflow-y-auto p-5 space-y-4 text-xs" x-show="selectedLog">
                    <div class="grid grid-cols-2 gap-2.5">
                        <div class="rounded-control bg-sage/60 p-3">
                            <span class="text-[11px] text-ink-soft block">Durasi Tidur</span>
                            <span class="text-lg font-bold text-ink" x-text="`${selectedLog?.sleep_hours ?? 0} jam`"></span>
                        </div>
                        <div class="rounded-control bg-lavender/60 p-3">
                            <span class="text-[11px] text-ink-soft block">Frekuensi Makan</span>
                            <span class="text-lg font-bold text-ink" x-text="`${selectedLog?.meal_freq ?? 0}x / hari`"></span>
                        </div>
                        <div class="rounded-control bg-butter/60 p-3">
                            <span class="text-[11px] text-ink-soft block">Tingkat Stres</span>
                            <span class="text-lg font-bold text-ink" x-text="`${selectedLog?.stress_level ?? 0} / 5`"></span>
                        </div>
                        <div class="rounded-control bg-sky/60 p-3">
                            <span class="text-[11px] text-ink-soft block">Kesegaran Bangun</span>
                            <span class="text-lg font-bold text-ink" x-text="`${selectedLog?.freshness ?? 0} / 5`"></span>
                        </div>
                    </div>

                    <div class="space-y-1.5 border-t border-line pt-3">
                        <p class="font-semibold text-ink">Kategori Makanan / Minuman</p>
                        <div class="flex flex-wrap gap-1.5">
                            <template x-for="item in (selectedLog?.food_categories ?? [])" :key="item">
                                <span class="px-2.5 py-1 rounded-full bg-surface-soft border border-line text-[11px] font-medium text-ink" x-text="item"></span>
                            </template>
                        </div>
                    </div>

                    <div class="space-y-1.5 border-t border-line pt-3">
                        <p class="font-semibold text-ink">Keluhan &amp; Catatan Hari Ini</p>
                        <div class="flex flex-wrap gap-1.5">
                            <template x-for="item in (selectedLog?.complaints ?? [])" :key="item">
                                <span class="px-2.5 py-1 rounded-full bg-lavender/70 text-[11px] font-medium text-ink" x-text="item"></span>
                            </template>
                            <template x-for="flag in (selectedLog?.daily_flags ?? [])" :key="flag">
                                <span class="px-2.5 py-1 rounded-full bg-butter/80 text-[11px] font-medium text-ink" x-text="flag"></span>
                            </template>
                        </div>
                        <p class="text-[11px] text-ink-mute" x-show="selectedLog?.severity">
                            Keparahan keluhan lambung: <strong class="text-ink" x-text="`${selectedLog?.severity}/5`"></strong>
                        </p>
                    </div>

                    <div class="space-y-2 border-t border-line pt-3">
                        <p class="font-semibold text-ink">Hasil Skrining CDS</p>
                        <p class="text-ink-soft">
                            Skor Kelelahan: <strong class="text-ink" x-text="selectedLog?.fatigue_score ?? 0"></strong> ·
                            Skor Lambung: <strong class="text-ink" x-text="selectedLog?.gastric_score ?? 0"></strong>
                        </p>
                        <template x-if="(selectedLog?.alerts ?? []).length > 0">
                            <div class="space-y-1.5">
                                <template x-for="al in selectedLog.alerts" :key="al.type">
                                    <div class="rounded-control bg-status-risk-bg/70 p-2.5 text-status-risk-fg">
                                        <p class="font-bold" x-text="al.title"></p>
                                        <ul class="list-disc pl-4 mt-1 space-y-0.5 text-ink">
                                            <template x-for="r in (al.reasons ?? [])" :key="r">
                                                <li x-text="r"></li>
                                            </template>
                                        </ul>
                                    </div>
                                </template>
                            </div>
                        </template>
                    </div>

                    <p class="border-t border-line pt-3 text-[11px] leading-relaxed text-ink-mute">
                        Hasil ini merupakan skrining awal dan bukan diagnosis. Keputusan diagnosis dan terapi ditentukan oleh dokter.
                    </p>
                </div>

                <div class="px-5 py-3 border-t border-line bg-surface-soft flex items-center justify-between gap-2 shrink-0">
                    <span class="text-[11px] text-ink-mute" x-text="selectedLog?.is_today ? 'Bisa diubah lewat Beranda.' : 'Hanya-baca (hari lampau).'"></span>
                    <template x-if="selectedLog?.is_today">
                        <a href="{{ route('student.home') }}" class="inline-flex items-center justify-center rounded-full bg-ink px-4 h-9 text-xs font-semibold text-white">
                            Buka di Beranda
                        </a>
                    </template>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            function studentHistoryPage(chartData, logMap) {
                return {
                    selectedLog: null,
                    openDetail(id) {
                        this.selectedLog = logMap[id] ?? null;
                    },
                    init() {
                        if (!chartData.labels || chartData.labels.length === 0 || typeof window.Chart === 'undefined') {
                            return;
                        }

                        const commonOpts = {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: {
                                    labels: {
                                        boxWidth: 10,
                                        color: '#4B5058',
                                        font: { family: 'Plus Jakarta Sans', size: 11 },
                                    },
                                },
                            },
                            scales: {
                                x: {
                                    grid: { display: false },
                                    ticks: { color: '#7A808A', font: { size: 10 } },
                                },
                                y: {
                                    beginAtZero: true,
                                    grid: { color: '#E7E5E0' },
                                    ticks: { color: '#7A808A', font: { size: 10 } },
                                },
                            },
                        };

                        const sfCanvas = document.getElementById('sleepFreshChart');
                        if (sfCanvas) {
                            new window.Chart(sfCanvas, {
                                type: 'line',
                                data: {
                                    labels: chartData.labels,
                                    datasets: [
                                        {
                                            label: 'Tidur (jam)',
                                            data: chartData.sleep,
                                            borderColor: '#17181A',
                                            backgroundColor: 'rgba(127, 154, 102, 0.20)',
                                            borderWidth: 2,
                                            tension: 0.3,
                                            fill: true,
                                        },
                                        {
                                            label: 'Kesegaran (1-5)',
                                            data: chartData.freshness,
                                            borderColor: '#6F93CC',
                                            backgroundColor: 'rgba(111, 147, 204, 0.15)',
                                            borderWidth: 2,
                                            tension: 0.3,
                                        },
                                    ],
                                },
                                options: commonOpts,
                            });
                        }

                        const msCanvas = document.getElementById('mealStressChart');
                        if (msCanvas) {
                            new window.Chart(msCanvas, {
                                type: 'bar',
                                data: {
                                    labels: chartData.labels,
                                    datasets: [
                                        {
                                            label: 'Makan (x)',
                                            data: chartData.meals,
                                            backgroundColor: '#8E7BBF',
                                            borderRadius: 6,
                                        },
                                        {
                                            label: 'Stres (1-5)',
                                            data: chartData.stress,
                                            backgroundColor: '#C99A2E',
                                            borderRadius: 6,
                                        },
                                    ],
                                },
                                options: commonOpts,
                            });
                        }
                    },
                };
            }
        </script>
    @endpush
</x-layouts.student>
