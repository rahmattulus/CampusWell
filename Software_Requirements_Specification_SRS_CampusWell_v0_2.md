# Software Requirements Specification (SRS) CampusWell

Platform Pemantauan Kebiasaan Sehat, Skrining Risiko (CDSS), dan Tele-konsultasi Klinik Kampus · Versi 0.7 · 15 Desember 2026

> Dokumen ini merangkum kebutuhan sistem berdasarkan keputusan tim: stack Laravel, tiga peran pengguna, CDS hibrida (RBR inti, CBR pendukung opsional), dan **Spesifikasi CDS v2.2** yang final. Aturan CDS yang bersifat normatif ada di Spesifikasi CDS v2.2; bila ada selisih, dokumen itu yang berlaku. Koreksi tertulis ahli telah diadopsi dan **tidak ada putaran validasi ahli lanjutan**; ambang dan bobot adalah keputusan tim yang disimpan di konfigurasi dan dapat diubah. **Demo: 16 Desember 2026.**

## 1. Pendahuluan

### 1.1 Tujuan

Dokumen ini mendefinisikan kebutuhan fungsional dan non-fungsional aplikasi **CampusWell** sebagai acuan pengembangan, pengujian, dan penerimaan oleh tim pengembang (Frontend, CDS, Chat) dan dosen pembimbing.

### 1.2 Ruang Lingkup

CampusWell adalah aplikasi web responsif berbahasa Indonesia yang:

1. membantu mahasiswa mencatat kebiasaan tidur, makan, stres, dan keluhan harian (*Habit Tracker*);
2. memberi **indikasi risiko awal** kelelahan dan gangguan lambung secara otomatis (*CDSS*), termasuk **peringatan tanda bahaya** yang mengarahkan ke pemeriksaan langsung;
3. menghubungkan mahasiswa ke dokter klinik kampus lewat **chat teks** (*Telemedicine*).

**Di luar lingkup MVP:** aplikasi native, panggilan suara/video, push notification, resep dan pembayaran, integrasi SIMRS/BPJS, diagnosis atau terapi otomatis, perangkat wearable, dan periode ujian.

**Prioritas.** **P0** wajib ada saat demo, **P1** dikerjakan bila P0 sesuai jadwal, **P2** setelah demo (tetap terdokumentasi; sistem berjalan tanpanya).

### 1.3 Definisi dan Singkatan

| Istilah | Arti |
| --- | --- |
| CDSS | *Clinical Decision Support System*, mesin skrining risiko |
| RBR | *Rule-Based Reasoning*, aturan IF-THEN dengan skor poin |
| CBR | *Case-Based Reasoning*, pencocokan dengan pustaka kasus (pendukung) |
| Habit log | Satu entri catatan harian per mahasiswa per tanggal |
| Level | `NORMAL`, `PERHATIAN_MANDIRI`, `PERLU_PERHATIAN` |
| Lapisan keselamatan | Jalur terpisah dari skor untuk tanda bahaya (urgensi `URGENT` atau `SEGERA`); bukan level keempat |
| Bukti minimum | Syarat agar `PERLU_PERHATIAN` hanya muncul bila ada gejala atau pola yang bertahan |
| Episode | Rangkaian hari dengan keluhan lambung, jeda paling lama 1 hari |
| Tiket | Permintaan konsultasi mahasiswa kepada dokter |
| RBAC | *Role-Based Access Control* |

### 1.4 Dokumen Terkait

Ringkasan proyek di `README.md` · **Spesifikasi CDS v2.2** · `UrutanPengerjaan.md` · `DesainUI.md` · `cds_v2_2_reference.py` (implementasi referensi untuk skenario uji).

## 2. Deskripsi Umum

### 2.1 Gambaran Produk

Aplikasi web satu codebase **Laravel (Blade + Alpine.js; Livewire opsional)** dengan MySQL. Modul inti: Autentikasi dan Profil, Habit Tracker, CDS (`CdsEvaluatorService` untuk skor dan level, `AlertPolicyService` untuk kebijakan tampilan), Telemedicine, Rekam Medis, dan Administrasi. CDS dipanggil sinkron setiap habit log disimpan atau diedit.

### 2.2 Pengguna

| Peran | Deskripsi dan hak akses |
| --- | --- |
| **Mahasiswa** | Mengisi profil, habit log, dan check-in mingguan; melihat hasil dan grafik; mengajukan konsultasi; chat dengan dokter |
| **Dokter / petugas klinik** | Mengatur status online/offline, menerima tiket, chat, menutup sesi dengan catatan medis, menandai kasus untuk pembelajaran |
| **Administrator IT** | Memverifikasi dan mengelola akun, mengelola konfigurasi CDS, melihat log audit dan metrik |

### 2.3 Batasan Desain

- Stack: PHP Laravel, Blade, Alpine.js, Tailwind CSS v4, Eloquent; autentikasi bawaan Laravel dengan email dan kata sandi; RBAC lewat middleware peran dan Gate/Policy; grafik Chart.js; pengujian Pest/PHPUnit.
- Basis data: **MySQL** (diputuskan).
- Chat memakai **polling** 3–5 detik, tanpa WebSocket (diputuskan).
- Deploy dengan HTTPS; pilihan hosting demo masih terbuka (bagian 11).
- Jadwal: 16 November – 16 Desember 2026 (demo), tim 3 orang; feature freeze 14 Desember.
- Hasil sistem adalah **skrining awal, bukan diagnosis**.
- Modul CDS terpisah dari controller dan UI; semua ambang di konfigurasi berversi.

### 2.4 Asumsi dan Ketergantungan

- Koreksi ahli telah diadopsi di Spesifikasi CDS v2.2; tidak ada validasi ahli lanjutan.
- Minimal satu dokter klinik bersedia menjadi pengguna uji.
- Nomor klinik kampus, nomor darurat untuk layar keselamatan, dan rujukan layanan konseling disediakan sebelum fitur terkait dinyalakan.
- Mahasiswa memiliki akses ke peramban modern di ponsel atau komputer.
- CBR nonaktif secara default. Seed sintetis hanya untuk demonstrasi dan tidak dianggap validasi klinis; pencocokan klinis hanya boleh memakai kasus konsultasi yang telah ditinjau dokter.

