# DesainUI — CampusWell
Panduan desain antarmuka untuk platform CampusWell (Habit Tracker + CDSS + Telemedicine Chat Klinik Kampus).

- **Stack frontend:** Laravel Blade + Tailwind CSS (Alpine.js untuk interaksi ringan, Livewire opsional untuk chat)
- **Mode tampilan:** Light mode saja (MVP)
- **Bahasa antarmuka:** Indonesia
- **Status dokumen:** v2.0 (penyelarasan antarmuka dengan Spesifikasi CDS v2.2, final 9 Desember 2026).
- **Acuan normatif:** Spesifikasi CDS v2.2; SRS v0.2 untuk prioritas dan alur sistem. Hasil CDS adalah skrining awal, bukan diagnosis.

---

## 1. Prinsip Desain

1. **Bersih dan tenang.** Latar netral hangat, kartu putih/pastel membulat, sedikit dekorasi. Aplikasi kesehatan harus terasa menenangkan, bukan ramai.
2. **Angka dan status sebagai fokus.** Informasi terpenting (skor, status CDS, jumlah antrian) ditampilkan besar dan dibaca dalam sekilas.
3. **Satu layar, satu tujuan.** Setiap halaman punya satu aksi utama yang jelas (tombol hitam pekat).
4. **Cepat diisi.** Input harian mahasiswa < 1 menit: slider, chip, dan segmented button, bukan ketik teks.
5. **Jelas sebelum cantik (sisi dokter/admin).** Hierarki visual tegas, kontras tinggi, label eksplisit, minim animasi, mudah dipindai saat sibuk.
6. **Status tidak hanya warna.** Setiap status memakai warna + ikon + teks agar tetap terbaca (aksesibilitas).
7. **Skrining, bukan diagnosis.** Setiap hasil CDS memuat disclaimer klinis yang konsisten.
8. **Responsif di semua layar (mahasiswa).** Satu basis kode, tiga pola layout (ringkas, menengah, luas). Fungsi dan isi sama di semua ukuran; yang berubah hanya tata letak dan bentuk navigasi. Tidak ada fitur yang hanya tersedia di ponsel.
9. **Gangguan sesuai tingkat kebutuhan.** `NORMAL` memakai toast, `PERHATIAN_MANDIRI` memakai kartu ringkas, dan `PERLU_PERHATIAN` memakai modal hanya saat masuk atau memburuk; keadaan berlanjut menjadi banner.
10. **Keselamatan terpisah dari skor.** Tanda bahaya memakai layar keselamatan khusus dan tidak boleh tertutup oleh snooze, konsultasi, atau kebijakan alert biasa.

---

## 2. Platform, Breakpoint, dan Pendekatan Responsif

| Peran | Pendekatan | Target utama | Perilaku di ukuran lain |
| :--- | :--- | :--- | :--- |
| Mahasiswa | **Responsif penuh** (satu basis kode, tiga pola layout) | 360 px hingga ≥ 1440 px (ponsel, tablet, laptop, monitor) | Lihat 2.1; tidak ada ukuran yang "tidak didukung" |
| Dokter | **Desktop-first** | ≥ 1280 px | Tablet (768–1279): sidebar menciut jadi ikon; < 768: layout satu kolom dengan tab (hanya untuk keadaan darurat) |
| Admin | **Desktop-first** | ≥ 1280 px | Sama seperti dokter |

**Breakpoint Tailwind (default):** `sm 640`, `md 768`, `lg 1024`, `xl 1280`, `2xl 1536`.

### 2.1 Tiga Pola Layout Mahasiswa

| Kelas layar | Lebar | Navigasi | Kolom konten | Modal |
| :--- | :--- | :--- | :--- | :--- |
| **Ringkas** | < 768 px (dasar, `sm` untuk ponsel besar/landscape) | Bottom nav melayang | 1 kolom | Bottom sheet |
| **Menengah** | 768–1023 px (`md`) | Rail ikon kiri 72 px | 2 kolom | Modal tengah |
| **Luas** | ≥ 1024 px (`lg`, `xl`, `2xl`) | Sidebar kiri 248 px (ikon + label) | Grid 12 kolom | Modal tengah |

### 2.2 Aturan Implementasi

- **Penulisan kelas:** Tailwind bersifat mobile-first, jadi kelas dasar = layout ringkas, `md:` = menengah, `lg:` = luas. "Mobile-first" di sini hanya urutan penulisan kelas, **bukan batas desain**.
- **Satu view per halaman.** Jangan membuat view terpisah per perangkat; gunakan kelas responsif. Deteksi hanya lewat lebar viewport dan media `hover`/`pointer`, bukan user-agent.
- **Navigasi satu sumber.** Komponen `x-student-nav` membaca satu daftar menu (Beranda, Riwayat, Konsultasi, Profil) dan merendernya sebagai bottom nav (`md:hidden`), rail (`hidden md:flex lg:hidden`), atau sidebar (`hidden lg:flex`).
- **Orientasi:** pada ponsel landscape (tinggi < 500 px) bottom nav mengecil menjadi 56 px dan modal memakai hampir seluruh tinggi layar.
- **Lebar minimum 320 px** tanpa scroll horizontal. Pada zoom 200% atau teks diperbesar, layout otomatis turun ke pola yang lebih kecil dan tidak ada konten terpotong.
- **Konten tidak meregang tanpa batas:** kontainer ada batas lebar (lihat 5.1), paragraf maks ±70 karakter (`max-w-prose`).
- Dokter/Admin: tulis untuk `lg:`/`xl:` lalu tangani penyusutan di bawahnya.

---

## 3. Design Tokens

### 3.1 Palet Warna

**Netral (dipakai semua peran)**

| Token | Hex | Penggunaan |
| :--- | :--- | :--- |
| `canvas` | `#F4F3F0` | Latar halaman |
| `surface` | `#FFFFFF` | Kartu, panel, tabel |
| `surface-soft` | `#FAF9F7` | Kartu sekunder, hover |
| `line` | `#E7E5E0` | Garis pemisah, border kartu |
| `ink` | `#17181A` | Teks utama, tombol primer |
| `ink-soft` | `#4B5058` | Teks sekunder |
| `ink-mute` | `#7A808A` | Label, placeholder, keterangan |

**Pastel aksen (kartu fitur, mahasiswa)**

| Token | Latar | Aksen kuat | Penggunaan |
| :--- | :--- | :--- | :--- |
| `sage` | `#E3EBD3` | `#7F9A66` | Kartu utama "Kesejahteraan", tidur |
| `lavender` | `#E8E1F3` | `#8E7BBF` | Pola makan, bottom nav, konsultasi |
| `sky` | `#DCE7F7` | `#6F93CC` | Grafik tren, riwayat |
| `butter` | `#F8ECCB` | `#C99A2E` | Stres, ringkasan harian |

**Status CDS (konsisten di seluruh sistem)**

