# Spesifikasi CDS CampusWell v2.2

Revisi dari Spesifikasi CDS v2.1 · 9 Desember 2026 · Status: **FINAL (keputusan tim)**

> Dokumen ini normatif untuk mesin CDS. Bila SRS atau dokumen lain berselisih, dokumen ini yang berlaku. Seluruh ambang, poin, dan bobot disimpan di `cds_config.json` (bagian 10) dan dapat diubah tanpa mengubah kode. Keluaran CDS adalah **indikasi risiko (skrining awal), bukan diagnosis**.
>
> **Dasar keputusan.** v2.2 mengadopsi koreksi tertulis ahli (dosen keperawatan) atas skrining lambung: tanda bahaya, detail gejala, durasi dan dampak, profil tambahan, dan tambahan tracker harian. Tim memutuskan bahwa tidak ada putaran validasi ahli lanjutan. Hal-hal yang **berasal dari tim, bukan dari ahli**, ditandai **[T]**: pengelompokan urgensi tanda bahaya, aturan bukti minimum dan kebijakan alert (anti alert-fatigue), poin keparahan, dan ambang aturan baru. Pemetaan kategori pemicu makanan ke jurnal rujukan tim belum dimasukkan karena daftar jurnal belum tersedia; sementara daftar bawaan di bagian 3.1 dipakai dan dapat diubah lewat konfigurasi.

## 1. Ringkasan Perubahan dari v2.1

| Area | v2.1 | v2.2 |
| --- | --- | --- |
| Tanda bahaya | Dihapus | **Dikembalikan** sebagai cabang yang muncul hanya setelah mahasiswa memilih keluhan lambung; jalur keselamatan terpisah dari skor |
| Keluhan (D6) | perih, asam_naik, mual, kembung, lelah, konsentrasi | perih, **heartburn**, **regurgitasi**, **cepat_kenyang**, mual, kembung, lelah, konsentrasi |
| Detail gejala | Tidak ada | Cabang keluhan: **keparahan 1–5 (masuk skor)**, durasi episode, dan detail konteks dokter |
| Pemicu makanan | Selalu dihitung (maks +2) | **Hanya dihitung bila ada keluhan lambung spesifik**, maks +1 |
| Poin keluhan | perih/asam_naik +2 | Menurut keparahan: 1–2 → +1, 3–5 → +2 |
| Bukti minimum untuk `PERLU_PERHATIAN` | Tidak ada | **Kebiasaan tanpa gejala hanya sampai `PERHATIAN_MANDIRI`, kecuali pola bertahan** |
| Kebijakan alert | Cooldown 3 hari | **State machine** (modal hanya saat masuk atau memburuk), satu modal per hari |
| Isian harian | D1–D7 | + **D8 catatan hari ini** (sarapan terlewat, puasa, porsi besar, rebahan, merokok, obat nyeri); kategori makanan diperluas |
| Profil | P1–P3 wajib, P4 opsional | P1–P3 + **P5–P7 wajib**; **profil klinis lengkap** opsional (C1–C9) |
| Check-in mingguan | Tahap 2 | **MVP**: kendala aktivitas, obat maag bebas, PHQ-2, GAD-2; pencatatan berat badan mingguan |
| Puasa | Tidak ada | Frekuensi makan tidak dinilai saat berpuasa |
| Infeksi akut | Tidak ada | Penanda gejala baru/kontak sakit/makan di tempat baru mengubah teks alert |
| Level tampilan | Modal untuk semua hasil | `NORMAL` = toast, `PERHATIAN_MANDIRI` = kartu ringkas, `PERLU_PERHATIAN` = modal |

Tiga level keputusan tidak berubah: `NORMAL`, `PERHATIAN_MANDIRI`, `PERLU_PERHATIAN`. Lapisan keselamatan **bukan level keempat**; ia kondisi terpisah yang jarang terpicu.

## 2. Prinsip Desain

1. **Hanya level tertinggi yang mengganggu.** Pop-up penuh hanya untuk `PERLU_PERHATIAN` dan tanda bahaya.
2. **Bukti minimum [T].** `PERLU_PERHATIAN` harus didukung gejala atau pola yang bertahan, bukan satu hari kebiasaan buruk.
3. **Alert adalah keadaan, bukan peristiwa harian [T].** Modal muncul saat masuk ke `PERLU_PERHATIAN` atau saat memburuk; selama keadaan berlanjut, tampil sebagai banner tetap.
4. **Satu modal per hari.** Kelelahan dan lambung digabung.
5. **Skor tidak boleh melonjak [T].** Satu isian tambahan menaikkan skor lambung paling banyak +3 (keparahan ≥ 3) atau +2 (keparahan ringan).
6. **Pemisahan modul.** `CdsEvaluatorService` (skor dan level, fungsi murni) dan `AlertPolicyService` (kapan menampilkan apa, memegang state). Semua ambang di konfigurasi.
7. **Keselamatan lebih dulu.** Tanda bahaya melewati cooldown, snooze, dan penekanan karena konsultasi.

## 3. Katalog Parameter

### 3.1 Input harian (target ≤ 60 detik pada hari tanpa keluhan)

| Kode | Parameter | Bentuk input | Nilai |
| --- | --- | --- | --- |
| D1 | Durasi tidur | Angka | 0–24 jam |
| D2 | Frekuensi makan | Pilihan | 0–5 (5 = 5 atau lebih) |
| D3 | Kategori makanan/minuman | Multi-select | `Pedas`, `Asam`, `Berlemak/Gorengan`, `Santan`, `Mi Instan`, `Bersoda`, `Cokelat`, `Alkohol`, `High-Caffeine`, `Manis`, `Netral` (Netral eksklusif) |
| D4 | Jarak makan terakhir ke tidur | Pilihan | 0–6 jam (6 = 6 jam atau lebih); `null` = tidak makan malam |
| D5 | Tingkat stres | 5 level berdeskripsi | 1 Tenang · 2 Ringan · 3 Cukup menekan tetapi terkendali · 4 Berat, mulai mengganggu tidur/makan/fokus · 5 Kewalahan, sulit fokus atau tidur |
| D6 | Keluhan hari ini | Chip multi-select | `perih` (perih/nyeri ulu hati), `heartburn` (dada terasa terbakar), `regurgitasi` (asam/pahit naik ke mulut), `cepat_kenyang` (cepat kenyang/begah setelah makan), `mual`, `kembung`, `lelah` (lelah berat), `konsentrasi` (sulit konsentrasi/mengantuk berlebihan), `tidak_ada` (default, eksklusif) |
| D7 | Kesegaran saat bangun | 5 level | 1 Sangat tidak segar … 5 Sangat segar |
| D8 | Catatan hari ini | Chip multi-select, default kosong | `sarapan_terlewat`, `puasa`, `porsi_besar`, `rebahan` (rebahan/tidur dalam 3 jam setelah makan), `merokok` (merokok/vape), `nsaid` (minum obat nyeri: ibuprofen, asam mefenamat, diklofenak, aspirin) |

