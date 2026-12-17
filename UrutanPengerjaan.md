# Urutan Pengerjaan & Tracking Progres — CampusWell

Dokumen hidup untuk melacak progres. Siapa pun yang melanjutkan pekerjaan cukup membaca bagian **1** dan **2**, lalu mulai dari tugas yang ditunjuk.

- **Stack:** Laravel 12 (PHP 8.4 minimum) + Blade + Tailwind CSS 4 (Alpine.js; Livewire opsional untuk chat)
- **Dokumen rujukan:** ringkasan proyek di `README.md` · **Spesifikasi CDS v2.2** (normatif untuk mesin CDS) · **SRS v0.7** · `DesainUI.md` (kode halaman M-xx, D-xx, A-xx merujuk ke sana)
- **Mulai:** 16 November 2026 · **Demo: Rabu, 16 Desember 2026** · **Feature freeze: Senin, 14 Desember 2026** · **Terakhir diperbarui:** 15 Desember 2026 oleh Copilot (perapian tindak lanjut dan handoff)

---

## 1. Cara Memakai Dokumen Ini

**Status tugas**

| Tanda | Arti |
| :--- | :--- |
| `[ ]` | Belum dikerjakan |
| `[~]` | Sedang dikerjakan (tulis inisial + tanggal di akhir baris) |
| `[x]` | Selesai dan sudah digabung ke branch utama |
| `[!]` | Terblokir (tulis penyebab di akhir baris) |
| `[-]` | Dibatalkan atau tidak berlaku (tulis alasan); tidak dihitung dalam progres |

**Prioritas**

| Tanda | Arti |
| :--- | :--- |
| **P0** | Wajib ada saat demo. Tidak boleh dipotong |
| **P1** | Dikerjakan bila P0 sesuai jadwal. Dipotong lebih dulu bila waktu mepet |
| **P2** | Setelah demo (tetap tercatat di spesifikasi; sistem berjalan tanpanya) |

**Peran:** `FE` frontend · `CDS` mesin CDS · `CHAT` telemedicine/chat · `ALL` seluruh tim.

**Aturan memilih tugas berikutnya**
1. Buka bagian **2. Titik Mulai Saat Ini** dan baca catatan serah terima terakhir.
2. Pilih tugas `[ ]` P0 pertama sesuai perananmu yang **semua dependensinya (`butuh:`) sudah `[x]`**. Setelah semua P0 perananmu selesai, baru P1.
3. Ubah menjadi `[~]` + inisial + tanggal sebelum mulai (agar tidak bentrok).
4. Setelah implementasi lokal selesai, tetap gunakan `[~]` sampai gerbang fase ditutup; setelah itu ubah tugas yang sudah di-merge ke `[x]`, perbarui tabel ringkasan (bagian 3), tambahkan satu entri di **Log Serah Terima** (bagian 9), lalu perbarui bagian 2.
5. Bila dependensi belum siap, kerjakan dengan data tiruan sesuai kontrak (bagian 4) dan catat di log.

**Gerbang fase:** review/merge perubahan dan jalankan migrasi aplikasi yang tertunda hanya saat seluruh tugas fase tersebut siap ditutup. Jangan merge atau menerapkan migrasi database di tengah fase.

**Aturan pemotongan.** Malam hari ke-5 (Minggu, 13 Des): semua tugas P1 yang belum dimulai dipotong ke setelah demo. Setelah freeze (14 Des) hanya perbaikan bug, pengujian, dan persiapan demo.

**Definisi selesai (Definition of Done)** — tugas boleh `[x]` bila:
- Berjalan di lokal tanpa galat dan sudah di-merge lewat pull request.
- UI sesuai `DesainUI.md` (token warna, komponen, keadaan memuat/kosong/galat).
- Halaman mahasiswa dicek di lebar 360–430 px; halaman dokter/admin di ≥ 1280 px.
- Pembatasan akses peran (RBAC) berlaku bila menyentuh data.
- Untuk logika CDS: ada uji otomatis dan nilai ambang berasal dari konfigurasi, bukan ditulis di kode.

**Konvensi commit:** `[ID-TUGAS] pesan singkat`, mis. `[HAB-07] form harian v2.2`.

---

## 2. Titik Mulai Saat Ini

> **Perbarui bagian ini setiap selesai satu tugas.**

- **Posisi terakhir:** HEAD `main`/`origin/main` adalah `8834652`; PR #4 sudah tergabung. Audit Fase 9 terbaru lulus 100 tes/850 assertion dengan PHP 8.4.28, tetapi perubahan audit yang sedang ada di worktree belum masuk ke commit utama. Fase 7: 6/8; Fase 8: 4/5; Fase 9: 1/5 selesai. DEM-01 belum gladi.
- **Mulai dari:** Verifikasi konfigurasi CDS aktif dan gladi DEM-01; jangan gunakan CBR untuk demo kecuali memang diperlukan, dan jangan andalkan perubahan CBR sebelum diuji serta masuk `main`. Setelah demo, tinjau/masukkan CBR-02/04/05 dan kerjakan CBR-06, lalu lanjutkan DR-04, DR-08, dan AD-05.
- **Blocker aktif:** konfigurasi CDS aktif belum dapat diverifikasi karena koneksi MySQL lokal menolak koneksi; jangan menganggap perubahan default di `cds_config.json` otomatis mengubah versi konfigurasi yang tersimpan di database.

### Jadwal 9–15 Desember (demo 16 Desember)

