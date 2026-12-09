<x-layouts.staff>
    <x-slot:title>Ruang Konsultasi - Dokter CampusWell</x-slot:title>
    <x-slot:headerTitle>Ruang Konsultasi Aktif</x-slot:headerTitle>

    @if(isset($ticket))
        <div class="space-y-4">
            <section class="rounded-card-sm border border-line bg-surface p-5 shadow-card">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-ink-mute">Tiket konsultasi</p>
                <h3 class="mt-1 text-base font-bold text-ink">{{ $ticket->ticket_number }}</h3>
                <p class="mt-1 text-xs text-ink-mute">Status: {{ ucfirst($ticket->status) }}</p>
                @if($ticket->consent_share_data)
                    <p class="mt-2 text-sm font-semibold text-ink">{{ $ticket->student->name }}</p>
                @endif
            </section>

            @if(!$ticket->consent_share_data)
                <section class="rounded-card-sm border border-line bg-surface p-5 text-sm text-ink-soft">
                    Mahasiswa belum menyetujui berbagi data skrining pada tiket ini.
                </section>
            @elseif($safetyContext)
                <section class="space-y-4 rounded-card-sm border-2 border-status-risk-fg/30 bg-status-risk-bg p-5" role="alert">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-status-risk-fg">Konteks tanda keselamatan</p>
                            <h3 class="mt-1 text-base font-bold text-ink">Urgensi: {{ $safetyContext['safety']['urgency'] }}</h3>
                        </div>
                        <span class="rounded-full bg-surface px-3 py-1 text-[11px] font-semibold text-status-risk-fg">
                            {{ $safetyContext['date'] }}
                        </span>
                    </div>

                    <ul class="list-disc space-y-1 pl-5 text-sm text-ink-soft">
                        @foreach($safetyContext['safety']['red_flags'] as $redFlag)
                            <li>{{ $safetyTexts['red_flag_labels'][$redFlag] }}</li>
                        @endforeach
                    </ul>

                    @if($safetyContext['complaint_detail'] !== [])
                        <dl class="grid gap-3 border-t border-status-risk-fg/20 pt-3 text-xs sm:grid-cols-2">
                            @foreach([
                                'lokasi' => 'Lokasi keluhan',
                                'waktu' => 'Waktu muncul',
                                'muntah' => 'Muntah',
                                'nafsu_makan' => 'Nafsu makan',
                                'bab' => 'BAB',
                                'batuk_malam' => 'Keluhan malam',
                            ] as $key => $label)
                                @if(!empty($safetyContext['complaint_detail'][$key]))
                                    <div>
                                        <dt class="font-semibold text-ink">{{ $label }}</dt>
                                        <dd class="mt-0.5 text-ink-soft">{{ $safetyContext['complaint_detail'][$key] }}</dd>
                                    </div>
                                @endif
                            @endforeach
                        </dl>
                    @endif
                </section>
            @else
                <section class="rounded-card-sm border border-line bg-surface p-5 text-sm text-ink-soft">
                    Evaluasi yang dibagikan tidak mencatat tanda keselamatan.
                </section>
            @endif

            <x-button variant="secondary" href="{{ route('doctor.requests') }}" class="h-10 text-xs">
                <span>Kembali ke antrean</span>
            </x-button>
        </div>
    @elseif(isset($tickets) && $tickets->isNotEmpty())
        <div class="space-y-3">
            @foreach($tickets as $consultTicket)
                <article class="flex flex-col gap-3 rounded-card-sm border border-line bg-surface p-4 shadow-card sm:flex-row sm:items-center sm:justify-between">
                    <div class="space-y-1">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-ink-mute">Tiket konsultasi</p>
                        <h3 class="text-sm font-bold text-ink">{{ $consultTicket->ticket_number }}</h3>
                        <p class="text-xs text-ink-mute">Status: {{ ucfirst($consultTicket->status) }}</p>
                    </div>
                    <x-button variant="primary" href="{{ route('doctor.consultation.show', $consultTicket) }}" class="h-10 text-xs">
                        <span>Buka konteks</span>
                    </x-button>
                </article>
            @endforeach
        </div>
    @else
        <div class="bg-surface rounded-card-sm border border-line p-8 text-center space-y-3">
            <div class="w-14 h-14 rounded-full bg-lavender text-ink flex items-center justify-center mx-auto shadow-card">
                <i data-lucide="messages-square" class="w-6 h-6"></i>
            </div>
            <h3 class="text-base font-semibold text-ink">Belum Ada Sesi Chat Aktif</h3>
            <p class="text-xs text-ink-mute max-w-sm mx-auto">
                Terima permintaan konsultasi dari antrean untuk membuka sesi chat teks dua arah dengan mahasiswa.
            </p>
            <div class="pt-2">
                <x-button variant="primary" href="{{ route('doctor.requests') }}" class="h-10 text-xs">
                    <span>Buka Antrean Permintaan</span>
                </x-button>
            </div>
        </div>
    @endif
</x-layouts.staff>