| Status | Latar | Teks/ikon | Ikon |
| :--- | :--- | :--- | :--- |
| Normal | `#DDEBD8` | `#2F6B3A` | centang-lingkaran |
| Perhatian Mandiri | `#FBEBC8` | `#8A5A00` | lampu/info |
| Perlu Perhatian | `#FBDDD8` | `#A5372B` | segitiga peringatan |

**Status sistem:** `info #DCE7F7 / #2F5A94`, `sukses #DDEBD8 / #2F6B3A`, `error #FBDDD8 / #A5372B`. Status dokter: `online #2F6B3A` (titik hijau), `offline #7A808A` (titik abu).

**Aturan pemakaian:** Sisi mahasiswa memakai pastel bebas pada kartu. Sisi dokter/admin memakai `surface` putih sebagai dasar, pastel hanya sebagai aksen kecil (kartu ringkasan, badge). Jangan memakai lebih dari 2 warna pastel dalam satu layar dokter.

### 3.2 Tipografi

- **Font:** `Plus Jakarta Sans` (Google Fonts, bobot 400/500/600/700). Cadangan: `ui-sans-serif, system-ui, sans-serif`.
- Seluruh peran memakai satu keluarga font agar konsisten.

| Token | Ukuran / Line-height | Bobot | Penggunaan |
| :--- | :--- | :--- | :--- |
| `display` | 56 / 60 | 500 | Angka besar (skor 82, jam tidur) — mahasiswa |
| `h1` | 28 / 34 | 600 | Judul halaman |
| `h2` | 20 / 26 | 600 | Judul kartu/bagian |
| `body` | 15 / 22 | 400 | Teks isi (dokter/admin: 14 / 20 untuk tabel) |
| `caption` | 12 / 16 | 500 | Label, keterangan, badge |

Minimum ukuran teks isi: 14 px (dokter/admin), 15 px (mahasiswa).

**Skala responsif (mahasiswa):** hanya token judul yang membesar; teks isi tetap agar nyaman dibaca.

| Token | Ringkas (< `md`) | Menengah (`md`) | Luas (≥ `lg`) |
| :--- | :--- | :--- | :--- |
| `display` | 56 / 60 | 60 / 64 | 64 / 68 |
| `h1` | 28 / 34 | 30 / 38 | 32 / 40 |
| `h2`, `body`, `caption` | tetap | tetap | tetap |

### 3.3 Radius, Jarak, Bayangan

- **Radius:** `card 24px` (mahasiswa) / `card 16px` (dokter/admin), `control 12px`, `pill 9999px`, `chip 9999px`.
- **Jarak (skala 4):** 4, 8, 12, 16, 20, 24, 32, 40. Padding kartu mahasiswa 16–20; kartu dokter 16.
- **Bayangan:** hampir tidak ada. Kedalaman lewat kontras latar. `shadow-card: 0 1px 2px rgba(23,24,26,.04)`; `shadow-float: 0 8px 24px rgba(23,24,26,.10)` hanya untuk modal dan bottom sheet.
- **Ikon:** Lucide (outline, stroke 1.75). Ukuran 20 px (UI), 24 px (navigasi).

### 3.4 Konfigurasi Tailwind (`tailwind.config.js`)

```js
export default {
  content: ['./resources/**/*.blade.php', './resources/**/*.js'],
  theme: {
    extend: {
      fontFamily: { sans: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif'] },
      colors: {
        canvas: '#F4F3F0', surface: '#FFFFFF', 'surface-soft': '#FAF9F7', line: '#E7E5E0',
        ink: { DEFAULT: '#17181A', soft: '#4B5058', mute: '#7A808A' },
        sage: { DEFAULT: '#E3EBD3', strong: '#7F9A66' },
        lavender: { DEFAULT: '#E8E1F3', strong: '#8E7BBF' },
        sky: { DEFAULT: '#DCE7F7', strong: '#6F93CC' },
        butter: { DEFAULT: '#F8ECCB', strong: '#C99A2E' },
        status: {
          'normal-bg': '#DDEBD8', 'normal-fg': '#2F6B3A',
          'self-bg': '#FBEBC8', 'self-fg': '#8A5A00',
          'risk-bg': '#FBDDD8', 'risk-fg': '#A5372B',
        },
      },
      borderRadius: { card: '24px', 'card-sm': '16px', control: '12px' },
      boxShadow: { card: '0 1px 2px rgba(23,24,26,.04)', float: '0 8px 24px rgba(23,24,26,.10)' },
    },
  },
};
```

---

## 4. Pustaka Komponen

Implementasi sebagai Blade anonymous component (`resources/views/components/...`), dipanggil dengan `<x-nama />`.