**Pemicu yang dihitung skor** (konfigurasi `trigger_foods` dan `trigger_flags`): makanan `Pedas`, `Asam`, `High-Caffeine`, `Alkohol`; catatan `porsi_besar`, `rebahan`, `merokok`, `nsaid`. Kategori lain (`Berlemak/Gorengan`, `Santan`, `Mi Instan`, `Bersoda`, `Cokelat`, `Manis`) **hanya dicatat** dan ditampilkan ke dokter sampai bukti jurnal rujukan tim memadai; memindahkannya ke daftar pemicu cukup mengubah konfigurasi.

Hari tanpa keluhan: lima isian rutin, D6 default `tidak_ada`, D8 kosong.

### 3.2 Cabang keluhan lambung

Muncul hanya bila D6 memuat salah satu dari `perih`, `heartburn`, `regurgitasi`, `cepat_kenyang`, `mual`, `kembung`.

**B1 Detail keluhan**

| Kode | Pertanyaan | Pilihan | Peran |
| --- | --- | --- | --- |
| B1.1 | Tingkat keparahan (**wajib**) | 1–5 | Skor (M5) |
| B1.2 | Sudah berapa lama keluhan ini (**wajib, sekali di awal episode**) | < 1 minggu · 1–2 minggu · 2–4 minggu · 1–3 bulan · > 3 bulan | Aturan M-D |
| B1.3 | Lokasi | Ulu hati · dada · perut kanan atas · perut kanan bawah · menembus ke punggung | Konteks dokter |
| B1.4 | Waktu muncul | Sebelum makan · sesudah makan · malam sampai terbangun · saat berbaring | Konteks dokter |
| B1.5 | Muntah | Tidak · 1 kali · berulang | `berulang` memicu RF-04 |
| B1.6 | Nafsu makan | Normal · turun | Konteks dokter |
| B1.7 | BAB | Normal · diare · sembelit | Konteks dokter |
| B1.8 | Batuk malam, suara serak, atau mengganjal di tenggorokan | Ya / Tidak | Konteks dokter |
| B1.9 | Penanda infeksi akut | Chip: `gejala_baru` (< 1 minggu), `kontak_sakit` (orang sekitar sakit serupa), `tempat_baru` (makan di tempat baru) | Teks alert |

Agar form tidak membebani pengguna dengan keluhan berkepanjangan, **episode** didefinisikan sebagai rangkaian hari dengan chip lambung yang jedanya paling lama 1 hari. Pada hari-hari berikutnya dalam episode yang sama, hanya B1.1, B1.5, dan B2 yang ditanyakan. Detail penuh (B1.2–B1.9) ditanyakan lagi bila keparahan naik ≥ 2 tingkat dibanding hari sebelumnya atau setiap 7 hari. Nilai terakhir tetap tersimpan untuk dokter. Isian tidak di-prefill.

**B2 Tanda bahaya** (centang; default "tidak ada")

| ID | Tanda | Urgensi [T] |
| --- | --- | --- |
| RF-01 | BAB hitam seperti aspal atau berdarah | URGENT |
| RF-02 | Muntah darah atau seperti ampas kopi | URGENT |
| RF-06 | Nyeri dada disertai sesak, keringat dingin, atau menjalar ke lengan/rahang | URGENT |
| RF-07 | Nyeri perut hebat dan mendadak | URGENT |
| RF-03 | Sulit menelan atau nyeri saat menelan | SEGERA |
| RF-04 | Muntah berulang (diturunkan dari B1.5 = berulang, tidak dicentang terpisah) | SEGERA |
| RF-05 | Berat badan turun tanpa sebab (> 5% dalam 6 bulan); dapat juga diturunkan dari data pencatatan berat badan | SEGERA |
| RF-08 | Demam, mata/kulit kuning, atau diare berat | SEGERA |

Keterbatasan yang diterima tim: cabang ini tidak muncul bila mahasiswa tidak memilih chip lambung (misalnya nyeri dada tanpa keluhan lambung). Mitigasi: disclaimer di setiap hasil dan halaman bantuan statis "Kapan harus segera ke IGD" (tidak mengganggu, tanpa pop-up).

### 3.3 Profil

**Profil wajib** (registrasi atau melengkapi profil, dengan consent; sekitar 1 menit, semuanya pilihan):

| Kode | Parameter | Nilai | Peran |
| --- | --- | --- | --- |
| P1 | Riwayat maag/GERD yang didiagnosis dokter | Ya / Tidak / Tidak tahu | Penguat |
| P2 | Merokok | Tidak / Kadang / Rutin | Penguat |
| P3 | Pemakaian rutin obat pereda nyeri (NSAID) | Tidak / Kadang / Rutin | Penguat |
| P5 | Pernah tukak lambung, perdarahan lambung, atau endoskopi | Ya / Tidak / Tidak tahu | Penguat |
| P6 | Pemakaian kortikosteroid | Tidak / Kadang / Rutin | Penguat |
| P7 | Alkohol | Tidak / Kadang / Rutin | Penguat |

**Profil klinis lengkap** (opsional, diisi bertahap atau saat konsultasi, diperbarui tiap semester, consent terpisah, **tidak masuk skor**, hanya terlihat dokter bila mahasiswa menyetujui berbagi profil):

