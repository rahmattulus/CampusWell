<x-layouts.student>
    <x-slot:title>Riwayat Konsultasi - CampusWell</x-slot:title>

    <div class="space-y-4">
        <div class="flex items-center justify-between gap-2">
            <div>
                <h1 class="text-2xl font-bold text-ink">Riwayat Konsultasi</h1>
                <p class="text-xs text-ink-mute mt-0.5">Arsip percakapan hanya-baca dan catatan dokter.</p>
            </div>
            <a href="{{ route('student.consultation', ['list' => 1]) }}" class="inline-flex items-center justify-center rounded-full bg-ink text-white px-4 h-9 text-xs font-semibold shrink-0">
                + Konsultasi Baru
            </a>
        </div>

        @if($tickets->isEmpty())
            <x-empty-state icon="message-square" title="Belum Ada Konsultasi" description="Kamu belum pernah mengajukan tiket konsultasi dokter." />
        @else
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
                <!-- Daftar Sesi (Kiri) -->
                <div class="lg:col-span-5 space-y-2.5">
                    @foreach($tickets as $t)
                        <a
                            href="{{ route('student.consultations.history', ['ticket_id' => $t->id]) }}"
                            class="block p-4 rounded-card-sm border transition-colors {{ $selectedTicket?->id === $t->id ? 'bg-sage/60 border-ink' : 'bg-surface border-line hover:bg-surface-soft' }}"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold text-ink">{{ $t->doctor?->name ?? 'Dokter Klinik' }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-surface border border-line text-ink-soft">
                                    {{ strtoupper($t->status) }}
                                </span>
                            </div>
                            <p class="text-[11px] text-ink-mute mt-1">
                                {{ $t->ticket_number }} · {{ $t->requested_at?->translatedFormat('d M Y H:i') }}
                            </p>
                        </a>
                    @endforeach
                </div>

                <!-- Detail Sesi (Kanan) -->
                @if($selectedTicket)
                    <div class="lg:col-span-7 bg-surface rounded-card border border-line shadow-card p-5 space-y-4">
                        <div class="flex items-center justify-between border-b border-line pb-3">
                            <div>
                                <span class="text-[11px] font-semibold uppercase text-ink-mute">{{ $selectedTicket->ticket_number }}</span>
                                <h2 class="text-base font-bold text-ink">{{ $selectedTicket->doctor?->name }}</h2>
                            </div>
                            @if(in_array($selectedTicket->status, ['requested', 'accepted', 'active'], true))
                                <a href="{{ route('student.consultations.show', $selectedTicket) }}" class="inline-flex items-center rounded-full bg-ink text-white px-4 h-9 text-xs font-semibold">
                                    Buka Ruang Chat
                                </a>
                            @endif
                        </div>

                        @if($selectedTicket->medicalRecord)
                            <div class="rounded-control bg-sage/50 border border-line p-4 text-xs space-y-1.5">
                                <p class="font-bold text-ink">Catatan &amp; Rekomendasi Dokter</p>
                                @if($selectedTicket->medicalRecord->final_diagnosis)
                                    <p><strong>Penilaian Akhir:</strong> {{ $selectedTicket->medicalRecord->final_diagnosis }}</p>
                                @endif
                                <p><strong>Catatan Klinis:</strong> {{ $selectedTicket->medicalRecord->clinical_notes }}</p>
                                <p><strong>Tindak Lanjut:</strong> {{ $selectedTicket->medicalRecord->referral_action }} — {{ $selectedTicket->medicalRecord->recommendations }}</p>
                            </div>
                        @endif

                        <div class="space-y-2.5 max-h-80 overflow-y-auto">
                            <p class="text-xs font-semibold text-ink">Transkrip Percakapan</p>
                            @forelse($selectedTicket->messages as $msg)
                                <div class="p-3 rounded-control text-xs {{ $msg->sender_id === auth()->id() ? 'bg-ink text-white ml-6' : 'bg-surface-soft border border-line text-ink mr-6' }}">
                                    <p class="font-semibold text-[10px] opacity-75 mb-0.5">{{ $msg->sender?->name }} · {{ $msg->created_at?->format('H:i') }}</p>
                                    <p>{{ $msg->message }}</p>
                                </div>
                            @empty
                                <p class="text-xs text-ink-mute">Belum ada pesan pada tiket ini.</p>
                            @endforelse
                        </div>
                    </div>
                @endif
            </div>
        @endif
    </div>
</x-layouts.student>