| Komponen | Spesifikasi |
| :--- | :--- |
| **Card** (`x-card`) | `bg-surface rounded-card p-5`, varian warna pastel lewat prop `tone="sage|lavender|sky|butter"`. Tanpa border; dokter/admin memakai `border border-line`. |
| **Button primer** | Hitam `bg-ink text-white rounded-full h-12 px-6 font-semibold`. Satu per layar. |
| **Button sekunder** | `bg-surface border border-line text-ink`, bentuk sama. |
| **Button bahaya** | `bg-status-risk-bg text-status-risk-fg`, untuk aksi destruktif. |
| **Icon button** | Lingkaran 44×44, `bg-surface`, ikon 20 px (seperti tombol `…`, cari, kembali pada referensi). |
| **FAB "+" / tombol Isi Log** | Ringkas: lingkaran hitam 56 px, kanan atas judul Beranda. Menengah dan luas: tombol pil hitam berlabel "+ Isi log hari ini" di header halaman (bukan ikon saja). Keduanya membuka **modal Habit Tracker** (M-04). |
| **Slider** | Track 8 px, thumb 28 px hitam, nilai terkini ditampilkan besar di kanan label. Hit area ≥ 44 px. |
| **Segmented / angka** | Baris tombol sama lebar (0–5, 1–5); yang aktif hitam, teks putih. |
| **Chip pilihan ganda** | Pil `h-10 px-4`; aktif `bg-ink text-white`; tidak aktif `bg-surface border-line`. |
| **Badge status CDS** | Pil kecil sesuai tabel status (warna + ikon + teks). |
| **Alert banner** | Kartu dengan strip kiri 4 px sesuai status, ikon, judul tebal, penjelasan 1–2 kalimat, tombol aksi. Alert `PERLU_PERHATIAN` yang berlanjut tetap tampil di Beranda tanpa membuka modal ulang. |
| **Tabel (dokter/admin)** | Header `caption` huruf besar kecil abu, baris tinggi 48 px, hover `surface-soft`, kolom aksi rata kanan. |
| **Navigasi mahasiswa** (`x-student-nav`) | Tiga bentuk dari satu daftar menu. **Ringkas:** bottom nav `bg-lavender rounded-full` melayang 12 px dari tepi bawah (lebar `calc(100% - 24px)`, maks 480 px, terpusat); item aktif = lingkaran hitam, ikon putih. **Menengah:** rail ikon kiri 72 px, putih, tooltip label, item aktif lingkaran hitam. **Luas:** sidebar 248 px, putih: logo, 4 item ikon + label (aktif `bg-ink text-white rounded-full`), kartu profil mini di bawah. Rail dan sidebar `sticky`, tinggi layar penuh. |
| **Sidebar (dokter/admin)** | Lebar 248 px, putih, item aktif `bg-ink text-white rounded-control`; menciut 72 px (ikon) di bawah `xl`. |
| **Bubble chat** | Mahasiswa: `bg-ink text-white` kanan; dokter: `bg-surface-soft` kiri; radius 20, ekor 6 px; stempel waktu `caption`. Lebar maks bubble 80% (ringkas) / 65% dan maks 560 px (≥ `lg`). |
| **Modal / bottom sheet** (`x-modal`) | Ringkas (< `md`): bottom sheet dengan handle; ≥ `md`: modal tengah 440–480 px; ponsel landscape (tinggi < 500 px): hampir penuh layar; latar gelap 40%. Header dan footer menempel, isi bergulir, focus trap. Dipakai untuk M-04 (form tracker) dan alert `PERLU_PERHATIAN` yang masuk atau memburuk. Tidak dipakai untuk `NORMAL`, `PERHATIAN_MANDIRI`, atau tanda bahaya. |
| **Kartu Perhatian Mandiri** | Bottom sheet kecil setelah simpan dan kartu saran di Beranda; tanpa alarm, push, atau ajakan konsultasi yang menekan. |
| **Layar keselamatan** | Tampilan penuh tersendiri, bukan modal atau chat. Memuat urgensi, arahan tindakan langsung, nomor fasilitas dari konfigurasi, dan banner keselamatan di Beranda selama tanda menetap. |
| **Toast** | Kanan atas (≥ `md`) / atas tengah (< `md`), ± 3 detik, ikon + teks. Untuk konfirmasi `NORMAL` dan pesan singkat; menghilang sendiri. |
| **Skeleton / empty / error** | Setiap daftar dan grafik punya tiga keadaan: memuat (skeleton abu), kosong (ilustrasi ikon + teks + aksi), gagal (pesan + "Coba lagi"). |
| **Form field** | Label di atas, tinggi 48 px, radius 12, border `line`, fokus ring 2 px `ink`; pesan galat merah di bawah field. |
| **Grid halaman** (`x-page-grid`) | `grid grid-cols-1 gap-3 md:grid-cols-2 md:gap-4 lg:grid-cols-12 lg:gap-6`; anak memakai `lg:col-span-*`. Dipakai semua halaman mahasiswa. |
| **Drawer samping** (`x-drawer`) | Hanya ≥ `md`: panel kanan 400 px untuk detail (mis. detail log). Di layar ringkas detail tampil sebagai bottom sheet atau halaman penuh. Fokus terkunci, `Esc` menutup. |

**Disclaimer klinis (standar):** *"Hasil ini merupakan skrining awal dan bukan diagnosis. Keputusan diagnosis dan terapi ditentukan oleh dokter."* Tampil kecil di bawah setiap alert dan hasil evaluasi.

---

## 5. Tampilan Mahasiswa (Responsif Penuh)

Tampilan mahasiswa dirancang untuk semua ukuran layar. Fungsi, urutan informasi, dan teks sama di semua ukuran; yang menyesuaikan adalah tata letak dan bentuk navigasi (pola pada 2.1). Uraian halaman di 5.2 menjelaskan isi dan perilaku utama, dan setiap halaman memiliki butir **Responsif** untuk layar menengah dan luas.

### 5.1 Kerangka Layout

| Elemen | Ringkas (< 768) | Menengah (768–1023) | Luas (≥ 1024) |
| :--- | :--- | :--- | :--- |
| Navigasi | Bottom nav 4 item | Rail ikon 72 px di kiri | Sidebar 248 px di kiri |
| Header | Avatar kiri, tombol cari dan menu kanan; judul besar `h1` gaya "Kesehatanmu hari ini" di bawahnya | Topbar: `h1` kiri; cari, notifikasi, avatar kanan; tombol "+ Isi log hari ini" | Sama dengan menengah; kolom cari lebih lebar (320 px) |
| Kontainer | `w-full px-4` (`sm`: `px-6`, maks 640 px terpusat) | `px-6`, `max-w-[880px] mx-auto` | `px-8`, `max-w-[1200px] mx-auto` (`2xl`: 1320 px) di sisi kanan sidebar |
| Kolom | 1 | 2 | 12 (gap 24 px) |
| Jarak antar kartu | 12 px | 16 px | 24 px |
| Padding bawah | 96 px + `env(safe-area-inset-bottom)` | 32 px | 32 px |
| Modal | Bottom sheet | Modal tengah | Modal tengah |

- Latar `canvas` di semua ukuran; kartu tetap membulat 24 px.
- Habit Tracker tetap **modal**, dibuka dari FAB "+" (ringkas), tombol berlabel "+ Isi log hari ini" (≥ `md`), atau tombol "Isi sekarang" pada kartu log harian.
- Menu navigasi sama di semua ukuran: Beranda · Riwayat · Konsultasi · Profil (satu daftar di `x-student-nav`).
- Antarmuka dapat dipakai dengan sentuhan, mouse, maupun keyboard (hover, fokus, `Esc`), bukan hanya sentuhan.

### 5.2 Daftar Halaman

#### M-01 · Login
- Logo + judul "Masuk ke CampusWell", field NIM dan kata sandi, tombol primer "Masuk", tautan "Lupa kata sandi" dan "Daftar".
- Galat: pesan di bawah field; akun belum diverifikasi admin → banner info "Akunmu menunggu verifikasi NIM".
- **Responsif:** ringkas = layar penuh; menengah = kartu tengah 440 px di atas `canvas`; luas = layout terbagi dua (kiri panel `sage` berisi logo dan tagline, kanan form maks 400 px). Layout `guest` dipakai bersama M-02.

#### M-02 · Registrasi
- Langkah 1: nama, NIM, email kampus, kata sandi (indikator kekuatan).
- Langkah 2: **Profil faktor risiko wajib** dengan consent pemrosesan data kesehatan:
  - P1 riwayat maag/GERD yang didiagnosis dokter (Ya / Tidak / Tidak tahu).
  - P2 merokok, P3 pemakaian rutin NSAID, P6 kortikosteroid, dan P7 alkohol (Tidak / Kadang / Rutin).
  - P5 pernah tukak lambung, perdarahan lambung, atau endoskopi (Ya / Tidak / Tidak tahu).
- Profil klinis lengkap C1–C9 bersifat opsional, memiliki consent terpisah, tidak masuk skor, dan tidak digabung ke langkah wajib registrasi.
- Indikator langkah di atas (2 titik). Setelah selesai: layar "Menunggu verifikasi admin".
- **Responsif:** pola sama dengan M-01. Pada ≥ `lg`, field profil kesehatan (langkah 2) disusun 2 kolom.