| Hari | Tanggal | `CDS` | `FE` | `CHAT` |
| :--- | :--- | :--- | :--- | :--- |
| 1 | Rab 9 Des | CDS-05 | HAB-07, HLP-01 | TEL-01 |
| 2 | Kam 10 Des | CDS-06 | HAB-08 | TEL-02, TEL-03 (data alert tiruan) |
| 3 | Jum 11 Des | CDS-07, CDS-08 | HAB-09, PRF-01 | TEL-03 (selesai), TEL-04, TEL-05 |
| 4 | Sab 12 Des | HAB-10 (sisi CDS), bantu API DR-02 | HAB-10 (sisi FE), DR-01 | TEL-06 |
| 5 | Min 13 Des | WKL-01 (sisi CDS), AD-04 | DR-03 (sisi FE), HIS-01 | DR-03, DR-05 |
| 6 | Sen 14 Des | **Freeze.** P1 yang sudah berjalan diselesaikan; TST-01, TST-03 | HIS-02, TEL-07, AD-01, TST-01 | DR-06, DR-07, TST-01 |
| 7 | Sel 15 Des | TST-02, TST-05 | TST-05, DEM-01 | TST-05, DEM-01 |
| 8 | Rab 16 Des | **Demo** | | |

Jadwal ini adalah target, bukan jaminan. Bila hari tertentu meleset, geser tugas P1 sesuai aturan pemotongan, bukan P0.

---

## 3. Ringkasan Progres

| Fase | Nama | Peran utama | Hari target | Selesai | P0 | P1 | P2 |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| 0 | Dokumen & desain | ALL | 1–2 | 8 / 8 | — | DOC-09 | — |
| 1 | Setup proyek | ALL | selesai | 5 / 5 | — | — | — |
| 2 | Fondasi UI | FE | selesai | 7 / 7 | — | — | — |
| 3 | Autentikasi & RBAC | FE + CDS | selesai | 5 / 5 | — | — | — |
| 4 | Habit Tracker & CDS (versi awal) | FE + CDS | selesai (↻ direvisi di 4b) | 10 / 10 | — | — | — |
| 4b | Revisi v2.2: CDS, keselamatan, form | FE + CDS | selesai | 13 / 13 | 10 | 1 | 2 |
| 5 | Riwayat & grafik | FE | 5–6 | 3 / 3 | — | 2 | 1 |
| 6 | Telemedicine sisi mahasiswa | CHAT + FE | 1–6 | 8 / 8 | 6 | 1 | 1 |
| 7 | Dashboard dokter | CHAT + FE | 4–6 | 6 / 8 | 4 | 2 | 2 |
| 8 | Admin | FE + CDS | 5–6 | 4 / 5 | — | 3 | 2 |
| 9 | CBR & seed sintetis (pendukung) | CDS | audit 15 Des | 1 / 5 | — | — | 5 |
| 10 | Pengujian, demo & rilis | ALL | 6–7 | 5 / 6 | 5 | 1 | — |

*Perbarui kolom "Selesai" saat tugas berubah status. Kolom P0/P1/P2 mencakup tugas yang selesai maupun belum. Saat ini P0 yang tersisa adalah gladi DEM-01. Tindak lanjut P2: DR-04, DR-08, AD-05, CBR-02/04/05 (perubahan lokal belum masuk `main`), dan CBR-06 (tes langsung seeder belum ada).*

---

## 4. Kontrak Antar-Modul (Spesifikasi CDS v2.2)

Pakai data tiruan (mock) sesuai kontrak ini sampai modul aslinya siap.

**Input** `CdsEvaluatorService::evaluate(array $todayLog, array $historyLogs7Days, ?UserProfile $profile, ?array $weeklyCheckin = null)` (fungsi murni)
```json
{
  "sleep_hours": 5.0,
  "meal_freq": 2,
  "food_categories": ["Pedas", "High-Caffeine"],
  "late_eating_hours": 1,
  "stress_level": 4,
  "freshness": 2,
  "complaints": ["perih", "lelah"],
  "severity": 3,
  "daily_flags": ["sarapan_terlewat"],
  "complaint_detail": { "duration_band": "1-2 minggu", "muntah": "tidak" },
  "infection_hints": [],
  "red_flags": []
}
```
Profil yang dibaca: P1, P2, P3, P5, P6, P7.