## 3. Kebutuhan Fungsional

### 3.1 Autentikasi dan Akun (AUTH)

| ID | Kebutuhan | Prio |
| --- | --- | --- |
| FR-AUTH-01 | Sistem harus menyediakan registrasi mahasiswa dengan NIM, nama, email, dan kata sandi; akun berstatus menunggu verifikasi sampai admin memverifikasi NIM | P0 |
| FR-AUTH-02 | Sistem harus menyediakan login dan logout: mahasiswa dengan email dan kata sandi; dokter dan admin lewat portal staf terpisah | P0 |
| FR-AUTH-03 | Kata sandi harus disimpan dalam bentuk hash; sesi berakhir setelah tidak aktif (nilai awal 2 jam) | P0 |
| FR-AUTH-04 | Akses harus dibatasi per peran di sisi server (RBAC); mahasiswa hanya data miliknya, dokter hanya data pasien yang memiliki tiket dengannya | P0 |
| FR-AUTH-05 | Sistem harus menyediakan reset kata sandi | P2 |

### 3.2 Profil (PRF)

| ID | Kebutuhan | Prio |
| --- | --- | --- |
| FR-PRF-01 | Mahasiswa **wajib** melengkapi profil faktor risiko (semua pilihan): P1 riwayat maag/GERD (Ya/Tidak/Tidak tahu), P2 merokok (Tidak/Kadang/Rutin), P3 pemakaian rutin NSAID (Tidak/Kadang/Rutin), P5 pernah tukak/perdarahan lambung/endoskopi (Ya/Tidak/Tidak tahu), P6 kortikosteroid (Tidak/Kadang/Rutin), P7 alkohol (Tidak/Kadang/Rutin) | P0 |
| FR-PRF-02 | Sebelum menyimpan data kesehatan, sistem harus meminta persetujuan (*consent*) penyimpanan dan pemrosesan data | P0 |
| FR-PRF-03 | Habit Tracker tidak dapat dipakai sebelum profil wajib dilengkapi | P0 |
| FR-PRF-04 | Mahasiswa dapat mengubah profil kapan saja; evaluasi berikutnya memakai nilai terbaru | P1 |
| FR-PRF-05 | Profil hanya dapat dilihat dokter bila mahasiswa menyetujui berbagi profil pada tiket terkait | P0 |
| FR-PRF-06 | Mahasiswa dapat mengisi **profil klinis lengkap** (opsional, consent terpisah, tidak masuk skor): tinggi/berat, riwayat *H. pylori*, riwayat keluarga kanker lambung/esofagus, penyakit penyerta, kemungkinan hamil (privat), alergi obat, obat lain, jenis NSAID, antasida/PPI rutin; diperbarui tiap semester | P2 |
| FR-PRF-07 | Data profil dan data sensitif lain harus dienkripsi *at rest* | P1 |

### 3.3 Habit Tracker (HAB)

| ID | Kebutuhan | Prio |
| --- | --- | --- |
| FR-HAB-01 | Form harian harus memuat: D1 durasi tidur, D2 frekuensi makan (0–5), D3 kategori makanan/minuman (Pedas, Asam, Berlemak/Gorengan, Santan, Mi Instan, Bersoda, Cokelat, Alkohol, High-Caffeine, Manis, Netral), D4 jarak makan terakhir ke tidur (0–6 jam atau tidak makan malam), D5 stres (5 level berdeskripsi), D6 keluhan (perih, heartburn, regurgitasi, cepat_kenyang, mual, kembung, lelah, konsentrasi, tidak_ada), D7 kesegaran saat bangun (1–5), D8 catatan hari ini (sarapan_terlewat, puasa, porsi_besar, rebahan, merokok, nsaid) | P0 |
| FR-HAB-02 | `Netral` pada D3 dan `tidak_ada` pada D6 bersifat eksklusif; nilai bawaan D6 adalah `tidak_ada` dan D8 kosong | P0 |
| FR-HAB-03 | Sistem harus memvalidasi rentang setiap isian dan menolak data tidak valid dengan pesan jelas | P0 |
| FR-HAB-04 | Hanya satu habit log per mahasiswa per tanggal; entri hari berjalan dapat diedit dan memicu evaluasi ulang; **hari lampau tidak dapat diubah dan tidak dapat diisi terlambat** | P0 |
| FR-HAB-05 | Sistem harus menghitung otomatis fitur turunan: streak kurang tidur, hari kurang tidur dalam 7 hari, hari skor lambung ≥ 5 dan hari keluhan spesifik dalam 5 hari, hari keluhan spesifik dalam 7 hari; hari tidak terisi memutus streak | P0 |
| FR-HAB-06 | **Cabang keluhan:** bila D6 memuat chip lambung, sistem menampilkan B1 (keparahan 1–5 wajib; durasi keluhan wajib sekali di awal episode; lokasi, waktu, muntah, nafsu makan, BAB, batuk malam/suara serak; penanda infeksi akut). Pada hari berikutnya dalam episode yang sama hanya keparahan, muntah, dan tanda bahaya yang ditanyakan; detail penuh ditanyakan lagi bila keparahan naik ≥ 2 tingkat atau tiap 7 hari | P0 |
| FR-HAB-07 | **Tanda bahaya (B2):** pada cabang keluhan sistem menampilkan checklist tanda bahaya (BAB hitam/berdarah, muntah darah, nyeri dada disertai sesak/keringat dingin/menjalar, nyeri perut hebat mendadak, sulit/nyeri menelan, penurunan berat badan tanpa sebab, demam/kuning/diare berat); muntah berulang diturunkan dari B1 | P0 |
| FR-HAB-08 | Sistem harus menampilkan grafik tren 7 hari (durasi tidur, frekuensi makan, stres, kesegaran) | P1 |
| FR-HAB-09 | Sistem harus menampilkan riwayat habit log dan hasil evaluasinya | P1 |
| FR-HAB-10 | Form harian harus dapat diisi dalam kurang dari 60 detik pada ponsel pada hari tanpa keluhan | P0 |