#### M-03 · Beranda ("Kesehatanmu hari ini")
Urutan kartu dari atas:
1. **Kartu Kesejahteraan** (`sage`): status CDS terbaru sebagai badge, angka besar ringkasan (mis. jam tidur semalam), mini-grafik 7 hari, perubahan mingguan. Tampilkan sebagai skrining, bukan diagnosis.
2. **Tiga kartu mini** (`sage` terang): Tidur, Makan (kali/hari), Stres hari ini.
3. **Kartu "Log hari ini"** (`butter`): bila belum diisi → tombol primer "Isi sekarang" (membuka modal M-04); bila sudah → centang + jam pengisian.
4. **Alert aktif** (bila ada): banner tetap untuk `PERLU_PERHATIAN` yang berlanjut dan kartu saran `PERHATIAN_MANDIRI`. Tanda bahaya yang masih aktif menampilkan banner keselamatan terpisah.
5. **Kartu check-in mingguan** bila sudah jatuh tempo; tidak memblokir pengisian log dan tidak berupa modal.
6. **Kartu Konsultasi** (`lavender`): sesi aktif/terakhir atau "Lihat dokter tersedia".
- Keadaan kosong (pengguna baru): ilustrasi sederhana + "Mulai catat kebiasaanmu hari ini".
- **Responsif:**
  - **Ringkas:** urutan 1–6 di atas, tersusun 1 kolom.
  - **Menengah (2 kolom):** alert aktif dan check-in (bila jatuh tempo) naik ke puncak dengan lebar penuh; Kartu Kesejahteraan lebar penuh; tiga kartu mini 3 kolom; "Log hari ini" dan Konsultasi masing-masing 1 kolom.
  - **Luas (12 kolom):** kolom kiri (8): Kartu Kesejahteraan dengan grafik 7 hari lebih besar (label sumbu tampil) dan tiga kartu mini. Kolom kanan (4): alert aktif, check-in bila jatuh tempo, "Log hari ini", dan Kartu Konsultasi. Tombol "+ Isi log hari ini" di header.

#### M-04 · Modal Form Habit Tracker
Form tampil sebagai **modal di atas Beranda**, bukan halaman terpisah.

**Perilaku modal**
- **Ringkas (< `md`):** bottom sheet hampir penuh (tinggi 92 vh), sudut atas membulat 28 px, handle di puncak. **Menengah dan luas (≥ `md`):** modal tengah lebar 480 px, tinggi maks 90 vh, tanpa handle. **Ponsel landscape (tinggi < 500 px):** modal hampir setinggi layar dengan header dan footer menempel. Slider dan segmented dapat dioperasikan dengan mouse dan keyboard (tombol panah), bukan hanya sentuhan.
- **Header menempel:** judul "Log Hari Ini", tanggal, tombol tutup (X).
- **Isi bergulir** di tengah; **footer menempel** berisi tombol primer "Simpan & Lihat Hasil" (satu-satunya aksi primer).
- **Menutup:** tombol X, `Esc`, tarik ke bawah (hanya bottom sheet di layar sentuh), atau ketuk latar. Bila sudah ada isian → dialog kecil "Buang isian hari ini?" (Buang / Lanjut mengisi). Bila belum ada isian → langsung tertutup.
- Fokus berpindah ke modal saat dibuka dan dikunci di dalamnya (focus trap); fokus kembali ke tombol pemicu saat ditutup. Latar halaman tidak dapat digulir selama modal terbuka.
- Bila log hari ini sudah ada, tombol pemicu berubah menjadi "Ubah log hari ini" dan modal terbuka dengan nilai tersimpan.

**Isi form harian** (target ≤ 60 detik pada hari tanpa keluhan)

| Urutan | Field (kode) | Kontrol UI | Catatan |
| :--- | :--- | :--- | :--- |
| 1 | Durasi tidur (D1) | Slider/angka 0–24 jam, langkah 0,5; nilai besar di kanan | Streak kurang tidur dihitung otomatis. |
| 2 | Frekuensi makan (D2) | Segmented 0–5; 5 berarti 5 kali atau lebih | |
| 3 | Kategori makanan/minuman (D3) | Chip multi-pilih: Pedas, Asam, Berlemak/Gorengan, Santan, Mi Instan, Bersoda, Cokelat, Alkohol, High-Caffeine, Manis, Netral | Netral eksklusif. Beri keterangan bahwa kategori non-pemicu tetap dicatat sebagai konteks. |
| 4 | Jarak makan terakhir ke tidur (D4) | Pilihan 0–6 jam atau "Tidak makan malam" | 6 berarti 6 jam atau lebih; tidak makan malam disimpan sebagai `null`. |
| 5 | Tingkat stres (D5) | Segmented 1–5 dengan deskripsi | 1 Tenang; 2 Ringan; 3 Cukup menekan tetapi terkendali; 4 Berat, mulai mengganggu tidur/makan/fokus; 5 Kewalahan, sulit fokus atau tidur. |
| 6 | Keluhan hari ini (D6) | Chip multi-pilih: perih, heartburn, regurgitasi, cepat kenyang, mual, kembung, lelah berat, sulit konsentrasi/mengantuk berlebihan, tidak ada | Tidak ada adalah nilai awal dan eksklusif. Chip lambung membuka cabang B1/B2; chip lelah/konsentrasi tidak membuka cabang lambung. |
| 7 | Kesegaran saat bangun (D7) | Segmented 1–5 | 1 Sangat tidak segar hingga 5 Sangat segar. |
| 8 | Catatan hari ini (D8) | Chip multi-pilih, bawaan kosong | Sarapan terlewat, puasa, porsi besar, rebahan/tidur ≤ 3 jam setelah makan, merokok/vape, NSAID (ibuprofen, asam mefenamat, diklofenak, aspirin). |

- Setiap field memiliki label + nilai; kelompok diberi blok pastel berbeda (tidur `sage`, makan `lavender`, stres `butter`). Hari tanpa keluhan tetap sederhana: D6 bernilai tidak ada dan D8 kosong.
- Streak tidur, hitungan hari dalam jendela, dan tren dihitung otomatis; tampilkan sebagai keterangan, bukan input tambahan.
- Validasi rentang di sisi server dan tampilkan pesan jelas pada field terkait. Saat membuat log baru, gunakan default yang ditentukan (D6 tidak ada, D8 kosong); saat mengubah log hari ini, pulihkan nilai tersimpan.
- Saat menyimpan: tombol menampilkan keadaan memuat (nonaktif + spinner kecil). Setelah berhasil, tutup M-04 lalu tampilkan hasil sesuai level di M-05; jangan selalu membuka modal hasil.
- Galat simpan/jaringan: toast "Gagal menyimpan, coba lagi" di dalam modal; isian tidak hilang.

**Cabang keluhan lambung (B1/B2)**
Tampilkan setelah D6 memilih `perih`, `heartburn`, `regurgitasi`, `cepat_kenyang`, `mual`, atau `kembung`.

