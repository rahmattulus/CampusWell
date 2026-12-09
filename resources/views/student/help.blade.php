<x-layouts.student>
    <x-slot:title>Kapan Harus Segera ke IGD? - CampusWell</x-slot:title>

    <div class="space-y-4">
        <a href="{{ route('student.home') }}" class="inline-flex min-h-11 items-center gap-2 text-xs font-semibold text-ink underline underline-offset-2">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            Kembali ke Beranda
        </a>

        <header class="space-y-1">
            <h1 class="text-2xl font-bold tracking-tight text-ink">Kapan harus segera ke IGD?</h1>
            <p class="text-sm leading-relaxed text-ink-mute">
                Panduan ini berlaku kapan pun tanda berikut muncul, meskipun form harian tidak menampilkan pertanyaan keluhan lambung.
            </p>
        </header>

        <section class="space-y-3 rounded-card border-2 border-status-risk-fg/30 bg-status-risk-bg p-4">
            <div class="flex items-start gap-3">
                <i data-lucide="triangle-alert" class="mt-0.5 h-5 w-5 shrink-0 text-status-risk-fg"></i>
                <div>
                    <h2 class="text-sm font-bold text-status-risk-fg">Segera ke IGD atau fasilitas kesehatan terdekat</h2>
                    <p class="mt-1 text-xs leading-relaxed text-ink-soft">
                        Jangan menunggu balasan chat atau hasil skrining bila mengalami salah satu tanda ini.
                    </p>
                </div>
            </div>
            <ul class="list-disc space-y-2 pl-5 text-sm leading-relaxed text-ink">
                @foreach(['RF-01', 'RF-02', 'RF-06', 'RF-07'] as $redFlag)
                    <li>{{ $safetyTexts['red_flag_labels'][$redFlag] }}</li>
                @endforeach
            </ul>
        </section>

        <section class="space-y-3 rounded-card border border-line bg-surface p-4">
            <div class="flex items-start gap-3">
                <i data-lucide="stethoscope" class="mt-0.5 h-5 w-5 shrink-0 text-ink"></i>
                <div>
                    <h2 class="text-sm font-bold text-ink">Periksa langsung hari ini atau besok</h2>
                    <p class="mt-1 text-xs leading-relaxed text-ink-mute">
                        Hubungi klinik kampus atau dokter untuk pemeriksaan langsung. Chat hanya sebagai pelengkap.
                    </p>
                </div>
            </div>
            <ul class="list-disc space-y-2 pl-5 text-sm leading-relaxed text-ink">
                @foreach(['RF-03', 'RF-04', 'RF-05', 'RF-08'] as $redFlag)
                    <li>{{ $safetyTexts['red_flag_labels'][$redFlag] }}</li>
                @endforeach
            </ul>
        </section>

        <x-card tone="surface" :bordered="true" class="space-y-2">
            <h2 class="text-sm font-bold text-ink">Catatan penting</h2>
            <p class="text-xs leading-relaxed text-ink-soft">
                Jika kondisi terasa berat atau cepat memburuk, cari pertolongan langsung. Skrining CampusWell adalah pemeriksaan awal dan tidak menggantikan pemeriksaan tenaga kesehatan maupun layanan gawat darurat.
            </p>
            <p class="border-t border-line pt-2 text-[11px] leading-relaxed text-ink-mute">
                Disclaimer klinis: informasi ini bersifat edukatif, bukan diagnosis atau terapi medis. Keputusan diagnosis dan penanganan ditentukan oleh dokter.
            </p>
        </x-card>
    </div>
</x-layouts.student>