### 3.4 Mesin CDS (CDS)

| ID | Kebutuhan | Prio |
| --- | --- | --- |
| FR-CDS-01 | `CdsEvaluatorService` harus berupa fungsi murni: menerima habit log hari ini, riwayat 7 hari, profil, check-in mingguan (opsional), dan konfigurasi; mengembalikan hasil evaluasi tanpa akses langsung ke basis data | P0 |
| FR-CDS-02 | Sistem harus menghitung skor kelelahan (F) sesuai Spesifikasi CDS v2.2 bagian 5, termasuk bukti minimum (`F-CAP`) | P0 |
| FR-CDS-03 | Sistem harus menghitung skor lambung (M) sesuai Spesifikasi CDS v2.2 bagian 6.1: pemicu hanya dihitung bila ada keluhan spesifik (maks +1), poin keluhan menurut keparahan, frekuensi makan tidak dinilai saat berpuasa, penguat profil dibatasi +2, dan bukti minimum (`M-CAP`) | P0 |
| FR-CDS-04 | Sistem harus menerapkan aturan keluhan, pola, dan durasi M-K1, M-K2, M-K3, M-P, M-D serta penanda infeksi akut | P0 |
| FR-CDS-05 | Level akhir RBR adalah level tertinggi dari kelompok F dan M; bila keduanya `PERLU_PERHATIAN`, satu modal memuat kedua alasan | P0 |
| FR-CDS-06 | Seluruh ambang, poin, dan bobot harus dibaca dari konfigurasi; setiap perubahan menaikkan `rules_version` | P0 |
| FR-CDS-07 | Evaluasi harus dijalankan setiap habit log disimpan atau diedit, dan hasilnya disimpan | P0 |
| FR-CDS-08 | Setiap alert harus memuat alasan yang dapat dibaca (`reasons[]`), skor komponen, dan `rule_ids` | P0 |
| FR-CDS-09 | Setiap evaluasi `PERLU_PERHATIAN` dan setiap pemicuan tanda bahaya harus dicatat di log audit: waktu, input, skor komponen, `rule_ids`, hasil CBR, dan `rules_version` | P1 |
| FR-CDS-10 | **`AlertPolicyService`** harus mengelola keadaan alert per tipe (`FATIGUE`, `GASTRIC`): modal hanya saat masuk atau memburuk (skor ≥ +2), banner tetap selama aktif, pulih setelah 3 hari terisi di bawah ambang, snooze 3 hari (7 hari pada penolakan kedua), penekanan selama tiket aktif dan 7 hari setelah tiket ditutup, satu modal per hari | P0 |
| FR-CDS-11 | **CBR (pendukung):** bila aktif, sistem menghitung vektor 8 fitur ternormalisasi, similarity berbobot dengan k = 5 tetangga, hasil `RISIKO` bila ≥ 3 tetangga berisiko dengan similarity ≥ 0,80 | P2 |
| FR-CDS-12 | CBR hanya berjalan bila hasil RBR `PERHATIAN_MANDIRI`, hanya boleh menaikkan ke `PERLU_PERHATIAN` dengan bukti minimum tepat satu kelompok risiko yang jelas, dan tidak pernah menurunkan hasil RBR | P2 |
| FR-CDS-13 | CBR nonaktif secara default; di luar demo, matcher hanya memakai ≥30 kasus konsultasi `approved`. Seed sintetis hanya boleh dipakai pada demo bila `demo_mode` dan `include_synthetic_cases` sama-sama aktif eksplisit. Kegagalan CBR tidak boleh menggagalkan evaluasi RBR | P2 |

### 3.5 Lapisan Keselamatan (SAF)

| ID | Kebutuhan | Prio |
| --- | --- | --- |
| FR-SAF-01 | Sistem harus mengklasifikasikan tanda bahaya menjadi `URGENT` (BAB hitam/berdarah, muntah darah, nyeri dada dengan sesak/keringat dingin/menjalar, nyeri perut hebat mendadak) dan `SEGERA` (sulit menelan, muntah berulang, penurunan berat badan, demam/kuning/diare berat) | P0 |
| FR-SAF-02 | Tanda bahaya harus menampilkan **layar keselamatan penuh** (bukan modal alert biasa): `URGENT` mengarahkan ke IGD atau fasilitas kesehatan terdekat dan tidak menunggu chat; `SEGERA` mengarahkan pemeriksaan langsung hari itu atau besok dengan konsultasi chat sebagai pelengkap. Teks, nomor klinik kampus, dan nomor darurat berasal dari konfigurasi | P0 |
| FR-SAF-03 | Tanda bahaya harus melewati cooldown, snooze, dan penekanan karena tiket; layar tampil sekali per tanggal untuk satu himpunan tanda, dan banner keselamatan tetap tampil selama tanda menetap | P0 |
| FR-SAF-04 | Tanda bahaya harus dicatat di log audit dan dikirim sebagai konteks ke dokter pada tiket terkait | P0 |
| FR-SAF-05 | Sistem harus menyediakan halaman bantuan statis "Kapan harus segera ke IGD" dan disclaimer pada setiap hasil | P0 |

### 3.6 Check-in Mingguan (WKL)