| Kode | Isi |
| --- | --- |
| C1 | Tinggi dan berat badan (IMT). Antarmuka tidak menampilkan kategori berat badan |
| C2 | Pernah tes atau pengobatan *H. pylori* |
| C3 | Keluarga dengan kanker lambung atau esofagus (ditampilkan ke dokter sebagai faktor kewaspadaan) |
| C4 | Penyakit penyerta: asma, diabetes, anemia, penyakit hati/ginjal, tiroid, kecemasan/depresi |
| C5 | Kemungkinan hamil (khusus perempuan, opsional, privat) |
| C6 | Alergi obat (pilihan terstruktur) |
| C7 | Obat lain: doksisiklin, SSRI, metformin, zat besi, jamu/obat herbal |
| C8 | Jenis obat nyeri yang dipakai: ibuprofen, asam mefenamat, diklofenak, aspirin |
| C9 | Pemakaian rutin antasida/PPI/H2 blocker tanpa resep |

P4 pada v2.1 digantikan oleh C4. Data profil dienkripsi dan dapat diubah kapan saja.

### 3.4 Check-in mingguan dan pencatatan berat badan mingguan

Kartu check-in di Beranda muncul bila sudah ≥ 7 hari sejak check-in terakhir. Kartu pencatatan berat badan muncul bila sudah ≥ 7 hari sejak pencatatan terakhir. Jika belum pernah ada pencatatan, waktu pembuatan akun menjadi acuan awal. Keduanya tidak memblokir log harian dan tidak berupa modal; check-in dapat ditunda 3 hari. Hari dengan keluhan dalam seminggu **tidak ditanyakan**, melainkan diturunkan dari log harian.

| Kode | Pertanyaan | Pilihan | Peran |
| --- | --- | --- | --- |
| K1 | Berapa hari minggu ini keluhan mengganggu tidur, kuliah, atau aktivitas (ditanyakan bila ada hari keluhan) | 0 hari · 1–2 hari · ≥ 3 hari [T] | M-W1 |
| K2 | Obat maag bebas (antasida/PPI): pemakaian | Tidak / Kadang / Rutin | M-W2, M-W3 |
| K3 | Bila memakai: apakah keluhan membaik | Ya / Belum / Tidak | M-W2 |
| K4 | PHQ-2 (2 butir, skor 0–3 per butir) | | Jalur konseling |
| K5 | GAD-2 (2 butir, skor 0–3 per butir) | | Jalur konseling |
| BB | Berat badan (opsional, minimal setiap 7 hari) | Angka | Konteks dokter, RF-05 |

PHQ-2 dan GAD-2 tidak menyimpulkan kondisi jiwa. Skor PHQ-2 ≥ 3 atau GAD-2 ≥ 3 hanya menampilkan **kartu arahan ke layanan konseling kampus** dan masuk konteks dokter (bila disetujui). Tidak mengubah level. Gunakan versi bahasa Indonesia yang tervalidasi dan pastikan rujukan konseling nyata tersedia sebelum fitur dinyalakan. Berat badan: tanpa target, tanpa pujian penurunan, dan tidak menampilkan kategori IMT. Penurunan ≥ 5% terhadap entri terawal dalam 180 hari memicu RF-05.

**Status implementasi saat ini:** K1–K3 dan aturan M-W1/M-W2/M-W3 aktif. K4/K5 disembunyikan dan skor ditolak oleh endpoint sampai instrumen bahasa Indonesia tervalidasi serta rujukan konseling nyata dikonfirmasi; skor lama tidak dipakai pada evaluasi check-in atau log harian. Jawaban check-in, payload detail evaluasi/safety, kasus CBR, dan detail audit dienkripsi di tingkat kolom; klasifikasi akhir, skor F/M, dan ID aturan tetap plaintext untuk filter/dashboard.

### 3.5 Fitur turunan otomatis

| Kode | Turunan | Dipakai oleh |
| --- | --- | --- |
| A1 | `SLEEP_STREAK`: hari beruntun tidur < 6 jam sampai hari ini | F2, bukti F |
| A2 | `LOW_SLEEP_DAYS_7`: hari tidur < 6 jam dalam 7 hari | F2 |
| A3 | `GASTRIC_HIT_DAYS_5`: hari dengan skor lambung ≥ 5 dalam 5 hari terakhir (skor mentah sebelum penekanan) | Bukti M, M-P |
| A4 | `GASTRIC_COMPLAINT_DAYS_5`: hari dengan chip spesifik (`perih`, `heartburn`, `regurgitasi`, `cepat_kenyang`) dalam 5 hari | M-K2, M-K3 |
| A5 | `COMPLAINT_DAYS_7`: hari dengan chip spesifik dalam 7 hari | M-W1, M-W2 |
| A6 | Tren 7 hari | Tampilan, CBR |
| A7 | Konsistensi pengisian | Penyaring kualitas data |

Hari yang tidak diisi memutus streak dan dihitung "tidak diketahui". Aturan pola hanya berjalan bila minimal 3 hari dalam jendela terisi. Skor hari-hari lampau dihitung ulang dengan profil terbaru.

## 4. Lapisan Keselamatan

Bila B2 memuat tanda bahaya (atau RF-04/RF-05 diturunkan):

- Keluaran: `safety = { triggered: true, urgency: URGENT | SEGERA, red_flags: [...] }` dan `final_level = PERLU_PERHATIAN`.
- `URGENT` bila ada salah satu RF-01, RF-02, RF-06, RF-07. Selain itu `SEGERA`.
- Tampilan: **layar khusus penuh** (bukan modal alert biasa dan bukan jalur chat). `URGENT`: arahan segera ke IGD atau fasilitas kesehatan terdekat dan jangan menunggu balasan chat. `SEGERA`: arahan periksa langsung ke klinik kampus atau dokter hari ini atau besok; tombol konsultasi chat tersedia sebagai pelengkap, bukan pengganti. Teks, nomor klinik kampus, dan nomor darurat nasional diisi dari konfigurasi (`safety_texts`).
- Melewati cooldown, snooze, dan penekanan karena tiket. Layar ditampilkan satu kali per tanggal untuk satu himpunan tanda; mengedit log hanya menampilkannya lagi bila ada tanda baru. Bila tanda bahaya menetap, banner keselamatan tetap tampil di Beranda.
- Selalu dicatat di log audit (waktu, tanda, urgensi, `rules_version`) dan dikirim sebagai konteks ke dokter.
- Tidak ikut skor F atau M dan tidak ikut CBR.

