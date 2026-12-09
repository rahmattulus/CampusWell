<x-layouts.staff>
    <x-slot:title>Dashboard Dokter - CampusWell</x-slot:title>
    <x-slot:headerTitle>Dashboard Dokter Klinik</x-slot:headerTitle>

    <!-- 4 Kartu Ringkasan (D-02) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <x-card tone="surface" :bordered="true" rounded="card-sm">
            <span class="text-xs font-semibold text-ink-mute uppercase tracking-wider block">Menunggu</span>
            <div class="text-3xl font-bold text-ink mt-2">{{ $pendingCount }}</div>
            <p class="text-[11px] text-ink-mute mt-1">Permintaan konsultasi baru</p>
        </x-card>

        <x-card tone="surface" :bordered="true" rounded="card-sm">
            <span class="text-xs font-semibold text-ink-mute uppercase tracking-wider block">Berlangsung</span>
            <div class="text-3xl font-bold text-ink mt-2">{{ $activeCount }}</div>
            <p class="text-[11px] text-ink-mute mt-1">Sesi chat aktif saat ini</p>
        </x-card>

        <x-card tone="surface" :bordered="true" rounded="card-sm">
            <span class="text-xs font-semibold text-ink-mute uppercase tracking-wider block">Selesai Hari Ini</span>
            <div class="text-3xl font-bold text-ink mt-2">{{ $completedTodayCount }}</div>
            <p class="text-[11px] text-ink-mute mt-1">Rekam medis tersimpan</p>
        </x-card>

        <x-card tone="surface" :bordered="true" rounded="card-sm" class="border-l-4 border-l-status-risk-fg">
            <span class="text-xs font-semibold text-status-risk-fg uppercase tracking-wider block">Perlu Perhatian</span>
            <div class="text-3xl font-bold text-status-risk-fg mt-2">{{ $riskQueueCount }}</div>
            <p class="text-[11px] text-ink-mute mt-1">Prioritas di antrean masuk</p>
        </x-card>
    </div>

    <!-- Layout 2 Panel: Antrean (2/3) & Sesi Berlangsung + Jadwal (1/3) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-8 space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="text-base font-semibold text-ink">Antrean Permintaan Konsultasi</h3>
                <a href="{{ route('doctor.requests') }}" class="text-xs font-semibold text-ink underline underline-offset-2">Lihat semua</a>
            </div>

            @if($topPending->isEmpty())
                <x-card tone="surface" :bordered="true" rounded="card-sm" class="text-center py-8 space-y-2">
                    <p class="text-sm font-semibold text-ink">Belum ada permintaan konsultasi</p>
                    <p class="text-xs text-ink-mute">Status saat ini: {{ $doctorProfile?->is_online ? 'Online' : 'Offline' }}</p>
                </x-card>
            @else
                <x-data-table :headers="[
                    'Waktu Masuk',
                    'Mahasiswa',
                    'Status CDS',
                    'Sisa Waktu',
                    ['label' => 'Aksi', 'align' => 'right']
                ]">
                    @foreach($topPending as $ticket)
                        @php
                            $lvl = $ticket->evaluation?->final_level ?? 'NORMAL';
                            $badgeLvl = $lvl === 'PERLU_PERHATIAN' ? 'risk' : ($lvl === 'PERHATIAN_MANDIRI' ? 'self_care' : 'normal');
                            $isSafety = (bool) ($ticket->evaluation?->safety['triggered'] ?? false);
                        @endphp
                        <tr class="hover:bg-surface-soft transition-colors">
                            <td class="px-5 py-3.5 text-xs text-ink-mute">{{ $ticket->requested_at?->diffForHumans() }}</td>
                            <td class="px-5 py-3.5">
                                <span class="font-semibold text-ink block text-xs">{{ $ticket->student?->name }}</span>
                                <span class="text-[11px] font-mono text-ink-mute">{{ $ticket->student?->nim }}</span>
                            </td>
                            <td class="px-5 py-3.5">
                                <x-badge-status :level="$badgeLvl" :label="$isSafety ? 'TANDA BAHAYA' : $lvl" size="sm" />
                            </td>
                            <td class="px-5 py-3.5 text-xs text-ink-soft">
                                {{ $ticket->expired_at ? $ticket->expired_at->diffForHumans(['parts' => 1]) : '-' }}
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <form method="POST" action="{{ route('doctor.requests.accept', $ticket) }}" class="inline">
                                    @csrf
                                    <x-button type="submit" variant="primary" class="h-8 px-3.5 text-xs">Terima</x-button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </x-data-table>
            @endif
        </div>

        <div class="lg:col-span-4 space-y-4">
            <x-card tone="surface" :bordered="true" rounded="card-sm" class="space-y-3">
                <h3 class="text-sm font-semibold text-ink">Sesi Berlangsung</h3>
                @forelse($activeSessions as $sess)
                    @php
                        $unread = $sess->messages->where('sender_id', '!=', auth()->id())->where('is_read', false)->count();
                    @endphp
                    <a href="{{ route('doctor.consultation.show', $sess) }}" class="flex items-center justify-between p-2.5 rounded-control bg-surface-soft border border-line hover:bg-sage/40 transition-colors">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold text-ink truncate">{{ $sess->student?->name }}</p>
                            <p class="text-[11px] text-ink-mute">{{ $sess->ticket_number }}</p>
                        </div>
                        @if($unread > 0)
                            <span class="px-2 py-0.5 rounded-full bg-status-risk-bg text-status-risk-fg text-[11px] font-bold">{{ $unread }}</span>
                        @endif
                    </a>
                @empty
                    <p class="text-xs text-ink-mute">Belum ada sesi chat yang berlangsung.</p>
                @endforelse
            </x-card>

            <x-card tone="surface" :bordered="true" rounded="card-sm" class="space-y-2">
                <h3 class="text-sm font-semibold text-ink">Jadwal Praktik Hari Ini</h3>
                <p class="text-xs text-ink-soft">{{ $doctorProfile?->practice_schedule ?? 'Belum diatur' }}</p>
                <a href="{{ route('doctor.schedule') }}" class="inline-block text-xs font-semibold text-ink underline underline-offset-2 pt-1">
                    Atur Jadwal &amp; Status
                </a>
            </x-card>
        </div>
    </div>
</x-layouts.staff>
