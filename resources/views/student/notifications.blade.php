<x-layouts.student>
    <x-slot:title>Notifikasi - CampusWell</x-slot:title>

    <div class="space-y-4">
        <div class="flex items-center justify-between gap-2">
            <div>
                <h1 class="text-2xl font-bold text-ink">Notifikasi</h1>
                <p class="text-xs text-ink-mute mt-0.5">Pembaruan skrining, tiket konsultasi, dan pengingat.</p>
            </div>

            @if($notifications->whereNull('read_at')->isNotEmpty())
                <form method="POST" action="{{ route('student.notifications.read') }}">
                    @csrf
                    <x-button type="submit" variant="secondary" class="h-9 px-3.5 text-xs">
                        Tandai Semua Dibaca
                    </x-button>
                </form>
            @endif
        </div>

        @forelse($notifications as $notif)
            <a
                href="{{ $notif->action_url ?: route('student.home') }}"
                class="block bg-surface p-4 rounded-card-sm border border-line shadow-card hover:bg-surface-soft transition-colors"
            >
                <div class="flex items-start justify-between gap-3">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2">
                            @if($notif->read_at === null)
                                <span class="w-2.5 h-2.5 rounded-full bg-sky-strong shrink-0" aria-label="Belum dibaca"></span>
                            @endif
                            <h2 class="text-sm font-semibold text-ink">{{ $notif->title }}</h2>
                        </div>
                        <p class="text-xs text-ink-soft leading-relaxed">{{ $notif->body }}</p>
                    </div>
                    <span class="text-[11px] text-ink-mute shrink-0">{{ $notif->created_at?->diffForHumans() }}</span>
                </div>
            </a>
        @empty
            <x-empty-state icon="bell" title="Belum Ada Notifikasi" description="Semua pembaruan evaluasi dan konsultasi akan tampil di sini." />
        @endforelse
    </div>
</x-layouts.student>