## 5. Aturan Kelelahan (Kelompok F)

Skor F = F1 + F2 + F3 + F4 (tidak berubah dari v2.1).

| Komponen | Kondisi | Poin |
| --- | --- | --- |
| F1 Durasi tidur hari ini | < 4,5 jam / 4,5 sampai < 6 / 6 sampai < 7 / ≥ 7 | 3 / 2 / 1 / 0 |
| F2 Kurang tidur | `SLEEP_STREAK` ≥ 3 | +2 |
|  | `SLEEP_STREAK` = 2 | +1 |
|  | streak < 2 **dan** `LOW_SLEEP_DAYS_7` ≥ 3 | +1 |
| F3 Stres | `D5` ≥ 4 | +1 |
| F4 Kelelahan subjektif | `D7` ≤ 2 **atau** chip `lelah`/`konsentrasi` | +1 |
|  | `D7` ≤ 2 **dan** chip `lelah`/`konsentrasi` | +2 (menggantikan +1) |

| Skor F | Level awal |
| --- | --- |
| 0–1 | `NORMAL` |
| 2–3 | `PERHATIAN_MANDIRI` |
| ≥ 4 | `PERLU_PERHATIAN` (alert: Risiko Kelelahan Ekstrem & Burnout), bila memenuhi **bukti minimum** |

**Bukti minimum F [T]:** salah satu dari (a) F4 ≥ 1 (ada keluhan atau kesegaran rendah), (b) `SLEEP_STREAK` ≥ 4, (c) `SLEEP_STREAK` ≥ 3 dan tidur hari ini < 4,5 jam. Bila skor ≥ 4 tetapi bukti tidak terpenuhi, level diturunkan menjadi `PERHATIAN_MANDIRI` (rule id `F-CAP`).

## 6. Aturan Lambung (Kelompok M)

### 6.1 Skor harian

Skor dasar M = M1 + M2 + M3 + M4 + M5. Skor M akhir = skor dasar + M6.

Chip **spesifik**: `perih`, `heartburn`, `regurgitasi`, `cepat_kenyang`. Chip **nonspesifik**: `mual`, `kembung`.

| Komponen | Kondisi | Poin |
| --- | --- | --- |
| M1 Frekuensi makan | ≤ 1 kali / 2 kali / ≥ 3 kali | 3 / 2 / 0 |
|  | `puasa` aktif: M1 = 0. `sarapan_terlewat`: M1 minimal 1 (tidak dijumlahkan dengan nilai di atas) | |
| M2 Pemicu | ada pemicu aktif (daftar 3.1) **dan** ada chip spesifik hari ini | +1 (maks +1) |
| M3 Makan dekat tidur | `D4` bukan `null` dan < 2 jam | +2 |
| M4 Stres | `D5` ≥ 3 | +1 |
| M5 Keluhan | chip spesifik, keparahan 1–2 | +1 |
|  | chip spesifik, keparahan 3–5 (atau keparahan kosong) | +2 |
|  | hanya chip nonspesifik | +1 |
|  | beberapa chip: ambil yang tertinggi, tidak dijumlahkan | |
| M6 Penguat profil | P1 = Ya, P2 = Rutin, P3 = Rutin, P5 = Ya, P6 = Rutin, P7 = Rutin: +1 per kondisi, **maks +2**; hanya bila skor dasar ≥ 1 | +0 sampai +2 |

M6 memperkuat, bukan memicu. Pemicu hanya dihitung bila ada keluhan spesifik; keluhan nonspesifik tidak membuka pemicu, sehingga satu isian tidak menimbulkan lonjakan.

| Skor M harian | Level awal |
| --- | --- |
| 0–2 | `NORMAL` |
| 3–4 | `PERHATIAN_MANDIRI` |
| ≥ 5 | `PERLU_PERHATIAN` (alert: Risiko Gangguan Asam Lambung / Maag), bila memenuhi **bukti minimum** |

**Bukti minimum M [T]:** ada chip spesifik hari ini, **atau** pola bertahan (`GASTRIC_HIT_DAYS_5` ≥ 3 dengan ≥ 3 hari terisi). Bila skor ≥ 5 tanpa bukti, level diturunkan menjadi `PERHATIAN_MANDIRI` (`M-CAP`).

### 6.2 Aturan keluhan, pola, durasi, dan mingguan

Aturan di bawah membawa bukti sendiri sehingga tidak dikenai penekanan `M-CAP`.

```text
M-K1: IF chip spesifik hari ini
      THEN level lambung minimal PERHATIAN_MANDIRI

M-K2: IF GASTRIC_COMPLAINT_DAYS_5 >= 2 AND Skor M hari ini >= 3
      THEN PERLU_PERHATIAN   (reason: keluhan berulang disertai pemicu)

M-K3: IF GASTRIC_COMPLAINT_DAYS_5 >= 3
      THEN PERLU_PERHATIAN   (reason: keluhan lambung berulang)

M-P:  IF GASTRIC_HIT_DAYS_5 >= 3 (dan hari terisi >= 3)
      THEN PERLU_PERHATIAN   (reason: pola pemicu berulang)

M-D:  IF chip spesifik hari ini AND durasi episode (B1.2) IN [1-3 bulan, > 3 bulan]
      THEN PERLU_PERHATIAN   (reason: keluhan berlangsung lama)

M-W1: (saat check-in) IF COMPLAINT_DAYS_7 >= 2 AND K1 IN [1-2 hari, >= 3 hari]
      THEN PERLU_PERHATIAN   (reason: keluhan sering dan mengganggu aktivitas)

M-W2: (saat check-in) IF K2 = Rutin AND K3 != Ya AND COMPLAINT_DAYS_7 >= 1
      THEN PERLU_PERHATIAN   (reason: obat maag bebas rutin tetapi keluhan belum membaik)

M-W3: (saat check-in) IF K2 = Rutin (dan M-W2 tidak berlaku)
      THEN level lambung minimal PERHATIAN_MANDIRI
```

