<x-layouts.staff>
    <x-slot:title>Manajemen Pengguna - Admin CampusWell</x-slot:title>
    <x-slot:headerTitle>Manajemen Pengguna & Verifikasi NIM</x-slot:headerTitle>

    @if(session('success'))
        <div class="rounded-control bg-status-normal-bg px-4 py-3 text-xs font-semibold text-status-normal-fg">
            {{ session('success') }}
        </div>
    @endif
    @if(session('error') || $errors->any())
        <div class="rounded-control bg-status-risk-bg px-4 py-3 text-xs font-semibold text-status-risk-fg">
            {{ session('error') ?? $errors->first() }}
        </div>
    @endif

    <!-- Tabs & Filter -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            @foreach(['student' => "Mahasiswa ({$counts['student']})", 'doctor' => "Dokter ({$counts['doctor']})", 'admin' => "Admin ({$counts['admin']})"] as $key => $label)
                <a
                    href="{{ route('admin.users', ['tab' => $key]) }}"
                    class="px-4 py-2 rounded-full text-xs font-semibold border transition-colors {{ $tab === $key ? 'bg-ink text-white border-ink' : 'bg-surface border-line text-ink hover:bg-surface-soft' }}"
                >
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('admin.users') }}" class="flex flex-wrap items-center gap-2">
            <input type="hidden" name="tab" value="{{ $tab }}">
            @if($tab === 'student')
                <select name="status" class="h-9 rounded-control border border-line bg-surface px-3 text-xs text-ink">
                    <option value="all" @selected($statusFilter === 'all')>Semua Status</option>
                    <option value="pending" @selected($statusFilter === 'pending')>Pending ({{ $counts['student_pending'] }})</option>
                    <option value="verified" @selected($statusFilter === 'verified')>Terverifikasi</option>
                    <option value="rejected" @selected($statusFilter === 'rejected')>Ditolak</option>
                </select>
            @endif
            <input
                type="text"
                name="q"
                value="{{ $search }}"
                placeholder="Cari nama, NIM, atau email..."
                class="h-9 rounded-control border border-line bg-surface px-3 text-xs text-ink w-56"
            >
            <x-button type="submit" variant="secondary" class="h-9 px-3 text-xs">Cari</x-button>
        </form>
    </div>

    @if($tab === 'doctor')
        <!-- Form Tambah Dokter (AD-02) -->
        <x-card tone="sage" :bordered="true" rounded="card-sm" class="space-y-3">
            <h3 class="text-sm font-bold text-ink">Tambah Akun Dokter Klinik Kampus</h3>
            <form method="POST" action="{{ route('admin.users.doctors.store') }}" class="grid grid-cols-1 md:grid-cols-5 gap-3 items-end">
                @csrf
                <div>
                    <label class="block text-[11px] font-semibold text-ink mb-1">Nama Dokter</label>
                    <input type="text" name="name" required value="{{ old('name') }}" placeholder="dr. Nama Lengkap" class="w-full h-9 rounded-control border border-line bg-surface px-3 text-xs">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-ink mb-1">Email</label>
                    <input type="email" name="email" required value="{{ old('email') }}" placeholder="dokter@kampus.ac.id" class="w-full h-9 rounded-control border border-line bg-surface px-3 text-xs">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-ink mb-1">Spesialisasi</label>
                    <input type="text" name="specialization" required value="{{ old('specialization', 'Dokter Umum Klinik Kampus') }}" class="w-full h-9 rounded-control border border-line bg-surface px-3 text-xs">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-ink mb-1">Password Awal</label>
                    <input type="password" name="password" required minlength="8" class="w-full h-9 rounded-control border border-line bg-surface px-3 text-xs">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-ink mb-1">Konfirmasi Password</label>
                    <div class="flex gap-2">
                        <input type="password" name="password_confirmation" required minlength="8" class="w-full h-9 rounded-control border border-line bg-surface px-3 text-xs">
                        <x-button type="submit" variant="primary" class="h-9 px-3 text-xs shrink-0">Buat</x-button>
                    </div>
                </div>
            </form>
        </x-card>
    @endif

    <div x-data="{ rejectModalId: null, rejectReason: '' }">
        <x-card tone="surface" :bordered="true" rounded="card-sm" padding="p-0" class="overflow-hidden">
            @if($tab === 'student')
                <form id="bulk-verify-form" method="POST" action="{{ route('admin.users.bulk-verify') }}" class="px-4 py-2.5 border-b border-line bg-surface-soft flex items-center justify-between">
                    @csrf
                    <span class="text-xs text-ink-soft">Centang mahasiswa pending untuk persetujuan massal NIM.</span>
                    <x-button type="submit" variant="secondary" class="h-8 px-3 text-xs">Setujui Terpilih</x-button>
                </form>
            @endif

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-line bg-surface-soft text-[11px] uppercase tracking-wider text-ink-mute">
                            @if($tab === 'student')
                                <th class="py-3 px-4 w-8"></th>
                            @endif
                            <th class="py-3 px-4">Nama & Email</th>
                            <th class="py-3 px-4">NIM / Info</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line/60">
                        @forelse($users as $u)
                            <tr class="hover:bg-surface-soft/50">
                                @if($tab === 'student')
                                    <td class="py-3 px-4">
                                        @if($u->verification_status === 'pending')
                                            <input type="checkbox" form="bulk-verify-form" name="user_ids[]" value="{{ $u->id }}" class="rounded border-line">
                                        @endif
                                    </td>
                                @endif
                                <td class="py-3 px-4">
                                    <p class="font-semibold text-ink">{{ $u->name }}</p>
                                    <p class="text-[11px] text-ink-mute">{{ $u->email }}</p>
                                </td>
                                <td class="py-3 px-4">
                                    @if($u->role === 'doctor')
                                        <span class="text-ink-soft">{{ $u->doctorProfile?->specialization ?? 'Dokter Umum' }}</span>
                                    @else
                                        <span class="font-mono text-ink">{{ $u->nim ?? '-' }}</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 space-y-1">
                                    @if($u->role === 'student')
                                        @php
                                            $verClass = match($u->verification_status) {
                                                'verified' => 'bg-status-normal-bg text-status-normal-fg',
                                                'rejected' => 'bg-status-risk-bg text-status-risk-fg',
                                                default => 'bg-status-warn-bg text-status-warn-fg',
                                            };
                                        @endphp
                                        <span class="inline-flex px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $verClass }}">
                                            {{ strtoupper($u->verification_status) }}
                                        </span>
                                        @if($u->rejected_reason)
                                            <p class="text-[11px] text-status-risk-fg">{{ $u->rejected_reason }}</p>
                                        @endif
                                    @endif
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $u->is_active ? 'bg-sage text-ink' : 'bg-line text-ink-mute' }}">
                                        {{ $u->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-right">
                                    <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                        @if($u->role === 'student' && $u->verification_status === 'pending')
                                            <form method="POST" action="{{ route('admin.users.verify', $u) }}">
                                                @csrf
                                                <input type="hidden" name="decision" value="verified">
                                                <x-button type="submit" variant="primary" class="h-8 px-3 text-xs">Setujui</x-button>
                                            </form>
                                            <x-button type="button" variant="danger" class="h-8 px-3 text-xs" @click="rejectModalId = {{ $u->id }}; rejectReason = ''">
                                                Tolak
                                            </x-button>
                                        @endif

                                        @if($u->id !== auth()->id())
                                            <form method="POST" action="{{ route('admin.users.toggle-active', $u) }}">
                                                @csrf
                                                <x-button type="submit" variant="secondary" class="h-8 px-3 text-xs">
                                                    {{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </x-button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-8 text-center text-ink-mute">Tidak ada pengguna ditemukan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($users->hasPages())
                <div class="p-3 border-t border-line">
                    {{ $users->links() }}
                </div>
            @endif
        </x-card>

        <!-- Modal Tolak Verifikasi NIM -->
        <div
            x-show="rejectModalId !== null"
            x-cloak
            class="fixed inset-0 z-50 bg-ink/40 backdrop-blur-xs flex items-center justify-center p-4"
        >
            <form
                :action="`{{ url('/admin/users') }}/${rejectModalId}/verify`"
                method="POST"
                class="bg-surface rounded-card border border-line shadow-modal max-w-md w-full p-5 space-y-3"
            >
                @csrf
                <input type="hidden" name="decision" value="rejected">
                <h3 class="text-base font-bold text-ink">Tolak Verifikasi NIM</h3>
                <p class="text-xs text-ink-mute">Masukkan alasan penolakan agar mahasiswa dapat memperbaikinya.</p>
                <textarea
                    name="rejected_reason"
                    x-model="rejectReason"
                    required
                    rows="3"
                    placeholder="Contoh: NIM tidak terdaftar di pangkalan data akademik aktif."
                    class="w-full rounded-control border border-line bg-surface-soft p-3 text-xs text-ink"
                ></textarea>
                <div class="flex justify-end gap-2">
                    <x-button type="button" variant="ghost" class="h-9 px-3 text-xs" @click="rejectModalId = null">Batal</x-button>
                    <x-button type="submit" variant="danger" class="h-9 px-4 text-xs">Konfirmasi Tolak</x-button>
                </div>
            </form>
        </div>
    </div>
</x-layouts.staff>
