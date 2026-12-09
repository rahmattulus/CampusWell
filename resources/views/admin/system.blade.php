<x-layouts.staff>
    <x-slot:title>Sistem & Keamanan - Admin CampusWell</x-slot:title>
    <x-slot:headerTitle>Pengaturan Sistem, Siklus Tiket & Keamanan</x-slot:headerTitle>

    @if(session('success'))
        <div class="rounded-control bg-status-normal-bg px-4 py-3 text-xs font-semibold text-status-normal-fg">
            {{ session('success') }}
        </div>
    @endif
    @if($errors->any())
        <div class="rounded-control bg-status-risk-bg px-4 py-3 text-xs font-semibold text-status-risk-fg">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <section class="lg:col-span-7">
            <x-card tone="surface" :bordered="true" rounded="card-sm" class="space-y-4">
                <h3 class="text-base font-bold text-ink">Kedaluwarsa Tiket & Pesan Pemeliharaan</h3>
                <form method="POST" action="{{ route('admin.system.update') }}" class="space-y-4 text-xs">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-ink mb-1">Kedaluwarsa Dokter Online (menit)</label>
                            <input
                                type="number"
                                name="ticket_online_expiry_minutes"
                                min="10"
                                max="180"
                                value="{{ old('ticket_online_expiry_minutes', $onlineExpiryMinutes) }}"
                                class="w-full h-9 rounded-control border border-line bg-surface-soft px-3"
                            >
                            <p class="text-[11px] text-ink-mute mt-1">Default 30 menit saat dokter berstatus Online.</p>
                        </div>
                        <div>
                            <label class="block font-semibold text-ink mb-1">Kedaluwarsa Dokter Offline (menit)</label>
                            <input
                                type="number"
                                name="ticket_offline_expiry_minutes"
                                min="30"
                                max="720"
                                value="{{ old('ticket_offline_expiry_minutes', $offlineExpiryMinutes) }}"
                                class="w-full h-9 rounded-control border border-line bg-surface-soft px-3"
                            >
                            <p class="text-[11px] text-ink-mute mt-1">Default 120 menit saat dokter berstatus Offline.</p>
                        </div>
                    </div>

                    <div>
                        <label class="block font-semibold text-ink mb-1">Catatan Pemeliharaan (Opsional)</label>
                        <input
                            type="text"
                            name="maintenance_notice"
                            value="{{ old('maintenance_notice', $maintenanceNotice) }}"
                            placeholder="Kosongkan jika layanan berjalan normal"
                            class="w-full h-9 rounded-control border border-line bg-surface-soft px-3"
                        >
                    </div>

                    <x-button type="submit" variant="primary" class="h-9 px-4 text-xs">
                        Simpan Pengaturan Sistem
                    </x-button>
                </form>
            </x-card>
        </section>

        <aside class="lg:col-span-5 space-y-5">
            <x-card tone="surface" :bordered="true" rounded="card-sm" class="space-y-3 text-xs">
                <h3 class="text-sm font-bold text-ink">Status Infrastruktur & Keamanan</h3>
                <div class="space-y-2">
                    <div class="flex justify-between py-1 border-b border-line/60">
                        <span class="text-ink-mute">Environment / PHP</span>
                        <span class="font-mono font-semibold text-ink">{{ $environment['app_env'] }} · PHP {{ $environment['php_version'] }}</span>
                    </div>
                    <div class="flex justify-between py-1 border-b border-line/60">
                        <span class="text-ink-mute">Database Driver</span>
                        <span class="font-mono font-semibold text-ink">{{ $environment['db_driver'] }}</span>
                    </div>
                    <div class="flex justify-between py-1 border-b border-line/60">
                        <span class="text-ink-mute">Masa Berlaku Sesi</span>
                        <span class="font-mono font-semibold text-ink">{{ $environment['session_lifetime'] }} menit</span>
                    </div>
                    <div class="flex justify-between py-1 border-b border-line/60">
                        <span class="text-ink-mute">Versi CDS / Kasus CBR Disetujui</span>
                        <span class="font-mono font-semibold text-ink">v{{ $cdsVersion }} · {{ $approvedCasesCount }} kasus</span>
                    </div>
                    <div class="flex justify-between py-1">
                        <span class="text-ink-mute">Backup Terakhir</span>
                        <span class="font-mono text-ink">{{ $lastBackupAt ? \Carbon\Carbon::parse($lastBackupAt)->format('d M Y H:i') : 'Belum tercatat' }}</span>
                    </div>
                </div>

                <form method="POST" action="{{ route('admin.system.backup') }}" class="pt-2">
                    @csrf
                    <x-button type="submit" variant="secondary" class="w-full h-9 text-xs">
                        Catat Snapshot Backup Sekarang
                    </x-button>
                </form>
            </x-card>
        </aside>
    </div>
</x-layouts.staff>