**Penanda infeksi akut:** bila `gejala_baru` dan (`kontak_sakit` atau `tempat_baru`) dipilih bersama chip lambung, `acute_hint = true`. Level tidak berubah, tetapi judul alert menjadi "Kemungkinan Gangguan Pencernaan Akut", alasan menyebut gejala baru dan paparan, dan konteks dikirim ke dokter.

### 6.3 Penggabungan

- `FINAL_RBR` = level tertinggi dari F, M (termasuk aturan mingguan saat check-in). Bila lapisan keselamatan terpicu, `final_level = PERLU_PERHATIAN`.
- Bila F dan M sama-sama `PERLU_PERHATIAN`, satu modal memuat kedua alasan dan satu tombol aksi; konteks keduanya dikirim ke dokter.
- Setiap alert menyertakan `reasons[]` dalam bahasa sederhana.

## 7. Kebijakan Alert (`AlertPolicyService`)

### 7.1 Tampilan per level

| Kondisi | Tampilan |
| --- | --- |
| `NORMAL` | **Toast** singkat (± 3 detik, hilang sendiri) berisi konfirmasi dan pesan edukasi satu kalimat; grafik diperbarui |
| `PERHATIAN_MANDIRI` | Kartu ringkas (bottom sheet kecil) setelah simpan; kartu saran di Beranda. Maksimal satu kartu saran per hari, saran yang sama tidak diulang dalam 7 hari. Tanpa push dan tanpa pop-up alarm |
| `PERLU_PERHATIAN`, masuk atau memburuk | **Modal penuh** (satu per hari) berisi jenis risiko, alasan, disclaimer, dan tombol "Rekomendasi Konsultasi Dokter" |
| `PERLU_PERHATIAN`, berlanjut | **Banner tetap** di Beranda dan kartu di halaman hasil; tanpa modal |
| Tanda bahaya | Layar keselamatan (bagian 4) |
| Check-in mingguan | Kartu di Beranda, tidak pernah modal |

### 7.2 State machine per tipe alert (`FATIGUE`, `GASTRIC`)

Status disimpan di tabel `alert_states`: `active`, `last_modal_score`, `below_days`, `snooze_until`, `dismissals`.

1. **Masuk.** Modal muncul bila level tipe itu `PERLU_PERHATIAN` dan statusnya belum `active`, kecuali sedang di-snooze (lihat 4).
2. **Berlanjut.** Selama `active`, tidak ada modal; banner tetap. Modal muncul lagi hanya bila skor ≥ `last_modal_score` + 2 (memburuk).
3. **Pulih.** Setelah 3 hari terisi berturut-turut di bawah `PERLU_PERHATIAN`, status menjadi tidak aktif dan hitungan penolakan di-reset. Hari kosong tidak dihitung sebagai hari pulih dan tidak menghapus status aktif.
4. **Ditolak atau ditutup tanpa aksi.** Snooze 3 hari untuk tipe itu; penolakan kedua dalam satu episode menjadi snooze 7 hari. Snooze hanya menekan modal baru saat masuk kembali; memburuk (+2) atau tanda bahaya tetap menembusnya.
5. **Konsultasi.** Selama ada tiket aktif dan 7 hari setelah tiket ditutup, tidak ada modal untuk tipe yang tertaut (atau kedua tipe bila tiket dibuat dari menu), kecuali memburuk atau tanda bahaya.
6. **Mengedit log hari ini** mengevaluasi ulang dengan tenang; modal hanya muncul bila memenuhi aturan 2 (memburuk).
7. **CBR** tidak menjadi jalur pintas: kenaikan oleh CBR memakai bukti minimum yang sama (lambung: chip spesifik hari ini; kelelahan: F4 ≥ 1).
8. **Evaluasi tetap dicatat** pada setiap kondisi penekanan (`cooldown_suppressed = true`).

## 8. CBR sebagai Pendukung

CBR **tidak dilatih**: pengetahuannya adalah pustaka kasus; Colab hanya untuk kalibrasi dan evaluasi. Sistem harus tetap berfungsi penuh tanpa CBR. Prinsip v2.1 tidak berubah.

### 8.1 Vektor fitur (agregat 7 hari)

| Fitur | Cara hitung | Normalisasi ke 0–1 | Bobot |
| --- | --- | --- | --- |
| `avg_sleep` | rata-rata jam tidur | `1 - min(avg, 9) / 9` | 0.15 |
| `max_sleep_streak` | streak terpanjang | `min(streak, 7) / 7` | 0.15 |
| `avg_meal_freq` | rata-rata frekuensi makan (hari berpuasa dikecualikan) | `1 - min(avg, 3) / 3` | 0.10 |
| `trigger_day_ratio` | proporsi hari dengan pemicu makanan dan catatan (data mentah, tanpa syarat keluhan) | sudah 0–1 | 0.10 |
| `late_eating_ratio` | proporsi hari makan < 2 jam sebelum tidur | sudah 0–1 | 0.10 |
| `avg_stress` | rata-rata stres | `(avg - 1) / 4` | 0.10 |
| `gastric_complaint_ratio` | proporsi hari dengan chip lambung (`perih`, `heartburn`, `regurgitasi`, `cepat_kenyang`, `mual`, `kembung`) | sudah 0–1 | 0.15 |
| `avg_freshness` | rata-rata kesegaran D7 | `1 - (avg - 1) / 4` | 0.15 |
| **Total** |  |  | **1.00** |

Hari berpuasa dikeluarkan dari rata-rata frekuensi makan. Jika tidak ada hari non-puasa dalam jendela, nilai rata-rata netral 1,5 kali makan/hari digunakan sebelum normalisasi.

### 8.2 Aturan pemakaian