| ID | Kebutuhan | Prio |
| --- | --- | --- |
| FR-WKL-01 | Sistem harus menampilkan kartu check-in mingguan di Beranda bila sudah ≥ 7 hari sejak check-in terakhir; tidak memblokir, tidak berupa modal, dapat ditunda 3 hari | P1 |
| FR-WKL-02 | Check-in memuat: K1 hari keluhan mengganggu aktivitas (0 / 1–2 / ≥ 3 hari), K2 obat maag bebas (tidak/kadang/rutin), K3 apakah membaik, K4 PHQ-2, K5 GAD-2; hari keluhan per minggu diturunkan dari log harian | P1 |
| FR-WKL-03 | Sistem harus menerapkan aturan M-W1, M-W2, M-W3 saat check-in disimpan | P1 |
| FR-WKL-04 | Skor PHQ-2 ≥ 3 atau GAD-2 ≥ 3 hanya menampilkan kartu arahan ke layanan konseling kampus dan masuk konteks dokter (dengan persetujuan); tidak mengubah level dan tidak menyimpulkan kondisi jiwa. Fitur hanya dinyalakan setelah rujukan konseling nyata tersedia | P1 |
| FR-WKL-05 | Mahasiswa dapat mengisi berat badan mingguan (opsional), dengan kartu/form tersedia setiap ≥ 7 hari sejak pencatatan terakhir atau sejak akun dibuat untuk pencatatan pertama; penurunan ≥ 5% terhadap entri terawal dalam 180 hari memicu tanda bahaya RF-05; antarmuka tidak menampilkan target atau kategori berat badan | P2 |

**Status implementasi:** K1–K3 dan aturan M-W1/M-W2/M-W3 aktif. K4/K5 tidak ditampilkan dan endpoint menolak pengiriman skor sampai instrumen bahasa Indonesia tervalidasi serta rujukan konseling nyata dikonfirmasi; skor lama tidak digunakan dalam evaluasi harian.

### 3.7 Tampilan Hasil dan Edukasi (ALR)

| ID | Kebutuhan | Prio |
| --- | --- | --- |
| FR-ALR-01 | Level `NORMAL`: data tersimpan, grafik diperbarui, **toast** singkat berisi konfirmasi dan satu kalimat edukasi | P0 |
| FR-ALR-02 | Level `PERHATIAN_MANDIRI`: kartu ringkas dan kartu saran (tidur atau nutrisi) di Beranda; maksimal satu saran per hari dan saran yang sama tidak diulang dalam 7 hari; tanpa pop-up alarm dan tanpa push | P0 |
| FR-ALR-03 | Level `PERLU_PERHATIAN`: **modal penuh** (satu per hari) berisi jenis risiko, alasan, disclaimer, dan tombol "Rekomendasi Konsultasi Dokter"; selama keadaan berlanjut tampil sebagai banner tetap tanpa modal | P0 |
| FR-ALR-04 | Setiap hasil harus menampilkan pernyataan bahwa ini skrining awal dan bukan diagnosis | P0 |
| FR-ALR-05 | Tombol konsultasi pada alert harus membawa mahasiswa ke daftar dokter dengan tiket yang sudah tertaut ke evaluasi tersebut | P0 |
| FR-ALR-06 | Bila `acute_hint` aktif, judul dan alasan alert memakai teks "Kemungkinan Gangguan Pencernaan Akut" | P1 |

### 3.8 Telemedicine (TEL)

| ID | Kebutuhan | Prio |
| --- | --- | --- |
| FR-TEL-01 | Mahasiswa dapat membuka Konsultasi Dokter dari menu utama atau dari alert (dua pintu masuk) | P0 |
| FR-TEL-02 | Sistem menampilkan daftar dokter beserta status Online/Offline dan jadwal praktik | P0 |
| FR-TEL-03 | Dokter dapat mengubah status Online/Offline | P0 |
| FR-TEL-04 | Mahasiswa dapat mengajukan tiket ke dokter pilihannya; tiket mencatat sumber (menu atau alert) dan tautan evaluasi bila ada | P0 |
| FR-TEL-05 | Sebelum chat dimulai, sistem meminta persetujuan berbagi ringkasan habit 7 hari, jenis alert, tanda bahaya, dan detail keluhan; profil hanya dibagikan bila disetujui terpisah | P0 |
| FR-TEL-06 | Dokter melihat antrean tiket dengan penanda permintaan baru (*badge* in-app) | P0 |
| FR-TEL-07 | Dokter dapat menerima atau menolak tiket; penolakan membuat mahasiswa dapat memilih dokter lain | P0 |
| FR-TEL-08 | Chat teks dua arah dengan pembaruan melalui polling 3–5 detik; pesan tersimpan dan berurutan waktu | P0 |
| FR-TEL-09 | Bila semua dokter Offline, mahasiswa tetap dapat mengirim tiket (mode asinkron) dan diberi tahu bahwa balasan menyusul | P1 |
| FR-TEL-10 | Tiket `requested` kedaluwarsa dalam **30 menit** bila dokter yang dipilih Online; bila Offline, tiket bertahan sampai jam praktik berikutnya (lihat 7.1) | P1 |
| FR-TEL-11 | Dokter dapat menutup sesi dengan diagnosis akhir, catatan medis, atau rekomendasi rujukan | P0 |
| FR-TEL-12 | Mahasiswa hanya dapat memiliki satu tiket aktif pada satu waktu | P1 |
| FR-TEL-13 | Mahasiswa dapat melihat riwayat konsultasinya dan notifikasi in-app | P1 |

### 3.9 Rekam Medis dan Pembelajaran Kasus (REK)

| ID | Kebutuhan | Prio |
| --- | --- | --- |
| FR-REK-01 | Catatan penutupan sesi harus tersimpan sebagai rekam medis tertaut tiket | P0 |
| FR-REK-02 | Dokter hanya dapat mengakses rekam medis pasien yang memiliki tiket dengannya | P0 |
| FR-REK-03 | Dokter dapat menandai kasus "valid untuk pembelajaran"; sistem membuat kasus berstatus `pending_review` dengan snapshot fitur 7 hari | P2 |
| FR-REK-04 | Dokter meninjau kasus `pending_review` dan memilih outcome skrining (`NORMAL`, `PERHATIAN_MANDIRI`, atau `PERLU_PERHATIAN`) secara eksplisit sebelum kasus konsultasi menjadi `approved`; diagnosis medis dokter disimpan terpisah dari outcome skrining | P2 |