- **B1.1 Keparahan** wajib, skala 1–5; berpengaruh pada skor.
- **B1.2 Durasi** wajib sekali pada awal episode: < 1 minggu, 1–2 minggu, 2–4 minggu, 1–3 bulan, > 3 bulan.
- Detail konteks: lokasi, waktu muncul, muntah (tidak / 1 kali / berulang), nafsu makan, BAB, batuk malam/suara serak/rasa mengganjal, dan penanda infeksi akut (`gejala_baru`, `kontak_sakit`, `tempat_baru`).
- Episode berlanjut bila jeda chip lambung paling lama 1 hari. Pada hari berikutnya dalam episode, tanyakan hanya keparahan, muntah, dan tanda bahaya. Tanyakan detail penuh kembali bila keparahan naik ≥ 2 tingkat atau setiap 7 hari. Jangan mengisi otomatis jawaban detail sebelumnya; nilai terakhir tetap tersedia sebagai konteks dokter.
- **B2 Tanda bahaya:** checklist dengan nilai awal "Tidak ada": BAB hitam/berdarah; muntah darah/ampas kopi; nyeri dada dengan sesak, keringat dingin, atau menjalar ke lengan/rahang; nyeri perut hebat mendadak; sulit/nyeri menelan; berat badan turun tanpa sebab; demam, kulit/mata kuning, atau diare berat. Muntah berulang diturunkan dari B1, bukan pilihan duplikat.

#### M-05 · Hasil Evaluasi dan Alert CDS
Tampilan ditentukan oleh level dan state `AlertPolicyService`, bukan oleh skor saja. Skor dan alasan ditampilkan dengan bahasa sederhana, tanpa menyebut hasil sebagai diagnosis.

| Varian | Tampilan | Aksi |
| :--- | :--- | :--- |
| **Normal** | Toast ± 3 detik: konfirmasi singkat dan satu kalimat edukasi; grafik diperbarui | Hilang otomatis; pengguna tetap di Beranda. |
| **Perhatian Mandiri** | Kartu ringkas/bottom sheet kecil setelah simpan, ikon info, 1–2 alasan dan saran praktis | Tombol "Selesai" atau tutup. Kartu saran Beranda maksimal satu per hari; saran sama tidak diulang selama 7 hari. |
| **Perlu Perhatian — masuk/memburuk** | Modal penuh dengan tipe risiko, skor, alasan, disclaimer, tombol konsultasi | "Rekomendasi Konsultasi Dokter" menuju M-07 dengan konteks alert; "Nanti" atau tutup eksplisit menunda modal sesuai kebijakan snooze. |
| **Perlu Perhatian — berlanjut** | Banner tetap di Beranda dan kartu hasil; tidak membuka modal ulang | Tombol konsultasi dapat digunakan kapan saja. |

- Maksimal satu modal alert per hari. Bila kelelahan dan lambung sama-sama perlu perhatian, gabungkan alasan dalam satu modal dengan satu aksi konsultasi.
- Modal hanya muncul saat tipe alert masuk `PERLU_PERHATIAN` atau memburuk (skor naik ≥ 2); status aktif tanpa memburuk tetap sebagai banner. Pulih setelah 3 hari terisi berturut-turut di bawah ambang.
- Penolakan/penutupan tanpa aksi menunda modal 3 hari; penolakan kedua dalam episode yang sama menunda 7 hari. Tiket aktif dan 7 hari setelah ditutup menekan modal terkait, tetapi tidak menekan tanda bahaya.
- Semua tampilan hasil menyertakan disclaimer klinis. Nada tenang dan tidak memakai istilah diagnosis.

#### S-01 · Layar Keselamatan (keadaan khusus)
- Dibuka hanya saat lapisan keselamatan terpicu; **layar penuh tersendiri**, bukan modal alert dan bukan jalur chat.
- `URGENT`: arahan segera ke IGD/fasilitas kesehatan terdekat dan jangan menunggu balasan chat.
- `SEGERA`: arahan periksa langsung ke klinik kampus/dokter hari ini atau besok; chat hanya sebagai pelengkap.
- Teks, nomor klinik, dan nomor darurat berasal dari konfigurasi. Tanda bahaya melewati snooze, tiket aktif, dan penekanan alert.
- Layar ditampilkan sekali per tanggal untuk himpunan tanda yang sama; tanda baru dapat memicu tampilan kembali. Selama tanda menetap, tampilkan banner keselamatan di Beranda.

#### HLP-01 · Bantuan Keselamatan
- Halaman statis "Kapan harus segera ke IGD", mudah ditemukan dari Beranda, form, dan hasil evaluasi.
- Jelaskan kapan mencari pertolongan langsung; tidak bergantung pada apakah cabang keluhan muncul dan tidak memakai modal.

#### M-06 · Riwayat dan Grafik
- Tab segmented **Hari · Minggu · Bulan** (seperti referensi).
- Grafik 7 hari menampilkan tidur, frekuensi makan, stres, dan kesegaran; kartu `sky` untuk tidur/kesegaran dan kartu `lavender` untuk pola makan. Tampilkan rentang harian dan rata-rata di kartu kecil.
- Daftar log harian di bawah, tiap baris: tanggal, ringkasan, badge status. Ketuk → detail log.
- Kalimat ringkasan otomatis ("Tidurmu rata-rata 5j 40m minggu ini").
- **Responsif:** ringkas = kartu grafik bertumpuk, daftar log berupa baris kartu. Menengah = kartu grafik tidur dan pola makan berdampingan (2 kolom), daftar log di bawahnya; detail log terbuka di drawer kanan. Luas = grafik berdampingan di atas, daftar log berbentuk tabel (tanggal, tidur, makan, stres, status) di bawah, detail log di drawer kanan. Tinggi grafik 160 / 200 / 240 px.
- Riwayat hari lampau hanya-baca; log yang dapat diubah hanya log hari ini.

#### M-14 · Check-in Mingguan
- Kartu di Beranda muncul bila sudah ≥ 7 hari sejak check-in terakhir; dapat ditunda 3 hari, tidak memblokir, dan tidak pernah berupa modal.
- K1 menanyakan hari keluhan mengganggu tidur/kuliah/aktivitas (0, 1–2, atau ≥ 3 hari) bila ada keluhan pada minggu itu. K2 menanyakan pemakaian obat maag bebas (tidak/kadang/rutin); K3 menanyakan apakah keluhan membaik bila memakai.
- K4 PHQ-2 dan K5 GAD-2 masing-masing dua butir. Tampilkan sebagai skrining, bukan diagnosis; skor ≥ 3 menampilkan kartu arahan ke layanan konseling kampus, tidak mengubah level CDS. Jangan aktifkan rujukan sebelum layanan konseling nyata tersedia.
- Check-in tidak menanyakan ulang jumlah hari berkeluhan; sistem menurunkannya dari log harian.
- Berat badan bulanan bersifat opsional (fitur P2/pasca-demo), tanpa target, pujian penurunan, atau kategori IMT. Penurunan yang memenuhi ambang RF-05 pada konfigurasi keselamatan memicu jalur tanda bahaya.