**Output**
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
      "score": 5, "rule_ids": ["M-02", "M-K1"],
      "reasons": ["Keluhan perih disertai makan terlewat dan pemicu"] }
  ],
  "ui": { "toast": false, "card": false, "modal": ["GASTRIC"], "banner": [], "safety_screen": false },
  "cbr": { "enabled": false, "result": null, "top_similarity": null },
  "rules_version": "2.2.0",
  "cooldown_suppressed": false
}
```
`final_level` ∈ `NORMAL` · `PERHATIAN_MANDIRI` · `PERLU_PERHATIAN`. `safety` adalah lapisan terpisah, bukan level keempat.

**`AlertPolicyService::decide(array $evaluation, array $alertStates, array $ticketContext, Carbon $today)`** mengembalikan field `ui` di atas dan `next_alert_states`. Layar mahasiswa membaca `ui`, tidak membaca `final_level` langsung.

**Lampiran konsultasi (tiket):** ringkasan habit 7 hari + daftar `alerts` + `safety` + detail keluhan terakhir (bila disetujui); profil hanya bila disetujui terpisah.

---

## 5. Fase 0 — Dokumen & Desain

- [x] **DOC-01** Konsep proyek (blueprint)
- [x] **DOC-02** Spesifikasi CDS (RBR + CBR)
- [x] **DOC-03** SRS
- [x] **DOC-04** `DesainUI.md`
- [x] **DOC-05** Prototipe form parameter dan alert untuk ahli
- [-] **DOC-06** Validasi aturan RBR oleh ahli — dibatalkan: tidak ada validasi lanjutan; koreksi tertulis ahli diadopsi di v2.2
- [x] **DOC-07** Spesifikasi CDS v2.2 (9 Des)
- [x] **DOC-08** SRS v0.2 dan penyusunan ulang dokumen ini (9 Des)
- [x] **DOC-09** `DesainUI.md` ke v2.2: form harian, cabang keluhan, layar keselamatan, toast/kartu/modal/banner, profil, kartu check-in — `FE` · **P1** · butuh: DOC-07

## 6. Fase 1 — Setup Proyek

- [x] **SET-01** Repositori Git, branch `main`, aturan PR dan review — `ALL` (Dikerjakan mandiri oleh user)
- [x] **SET-02** Instal Laravel, konfigurasi `.env`, koneksi database (MySQL `campuswell`) — `ALL`
- [x] **SET-03** Pasang Tailwind v4, token warna/bayangan/radius, font Plus Jakarta Sans, Alpine.js, Lucide — `FE`
- [x] **SET-04** Migrasi skema dasar: `users`, `user_profiles`, `doctors`, `habit_logs`, `cds_evaluations`, `alert_dismissals`, `consult_tickets`, `chat_messages`, `medical_records`, `cds_cases`, `cds_config_versions`, `audit_logs` — `CDS` + `CHAT` (↻ skema ditambah di CDS-05)
- [x] **SET-05** Seeder: akun demo 3 peran (Admin, 2 Dokter, 2 Mahasiswa) + CDS config v2.2.0 + data habit contoh 7 hari — `ALL` (data demo diperbarui di DEM-01)

## 7. Fase 2–5 — Fondasi UI, Autentikasi, Habit Tracker & CDS

### Fase 2 — Fondasi UI (`FE`)
- [x] **UI-01** `tailwind.config.js` dengan token warna/radius/bayangan
- [x] **UI-02** Layout `guest`, `student` (bottom nav), `staff` (sidebar + topbar)
- [x] **UI-03** Komponen dasar: `card`, `button`, `badge-status`, `form-field`
- [x] **UI-04** Komponen form: `slider-field`, `segmented`, `chip-group`
- [x] **UI-05** `x-modal`, toast, `empty-state`, skeleton
- [x] **UI-06** `alert-cds` (tiga level)
- [x] **UI-07** `data-table`, `chat-bubble`

### Fase 3 — Autentikasi & RBAC
- [x] **AUTH-01** Login mahasiswa dengan email dan kata sandi (M-01) — `FE`
- [x] **AUTH-02** Registrasi 2 langkah (M-02) + profil risiko P1–P3 dan consent kesehatan — `FE` (↻ profil diperluas di PRF-01)
- [x] **AUTH-03** Login dokter/admin (D-01) via `/login/staff` — `FE`
- [x] **AUTH-04** Middleware RBAC (`EnsureUserRole`, `EnsureAccountVerified`) — `CDS`
- [x] **AUTH-05** Status akun "menunggu verifikasi" dan layar penunggu — `FE` + `CDS`

### Fase 4 — Habit Tracker & CDS (versi awal; semua ↻ direvisi di Fase 4b)
- [x] **CDS-01** Kontrak `CdsEvaluatorService` dan kerangka kelas — `CDS` (↻ kontrak v2.2, bagian 4)
- [x] **CDS-02** Konfigurasi aturan (`cds_config.json`/tabel) — `CDS` (↻ diganti config 2.2.0 di CDS-05)
- [x] **CDS-03** Aturan awal F-01, F-02, M-01, M-02 + 14 test (8 skenario prototipe) — `CDS` (↻ **diganti CDS-06**)
- [x] **CDS-04** Log audit evaluasi Perlu Perhatian — `CDS` (tetap dipakai)
- [x] **HAB-01** Beranda mahasiswa (M-03) — `FE` (↻ banner state di HAB-09)
- [x] **HAB-02** Modal form Habit Tracker (M-04) — `FE` (↻ diganti HAB-07/08)
- [x] **HAB-03** Endpoint simpan log + hitung otomatis `sleep_streak` — `CDS` (↻ turunan A1–A5 di CDS-06)
- [x] **HAB-04** Modal Hasil CDS (M-05, 3 varian) — `FE` (↻ diganti HAB-09)
- [x] **HAB-05** Hubungkan form → evaluator → modal hasil — `FE` + `CDS` (↻ diganti HAB-10)
- [x] **HAB-06** Keadaan "log hari ini sudah diisi" dan mode ubah log — `FE` (tetap, disesuaikan di HAB-10)

### Fase 4b — Revisi v2.2: CDS, keselamatan, form (baru)
- [x] **CDS-05** Migrasi skema v2.2 (spesifikasi bagian 11), seeder konfigurasi `2.2.0`, migrasi nilai `asam_naik` → `heartburn` — `CDS` · **P0** · digabung melalui PR #4 · butuh: SET-04
- [x] **CDS-06** `CdsEvaluatorService` v2.2: skor F dan M, bukti minimum (`F-CAP`, `M-CAP`), aturan M-K1/K2/K3, M-P, M-D, penanda infeksi akut, turunan A1–A5; **unit test skenario 1–30** (spesifikasi 12.1) — `CDS` · **P0** · 31 kasus referensi lulus · butuh: CDS-05
- [x] **CDS-07** `AlertPolicyService` + tabel `alert_states`: state machine, satu modal per hari, snooze, penekanan konsultasi; **unit test P1–P9** (spesifikasi 12.2) — `CDS` · **P0** · digabung melalui PR #4 · butuh: CDS-06
- [x] **CDS-08** Lapisan keselamatan: klasifikasi URGENT/SEGERA, bypass cooldown, layar satu kali per hari untuk tanda baru, log audit, konteks dokter dengan consent; teks dari konfigurasi `safety_texts` — `CDS` · **P0** · kontak demo diisi 15 Des · butuh: CDS-05
- [x] **PRF-01** Profil wajib P1, P2, P3, **P5, P6, P7** di registrasi dan edit profil, consent — `FE` · **P0** · Hari 3 · Copilot, 9 Des · registrasi dan edit profil menyimpan seluruh faktor; consent tervalidasi; tes fitur lulus · butuh: CDS-05
- [x] **HAB-07** Form harian v2.2: D3 diperluas, D6 chip baru, D7, **D8 catatan hari ini**; target < 60 detik pada hari tanpa keluhan — `FE` · **P0** · implementasi, validasi server, dan pemeriksaan responsif selesai · butuh: UI-04, UI-05
- [x] **HAB-08** Cabang keluhan: B1 (keparahan wajib, durasi awal episode, detail konteks, penanda infeksi) dan B2 (checklist tanda bahaya); episode meminta detail penuh saat awal, kenaikan keparahan ≥ 2, atau 7 hari; hari lain hanya B1.1, B1.5, B2 — `FE` · **P0** · implementasi, tes, dan pemeriksaan responsif selesai · butuh: HAB-07
- [x] **HAB-09** Tampilan hasil v2.2: toast (`NORMAL`), kartu ringkas (`PERHATIAN_MANDIRI`), modal (`PERLU_PERHATIAN`), banner tetap di Beranda, **layar keselamatan** — `FE` · **P0** · digabung dan diperiksa dalam TST-04 · butuh: UI-05, UI-06, kontrak bagian 4
- [x] **HAB-10** Sambungkan form v2.2 → evaluator → `AlertPolicyService` → tampilan; ganti HAB-05 — `FE` + `CDS` · **P0** · alur dan tes integrasi digabung melalui PR #4 · butuh: HAB-07, HAB-08, HAB-09, CDS-06, CDS-07, CDS-08
- [x] **HLP-01** Halaman bantuan statis "Kapan harus segera ke IGD" + teks disclaimer di setiap hasil — `FE` · **P0** · Hari 1 · Copilot, 9 Des · halaman tertaut dari Beranda/form/hasil; panduan memuat arahan URGENT/SEGERA; tes fitur lulus
- [ ] **WKL-01** Kartu check-in K1–K3 + aturan M-W1/W2/W3 — `CDS` + `FE` · **P1** · K1–K3 aktif; K4/K5 dinonaktifkan sampai instrumen bahasa Indonesia tervalidasi dan rujukan konseling nyata dikonfirmasi
- [x] **WKL-02** Berat badan bulanan opsional + penurunan ≥ 5% memicu RF-05 — `CDS` + `FE` · **P2** · Selesai 15 Des
- [x] **PRF-02** Profil klinis lengkap C1–C9 (opsional, consent terpisah, tidak masuk skor) — `FE` + `CDS` · **P2** · data dienkripsi, C5 privat, validasi/consent terpisah; tes fitur lulus dan perubahan digabung melalui PR #4 · butuh: PRF-01

### Fase 5 — Riwayat & Grafik (`FE`)
- [x] **HIS-01** Halaman Riwayat dengan tab Hari/Minggu/Bulan (M-06) — **P1** · Hari 5 · butuh: HAB-10
- [x] **HIS-02** Grafik tren tidur, pola makan, stres, kesegaran (Chart.js) — **P1** · Hari 6 · butuh: HIS-01
- [x] **HIS-03** Detail log harian dan ringkasan kalimat otomatis — **P2** · butuh: HIS-01

## 8. Fase 6–10 — Telemedicine, Dokter, Admin, CBR, Pengujian

### Fase 6 — Telemedicine sisi mahasiswa
- [x] **TEL-01** Status dokter Online/Offline + jadwal praktik (data dan API) — `CHAT` · **P0** · Hari 1 · butuh: SET-04
- [x] **TEL-02** Daftar dokter (M-07) — `FE` · **P0** · Hari 2 · butuh: TEL-01
- [x] **TEL-03** Konfirmasi (consent berbagi ringkasan habit; profil terpisah) + pembuatan tiket dengan lampiran habit 7 hari, alert, dan keselamatan (M-08) — `CHAT` · **P0** · Hari 2–3 · butuh: TEL-02 (data alert tiruan sampai HAB-10)
- [x] **TEL-04** Tiket menunggu (M-09); kedaluwarsa otomatis lewat scheduler: 30 menit bila dokter Online, sampai jam praktik berikutnya bila Offline (scheduler boleh P1) — `CHAT` · **P0** · Hari 3 · butuh: TEL-03
- [x] **TEL-05** Keputusan teknologi real-time: **polling 3–5 detik, tanpa WebSocket** (selaras SRS v0.2) — `CHAT` · **P0** · diputuskan 9 Des
- [x] **TEL-06** Ruang chat mahasiswa (M-10) dengan polling — `CHAT` + `FE` · **P0** · Hari 4 · butuh: TEL-04, UI-07
- [x] **TEL-07** Riwayat konsultasi (M-11) dan notifikasi in-app (M-12) — `FE` · **P1** · Hari 6 · butuh: TEL-06
- [x] **TEL-08** Profil dan pengaturan (M-13) — `FE` · **P2** · butuh: PRF-01

### Fase 7 — Dashboard Dokter
- [x] **DR-01** Dashboard dokter (D-02) — `FE` · **P0** · dashboard dan antrean dokter tersedia di `main` · butuh: UI-02, UI-07, TEL-01
- [x] **DR-02** Daftar permintaan: terima/tolak + pratinjau konteks (D-03) — `CHAT` + `FE` · **P0** · terima/tolak, pratinjau consent, dan kedaluwarsa tiket tersedia di `main` · butuh: TEL-03
- [x] **DR-03** Ruang konsultasi dengan panel konteks pasien (D-04) — `CHAT` + `FE` · **P0** · chat, konteks keselamatan, dan consent tersedia di `main` · butuh: TEL-06, DR-02
- [ ] **DR-04** Templat balasan cepat yang dapat disisipkan dan diedit sebelum dikirim (edukasi higiene tidur, nutrisi, dan rujukan klinik) — `CHAT` · **P2** · belum ditemukan implementasi template balasan pada UI/controller · butuh: DR-03
- [x] **DR-05** Tutup sesi: diagnosis akhir, catatan, rekomendasi → rekam medis (D-05) — `CHAT` · **P0** · rekam medis dan alur tutup sesi tersedia di `main` · butuh: DR-03
- [x] **DR-06** Pasien dan rekam medis (D-06) — `FE` · **P1** · daftar/riwayat pasien dengan pemeriksaan consent tersedia di `main` · butuh: DR-05
- [x] **DR-07** Jadwal dan status dokter (D-07) — `FE` · **P1** · pengaturan jadwal dan status online tersedia di `main` · butuh: TEL-01
- [ ] **DR-08** Profil dokter (D-08): data diri, spesialisasi, foto, ubah kata sandi, dan preferensi notifikasi — `FE` · **P2** · belum ditemukan route/halaman profil dokter; jadwal dan status online bukan pengganti profil · butuh: AUTH-03

### Fase 8 — Admin
- [x] **AD-01** Dashboard admin (A-01) termasuk metrik anti alert-fatigue (spesifikasi bagian 13) — `FE` · **P1** · metrik dan dashboard tersedia di `main` · butuh: CDS-04, CDS-07
- [x] **AD-02** Manajemen pengguna + verifikasi NIM (A-02) — `FE` + `CDS` · **P1** · daftar, verifikasi, penolakan, dan pembuatan akun dokter tersedia di `main` · butuh: AUTH-05
- [x] **AD-03** Konfigurasi aturan CDS lewat UI dengan versioning — `CDS` + `FE` · **P2** · Selesai 15 Des
- [x] **AD-04** Log audit CDS dan keselamatan, ekspor CSV (A-04) — `CDS` · **P1** · halaman audit dan ekspor CSV tersedia di `main` · butuh: CDS-04, CDS-08
- [ ] **AD-05** Halaman sistem dan keamanan (A-05): status/cadangan manual/riwayat cadangan, sesi aktif, kebijakan kata sandi, dan pengaturan kedaluwarsa tiket — `FE` · **P2** · halaman status sistem dan tindakan kedaluwarsa tiket tersedia; fungsi cadangan dan cakupan keamanan lain belum lengkap · butuh: TEL-04

### Fase 9 — CBR & Seed Sintetis (pendukung)
Kebijakan audit Fase 9: CBR nonaktif secara default; kasus sintetis hanya boleh disertakan untuk demo bila `demo_mode` dan `include_synthetic_cases` aktif bersama. Perubahan ini sudah diuji lokal tetapi belum masuk `main`. Konfigurasi aktif dari database belum diverifikasi.
- [-] **CBR-01** Cari dan periksa dataset Kaggle — `CDS` · **P2** · *tidak diperlukan untuk MVP; seed sintetis dipakai*
- [~] **CBR-02** Perbaiki vektor seed ke normalisasi v2.2, label 30 kasus sebagai sintetis (bukan klinis), lalu verifikasi hasil seeder — `CDS` · **P2** · implementasi lokal; belum ada tes langsung atas jumlah/rentang/idempotensi seeder · Copilot, 15 Des
- [x] **CBR-03** Modul pencocokan kemiripan (weighted Euclidean) — `CDS` · **P2** · implementasi dasar sudah ada di `main`
- [~] **CBR-04** Integrasi dengan normalisasi fitur spesifikasi, pagar bukti minimum, serta fallback aman ke RBR — `CDS` · **P2** · tes regresi lokal lulus; perubahan belum masuk `main` · Copilot, 15 Des
- [~] **CBR-05** Kasus konsultasi `pending_review`; dokter memilih outcome skrining terpisah dari diagnosis — `CDS` · **P2** · controller, migrasi, UI, dan tes lokal tersedia; belum masuk `main` · Copilot, 15 Des
- [ ] **CBR-06** Tambahkan tes yang menjalankan `CbrCasesSeeder` dan memverifikasi 30 kasus, label sintetis, fitur ternormalisasi, dan idempotensi — `CDS` · **P2** · tindak lanjut verifikasi seed

### Fase 10 — Pengujian, Demo & Rilis
- [x] **TST-01** Uji fungsional (black-box) alur mahasiswa → dokter, termasuk alur tanda bahaya — `ALL` · **P0** · Hari 6 · butuh: Fase 6–7 (P0)
- [x] **TST-02** Simulasi skenario v2.2: seluruh skenario spesifikasi 12.1 dan 12.2 lulus 100% dan tampil benar di UI — `CDS` · **P0** · Hari 7 · butuh: CDS-06, CDS-07
- [x] **TST-03** Uji keamanan akses data (RBAC, sesi, HTTPS, hashing sandi, consent berbagi data) — `ALL` · **P0** · Hari 6 · butuh: AUTH-04
- [x] **TST-04** Cek responsif dan aksesibilitas — `FE` · **P1** · pemeriksaan browser tercatat pada desktop dan 390 px; cakupan keyboard, zoom, 320 px, dan screen reader belum dirinci · Hari 7
- [x] **TST-05** Perbaikan bug — `ALL` · **P0** · Hari 6–7
- [~] **DEM-01** Persiapan demo: data demo untuk tiap level dan tanda bahaya, skrip, lingkungan lokal, gladi, serta verifikasi konfigurasi CDS aktif (CBR tetap mati kecuali demonstrasi CBR memang diperlukan) — `ALL` · **P0** · kontak klinik/darurat sudah diisi; konfigurasi database dan gladi belum diverifikasi · Copilot, 15 Des

---

## 9. Log Serah Terima

Tambahkan entri baru **di atas** entri lama. Satu entri per sesi kerja yang menghasilkan perubahan.

| Tanggal | Oleh | Selesai | Sedang jalan / belum tuntas | Lanjut dari |
| :--- | :--- | :--- | :--- | :--- |
| 15 Des 2026 | Copilot | Audit dokumentasi mundur Fase 10→0: status CBR dan fitur dokter/admin dibedakan antara `main` dan worktree; isu SRS yang selesai dipisahkan dari yang terbuka; acuan versi SRS dan batas bukti responsif/aksesibilitas diperbarui | CBR-02/04/05 masih lokal dan belum masuk `main`; CBR-06 belum memiliki tes langsung seeder; gladi DEM-01 dan verifikasi konfigurasi database tetap terbuka. Dokumentasi saja; tes aplikasi tidak dijalankan | Gladi demo dan verifikasi konfigurasi; setelah demo, selesaikan tindak lanjut P2 |
| 15 Des 2026 | Copilot | Rekonsiliasi checklist Fase 0–10 terhadap `main`: Fase 4b dan Fase 6 selesai; Fase 7 6/8, Fase 8 4/5. Audit CBR lokal: 100 tes/850 assertion lulus, Pint lulus dengan PHP 8.4.28 | Perubahan audit CBR masih staged/lokal, belum masuk `main`; DR-04, DR-08, AD-05, CBR-06, dan gladi DEM-01 belum selesai. Konfigurasi CDS aktif di MySQL belum bisa dicek | Verifikasi database dan gladi demo; setelah itu lanjutkan P2 yang terbuka |
| 15 Des 2026 | Copilot | Audit Fase 9 lokal: CBR default mati di berkas, data sintetis demo-only, outcome dokter terpisah dari diagnosis, fitur/bukti minimum diselaraskan, dan fallback RBR diuji | Belum masuk `main`; nilai CBR pada versi konfigurasi aktif di database belum terverifikasi; dataset klinis tervalidasi belum tersedia | Pertahankan CBR nonaktif untuk penggunaan klinis; selesaikan verifikasi database dan gladi |
| 15 Des 2026 | Copilot | Penyelesaian fitur tabel status: check-in mingguan K1–K3, berat badan/RF-05, CBR weighted Euclidean dengan 30 kasus sintetis, review kasus dokter, dan konfigurasi CDS ber-versioning. 94 tes/822 assertion, Pint, build Vite, Composer validate/audit, 61 route (58 bernama, semuanya unik) lulus. Koreksi audit: K4/K5 belum divalidasi dan tetap nonaktif. | Gladi demo dan verifikasi final pengguna | Gladi demo dan verifikasi final pengguna |
| 15 Des 2026 | afifmuflikhuddin | Fase 10: TST-01 s.d. TST-05 selesai. Perbaikan: label tanda bahaya di konteks dokter (tes diperbarui), `.env.example` disamakan dengan migrasi (session/cache `file`, queue `sync`) dan memakai MySQL, zona waktu `Asia/Jakarta`, `phpunit.xml` memakai `campuswell_test`. DEM-01: kontak klinik dan nomor darurat diisi di `safety_texts` | DEM-01: gladi demo belum dilakukan. PR #4 saat itu menunggu review; PR kemudian digabung dalam riwayat `main` | Gladi demo, demo 16 Des; tindak lanjut P2 tetap dilacak di Fase 7–9 |
| 9 Des 2026 | Naren | Fase 5 (`HIS-01..03`: Riwayat tab Hari/Minggu/Bulan, Chart.js tren 4 metrik, detail JSON log & ringkasan otomatis) dan Fase 6 (`TEL-01..08`: daftar dokter Online/Offline, konfirmasi consent terpisah & 1 tiket aktif, halaman menunggu + scheduler kedaluwarsa `tickets:expire`, chat mahasiswa polling 4 detik, riwayat konsultasi, notifikasi in-app, dan ubah password mahasiswa) beserta tes fitur Fase 5–6 dan `npm run build` | Fase 7–10 belum dikerjakan (dibiarkan terbuka untuk tim) | Lanjutkan ke Fase 7 (`DR-01..08`) dan Fase 8 (`AD-01..05`) |
| 9 Des 2026 | Copilot | Status migrasi lokal MySQL (`campuswell`) diverifikasi; tabel `weekly_checkins`, `body_weights`, dan `alert_states` tersedia | Semua migrasi sudah tercatat `Ran` sebelum perintah dijalankan; `php artisan migrate` melaporkan tidak ada migrasi pending. Merge menunggu uji lokal pengguna; WKL-01/02 tetap nonaktif sesuai keputusan | Pengguna menguji aplikasi lokal, lalu tentukan waktu merge |
| 9 Des 2026 | Copilot | PRF-02 lokal: formulir C1–C9 opsional dengan consent penyimpanan terpisah, enkripsi, privasi C5, dan validasi; 19 tes fitur (90 assertion) dan Pint lulus | WKL-01/02 ditunda atas keputusan pengguna: rujukan konseling belum tersedia dan PHQ-2/GAD-2 Indonesia belum terverifikasi; fitur tetap nonaktif. Migrasi, merge, dan cek responsif ditunda sesuai keputusan fase | Lanjut WKL hanya setelah rujukan konseling resmi dan sumber instrumen tervalidasi tersedia |
| 9 Des 2026 | Copilot | PRF-01 dan HLP-01 lokal: P1–P3/P5–P7 wajib saat registrasi dan edit profil; consent wajib; panduan IGD dan disclaimer ditautkan dari Beranda, form, serta hasil. 19 tes fitur terarah (87 assertion) dan Pint lulus | Pemeriksaan responsif HAB-07–10 tertunda; kontak klinik/darurat belum dikonfigurasi; migrasi dan merge menunggu penutupan Fase 4b | Pemeriksaan responsif dan gerbang penutupan Fase 4b |
| 9 Des 2026 | Copilot | HAB-09/10 lokal: respons endpoint mengalir dari evaluator dan `AlertPolicyService` ke toast, kartu mandiri, modal risiko, banner, dan layar keselamatan; 13 tes fitur terarah dan 19 tes unit lulus | Pemeriksaan responsif HAB-07–10 tertunda; kontak klinik/darurat belum dikonfigurasi; migrasi dan merge menunggu penutupan Fase 4b. Seluruh `HabitTrackerTest` menyisakan 1 kegagalan assertion tanggal SQLite yang sudah ada sebelumnya | Lanjut PRF-01 dan HLP-01; pemeriksaan responsif sebelum penutupan fase |
| 9 Des 2026 | Copilot | HAB-08 lokal: cabang form B1/B2 kondisional, validasi B1, episode keluhan dengan detail lanjutan, pengulangan detail saat severity naik ≥ 2 atau setelah 7 hari; 10 tes fitur terarah, 19 tes unit, Pint, dan build frontend lulus | HAB-08 menunggu review/merge fase; pemeriksaan responsif HAB-07/08 tertunda; migrasi belum dijalankan. Seluruh `HabitTrackerTest` menyisakan 1 kegagalan assertion tanggal SQLite yang sudah ada sebelumnya | Lanjut HAB-09/HAB-10; review/merge dan migrasi bersama saat Fase 4b ditutup |
| 9 Des 2026 | Copilot | CDS-08 lokal: layar keselamatan URGENT/SEGERA, bypass cooldown, audit per evaluasi, banner persisten, konteks tiket dokter dengan consent; 18 tes unit + 6 tes fitur terfokus lulus | CDS-05–08 menunggu penutupan fase; nomor klinik/darurat belum dikonfigurasi; tidak ada migrasi yang dijalankan | Lanjut HAB-07/HAB-08/HAB-09; review/merge dan migrasi pada akhir Fase 4b |
| 9 Des 2026 | Copilot | CDS-07: `AlertPolicyService`, state machine alert, satu modal per hari, snooze 3/7 hari, penekanan tiket konsultasi; UI toast/kartu/modal/banner tersambung; 40 tes (486 assertion) lulus, Pint lulus | CDS-05/06/07 dan HAB-09 menunggu review/merge; layar keselamatan CDS-08 belum dikerjakan; migrasi belum diterapkan ke database lokal | CDS-08, lalu selesaikan HAB-09 dan lanjut HAB-10 |
| 9 Des 2026 | Copilot | Audit fase 0–3; CDS-05 (skema/config/seeder v2.2, enkripsi C4, `asam_naik` → `heartburn`) dan CDS-06 (evaluator v2.2, 31 kasus referensi); 23 tes (395 assertion) lulus, Pint lulus | CDS-05/06 menunggu review/merge; alert policy cooldown/state machine tetap untuk CDS-07; migrasi belum dijalankan pada database lokal | Setelah review/merge, lanjut `CDS-07`/`CDS-08`; paralel `HAB-07`, `HLP-01`, `TEL-01` |
| 9 Des 2026 | Claude (dokumen) | DOC-07 (Spesifikasi CDS v2.2), DOC-08 (SRS v0.2 + dokumen ini disusun ulang); demo dijadwalkan 16 Des; DOC-06 dibatalkan; TEL-05 diputuskan (polling) | Tugas terdampak ditandai ↻; verifikasi aturan CDS yang ada di kode belum dilakukan | Hari 1: `CDS-05`, `HAB-07`, `TEL-01` |
| 14 Nov 2026 | Antigravity AI | Fase 3: AUTH-01 s.d. AUTH-05 — 13 automated tests pass | Siap lanjut Fase 4 | Fase 4: `CDS-01` |
| 14 Nov 2026 | Antigravity AI | Fase 2: UI-01 s.d. UI-07 + pembersihan tabel bawaan Laravel di DB | SET-01 (mandiri oleh user) | Fase 3: `AUTH-01` |
| 14 Nov 2026 | Antigravity AI | Fase 1: SET-02 s.d. SET-05 | SET-01 (dikerjakan mandiri oleh user) | `UI-01` / Fase 2 |
| 13 Nov 2026 | Tim | Fase 0: DOC-01 s.d. DOC-05 | DOC-06 menunggu jadwal ahli | `SET-01` |

*Catatan: entri progres Fase 4 awal (CDS-01 s.d. CDS-04, HAB-01 s.d. HAB-06) tercatat selesai di daftar tugas, tetapi belum memiliki entri tersendiri di log ini. Status “menunggu review/merge” pada entri 9 Des adalah status historis; Fase 4b kemudian digabung melalui PR #4.*

---

## 10. Risiko & Keputusan Terbuka

| Item | Dampak | Penanggung jawab | Status |
| :--- | :--- | :--- | :--- |
| Gladi dan verifikasi DEM-01 belum selesai | Demo belum siap dijalankan end-to-end | `ALL` | Terbuka — gladi, cek data demo, dan periksa database lokal sebelum demo |
| Aturan CDS di kode mungkin masih versi awal | Hasil evaluasi tidak sesuai v2.2 | `CDS` | **Selesai di `main`** melalui CDS-06; CBR audit terbaru tetap menunggu masuk `main` |
| Hosting demo (lokal, VPS, Railway, atau Render) | Menentukan DEM-01 | `ALL` | **Diputuskan:** demo di laptop lokal |
| Nomor klinik kampus dan nomor darurat untuk layar keselamatan | Tautan telepon belum dapat dipakai | `ALL` | **Selesai** — nomor klinik dan nomor darurat diisi di `safety_texts` (15 Des) |
| Instrumen PHQ-2/GAD-2 bahasa Indonesia tervalidasi dan rujukan konseling nyata | K4/K5 tidak boleh dinyalakan tanpa sumber instrumen dan jalur rujukan yang dapat digunakan | `ALL` | Terbuka — K4/K5 disembunyikan dan endpoint menolak skor sampai prasyarat tersedia |
| Isi edukasi dan disclaimer klinis | Copy yang tidak sesuai dapat menyesatkan atau tidak cocok dengan fasilitas | `ALL` | **Terbuka sebelum rilis:** tinjau teks `PERHATIAN_MANDIRI`, disclaimer, dan `safety_texts` untuk lingkungan tujuan |
| Alert fatigue belum teruji dengan data nyata | Ambang mungkin perlu disetel | `CDS` | Terbuka — metrik di AD-01; ambang di konfigurasi |
| Daftar jurnal pemicu makanan belum dipetakan | Kategori pemicu bisa berubah | `CDS` | Terbuka — ubah `trigger_foods` di konfigurasi |
| Cakupan bukti aksesibilitas | Klaim audit penuh belum didukung hasil terperinci | `FE` | **Terbuka:** catat hasil matriks 320 px, zoom 200%, keyboard-only, dan screen reader sesuai `DesainUI.md` bagian 9/14 |
| Dataset Kaggle untuk CBR klinis | Tidak tersedia bukti bahwa dataset publik bermanfaat atau tervalidasi | `CDS` | **Ditutup untuk MVP:** tidak diperlukan; kasus sintetis hanya demo, CBR tetap nonaktif default |
| Kebijakan sesi tidak aktif (usulan 2 jam) | Sesi bisa tetap aktif lebih lama dari yang dikehendaki | `ALL` | **Belum diputuskan:** tetapkan durasi dan perilaku logout sebelum rilis; angka 2 jam masih usulan SRS |
| Kedaluwarsa tiket vs mode asinkron | Menentukan TEL-04 | `CHAT` | **Diputuskan sementara:** 30 menit bila dokter Online; sampai jam praktik berikutnya bila Offline. Ubah bila tidak setuju |
| Pengisian terlambat (backfill) hari lampau | Menentukan aturan edit log | `CDS` | **Diputuskan:** tidak diizinkan; hari lampau tidak dapat diubah |
| Teknologi real-time chat | — | `CHAT` | **Tertutup:** polling 3–5 detik |
| Validasi ahli | — | — | **Tertutup:** tidak ada validasi lanjutan; v2.2 final |
| CBR bersifat pendukung | Jangan gunakan seed sintetis untuk keputusan klinis | `CDS` | **Belum final di `main`:** audit lokal menetapkan default nonaktif, demo sintetis dua-flag, dan fallback RBR; verifikasi konfigurasi database tetap terbuka |
| Konfigurasi CDS efektif tersimpan di database | Nilai di JSON dapat berbeda dari versi aktif yang dibaca aplikasi | `ALL` | **Terbuka:** koneksi MySQL lokal menolak koneksi; verifikasi versi terbaru sebelum demo dan pastikan `cbr.enabled=false` bila CBR tidak didemonstrasikan |
| Tugas P2 dokter/admin belum lengkap | Fitur tambahan belum tersedia | `FE` + `CHAT` | **Terbuka:** DR-04, DR-08, AD-05 (cadangan) |

**Strategi menjelang demo:** prioritaskan gladi DEM-01 dan verifikasi konfigurasi aktif; jangan mengaktifkan CBR untuk keputusan klinis. Setelah demo, tinjau/masukkan CBR-02/04/05 ke `main`, tambahkan tes CBR-06, dan lanjutkan DR-04, DR-08, serta AD-05. Lapisan keselamatan (`CDS-08`, `HAB-09`, `HLP-01`) dan `AlertPolicyService` (`CDS-07`) tetap wajib dipertahankan.