### 3.10 Administrasi (ADM)

| ID | Kebutuhan | Prio |
| --- | --- | --- |
| FR-ADM-01 | Admin dapat membuat, memverifikasi (NIM), dan menonaktifkan akun mahasiswa dan dokter | P1 |
| FR-ADM-02 | Admin dapat mengubah konfigurasi CDS lewat UI (berversi, mencatat pengubah); sebelum itu konfigurasi diubah lewat berkas atau seeder | P2 |
| FR-ADM-03 | Admin dapat melihat log audit evaluasi, tanda bahaya, dan akses data, serta mengekspor CSV | P1 |
| FR-ADM-04 | Admin dapat mengatur konten saran `PERHATIAN_MANDIRI` dan teks keselamatan | P2 |
| FR-ADM-05 | Dashboard admin menampilkan metrik anti alert-fatigue: modal per minggu, rasio ditolak, rasio lanjut ke konsultasi, proporsi hari per level | P1 |

## 4. Kebutuhan Antarmuka

### 4.1 Antarmuka Pengguna

| Peran | Layar utama |
| --- | --- |
| Mahasiswa | Login, Registrasi, Lengkapi Profil dan Consent, Beranda (banner alert, kartu check-in), Form Harian (dengan cabang keluhan), Hasil Evaluasi, Layar Keselamatan, Bantuan, Grafik dan Riwayat, Daftar Dokter, Ruang Chat, Riwayat Konsultasi, Edit Profil |
| Dokter | Dashboard Antrean, Detail Tiket (ringkasan 7 hari, alert, tanda bahaya), Ruang Chat, Form Catatan Medis, Pengaturan Status, Tinjau Kasus |
| Admin | Kelola Akun, Konfigurasi CDS, Log Audit, Dashboard Metrik |

Antarmuka mobile-first, bahasa Indonesia, dan dapat dipakai dengan satu tangan pada form harian.

### 4.2 Antarmuka Perangkat Lunak

- Basis data: MySQL melalui Eloquent; kolom JSON untuk kasus CBR, hasil alert, dan detail keluhan.
- `CdsEvaluatorService`, `AlertPolicyService`, dan (opsional) `CbrMatcherService` dipanggil oleh service layer; konfigurasi dibaca dari `cds_config.json` atau tabel versi konfigurasi.

### 4.3 Status Implementasi Fitur

Status berikut direkonsiliasi terhadap `main` (`8834652`) dan perubahan audit lokal per 15 Desember 2026. Perubahan lokal yang belum masuk `main` disebutkan terpisah; konfigurasi CDS efektif di database belum diverifikasi.

| Fitur | Status pada kode | Keterangan |
| --- | --- | --- |
| Autentikasi, profil, dan persetujuan | Tersedia | Registrasi, login, RBAC, verifikasi, profil wajib, profil klinis opsional, dan consent telah diimplementasikan serta diuji. |
| Habit Tracker, CDS berbasis RBR, dan keselamatan | Tersedia | Log harian, evaluator RBR v2.2, alert policy, dan layar tanda bahaya tersedia. |
| Riwayat dan grafik | Tersedia | Riwayat rentang Hari/Minggu/Bulan dan grafik metrik tersedia. |
| Telekomunikasi | Tersedia | Pengajuan tiket, consent, penunggahan, polling chat, riwayat, dan notifikasi tersedia. |
| Halaman dokter dan admin | Sebagian tersedia | Dashboard, permintaan, konsultasi, pasien, jadwal, pengguna, audit, serta halaman status sistem dan kedaluwarsa tiket tersedia. Templat balasan cepat (DR-04), profil dokter (DR-08), dan pencadangan (bagian dari AD-05) belum tersedia. |
| Pengaturan aturan CDS oleh admin | Tersedia | Admin dapat menyimpan konfigurasi JSON sebagai versi baru dan mengaktifkannya setelah validasi kontrak. |
| Check-in mingguan dan berat badan | Tersedia | Kartu Beranda, K1–K5, tunda 3 hari, aturan M-W1/W2/W3, kartu arahan konseling informatif, dan pencatatan berat badan mingguan tersedia. Rujukan nyata dan instrumen tervalidasi harus dikonfirmasi sebelum dipakai pada produksi. |
| Case-Based Reasoning | Dasar tersedia; audit Fase 9 belum masuk `main` | Matcher weighted Euclidean k=5 tersedia. Perubahan normalisasi/gating, pemisahan outcome skrining dari diagnosis, dan fallback aman tersedia di worktree lokal tetapi belum masuk `main`; konfigurasi runtime database belum terverifikasi. Jangan gunakan hasil CBR sebagai keputusan klinis. |

Status ini membedakan implementasi di `main` dari perubahan lokal. Fitur P2 yang belum tersedia tidak boleh diperlakukan sebagai selesai.

### 4.3.1 Hasil Audit Kualitas 15 Desember 2026

- Minimum runtime ditetapkan PHP 8.4.0; Laravel 12.77 digunakan agar kompatibel dan bebas advisori Composer.
- Transisi tiket kini memakai status `requested` → `accepted` → `active` → `closed`, dengan pemeriksaan kedaluwarsa dan penguncian transaksi.
- Verifikasi akun mahasiswa dibatasi pada mahasiswa; akun dokter tidak dapat disetujui melalui alur verifikasi mahasiswa.
- Daftar red flag dan kebijakan alert ditampilkan dari konfigurasi aktif, bukan nilai hardcoded.
- Percobaan login dibatasi, data evaluasi aman saat disisipkan ke JavaScript, dan ekspor CSV menetralkan formula spreadsheet.
- Pemeriksaan browser desktop/mobile dilakukan pada halaman login, mahasiswa, dokter, dan admin; ikon, drawer, dan responsif dinilai layak.
- Pada worktree lokal setelah audit Fase 9, 100 tes PHPUnit/850 assertion dan Pint lulus. Hasil ini belum berasal dari commit `main`; build Vite, Composer validate/audit, dan pemeriksaan route lulus pada audit kualitas sebelumnya.
- Pemeriksaan browser yang tercatat mencakup halaman terpilih pada desktop dan lebar 390 px. Kriteria lebar 320 px, zoom 200%, keyboard-only, serta screen reader belum memiliki hasil terperinci di dokumen ini.