```latex
\text{Similarity}(X, Y) = 1 - \sqrt{\sum_{i=1}^{n} w_i \cdot (x_i - y_i)^2}
```

- `k` = 5; tetangga mendukung bila similarity ≥ 0,80 (nilai awal, dikalibrasi di Colab).
- Hasil `RISIKO` bila ≥ 3 dari 5 tetangga mendukung dan berlabel `PERLU_PERHATIAN`.
- CBR berjalan hanya bila hasil RBR `PERHATIAN_MANDIRI`, dan **hanya boleh menaikkannya ke `PERLU_PERHATIAN`** dengan bukti minimum (7.2 butir 7).
- CBR dinonaktifkan otomatis bila kasus `approved` kurang dari 30, atau `cbr.enabled` bernilai false.
- CBR **nonaktif secara default**. Jika aktif, pencocokan klinis hanya memakai kasus sumber konsultasi yang ditinjau dokter. Kasus sintetis hanya boleh disertakan bila `demo_mode` dan `include_synthetic_cases` sama-sama diaktifkan secara eksplisit.
- Kegagalan pencocokan CBR dicatat dan tidak boleh menggagalkan atau mengubah hasil RBR.
- Kasus baru dari konsultasi berstatus `pending_review` sampai dokter menyetujuinya.

### 8.3 Status seed kasus

Seed menyediakan 30 kasus sintetis untuk demonstrasi. Status `approved` dan label pada seed hanya merupakan fixture simulasi, bukan persetujuan klinis atau keluaran RBR aktual; kasus ini dikecualikan dari pencocokan secara default. Dataset tersebut tidak membuktikan kelayakan klinis dan tidak boleh dipakai untuk keputusan pasien. CBR tetap nonaktif sampai konfigurasi demo diaktifkan secara eksplisit atau tersedia data konsultasi yang telah ditinjau dokter dan memenuhi ambang minimum.

## 9. Hasil Evaluasi dan Kontrak

`CdsEvaluatorService::evaluate(array $todayLog, array $historyLogs7Days, ?UserProfile $profile, ?array $weeklyCheckin = null)` tetap fungsi murni. `AlertPolicyService::decide(array $evaluation, array $alertStates, array $ticketContext, Carbon $today)` mengembalikan arahan tampilan dan `next_alert_states`.

```json
{
  "final_level": "PERLU_PERHATIAN",
  "fatigue_score": 4, "fatigue_level": "PERLU_PERHATIAN",
  "gastric_score": 5, "gastric_level": "PERLU_PERHATIAN",
  "rules_triggered": ["F-02", "M-K1", "M-02"],
  "safety": { "triggered": false, "urgency": null, "red_flags": [] },
  "acute_hint": false,
  "counseling_referral": false,
  "alerts": [
    { "type": "GASTRIC", "title": "Risiko Gangguan Asam Lambung / Maag",
      "score": 5, "rule_ids": ["M-02", "M-K1"], "reasons": ["Keluhan perih disertai makan terlewat dan pemicu"] }
  ],
  "ui": { "toast": false, "card": false, "modal": ["GASTRIC"], "banner": [], "safety_screen": false },
  "cbr": { "enabled": false, "result": null, "top_similarity": null },
  "rules_version": "2.2.0",
  "cooldown_suppressed": false
}
```

## 10. `cds_config.json` (lengkap)

```json
{
  "rules_version": "2.2.0",
  "status": "final",
  "levels": { "fatigue": { "mandiri_min": 2, "perlu_min": 4 }, "gastric": { "mandiri_min": 3, "perlu_min": 5 } },
  "fatigue": {
    "sleep_points": [ { "lt": 4.5, "pts": 3 }, { "lt": 6, "pts": 2 }, { "lt": 7, "pts": 1 } ],
    "streak": { "ge3": 2, "eq2": 1 },
    "streak_non_consecutive": { "window_days": 7, "min_low_days": 3, "points": 1 },
    "stress": { "min": 4, "points": 1 },
    "subjective": { "fresh_max": 2, "complaint_chips": ["lelah", "konsentrasi"], "points_one": 1, "points_both": 2 },
    "evidence": { "subjective_min": 1, "streak_persistent": 4, "streak_extreme": 3, "extreme_sleep_lt": 4.5 }
  },
  "gastric": {
    "meal_points": { "le1": 3, "eq2": 2, "ge3": 0, "breakfast_skipped_min": 1 },
    "trigger_foods": ["Pedas", "Asam", "High-Caffeine", "Alkohol"],
    "trigger_flags": ["porsi_besar", "rebahan", "merokok", "nsaid"],
    "trigger_points": { "points": 1, "requires_specific_complaint": true },
    "late_eating": { "lt_hours": 2, "points": 2 },
    "stress": { "min": 3, "points": 1 },
    "complaint": {
      "specific_chips": ["perih", "heartburn", "regurgitasi", "cepat_kenyang"],
      "nonspecific_chips": ["mual", "kembung"],
      "severity_mild_max": 2, "points_mild": 1, "points_moderate": 2, "points_nonspecific": 1
    },
    "profile_booster": { "conditions": ["p1_yes", "p2_regular", "p3_regular", "p5_yes", "p6_regular", "p7_regular"], "max": 2, "requires_base_min": 1 },
    "evidence": { "specific_complaint_today": true, "hit_days_min": 3, "hit_window_days": 5, "min_filled_days": 3, "hit_score_min": 5 },
    "complaint_rules": { "window_days": 5, "k2_min_days": 2, "k2_score_min": 3, "k3_min_days": 3 },
    "duration_rule": { "long_bands": ["1-3 bulan", ">3 bulan"] },
    "weekly": { "w1_min_days": 2, "w1_interference": ["1-2", ">=3"], "w2_otc": "rutin" },
    "acute_hint": { "required": ["gejala_baru"], "any_of": ["kontak_sakit", "tempat_baru"] }
  },
  "safety": {
    "urgent": ["RF-01", "RF-02", "RF-06", "RF-07"],
    "soon": ["RF-03", "RF-04", "RF-05", "RF-08"],
    "weight_loss_pct": 5, "weight_window_days": 180
  },
  "weekly": { "interval_days": 7, "snooze_days": 3, "counseling": { "phq2_min": 3, "gad2_min": 3 } },
  "alert_policy": {
    "escalation_delta": 2, "recovery_days": 3,
    "snooze_days": [3, 7], "consult_suppress_days_after_close": 7,
    "max_modal_per_day": 1, "mandiri_card_repeat_days": 7
  },
  "cbr": {
    "enabled": true, "k": 5, "similarity_min": 0.80, "min_supporting": 3, "min_approved_cases": 30,
    "weights": { "avg_sleep": 0.15, "max_sleep_streak": 0.15, "avg_meal_freq": 0.10,
                 "trigger_day_ratio": 0.10, "late_eating_ratio": 0.10, "avg_stress": 0.10,
                 "gastric_complaint_ratio": 0.15, "avg_freshness": 0.15 }
  }
}
```

