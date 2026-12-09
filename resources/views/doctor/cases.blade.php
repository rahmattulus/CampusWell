<x-layouts.staff>
    <x-slot:title>Tinjau Kasus CBR - Dokter CampusWell</x-slot:title>
    <x-slot:headerTitle>Peninjauan Kasus Pembelajaran CBR</x-slot:headerTitle>

    <div class="space-y-4">
        @if(session('success'))
            <div class="rounded-control bg-status-normal-bg px-4 py-2.5 text-xs font-semibold text-status-normal-fg">
                {{ session('success') }}
            </div>
        @endif

        <x-card tone="surface" :bordered="true" rounded="card-sm" class="flex items-center justify-between gap-3">
            <div class="text-xs">
                <p class="font-semibold text-ink">Total Kasus Tervalidasi (Approved): {{ $approvedCount }} / 30 minimum CBR</p>
                <p class="text-ink-mute">Kasus dari konsultasi berstatus pending_review hingga ditinjau dokter (UC-06 / FR-REK-04).</p>
            </div>
        </x-card>

        @if($pendingCases->isEmpty())
            <x-empty-state icon="book-open-check" title="Tidak Ada Kasus Menunggu" description="Semua kasus pembelajaran sudah ditinjau." />
        @else
            <x-data-table :headers="['ID Kasus', 'Sumber', 'Label Dokter', 'Outcome CDS', ['label' => 'Keputusan', 'align' => 'right']]">
                @foreach($pendingCases as $c)
                    <tr class="hover:bg-surface-soft">
                        <td class="px-5 py-3.5 font-mono text-xs font-bold">{{ $c->case_id }}</td>
                        <td class="px-5 py-3.5 text-xs text-ink-soft">{{ $c->source }}</td>
                        <td class="px-5 py-3.5 text-xs font-semibold">{{ $c->expert_label ?? '-' }}</td>
                        <td class="px-5 py-3.5 text-xs">{{ $c->outcome }}</td>
                        <td class="px-5 py-3.5 text-right space-x-1.5">
                            <form method="POST" action="{{ route('doctor.cases.review', $c) }}" class="inline">
                                @csrf
                                <input type="hidden" name="decision" value="approved">
                                <x-button type="submit" variant="primary" class="h-8 px-3 text-xs">Setujui (Approved)</x-button>
                            </form>
                            <form method="POST" action="{{ route('doctor.cases.review', $c) }}" class="inline">
                                @csrf
                                <input type="hidden" name="decision" value="rejected">
                                <x-button type="submit" variant="danger" class="h-8 px-3 text-xs">Tolak</x-button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </x-data-table>
        @endif
    </div>
</x-layouts.staff>