### 4.4 Kontrak Keluaran CDS (ringkas)

| Field | Isi |
| --- | --- |
| `final_level` | `NORMAL` / `PERHATIAN_MANDIRI` / `PERLU_PERHATIAN` |
| `fatigue_score`, `gastric_score` | Skor kelompok F dan M |
| `alerts[]` | `type` (FATIGUE/GASTRIC), `title`, `score`, `rule_ids`, `reasons[]` |
| `safety` | `triggered`, `urgency` (`URGENT`/`SEGERA`), `red_flags[]` |
| `acute_hint`, `counseling_referral` | Penanda infeksi akut dan arahan konseling |
| `ui` | `toast`, `card`, `modal[]`, `banner[]`, `safety_screen` (hasil `AlertPolicyService`) |
| `cbr` | `enabled`, `result`, `top_similarity` |
| `rules_version`, `cooldown_suppressed` | Versi aturan dan penanda penekanan |

Kontrak lengkap ada di Spesifikasi CDS v2.2 bagian 9.

### 4.5 Antarmuka Komunikasi

Semua lalu lintas melalui HTTPS. Pembaruan chat memakai permintaan berkala (polling) ke endpoint pesan per tiket.

## 5. Kebutuhan Non-Fungsional

| ID | Aspek | Kebutuhan |
| --- | --- | --- |
| NFR-01 | Kinerja | Halaman utama dimuat ≤ 3 detik pada jaringan seluler; evaluasi CDS < 1 detik; pesan chat tampil ≤ 5 detik |
| NFR-02 | Keamanan | HTTPS; hash kata sandi; perlindungan CSRF, XSS, dan SQL injection; pembatasan percobaan login; validasi input di server |
| NFR-03 | Privasi | Data profil, habit log, detail keluhan, pesan chat, dan rekam medis terenkripsi *at rest* (atau setidaknya kolom sensitif); akses dicatat; berbagi data ke dokter hanya dengan persetujuan; data kehamilan, penyakit penyerta, dan jawaban PHQ-2/GAD-2 hanya terlihat dokter dengan persetujuan profil terpisah; mengacu prinsip UU PDP |
| NFR-04 | Etika klinis | Setiap hasil menampilkan disclaimer; sistem tidak memakai istilah diagnosis; tidak ada saran terapi; layar keselamatan tidak menggantikan layanan gawat darurat |
| NFR-05 | Kegunaan | Mobile-first, form harian < 60 detik pada hari tanpa keluhan, bahasa sederhana |
| NFR-06 | Keandalan | Pencadangan basis data harian; kegagalan CBR tidak boleh menggagalkan evaluasi RBR |
| NFR-07 | Maintainability | CDS terpisah dari controller dan UI; ambang di konfigurasi berversi; unit test untuk seluruh skenario Spesifikasi CDS v2.2 bagian 12 |
| NFR-08 | Portabilitas | Berjalan di dua versi terbaru Chrome, Firefox, Safari, dan Edge |
| NFR-09 | Auditabilitas | Setiap evaluasi `PERLU_PERHATIAN`, setiap tanda bahaya, dan setiap akses rekam medis tercatat dengan waktu dan pelaku |
| NFR-10 | Beban alert | Rata-rata modal `PERLU_PERHATIAN` kurang dari 1 per pengguna per minggu sebagai titik awal pemantauan; metrik tersedia di dashboard admin (nilai dikalibrasi saat uji coba) |

**Status privasi implementasi:** Jawaban check-in, detail habit, pesan, rekam medis, fitur/diagnosis kasus CBR, serta payload rincian evaluasi dan audit dienkripsi di tingkat kolom. `final_level`, skor F/M, dan `rule_ids` tetap tersimpan plaintext karena dipakai untuk filter dan dashboard; pembatasan akses aplikasi tetap berlaku.

## 6. Model Data (Entitas Utama)

| Entitas | Atribut penting |
| --- | --- |
| `users` | id, role, nim, email, password\_hash, nama, status\_verifikasi |
| `user_profiles` | user\_id, p1, p2, p3, p5, p6, p7, profil klinis lengkap C1–C9 (dienkripsi), consent\_at, consent\_clinical\_at |
| `doctors` | user\_id, jadwal praktik, status (online/offline) |
| `habit_logs` | id, user\_id, tanggal (unik per user), sleep\_hours, meal\_freq, food\_categories, late\_eating\_hours (nullable), stress\_level, complaints, severity, freshness, daily\_flags, complaint\_detail, infection\_hints, red\_flags — `food_categories`, `complaints`, `daily_flags`, `complaint_detail`, `infection_hints`, dan `red_flags` dienkripsi |
| `complaint_episodes` | user\_id, started\_on, ended\_on, duration\_band |
| `weekly_checkins` | user\_id, week\_start, interference, otc\_use, otc\_improved, phq2, gad2 (semua jawaban dienkripsi) |
| `body_weights` | user\_id, recorded\_on, weight\_kg dan payload safety (terenkripsi) |
| `cds_evaluations` | id, habit\_log\_id, final\_level, skor F dan M, rule\_ids, alerts/reasons/safety/ui/hasil CBR (payload rincian terenkripsi), acute\_hint, rules\_version, cooldown\_suppressed, created\_at |
| `alert_states` | user\_id, type, active, last\_modal\_score, below\_days, snooze\_until, dismissals |
| `consult_tickets` | id, student\_id, doctor\_id, source, evaluation\_id, status, consent\_share\_data, consent\_share\_profile, timestamps |
| `chat_messages` | id, ticket\_id, sender\_id, isi (terenkripsi), created\_at |
| `medical_records` | id, ticket\_id, diagnosis\_akhir/catatan/rekomendasi (terenkripsi), learning\_flag |
| `cds_cases` | case\_id, source, status (pending\_review/approved/rejected), features, diagnosis dokter, expert\_label (semuanya terenkripsi), outcome, validated\_by, rules\_version |
| `cds_config_versions` | version, config\_json, changed\_by, created\_at |
| `audit_logs` | id, actor\_id, aksi, objek, details (terenkripsi), waktu |