Kunci `red_flags` v2.0 tidak dipakai; digantikan blok `safety`.

## 11. Perubahan Skema Data

| Tabel | Perubahan |
| --- | --- |
| `habit_logs` | + `severity` (smallint, nullable), `daily_flags` (JSON: D8), `complaint_detail` (JSON: B1.3–B1.8), `infection_hints` (JSON), `red_flags` (JSON); `complaints` memuat nilai baru. Migrasi data: `asam_naik` → `heartburn` |
| `complaint_episodes` (baru) | user_id, started_on, ended_on, duration_band |
| `weekly_checkins` (baru) | user_id, week_start, interference, otc_use, otc_improved, phq2, gad2 |
| `body_weights` (baru) | user_id, recorded_on, weight_kg |
| `alert_states` (baru) | user_id, type, active, last_modal_score, below_days, snooze_until, dismissals |
| `user_profiles` | + p5, p6, p7; kolom profil lengkap C1–C9 (dienkripsi, consent terpisah); p4 diganti C4 |
| `cds_evaluations` | + safety (JSON), ui (JSON), acute_hint, weekly_level |
| `alert_dismissals` | digantikan `alert_states` bila redundan |
| `cds_config_versions` | seed versi 2.2.0 |

## 12. Skenario Uji

Seluruh hasil dihitung dengan implementasi referensi aturan v2.2 (`cds_v2_2_reference.py`) dan dipakai sebagai unit test. Tanpa keterangan khusus, hari lain dalam riwayat 7 hari adalah hari normal (tidur 7,5 jam, makan 3×, Netral, makan malam 3 jam sebelum tidur, stres 2, segar 4, tanpa keluhan). Keparahan keluhan 3 bila tidak disebut.

### 12.1 Skor dan level

| # | Input | F | M | Hasil |
| --- | --- | --- | --- | --- |
| 1 | Semua hari normal | 0 | 0 | `NORMAL` |
| 2 | Hari ini tidur 5,5 jam, segar 3 | 2 | 0 | `PERHATIAN_MANDIRI` (F-01) |
| 3 | Tidur 5 jam selama 3 hari terakhir, stres 3, segar 3 | 4 | 1 | `PERHATIAN_MANDIRI` (F-CAP; **berubah dari v2.1**) |
| 3b | Tidur 5 jam selama 4 hari terakhir, stres 3, segar 3 | 4 | 1 | `PERLU_PERHATIAN` (F-02, pola bertahan) |
| 4 | Tidur 6,5 jam, stres 4, segar 2, chip `lelah` | 4 | 1 | `PERLU_PERHATIAN` (F-02) |
| 5 | Chip `perih`, makan 3× Netral | 0 | 2 | `PERHATIAN_MANDIRI` (M-K1) |
| 6 | `perih`, makan 2×, Pedas, makan malam 3 jam sebelum tidur | 0 | 5 | `PERLU_PERHATIAN` (M-02) |
| 7 | `perih` (keparahan 2) pada 3 dari 5 hari terakhir, hari ini makan 3× Netral | 0 | 1 | `PERLU_PERHATIAN` (M-K1, M-K3) |
| 8 | Tidur 4, 8, 4, 8, 4, 8, 5 jam; stres 3, segar 3 | 3 | 1 | `PERHATIAN_MANDIRI` (F-01, non-beruntun) |
| 9a | Hari ini makan 2× Netral, tanpa keluhan, tanpa profil berisiko | 0 | 2 | `NORMAL` |
| 9b | Kasus 9a dengan P1 = Ya dan P3 = Rutin | 0 | 4 | `PERHATIAN_MANDIRI` (penguat profil) |
| 10 | Semua hari normal, P1 = Ya dan P3 = Rutin | 0 | 0 | `NORMAL` |
| 11 | Tidur 4 jam, makan 2× Pedas, makan malam 1 jam sebelum tidur, stres 4, segar 1, chip `lelah` + `perih` selama 5 hari | 8 | 8 | `PERLU_PERHATIAN` (F-02 + M-02) |
| 14 | Makan 2×, Pedas + High-Caffeine, stres 3, tanpa keluhan | 0 | 3 | `PERHATIAN_MANDIRI` (v2.1: skor 5, `PERLU_PERHATIAN`) |
| 15 | Kasus 14 + `perih` keparahan 2 | 0 | 5 | `PERLU_PERHATIAN` (M-02) |
| 15b | Kasus 14 + `perih` keparahan 4 | 0 | 6 | `PERLU_PERHATIAN` (M-02) |
| 16 | Kasus 14 + chip `mual` (nonspesifik tidak membuka pemicu) | 0 | 4 | `PERHATIAN_MANDIRI` |
| 17a | Skor harian 5 (makan 2×, makan malam 1 jam sebelum tidur, stres 3) tanpa keluhan, hanya 2 dari 5 hari | 0 | 5 | `PERHATIAN_MANDIRI` (M-CAP) |
| 17b | Seperti 17a, tetapi 3 dari 5 hari | 0 | 5 | `PERLU_PERHATIAN` (M-02, pola bertahan) |
| 18 | Berpuasa, makan 2× Netral | 0 | 0 | `NORMAL` |
| 19 | Sarapan terlewat, makan 3× | 0 | 1 | `NORMAL` |
| 20 | `perih` (keparahan 2) + RF-01 (BAB hitam/berdarah) | 0 | 1 | `PERLU_PERHATIAN` + **safety URGENT** |
| 21 | `heartburn` (keparahan 2) + muntah berulang (RF-04) | 0 | 1 | `PERLU_PERHATIAN` + **safety SEGERA** |
| 22 | `heartburn` (keparahan 2), durasi 1–3 bulan, makan 3× Netral | 0 | 1 | `PERLU_PERHATIAN` (M-K1, M-D) |
| 23 | `perih` (keparahan 2) pada 2 hari dari 7 termasuk hari ini; check-in: mengganggu 1–2 hari | 0 | 1 | `PERLU_PERHATIAN` (M-K1, M-W1) |
| 24 | `perih`, makan 2×, Pedas, `gejala_baru` + `kontak_sakit` | 0 | 5 | `PERLU_PERHATIAN`, `acute_hint` = true |
| 25 | Skor PHQ-2 lama = 4 (diabaikan karena K4/K5 nonaktif), hari lain normal | 0 | 0 | `NORMAL` + `counseling_referral` = false |
| 26 | Hari ini `perih` (keparahan 2); check-in: obat bebas rutin, belum membaik | 0 | 1 | `PERLU_PERHATIAN` (M-K1, M-W2) |
| 27 | Merokok + NSAID hari ini, makan 3×, tanpa keluhan | 0 | 0 | `NORMAL` (pemicu tidak dihitung tanpa keluhan) |
| 28 | `perih` + NSAID hari ini, makan 3× Netral | 0 | 3 | `PERHATIAN_MANDIRI` |
| 29 | `perih` + rebahan, makan 3×; P2 = Rutin, P3 = Rutin, P5 = Ya | 0 | 5 | `PERLU_PERHATIAN` (penguat dibatasi +2) |
| 30 | Kasus ekstrem: `perih` keparahan 5, makan 1×, Pedas, makan malam 1 jam, stres 5, P1/P2/P3 berisiko | 1 | 11 | `PERLU_PERHATIAN` |

