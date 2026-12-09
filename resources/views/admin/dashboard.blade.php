<x-layouts.staff>
    <x-slot:title>Dashboard Admin - CampusWell</x-slot:title>
    <x-slot:headerTitle>Dashboard Pemantauan Admin</x-slot:headerTitle>

    <!-- Stat Cards (A-01) -->
    <section class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
        <x-card tone="sky" :bordered="false" rounded="card-sm">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-ink-mute">Total Mahasiswa</p>
            <p class="text-3xl font-bold text-ink mt-1">{{ $stats['total_students'] }}</p>
            <p class="text-xs text-ink-soft mt-1">{{ $stats['pending_students'] }} menunggu verifikasi NIM</p>
        </x-card>

        <x-card tone="sage" :bordered="false" rounded="card-sm">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-ink-mute">Dokter Aktif</p>
            <p class="text-3xl font-bold text-ink mt-1">{{ $stats['active_doctors'] }}</p>
            <p class="text-xs text-ink-soft mt-1">{{ $stats['online_doctors'] }} sedang Online · {{ $stats['open_tickets'] }} tiket aktif</p>
        </x-card>

        <x-card tone="lavender" :bordered="false" rounded="card-sm">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-ink-mute">Evaluasi CDS (7 Hari)</p>
            <p class="text-3xl font-bold text-ink mt-1">{{ $stats['total_evals_7d'] }}</p>
            <p class="text-xs text-ink-soft mt-1">{{ $stats['approved_cases'] }} kasus CBR disetujui</p>
        </x-card>

        <x-card tone="butter" :bordered="false" rounded="card-sm">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-ink-mute">Butuh Tinjauan</p>
            <p class="text-3xl font-bold text-ink mt-1">{{ $stats['pending_students'] + $stats['pending_cases'] }}</p>
            <p class="text-xs text-ink-soft mt-1">{{ $stats['pending_cases'] }} kasus CBR menunggu dokter</p>
        </x-card>
    </section>

    @if($fatigueAlerts !== [])
        <div class="rounded-card-sm bg-status-risk-bg border border-status-risk-fg/30 px-4 py-3 space-y-1">
            <p class="text-xs font-bold text-status-risk-fg">Peringatan Ambang Anti-Alert-Fatigue (CDS v2.2)</p>
            @foreach($fatigueAlerts as $warning)
                <p class="text-xs text-ink">{{ $warning }}</p>
            @endforeach
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <!-- Proporsi Level Risiko & Metrik Anti-Alert-Fatigue -->
        <section class="lg:col-span-7 space-y-5">
            <x-card tone="surface" :bordered="true" rounded="card-sm" class="space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold text-ink">Proporsi Level Skrining (7 Hari)</h3>
                        <p class="text-xs text-ink-mute">Target proporsi PERLU_PERHATIAN &le; 10% agar tidak memicu alert fatigue.</p>
                    </div>
                </div>

                @if($stats['total_evals_7d'] > 0)
                    <div class="h-4 w-full rounded-full overflow-hidden flex bg-surface-soft border border-line">
                        <div class="bg-status-normal-fg/80 h-full" style="width: {{ $levelPct['NORMAL'] }}%" title="NORMAL {{ $levelPct['NORMAL'] }}%"></div>
                        <div class="bg-status-warn-fg/80 h-full" style="width: {{ $levelPct['PERHATIAN_MANDIRI'] }}%" title="PERHATIAN_MANDIRI {{ $levelPct['PERHATIAN_MANDIRI'] }}%"></div>
                        <div class="bg-status-risk-fg/80 h-full" style="width: {{ $levelPct['PERLU_PERHATIAN'] }}%" title="PERLU_PERHATIAN {{ $levelPct['PERLU_PERHATIAN'] }}%"></div>
                    </div>
                @endif

                <div class="grid grid-cols-3 gap-3 text-xs">
                    <div class="rounded-control bg-status-normal-bg p-3">
                        <p class="font-semibold text-status-normal-fg">NORMAL</p>
                        <p class="text-lg font-bold text-ink mt-0.5">{{ $levelCounts['NORMAL'] }} <span class="text-xs font-normal">({{ $levelPct['NORMAL'] }}%)</span></p>
                    </div>
                    <div class="rounded-control bg-status-warn-bg p-3">
                        <p class="font-semibold text-status-warn-fg">PERHATIAN MANDIRI</p>
                        <p class="text-lg font-bold text-ink mt-0.5">{{ $levelCounts['PERHATIAN_MANDIRI'] }} <span class="text-xs font-normal">({{ $levelPct['PERHATIAN_MANDIRI'] }}%)</span></p>
                    </div>
                    <div class="rounded-control bg-status-risk-bg p-3">
                        <p class="font-semibold text-status-risk-fg">PERLU PERHATIAN</p>
                        <p class="text-lg font-bold text-ink mt-0.5">{{ $levelCounts['PERLU_PERHATIAN'] }} <span class="text-xs font-normal">({{ $levelPct['PERLU_PERHATIAN'] }}%)</span></p>
                    </div>
                </div>
            </x-card>

            <x-card tone="surface" :bordered="true" rounded="card-sm" class="space-y-3">
                <h3 class="text-base font-bold text-ink">Metrik Anti-Alert-Fatigue</h3>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-3 text-xs">
                    <div class="rounded-control bg-surface-soft p-3 border border-line">
                        <p class="text-ink-mute">Modal/User/Minggu</p>
                        <p class="text-lg font-bold text-ink mt-1">{{ $fatigueMetrics['modal_per_user_week'] }}</p>
                        <p class="text-[11px] text-ink-mute">Target &le; 1.0</p>
                    </div>
                    <div class="rounded-control bg-surface-soft p-3 border border-line">
                        <p class="text-ink-mute">Banner Aktif</p>
                        <p class="text-lg font-bold text-ink mt-1">{{ $fatigueMetrics['banner_active_pct'] }}%</p>
                        <p class="text-[11px] text-ink-mute">Target &le; 20%</p>
                    </div>
                    <div class="rounded-control bg-surface-soft p-3 border border-line">
                        <p class="text-ink-mute">Rasio Pengabaian</p>
                        <p class="text-lg font-bold text-ink mt-1">{{ $fatigueMetrics['dismissal_ratio_pct'] }}%</p>
                        <p class="text-[11px] text-ink-mute">Ambang &le; 70%</p>
                    </div>
                    <div class="rounded-control bg-surface-soft p-3 border border-line">
                        <p class="text-ink-mute">Konversi Konsultasi</p>
                        <p class="text-lg font-bold text-ink mt-1">{{ $fatigueMetrics['consult_conversion_pct'] }}%</p>
                        <p class="text-[11px] text-ink-mute">Target &ge; 20%</p>
                    </div>
                </div>
            </x-card>
        </section>

        <!-- Tindakan Cepat & Audit Terbaru -->
        <aside class="lg:col-span-5 space-y-5">
            <x-card tone="surface" :bordered="true" rounded="card-sm" class="space-y-3">
                <h3 class="text-base font-bold text-ink">Tindakan Admin Cepat</h3>
                <div class="space-y-2 text-xs">
                    <a href="{{ route('admin.users', ['tab' => 'student', 'status' => 'pending']) }}" class="flex items-center justify-between p-3 rounded-control bg-butter/60 hover:bg-butter transition-colors">
                        <span class="font-semibold text-ink">Verifikasi NIM Mahasiswa Pending</span>
                        <span class="font-bold text-ink">{{ $stats['pending_students'] }} &rarr;</span>
                    </a>
                    <a href="{{ route('admin.cds-rules') }}" class="flex items-center justify-between p-3 rounded-control bg-surface-soft border border-line hover:bg-sage/40 transition-colors">
                        <span class="font-semibold text-ink">Konfigurasi Aturan CDS & CBR</span>
                        <span class="font-bold text-ink">Kelola &rarr;</span>
                    </a>
                    <a href="{{ route('admin.audit-log') }}" class="flex items-center justify-between p-3 rounded-control bg-surface-soft border border-line hover:bg-sky/40 transition-colors">
                        <span class="font-semibold text-ink">Log Audit Keselamatan & Ekspor CSV</span>
                        <span class="font-bold text-ink">Buka &rarr;</span>
                    </a>
                </div>
            </x-card>

            <x-card tone="surface" :bordered="true" rounded="card-sm" class="space-y-3">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-bold text-ink">Aktivitas Audit Terbaru</h3>
                    <a href="{{ route('admin.audit-log') }}" class="text-xs font-semibold text-ink underline">Semua</a>
                </div>
                <div class="divide-y divide-line/60 text-xs">
                    @forelse($recentAudits as $audit)
                        <div class="py-2 flex items-start justify-between gap-2">
                            <div>
                                <p class="font-semibold text-ink">{{ $audit->action }}</p>
                                <p class="text-[11px] text-ink-mute">{{ $audit->actor?->name ?? 'Sistem' }} · {{ $audit->object_type }}</p>
                            </div>
                            <span class="text-[11px] text-ink-mute shrink-0">{{ $audit->created_at?->format('d/m H:i') }}</span>
                        </div>
                    @empty
                        <p class="text-ink-mute py-3">Belum ada entri log audit.</p>
                    @endforelse
                </div>
            </x-card>
        </aside>
    </div>
</x-layouts.staff>
