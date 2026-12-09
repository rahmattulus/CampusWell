<x-layouts.staff>
    <x-slot:title>Permintaan Konsultasi - Dokter CampusWell</x-slot:title>
    <x-slot:headerTitle>Antrean Permintaan Konsultasi</x-slot:headerTitle>

    <div x-data="{ declineTicketId: null, previewTicket: null }" class="space-y-4">
        @if(session('success') || session('info'))
            <div class="rounded-control bg-status-normal-bg px-4 py-2.5 text-xs font-semibold text-status-normal-fg">
                {{ session('success') ?? session('info') }}
            </div>
        @endif

        <!-- Filter Tabs (D-03) -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <a href="{{ route('doctor.requests', ['filter' => 'all']) }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold {{ $filter === 'all' ? 'bg-ink text-white' : 'bg-surface border border-line text-ink-soft' }}">
                    Semua ({{ $tickets->count() }})
                </a>
                <a href="{{ route('doctor.requests', ['filter' => 'risk']) }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold {{ $filter === 'risk' ? 'bg-ink text-white' : 'bg-surface border border-line text-ink-soft' }}">
                    Hanya Perlu Perhatian
                </a>
                <a href="{{ route('doctor.requests', ['filter' => 'oldest']) }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold {{ $filter === 'oldest' ? 'bg-ink text-white' : 'bg-surface border border-line text-ink-soft' }}">
                    Menunggu Terlama
                </a>
            </div>
        </div>

        @if($tickets->isEmpty())
            <x-empty-state icon="inbox" title="Antrean Kosong" description="Belum ada permintaan konsultasi yang menunggu respons." />
        @else
            <x-data-table :headers="[
                'Waktu Masuk',
                'Mahasiswa',
                'Alert & Tanda Bahaya',
                'Keluhan Singkat',
                'Sisa Waktu',
                ['label' => 'Aksi', 'align' => 'right']
            ]">
                @foreach($tickets as $ticket)
                    @php
                        $lvl = $ticket->evaluation?->final_level ?? 'NORMAL';
                        $badgeLvl = $lvl === 'PERLU_PERHATIAN' ? 'risk' : ($lvl === 'PERHATIAN_MANDIRI' ? 'self_care' : 'normal');
                        $safety = $ticket->evaluation?->safety ?? [];
                        $hasSafety = (bool) ($safety['triggered'] ?? false);
                        $previewPayload = [
                            'ticket_number' => $ticket->ticket_number,
                            'student' => $ticket->student?->name . ' (' . ($ticket->student?->nim ?? '-') . ')',
                            'consent_share_data' => (bool) $ticket->consent_share_data,
                            'final_level' => $lvl,
                            'fatigue_score' => $ticket->evaluation?->fatigue_score ?? 0,
                            'gastric_score' => $ticket->evaluation?->gastric_score ?? 0,
                            'safety_urgency' => $hasSafety ? ($safety['urgency'] ?? null) : null,
                            'complaint_note' => $ticket->complaint_note,
                        ];
                    @endphp
                    <tr class="hover:bg-surface-soft transition-colors">
                        <td class="px-5 py-3.5 text-xs text-ink-mute">
                            {{ $ticket->requested_at?->diffForHumans() }}
                        </td>
                        <td class="px-5 py-3.5">
                            <span class="font-semibold text-ink block text-xs">{{ $ticket->student?->name }}</span>
                            <span class="text-[11px] font-mono text-ink-soft">{{ $ticket->student?->nim }}</span>
                        </td>
                        <td class="px-5 py-3.5 space-y-1">
                            <x-badge-status :level="$badgeLvl" :label="$lvl" size="sm" />
                            @if($hasSafety && $ticket->consent_share_data)
                                <span class="block text-[11px] font-bold text-status-risk-fg">Tanda Bahaya: {{ $safety['urgency'] }}</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 text-xs text-ink-soft max-w-xs truncate">
                            {{ $ticket->complaint_note ?: 'Sumber: ' . ucfirst($ticket->source) }}
                        </td>
                        <td class="px-5 py-3.5 text-xs font-semibold text-ink">
                            {{ $ticket->expired_at ? $ticket->expired_at->diffForHumans(['parts' => 1]) : '-' }}
                        </td>
                        <td class="px-5 py-3.5 text-right space-x-1.5 whitespace-nowrap">
                            <x-button
                                type="button"
                                variant="secondary"
                                class="h-8 px-3 text-xs"
                                @click="previewTicket = {{ \Illuminate\Support\Js::from($previewPayload) }}"
                            >Pratinjau</x-button>

                            <form method="POST" action="{{ route('doctor.requests.accept', $ticket) }}" class="inline">
                                @csrf
                                <x-button type="submit" variant="primary" class="h-8 px-3 text-xs">Terima</x-button>
                            </form>

                            <x-button
                                type="button"
                                variant="danger"
                                class="h-8 px-3 text-xs"
                                @click="declineTicketId = {{ $ticket->id }}"
                            >Tolak</x-button>
                        </td>
                    </tr>
                @endforeach
            </x-data-table>
        @endif

        <!-- Panel Samping Pratinjau Konteks -->
        <div x-show="previewTicket" x-cloak @keydown.escape.window="previewTicket = null" class="fixed inset-0 z-50 flex justify-end bg-ink/40">
            <div class="flex-1" @click="previewTicket = null"></div>
            <div class="w-full max-w-md bg-surface h-full border-l border-line p-6 space-y-4 overflow-y-auto shadow-float">
                <div class="flex items-center justify-between border-b border-line pb-3">
                    <div>
                        <p class="text-[11px] font-semibold text-ink-mute uppercase" x-text="previewTicket?.ticket_number"></p>
                        <h3 class="text-base font-bold text-ink" x-text="previewTicket?.student"></h3>
                    </div>
                    <button type="button" @click="previewTicket = null" class="w-9 h-9 rounded-full border border-line flex items-center justify-center cursor-pointer">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>

                <div class="space-y-3 text-xs" x-show="previewTicket">
                    <div class="rounded-control bg-surface-soft p-3 space-y-1">
                        <p class="font-semibold text-ink">Status Skrining CDS</p>
                        <p>Level: <strong x-text="previewTicket?.final_level"></strong></p>
                        <p class="text-ink-mute" x-text="`Skor Kelelahan: ${previewTicket?.fatigue_score} · Skor Lambung: ${previewTicket?.gastric_score}`"></p>
                    </div>
                    <div x-show="previewTicket?.safety_urgency" class="rounded-control bg-status-risk-bg p-3 text-status-risk-fg font-semibold">
                        Tanda Bahaya Aktif: <span x-text="previewTicket?.safety_urgency"></span>
                    </div>
                    <div x-show="previewTicket?.complaint_note" class="rounded-control border border-line p-3">
                        <p class="font-semibold text-ink mb-1">Catatan Keluhan</p>
                        <p class="text-ink-soft" x-text="previewTicket?.complaint_note"></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Tolak Tiket -->
        <div x-show="declineTicketId" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-ink/40 p-4">
            <form
                method="POST"
                :action="`{{ url('/doctor/requests') }}/${declineTicketId}/decline`"
                class="w-full max-w-md bg-surface rounded-card-sm border border-line p-5 space-y-4 shadow-float"
            >
                @csrf
                <h3 class="text-base font-bold text-ink">Tolak / Alihkan Permintaan</h3>
                <div class="space-y-1.5">
                    <label for="decline_reason" class="block text-xs font-semibold text-ink">Alasan singkat (wajib)</label>
                    <input
                        id="decline_reason"
                        name="decline_reason"
                        type="text"
                        required
                        minlength="3"
                        placeholder="Contoh: Jadwal praktik berakhir, silakan pilih dokter lain."
                        class="w-full h-11 rounded-control border border-line px-3 text-xs text-ink focus:outline-none focus:ring-2 focus:ring-ink"
                    >
                </div>
                <div class="flex justify-end gap-2">
                    <x-button type="button" variant="secondary" class="h-9 px-4 text-xs" @click="declineTicketId = null">Batal</x-button>
                    <x-button type="submit" variant="danger" class="h-9 px-4 text-xs">Konfirmasi Tolak</x-button>
                </div>
            </form>
        </div>
    </div>
</x-layouts.staff>