## 7. Status Tiket Konsultasi

| Status | Arti | Transisi berikutnya |
| --- | --- | --- |
| `requested` | Mahasiswa mengajukan; menunggu dokter | `accepted`, `declined`, `expired` |
| `accepted` | Dokter menerima | `active` |
| `active` | Chat berjalan | `closed` |
| `closed` | Dokter menutup dengan catatan | Akhir |
| `declined` | Dokter menolak/mengalihkan | Mahasiswa memilih dokter lain |
| `expired` | Tidak direspons dalam batas waktu | Mahasiswa dapat mengajukan ulang |

### 7.1 Keputusan Terkait Tiket

Kedaluwarsa 30 menit hanya berlaku bila dokter yang dipilih berstatus Online; untuk dokter Offline, tiket bertahan sampai jam praktik berikutnya. Ini keputusan sementara agar pengerjaan tidak tertahan dan dapat diubah tim.

## 8. Use Case Utama

| ID | Use case | Alur utama | Pascakondisi |
| --- | --- | --- | --- |
| UC-01 | Mengisi habit dan menerima evaluasi | Mahasiswa membuka form harian → mengisi D1–D8 → bila ada keluhan lambung, mengisi cabang keluhan dan tanda bahaya → menyimpan → sistem menjalankan CDS dan `AlertPolicyService` → hasil tampil sesuai kebijakan (toast, kartu, atau modal) | Habit log, evaluasi, dan status alert tersimpan; grafik diperbarui |
| UC-02 | Konsultasi dari alert | Hasil `PERLU_PERHATIAN` → tombol konsultasi → memilih dokter → menyetujui berbagi data → tiket `requested` → dokter menerima → chat | Tiket `active` tertaut ke evaluasi |
| UC-03 | Konsultasi dari menu | Mahasiswa membuka Konsultasi Dokter dari beranda → memilih dokter → consent → tiket dibuat | Tiket tanpa tautan evaluasi |
| UC-04 | Dokter memproses tiket | Dokter melihat antrean → membuka detail (ringkasan 7 hari, alert, tanda bahaya) → menerima → chat → menutup dengan diagnosis akhir dan catatan | Rekam medis tersimpan; opsional kasus `pending_review` |
| UC-05 | Verifikasi akun | Mahasiswa mendaftar → admin memverifikasi NIM → akun aktif → mahasiswa melengkapi profil wajib dan consent | Akun aktif dan profil lengkap |
| UC-06 | Peninjauan kasus CBR | Dokter membuka daftar `pending_review` → memilih outcome skrining dan menyetujui, atau menolak | Outcome skrining terpisah dari diagnosis dokter; hanya kasus konsultasi yang disetujui dapat masuk matcher |
| UC-07 | Tanda bahaya | Mahasiswa memilih keluhan lambung → mencentang tanda bahaya → layar keselamatan tampil → arahan ke IGD atau klinik; tanda tercatat dan dikirim ke dokter bila ada tiket | Evaluasi dan log audit tersimpan; tanda tidak ditekan oleh cooldown |
| UC-08 | Check-in mingguan | Kartu muncul di Beranda → mahasiswa mengisi K1–K5 → aturan mingguan berjalan → bila perlu kartu konseling tampil | Check-in tersimpan |

**Alternatif penting:** semua dokter Offline (UC-02/03) → tiket asinkron (FR-TEL-09); tiket tidak direspons → `expired` (FR-TEL-10); alert ditolak → snooze (FR-CDS-10); entri hari ini diedit → evaluasi ulang tanpa modal baru kecuali memburuk (FR-HAB-04, FR-CDS-10); mahasiswa sedang berpuasa → frekuensi makan tidak dinilai.

## 9. Kriteria Penerimaan dan Pengujian

| Area | Kriteria |
| --- | --- |
| CDS (RBR) | Seluruh skenario skor Spesifikasi CDS v2.2 bagian 12.1 lulus 100% sebagai unit test |
| CDS (kebijakan) | Skenario P1–P9 bagian 12.2 lulus 100%; skenario P10 (tanda bahaya melewati snooze) lulus |
| Keselamatan | Setiap tanda bahaya menampilkan layar keselamatan dengan urgensi benar, tercatat di log audit, dan terkirim ke dokter bila ada tiket |
| Beban alert | Pada data demo, hari berkeluhan menghasilkan paling banyak satu modal per hari, dan alert yang berlanjut tampil sebagai banner tanpa modal berulang |
| Alur end-to-end | Registrasi → profil → habit → alert → tiket → chat → tutup sesi berjalan tanpa error |
| Keamanan akses | Uji RBAC: mahasiswa tidak dapat melihat data mahasiswa lain; dokter tidak dapat melihat pasien tanpa tiket; nol kebocoran |
| Privasi | Ringkasan dan profil tidak terlihat dokter tanpa consent |
| Kegunaan | UAT 3–5 mahasiswa dan satu dokter: form harian pada hari tanpa keluhan selesai rata-rata < 60 detik |
| Ketahanan | CBR dimatikan atau gagal: seluruh alur RBR tetap berfungsi |
| CBR (P2) | Default CBR nonaktif; kasus sintetis terisolasi kecuali dua flag demo eksplisit aktif; tes membuktikan pagar bukti, pemilihan outcome dokter, dan fallback RBR |

## 10. Keterlacakan terhadap Jadwal

Jadwal rinci per hari dan per peran ada di `UrutanPengerjaan.md`. Ringkasan:

