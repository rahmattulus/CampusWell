<x-layouts.staff>
    <x-slot:title>Log Audit - Admin CampusWell</x-slot:title>
    <x-slot:headerTitle>Log Audit CDS & Keselamatan</x-slot:headerTitle>

    <div class="flex flex-wrap items-end justify-between gap-3">
        <form method="GET" action="{{ route('admin.audit-log') }}" class="flex flex-wrap items-end gap-2 text-xs">
            <div>
                <label class="block text-[11px] font-semibold text-ink-mute mb-1">Aksi</label>
                <select name="action" class="h-9 rounded-control border border-line bg-surface px-3">
                    <option value="">Semua Aksi</option>
                    @foreach($actions as $act)
                        <option value="{{ $act }}" @selected($filters['action'] === $act)>{{ $act }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-ink-mute mb-1">Dari Tanggal</label>
                <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="h-9 rounded-control border border-line bg-surface px-3">
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-ink-mute mb-1">Sampai</label>
                <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="h-9 rounded-control border border-line bg-surface px-3">
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-ink-mute mb-1">Cari Aktor / Objek</label>
                <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Nama, NIM, atau objek..." class="h-9 rounded-control border border-line bg-surface px-3 w-48">
            </div>
            <x-button type="submit" variant="secondary" class="h-9 px-3 text-xs">Filter</x-button>
        </form>

        <x-button variant="primary" href="{{ route('admin.audit-log.export', request()->query()) }}" class="h-9 px-4 text-xs">
            Ekspor CSV
        </x-button>
    </div>

    <x-card tone="surface" :bordered="true" rounded="card-sm" padding="p-0" class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-line bg-surface-soft text-[11px] uppercase tracking-wider text-ink-mute">
                        <th class="py-3 px-4">Waktu</th>
                        <th class="py-3 px-4">Aktor</th>
                        <th class="py-3 px-4">Aksi</th>
                        <th class="py-3 px-4">Objek</th>
                        <th class="py-3 px-4">Detail</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line/60">
                    @forelse($logs as $log)
                        <tr>
                            <td class="py-2.5 px-4 font-mono text-[11px] text-ink-mute whitespace-nowrap">
                                {{ $log->created_at?->format('d M Y H:i:s') }}
                            </td>
                            <td class="py-2.5 px-4">
                                <p class="font-semibold text-ink">{{ $log->actor?->name ?? 'Sistem' }}</p>
                                <p class="text-[11px] text-ink-mute">{{ $log->actor?->role ?? '-' }}</p>
                            </td>
                            <td class="py-2.5 px-4">
                                <span class="px-2 py-0.5 rounded-full bg-surface-soft border border-line font-mono text-[11px] text-ink">
                                    {{ $log->action }}
                                </span>
                            </td>
                            <td class="py-2.5 px-4 font-mono text-[11px] text-ink-soft">
                                {{ $log->object_type }}{{ $log->object_id ? ' #'.$log->object_id : '' }}
                            </td>
                            <td class="py-2.5 px-4 font-mono text-[11px] text-ink-mute max-w-md truncate">
                                {{ json_encode($log->details ?? [], JSON_UNESCAPED_UNICODE) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-ink-mute">Tidak ada catatan audit sesuai filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($logs->hasPages())
            <div class="p-3 border-t border-line">
                {{ $logs->links() }}
            </div>
        @endif
    </x-card>
</x-layouts.staff>