#### M-07 · Daftar Dokter
- Daftar kartu dokter: foto/inisial, nama, spesialisasi/bagian, jadwal praktik, titik status Online/Offline.
- Dokter online ditampilkan lebih dahulu. Dokter offline tetap dapat menerima permintaan asinkron; tampilkan jadwal praktik berikutnya dan keterangan bahwa balasan menyusul.
- Bila datang dari alert CDS: banner di atas "Ringkasan habit & alert akan dikirim ke dokter".
- Aksi per kartu: "Mulai Konsultasi" untuk dokter online atau "Kirim Permintaan" untuk dokter offline.
- **Responsif:** kartu dokter tersusun 1 / 2 / 3 kolom (ringkas / menengah / luas); banner alert CDS selalu selebar penuh di atas daftar.

#### M-08 · Konfirmasi Sebelum Chat
- Bottom sheet (ringkas) atau modal tengah 480 px (≥ `md`): dokter terpilih dan daftar lampiran yang akan dibagikan—ringkasan habit 7 hari, jenis alert, tanda bahaya, dan detail keluhan—dengan consent berbagi yang jelas. Persetujuan berbagi profil terpisah dan opsional. Sediakan kolom keluhan singkat (opsional) dan tombol primer "Kirim Permintaan".

#### M-09 · Menunggu Dokter
- Status tiket: *Menunggu → Diterima → Berlangsung → Selesai / Kedaluwarsa*.
- Jika dokter yang dipilih online, tampilkan hitung mundur **30 menit**. Jika offline, jelaskan bahwa tiket bertahan sampai jam praktik berikutnya dan balasan tidak langsung tersedia. Saat tiket kedaluwarsa: layar info + tombol "Pilih dokter lain".
- **Responsif:** pada ≥ `md` konten berupa satu kartu terpusat maks 480 px di atas `canvas`; hitung mundur tetap menjadi elemen terbesar.

#### M-10 · Ruang Chat
- Header: tombol kembali, nama dokter, titik status, menu `…`.
- Kartu **ringkasan terlampir** (dapat dilipat) di puncak percakapan: grafik mini 7 hari, badge alert, dan tanda bahaya/detail keluhan yang dibagikan dengan consent.
- Daftar bubble, indikator mengetik, status terkirim/dibaca, kolom input menempel bawah dengan tombol kirim bulat hitam.
- Saat sesi ditutup dokter: banner "Sesi selesai", input dinonaktifkan, tampil catatan/rekomendasi dokter dalam kartu.
- **Polling:** pesan diperbarui setiap 3–5 detik; tidak memakai WebSocket untuk MVP. Tampilkan keadaan menyambung ulang bila permintaan gagal.
- **Responsif:** ringkas = layar penuh dengan kartu ringkasan terlampir yang dapat dilipat. Menengah = area chat selebar konten, kartu ringkasan tetap dapat dilipat. Luas = dua panel: chat di tengah (maks 720 px) dan **panel ringkasan terlampir** 320 px di kanan yang selalu terlihat (grafik 7 hari, badge alert, tanda bahaya yang dibagikan, disclaimer), sehingga kartu lipat tidak dipakai. Input chat: `Enter` kirim, `Shift+Enter` baris baru pada perangkat dengan keyboard.

#### M-11 · Riwayat Konsultasi
- Daftar sesi (tanggal, dokter, status). Detail: percakapan hanya-baca + catatan dokter + rekomendasi rujukan.
- **Responsif:** ringkas = daftar lalu halaman detail. Luas (≥ `lg`) = master-detail: daftar 360 px di kiri, detail di kanan, sesi pertama terpilih otomatis.

#### M-12 · Notifikasi
- Daftar: hasil evaluasi, tiket diterima/ditutup, pengingat isi log harian. Titik biru untuk belum dibaca.
- **Responsif:** ringkas dan menengah = halaman daftar. Luas = ikon lonceng di topbar membuka popover 360 px berisi notifikasi terbaru dengan tautan "Lihat semua" ke halaman penuh (maks 720 px terpusat).

#### M-13 · Profil dan Pengaturan
- Data akun, profil kesehatan dasar (dapat diperbarui), pengaturan notifikasi/pengingat, ubah kata sandi, keluar, informasi privasi dan disclaimer klinis.
- Profil wajib memuat P1–P3 dan P5–P7; perubahan dipakai pada evaluasi berikutnya. Profil klinis C1–C9 opsional, memiliki consent terpisah, tidak masuk skor, dan hanya dibagikan kepada dokter bila disetujui. Data kemungkinan hamil bersifat privat.
- Berat badan bulanan opsional (fitur P2/pasca-demo) dapat dicatat tanpa target atau kategori berat badan.
- **Responsif:** ringkas = daftar menu lalu subhalaman. Menengah dan luas = dua kolom: navigasi bagian (Akun, Profil kesehatan, Notifikasi, Keamanan, Privasi) di kiri 240 px, form di kanan, maks 960 px terpusat.

### 5.3 Aturan Responsif Umum (Mahasiswa)

- **Grafik:** Chart.js dengan `responsive: true` dan `maintainAspectRatio: false`; tinggi ditentukan kontainer (160 / 200 / 240 px). Label sumbu dan nilai ditampilkan penuh di layar luas, disingkat di ringkas.
- **Tabel ke kartu:** di layar ringkas tabel diganti baris kartu; di ≥ `md` memakai `x-data-table`.
- **Grid:** gunakan `x-page-grid`; jangan menetapkan lebar piksel tetap pada kartu.
- **Hover dan fokus:** gaya hover dibungkus `@media (hover: hover)` agar tidak menempel di layar sentuh; fokus keyboard selalu terlihat.
- **Konsistensi:** komponen (kartu, badge, alert, chip, slider) sama di semua ukuran; hanya ukuran jarak dan jumlah kolom yang berubah.
- **Pergantian ukuran/rotasi:** state (isian form, posisi gulir, modal terbuka) dipertahankan; modal berpindah dari bottom sheet ke modal tengah tanpa kehilangan isian.

---

## 6. Tampilan Dokter (Desktop-First)

### 6.1 Prinsip UX Khusus Dokter
1. **Status dan antrian selalu terlihat** di topbar (toggle Online/Offline + jumlah permintaan menunggu).
2. **Tiga pertanyaan per layar:** siapa pasiennya, apa konteksnya, apa aksi berikutnya. Letakkan jawabannya tanpa perlu scroll.
3. **Densitas sedang:** teks 14 px, baris tabel 48 px, tidak terlalu rapat.
4. **Minim klik:** dari notifikasi permintaan ke chat ≤ 2 klik. Konteks habit sudah terlampir, tidak perlu menanyakan ulang.
5. **Kontras tinggi dan warna fungsional:** merah hanya untuk "Perlu Perhatian", jangan dipakai dekoratif.
6. **Tanpa animasi mencolok;** hanya transisi 150 ms. Suara/notifikasi browser untuk permintaan baru (dapat dimatikan).
7. **Pintasan keyboard:** `Ctrl+Enter` kirim pesan, `/` fokus pencarian, `Esc` tutup panel.