Lonjakan skor akibat satu chip keluhan spesifik: +2 (keparahan 1–2) atau +3 (keparahan ≥ 3); chip nonspesifik: +1. Skor lambung maksimum 11 (termasuk penguat profil).

### 12.2 Kebijakan alert (urutan hari)

| # | Skenario | Hasil |
| --- | --- | --- |
| P1 | Kelelahan `PERLU_PERHATIAN` skor 4 selama 6 hari | Modal hari 1; banner hari 2–6 |
| P2 | Skor 4, 4, 6 (juga berlaku untuk mengedit log hari yang sama) | Modal hari 1; banner hari 2; modal hari 3 (memburuk +2) |
| P3 | Hari 1 modal lalu ditolak; hari 2–4 di bawah ambang; hari 5 kembali | Pulih di hari 4; modal baru di hari 5 (snooze 3 hari sudah lewat) |
| P3b | Ditolak di hari 1 dan hari 3 (snooze 7 hari sampai hari 10); pulih hari 6; kembali hari 7 | Hari 7 hanya banner |
| P4 | Kelelahan dan lambung sama-sama `PERLU_PERHATIAN` pada hari yang sama | Satu modal berisi dua alasan |
| P5 | Modal hari 1; tiket aktif mulai hari 2 | Tanpa modal dan banner hari 2–3 |
| P7 | Pulih 3 hari, lalu kambuh hari 5 | Modal baru hari 5 |
| P8 | Di bawah ambang 2 hari (belum pulih), lalu naik lagi | Hanya banner |
| P9 | Tiket ditutup hari 3; alert kembali hari 6 dan hari 11 | Hari 6 ditekan; hari 11 modal baru (7 hari penekanan berakhir) |
| P10 | Tanda bahaya saat snooze atau tiket aktif | Layar keselamatan tetap tampil (aturan, sekali per tanggal per himpunan tanda) |

## 13. Metrik Pemantauan Anti Alert-Fatigue

Dicatat per pengguna dan ditampilkan di dashboard admin: modal per minggu, hari banner aktif, rasio ditolak, rasio lanjut ke konsultasi, proporsi hari per level, jumlah tampilan layar keselamatan, dan (bila tersedia) kecocokan dengan penilaian dokter. Titik awal untuk dikalibrasi saat uji coba, bukan jaminan: rata-rata modal kurang dari 1 per pengguna per minggu; rasio ditolak di atas 70% selama dua minggu atau `PERLU_PERHATIAN` di atas 10% dari hari-pengguna menandakan ambang perlu ditinjau lewat konfigurasi.

## 14. Dampak ke Dokumen Lain dan Pekerjaan Lanjutan

1. **Selesai:** SRS versi 0.7 dan `UrutanPengerjaan.md` diselaraskan dengan spesifikasi ini.
2. **Selesai:** `DesainUI.md` mencakup form harian, cabang keluhan, layar keselamatan, profil, check-in, dan variasi tampilan alert.
3. **Selesai:** skema, konfigurasi 2.2.0, evaluator, kebijakan alert, dan skenario uji telah diimplementasikan.
4. **Kebijakan:** seed CBR menyediakan 30 kasus sintetis khusus demo; seed bukan label klinis dan tidak masuk matcher secara default (bagian 8.3). Pengamanan Fase 9 masih tercatat lokal dan belum masuk `main`; penyelesaian serta tes seed dilacak sebagai CBR-02/04/05/06 di `UrutanPengerjaan.md`.
5. **Verifikasi sebelum rilis:** pastikan `safety_texts`, pesan edukasi, dan disclaimer sesuai fasilitas serta lingkungan demo/produksi.
6. Kartu arahan konseling informatif tersedia di MVP. **Sebelum dipakai pada produksi**, pastikan rujukan konseling nyata dan instrumen PHQ-2/GAD-2 bahasa Indonesia yang tervalidasi tersedia.
7. **Tindak lanjut:** petakan kategori pemicu makanan ke jurnal rujukan tim dan ubah `trigger_foods` bila diperlukan.