| Milestone | Tanggal | Kebutuhan yang tercakup |
| --- | --- | --- |
| M1 | 9–11 Des | FR-CDS-01 s.d. 10, FR-SAF, FR-PRF-01 s.d. 03, FR-HAB-01 s.d. 07, FR-ALR, FR-TEL-01 s.d. 05 |
| M2 | 12–13 Des | Integrasi form–evaluator–kebijakan, FR-TEL-06 s.d. 08, FR-TEL-11, FR-REK-01/02, dashboard dan ruang konsultasi dokter, FR-ADM-03 |
| M3 | 14 Des | **Feature freeze**; P1 yang berjalan diselesaikan (check-in mingguan, grafik, riwayat, admin) |
| M4 | 15 Des | Pengujian, perbaikan bug, persiapan dan gladi demo |
| Demo | **16 Des** | Seluruh P0 |

Bila terlambat, pemotongan mengikuti urutan: seluruh P2 (CBR, profil klinis lengkap, berat badan, konfigurasi lewat UI) → P1 dari paling belakang. Seluruh P0, termasuk lapisan keselamatan dan `AlertPolicyService`, tidak boleh dipotong.

## 11. Isu Terbuka dan Keputusan

| Isu | Status | Pemilik/Keterangan |
| --- | --- | --- |
| Hosting demo | Ditutup | Demo diputuskan berjalan di laptop lokal (DEM-01). |
| Nomor klinik kampus dan nomor darurat | Ditutup untuk lingkungan demo | Nilai sudah diisi di `safety_texts` pada 15 Desember; verifikasi lagi sebelum rilis di fasilitas sebenarnya. |
| Rujukan konseling nyata dan instrumen PHQ-2/GAD-2 Indonesia | Terbuka untuk produksi | Kartu saat ini bersifat informatif; jangan mengaktifkan alur klinis sebelum rujukan dan instrumen tervalidasi tersedia. |
| Pemetaan kategori pemicu makanan ke jurnal rujukan | Terbuka | Perbarui `trigger_foods` melalui konfigurasi setelah daftar rujukan tim tersedia. |
| Isi edukasi `PERHATIAN_MANDIRI` dan disclaimer | Terbuka sebelum rilis | Tinjau kesesuaian dengan fasilitas dan lingkungan rilis. |
| Kalibrasi ambang alert dengan data nyata | Ditunda | Metrik tersedia di AD-01; nilai awal bukan hasil kalibrasi klinis. |
| Dataset Kaggle | Ditutup untuk MVP | Tidak diperlukan; kasus sintetis hanya fixture demo, bukan data klinis atau validasi. |
| Kebijakan sesi tidak aktif (usulan 2 jam) | Belum diputuskan | Konfirmasi durasi dan perilaku logout sebelum menganggap angka 2 jam sebagai kebijakan. |
| Verifikasi aksesibilitas penuh | Bukti belum lengkap | Hasil yang tercatat terbatas pada desktop dan 390 px; lengkapi bukti untuk kriteria di `DesainUI.md` bagian 9 sebelum menyatakan seluruh matriks lulus. |
| Fitur P2 dokter/admin | Terbuka | DR-04 templat balasan, DR-08 profil dokter, dan bagian pencadangan AD-05 belum tersedia; lihat `UrutanPengerjaan.md`. |
| Konfigurasi CDS aktif | Terbuka | Koneksi MySQL lokal menolak koneksi saat audit; periksa versi aktif sebelum demo dan pastikan `cbr.enabled=false` bila CBR tidak didemonstrasikan. |

**Diputuskan sejak v0.1:** kedaluwarsa tiket (7.1), pengisian terlambat tidak diizinkan, deskripsi level stres (D5) dipakai seperti di Spesifikasi CDS v2.2, penghapusan checklist gejala bahaya **dibatalkan** (digantikan lapisan keselamatan), check-in mingguan masuk MVP sebagai P1, database MySQL, chat dengan polling.

## 12. Riwayat Dokumen

| Versi | Tanggal | Perubahan |
| --- | --- | --- |
| 0.1 | 13 November 2026 | Draf awal berdasarkan keputusan tim dan Spesifikasi CDS v2.1 |
| 0.2 | 9 Desember 2026 | Disesuaikan dengan Spesifikasi CDS v2.2 (koreksi ahli diadopsi): lapisan keselamatan, cabang keluhan, `AlertPolicyService`, profil wajib P1–P3 + P5–P7 dan profil lengkap, check-in mingguan, kategori makanan dan catatan harian baru; prioritas P0/P1/P2; demo 16 Desember; isu terbuka diperbarui; ketidakkonsistenan dengan implementasi (login email, polling, MySQL) diselaraskan |
| 0.3 | 15 Desember 2026 | Ditambahkan tabel status implementasi yang memisahkan fitur tersedia, halaman lihat saja, dan fitur belum tersedia; duplikasi route dokter diperbaiki. |
| 0.4 | 15 Desember 2026 | Audit menyeluruh: lifecycle tiket, status konsultasi, consent tiket terbaru, pembatasan login, keamanan output/CSV, sinkronisasi aturan CDS, dan pemeriksaan browser responsif diperbaiki; hasil pengujian dicatat. |
| 0.5 | 15 Desember 2026 | Check-in mingguan, berat badan bulanan, CBR dengan 30 kasus sintetis, review kasus dokter, dan konfigurasi CDS ber-versioning diselesaikan. |
| 0.6 | 15 Desember 2026 | Audit Fase 9: CBR nonaktif secara default, data sintetis dibatasi ke demo eksplisit, outcome dokter dipisahkan dari diagnosis, fitur dan bukti minimum diselaraskan, serta fallback RBR ditegaskan. |
| 0.7 | 15 Desember 2026 | Rekonsiliasi status dokter/admin dan CBR terhadap `main` vs worktree, pemutakhiran isu terbuka, dan pencatatan batas bukti uji aksesibilitas. |