### 6.2 Kerangka Layout
- **Sidebar kiri 248 px:** logo, menu (Dashboard, Permintaan, Konsultasi Aktif, Pasien & Rekam Medis, Jadwal & Status, Profil), kartu profil dokter di bawah.
- **Topbar 64 px:** judul halaman, pencarian pasien (NIM/nama), toggle status, ikon notifikasi, avatar.
- **Area konten:** `max-w-[1440px]`, padding 24–32, latar `canvas`, panel putih `rounded-card-sm border border-line`.

### 6.3 Daftar Halaman

#### D-01 · Login
- Kartu tengah 400 px: email/ID dokter, kata sandi, "Masuk". Galat inline.

#### D-02 · Dashboard
- Baris atas 4 kartu ringkasan: **Menunggu**, **Berlangsung**, **Selesai hari ini**, **Pasien dengan alert Perlu Perhatian**.
- Panel kiri lebar (2/3): **Antrian permintaan** (tabel ringkas 5 teratas): pasien, jenis alert (badge), waktu tunggu, sisa waktu kedaluwarsa, tombol "Terima".
- Panel kanan (1/3): **Sesi berlangsung** (daftar dengan pasien dan pesan belum dibaca) dan **Jadwal praktik hari ini**.
- Keadaan kosong: "Belum ada permintaan konsultasi" + status Online/Offline.

#### D-03 · Permintaan Konsultasi
- Tabel: pasien (nama, NIM), jenis alert dan urgensi tanda bahaya bila dibagikan, ringkasan keluhan, waktu masuk, sisa waktu, aksi **Terima / Tolak** (tolak wajib alasan singkat).
- Filter: semua · hanya "Perlu Perhatian" · menunggu terlama. Pengurutan default: alert Perlu Perhatian di atas, lalu terlama.
- Klik baris → panel samping pratinjau konteks tanpa meninggalkan halaman.

#### D-04 · Ruang Konsultasi (halaman terpenting)
Layout tiga kolom:

| Kolom | Lebar | Isi |
| :--- | :--- | :--- |
| Kiri | 280 px | Daftar sesi aktif (nama, pratinjau pesan, badge belum dibaca) |
| Tengah | fleksibel | Chat: header pasien + status sesi, daftar pesan, input dengan balasan cepat/templat, tombol **Tutup Sesi** |
| Kanan | 360 px | **Panel konteks pasien:** badge alert + aturan yang terpicu (mis. F-02), tanda bahaya dan detail keluhan yang dibagikan, grafik habit 7 hari (tidur, makan, stres, kesegaran), nilai parameter terakhir, riwayat konsultasi sebelumnya |

- Panel kanan hanya menampilkan data yang disetujui untuk dibagikan; profil klinis memerlukan consent terpisah. Panel dapat diciutkan; disclaimer "skrining awal" tampil di atasnya.
- **Templat balasan cepat** (edukasi higiene tidur, saran nutrisi, anjuran ke klinik) dapat disisipkan ke input.

#### D-05 · Tutup Sesi (modal/panel formulir)
- Field: **diagnosis akhir** (pilihan umum + teks bebas), **catatan medis**, **rekomendasi** (edukasi mandiri / kontrol ulang / rujuk ke klinik), tanggal kontrol (opsional).
- Teks bantu: "Diagnosis akhir akan dicatat sebagai kasus untuk memperkaya pustaka kasus CDS."
- Tombol primer "Simpan & Tutup Sesi"; konfirmasi karena tidak dapat diubah (koreksi lewat addendum).

#### D-06 · Pasien dan Rekam Medis
- Pencarian pasien yang pernah berkonsultasi dengannya (RBAC: hanya pasien miliknya).
- Detail pasien: profil singkat, tab **Ringkasan · Riwayat Habit · Konsultasi · Catatan Medis**. Grafik tren memanjang (bulan), daftar alert yang pernah terpicu.

#### D-07 · Jadwal dan Status
- Toggle besar Online/Offline dengan keterangan efeknya ("Mahasiswa dapat melihat dan mengirim permintaan").
- Editor jadwal praktik mingguan (hari, jam mulai–selesai). Opsi "otomatis offline di luar jadwal".

#### D-08 · Profil Dokter
- Data diri, spesialisasi, foto, ubah kata sandi, preferensi notifikasi (suara/browser).

---

## 7. Tampilan Admin (Desktop-First)

Kerangka layout sama dengan dokter (sidebar + topbar) agar pola navigasi konsisten.

#### A-01 · Dashboard Admin
- Kartu: pengguna aktif, akun menunggu verifikasi, evaluasi CDS hari ini, persentase Normal / Perhatian Mandiri / Perlu Perhatian (bar bertumpuk).
- Panel "Perlu tindakan": verifikasi tertunda, kegagalan pencadangan.

#### A-02 · Manajemen Pengguna
- Tabs: **Mahasiswa · Dokter · Admin**. Tabel: nama, NIM/ID, status (aktif, menunggu, nonaktif), tanggal daftar, aksi.
- **Verifikasi NIM:** antrian akun menunggu dengan tombol Setujui/Tolak (alasan wajib bila ditolak). Aksi massal untuk persetujuan.
- Form tambah akun dokter (nama, email, spesialisasi, kata sandi sementara), tombol nonaktifkan akun.

#### A-03 · Konfigurasi Aturan CDS
- Tabel aturan (ID, nama, kondisi, ambang, status aktif).
- Edit ambang lewat form terstruktur (bukan teks bebas): setiap parameter ditampilkan dengan input angka dan batas wajar; pratinjau "aturan ini akan menjadi: …" dalam kalimat IF-THEN.
- **Versioning:** setiap perubahan butuh catatan alasan (mis. "Revisi validasi ahli"), tersimpan dengan siapa, kapan, nilai lama → baru. Tombol "Kembalikan ke versi sebelumnya".
- Banner peringatan: perubahan ambang memengaruhi evaluasi seluruh pengguna.

#### A-04 · Log Audit CDS
- Tabel evaluasi `PERLU_PERHATIAN` dan pemicuan tanda bahaya: waktu, ID aturan terpicu, nilai input, urgensi/tanda, versi aturan, pengguna (dengan akses terbatas), status tindak lanjut. Filter tanggal, aturan, status. Ekspor CSV.
- Log perubahan konfigurasi dan akses data ditampilkan di tab terpisah.

#### A-05 · Sistem dan Keamanan
- Status pencadangan terakhir, tombol cadangan manual, riwayat cadangan.
- Sesi pengguna aktif, kebijakan kata sandi, pengaturan masa kedaluwarsa tiket (default 30 menit).

---

## 8. Pola Interaksi dan Keadaan Umum

| Situasi | Perilaku |
| :--- | :--- |
| Memuat | Skeleton sesuai bentuk kartu/tabel, bukan spinner penuh layar |
| Kosong | Ikon + satu kalimat + satu aksi |
| Galat jaringan | Banner "Koneksi terputus" + coba lagi; draf chat dan form tidak hilang |
| Sukses simpan | Toast singkat + perubahan langsung terlihat |
| Aksi destruktif | Dialog konfirmasi dengan tombol bahaya |
| Sesi kedaluwarsa (login) | Arahkan ke login, simpan halaman tujuan |
| Real-time chat | Polling pesan setiap 3–5 detik + indikator "menyambung kembali"; tanpa WebSocket pada MVP |
| Ubah ukuran layar / rotasi | Isian form, draf chat, dan posisi gulir dipertahankan; layout berganti pola tanpa memuat ulang halaman |

---

## 9. Aksesibilitas

- Kontras teks ≥ 4,5:1 (teks `ink` di atas semua latar pastel memenuhi); teks `ink-mute` hanya untuk label non-kritis.
- Target sentuh ≥ 44×44 px pada layar sentuh (`pointer: coarse`); di desktop minimal 36×36 px dengan jarak antar kontrol yang cukup.
- Tidak ada scroll horizontal pada lebar 320 px; konten tetap terbaca pada zoom 200% dan teks diperbesar.
- Navigasi (bottom nav, rail, sidebar) memakai landmark `nav` dengan `aria-label`, item aktif `aria-current="page"`.
- Slider dan segmented dapat dioperasikan dengan keyboard (panah) dan mouse, tidak hanya sentuhan.
- Fokus keyboard terlihat (ring 2 px `ink`) di semua kontrol; urutan tab logis.
- Status CDS selalu ikon + teks + warna. Grafik memakai label nilai, tidak hanya warna.
- Semua input punya `label` terkait; pesan galat dibaca pembaca layar (`aria-live="polite"`).
- Hormati `prefers-reduced-motion`.

---

## 10. Microcopy (Bahasa Indonesia)

- Nada: ramah, singkat, tenang. Gunakan "kamu" pada mahasiswa dan bahasa profesional netral pada dokter/admin.
- Contoh alert risiko kelelahan: *"Kamu sudah beberapa hari kurang tidur. Pola ini bisa meningkatkan risiko kelelahan ekstrem. Yuk, konsultasi dengan dokter klinik kampus."*
- Contoh alert risiko lambung: *"Pola makanmu beberapa waktu terakhir berisiko memicu gangguan asam lambung. Dokter klinik dapat membantu memeriksanya."*
- Hindari: "Kamu sakit/menderita…", istilah diagnosis tanpa konteks, tanda seru berlebihan pada alert risiko.

---

## 11. Struktur Blade dan Konvensi

```
resources/views/
├── layouts/
│   ├── student.blade.php      # shell responsif: bottom nav (< md) / rail (md) / sidebar (≥ lg)
│   ├── staff.blade.php        # sidebar + topbar (dokter & admin)
│   └── guest.blade.php        # login/registrasi (kartu tengah; terbagi dua di ≥ lg)
├── components/
│   ├── card.blade.php
│   ├── button.blade.php
│   ├── badge-status.blade.php
│   ├── alert-cds.blade.php
│   ├── safety-screen.blade.php
│   ├── weekly-checkin.blade.php
│   ├── modal.blade.php
│   ├── slider-field.blade.php
│   ├── segmented.blade.php
│   ├── chip-group.blade.php
│   ├── chat-bubble.blade.php
│   ├── data-table.blade.php
│   ├── empty-state.blade.php
│   ├── student-nav.blade.php  # satu daftar menu, tiga bentuk (bottom nav / rail / sidebar)
│   ├── drawer.blade.php
│   └── page-grid.blade.php
├── student/   (home, history, doctors, chat, profile, help; modal: tracker-modal, alert-modal; safety screen)
├── doctor/    (dashboard, requests, consultation, patients, schedule)
└── admin/     (dashboard, users, cds-rules, audit-log, system)
```

- Satu sumber kebenaran warna status: komponen `badge-status` dan `alert-cds` menerima prop `level` (`normal|self|risk`).
- Jangan menulis kelas warna heksa langsung di view; pakai token Tailwind.
- Grafik: Chart.js dengan warna dari token yang sama.
- Tidak ada view terpisah per perangkat (mis. `student-mobile.blade.php`); satu view per halaman dengan kelas responsif Tailwind.

---

## 12. Urutan Pengerjaan UI (usulan)

1. Siapkan `tailwind.config.js`, font, dan layout (`student`, `staff`, `guest`); layout `student` dengan `x-student-nav` tiga bentuk dan `x-page-grid` langsung dibuat responsif sejak awal.
2. Bangun komponen dasar: card, button, badge-status, alert-cds, slider, segmented, chip.
3. Halaman mahasiswa inti: Beranda → Modal Habit Tracker (M-04) → toast Normal / kartu Perhatian Mandiri / modal Perlu Perhatian (M-05) → Riwayat. Bangun layar keselamatan penuh dan bantuan statis sebagai jalur terpisah. Setiap halaman dicek di tiga kelas layar sebelum lanjut.
4. Tambahkan kartu check-in mingguan di Beranda dan alurnya tanpa modal.
5. Alur konsultasi mahasiswa: Daftar dokter → Konfirmasi consent → Menunggu (online/offline) → Chat dengan polling.
6. Dokter: layout staff → Dashboard → Permintaan → Ruang Konsultasi → Tutup Sesi.
7. Admin: Manajemen pengguna → Konfigurasi CDS → Log audit.
8. Login/registrasi, notifikasi, profil, lalu uji responsif dan aksesibilitas. Uji pada lebar 360, 390, 430, 768, 1024, 1280, 1440 px; ponsel landscape (844×390); zoom 200%; dan navigasi keyboard-only di desktop.

---

## 13. Hal Terbuka

- Isi pesan edukasi `PERHATIAN_MANDIRI`, disclaimer klinis, dan `safety_texts` (nomor klinik kampus dan nomor darurat) harus diputuskan sebelum fitur terkait dinyalakan.
- Rujukan layanan konseling nyata harus tersedia sebelum kartu PHQ-2/GAD-2 diaktifkan.
- Ambang dan teks alert berasal dari konfigurasi CDS berversi, bukan ditulis permanen di view.
- Tidak ada panggilan video/suara pada MVP; tombol serupa tidak ditampilkan.
- Logo, ilustrasi, dan foto dokter belum ditentukan (gunakan inisial sebagai pengganti). Panel kiri login (≥ `lg`) sementara memakai blok `sage` + ikon.
- Rail ikon pada layar menengah perlu dicoba di tablet nyata; bila terasa sempit, alternatifnya top tab bar.