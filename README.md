# CampusWell

CampusWell adalah aplikasi web berbahasa Indonesia untuk pencatatan kebiasaan sehat mahasiswa, skrining risiko berbasis aturan, dan konsultasi teks dengan dokter klinik kampus. Hasil skrining bukan diagnosis medis.

## Teknologi

- PHP 8.4 dan Laravel 12
- Blade, Alpine.js, dan Tailwind CSS 4
- MySQL untuk aplikasi produksi
- SQLite in-memory untuk pengujian otomatis
- PHPUnit dan Vite

## Persyaratan

- PHP 8.4 (minimum; PHP 8.5+ belum menjadi target pengujian)
- Ekstensi PHP `mbstring`, `openssl`, `pdo_mysql`, dan `pdo_sqlite`
- Composer
- Node.js dan npm
- MySQL untuk lingkungan lokal atau produksi

## Menjalankan lokal di Windows

Perintah berikut dijalankan dari PowerShell di folder proyek.

### Instalasi baru

1. Pastikan PHP 8.4, Composer, Node.js/npm, dan MySQL tersedia:

   ```powershell
   php -v
   composer -V
   node --version
   npm --version
   mysql --version
   ```

   PHP harus memiliki ekstensi `mbstring`, `openssl`, `pdo_mysql`, dan `pdo_sqlite`. Jika memakai XAMPP, hidupkan **MySQL** dari XAMPP Control Panel sebelum melanjutkan.

2. Dapatkan source code. Lewati langkah ini bila folder proyek sudah tersedia:

   ```powershell
   git clone https://github.com/rahmattulus/CampusWell.git 
   Set-Location .\CampusWell
   ```
   atau
   ```powershell
   git clone https://github.com/MarvyNotHuman/FP-Medik.git
   Set-Location .\FP-Medik
   ```

3. Buat database MySQL kosong bernama `campuswell`. Masuk ke MySQL:

   ```powershell
   mysql -u root -p
   ```

   Masukkan password MySQL saat diminta, kemudian jalankan:

   ```sql
   CREATE DATABASE campuswell CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   EXIT;
   ```

   Untuk instalasi XAMPP yang memakai `root` tanpa password, gunakan `mysql -u root` tanpa opsi `-p`. Jika perintah `mysql` tidak dikenali, buat database lewat `http://localhost/phpmyadmin`: pilih **New**, isi nama `campuswell`, pilih collation `utf8mb4_unicode_ci`, lalu klik **Create**. Jika nama pengguna atau password berbeda, gunakan nilai tersebut pada konfigurasi aplikasi di langkah berikutnya.

4. Pasang dependensi PHP dan buat konfigurasi lokal:

   ```powershell
   composer install
   if (-not (Test-Path .env)) { Copy-Item .env.example .env }
   ```

   Buka `.env`, lalu pastikan koneksi database sesuai MySQL lokal:

   ```dotenv
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=campuswell
   DB_USERNAME=root
   DB_PASSWORD=
   ```

   Atur `DB_USERNAME` dan `DB_PASSWORD` bila akun MySQL berbeda. Buat kunci aplikasi **satu kali** untuk instalasi baru:

   ```powershell
   php artisan key:generate
   php artisan config:clear
   ```

5. Buat tabel dan isi data demo:

   ```powershell
   php artisan migrate --seed
   ```

   Seeder bawaan membuat akun dan data contoh untuk pengembangan/demo; jangan jalankan `--seed` pada database produksi. Akun demo menggunakan password `password`:

   | Peran | Email |
   | --- | --- |
   | Admin | `admin@campuswell.ac.id` |
   | Dokter | `dr.sarah@campuswell.ac.id` |
   | Mahasiswa | `ahmad.fauzi@student.ac.id` |

   Ganti password akun demo dan jangan gunakan kredensial tersebut di lingkungan yang dapat diakses publik.

6. Pasang dan bangun aset frontend:

   ```powershell
   npm install
   npm run build
   ```

7. Jalankan aplikasi. Buka dua terminal PowerShell pada folder proyek:

   ```powershell
   # Terminal 1
   php artisan serve
   ```

   ```powershell
   # Terminal 2, selama pengembangan frontend
   npm run dev
   ```

   Buka alamat yang ditampilkan Artisan, biasanya `http://127.0.0.1:8000`. `npm run dev` menyediakan pembaruan aset saat dikembangkan; untuk memakai hasil build, hentikan proses tersebut dan biarkan `npm run build` menghasilkan aset produksi.

### Database sudah ada atau aplikasi sudah pernah dijalankan

1. Pastikan database yang benar dan server MySQL aktif. Atur koneksi di `.env` seperti langkah instalasi baru.
2. Sebelum migrasi pada database berisi data, buat backup database dan simpan `APP_KEY` yang sedang digunakan. Contoh backup dari PowerShell:

   ```powershell
   mysqldump -u root -p --result-file=.\campuswell-before-migrate.sql campuswell
   ```

   Sesuaikan akun dan nama database jika berbeda. Simpan backup dan `APP_KEY` di lokasi aman, bukan di repository.
3. Periksa status migrasi:

   ```powershell
   php artisan config:clear
   php artisan migrate:status
   ```

4. Jika ada migrasi berstatus `Pending`, jalankan:

   ```powershell
   php artisan migrate
   ```

   Jika semuanya `Ran`, skema sudah mutakhir dan migrasi tidak perlu diulang. `php artisan migrate` tidak menghapus data yang ada.
5. Jangan gunakan `php artisan migrate:fresh` atau `php artisan db:wipe` pada database yang berisi data: perintah tersebut menghapus tabel/data. Jika database memiliki tabel aplikasi tetapi tabel riwayat `migrations` tidak ada atau statusnya tidak sesuai, berhenti dan periksa riwayat skema terlebih dahulu; jangan memaksa migrasi baru ke tabel yang sudah ada.
6. Jangan menjalankan `php artisan migrate --seed` pada database berisi data kecuali memang ingin membuat atau memperbarui data demo. Untuk data lama yang belum terenkripsi, migrasi privasi akan mengubah kolom terkait; jalankan hanya setelah backup dan pastikan `APP_KEY` lama tetap tersedia.

**Penting tentang `APP_KEY`:** jangan menjalankan `php artisan key:generate` lagi setelah data terenkripsi tersimpan. Mengganti atau kehilangan kunci dapat membuat data terenkripsi tidak dapat dibaca.

### Jika koneksi MySQL gagal

Error `SQLSTATE[HY000] [2002]` atau pesan bahwa koneksi ditolak biasanya berarti layanan MySQL belum berjalan atau host/port di `.env` keliru.

1. Hidupkan MySQL dari XAMPP Control Panel atau Windows Services.
2. Periksa apakah port MySQL dapat dijangkau:

   ```powershell
   Test-NetConnection 127.0.0.1 -Port 3306
   ```

3. Cocokkan `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` dengan server MySQL, lalu jalankan `php artisan config:clear`.
4. Coba lagi `php artisan migrate:status`. Jika gagal, pastikan database sudah dibuat dan akun MySQL memiliki izin akses sebelum menjalankan migrasi.

## Pengujian

```powershell
php artisan test
vendor/bin/pint --dirty --format agent
npm run build
composer validate
```

Pengujian otomatis menggunakan database SQLite in-memory dan tidak memerlukan server MySQL. Pastikan perintah `php` menunjuk ke PHP 8.4.x.

## Verifikasi kualitas

Audit historis pada 15 Desember 2026 menggunakan PHP 8.4.28:

- 100 tes PHPUnit dan 850 assertion lulus pada verifikasi setelah audit Fase 9.
- Pint, build Vite, validasi Composer, dan audit dependensi lulus.
- 61 route aplikasi dapat dimuat; 58 route bernama dan semuanya unik.
- Pemeriksaan browser desktop/mobile pada halaman login, mahasiswa, dokter, dan admin tidak menemukan galat konsol baru.
- Tabel status implementasi dan konfigurasi CDS diselaraskan dengan kode aktual.

Angka audit di atas adalah snapshot historis per 15 Desember 2026, bukan hasil validasi untuk setiap perubahan berikutnya. Konfigurasi CDS aktif di database MySQL lokal tetap perlu diverifikasi sebelum rilis.

Check-in mingguan K1–K3, pencatatan berat badan, dan konfigurasi CDS berversi tersedia. PHQ-2/GAD-2 sengaja belum dapat diisi atau digunakan sampai tersedia instrumen bahasa Indonesia tervalidasi dan rujukan konseling nyata yang terkonfirmasi. Jawaban check-in, data habit, percakapan, rekam medis, data kasus CBR, serta rincian evaluasi dan audit tertentu disimpan terenkripsi di tingkat kolom. Klasifikasi akhir, skor F/M, dan ID aturan tetap plaintext untuk mendukung filter dan dashboard. Matcher CBR tetap nonaktif secara default; kasus sintetis hanya untuk demo eksplisit dan bukan validasi klinis. Fitur P2 yang belum tersedia: templat balasan cepat dokter (DR-04), profil dokter (DR-08), dan pencadangan admin (AD-05).

## Dokumentasi

- [Spesifikasi kebutuhan](Software_Requirements_Specification_SRS_CampusWell_v0_2.md)
- [Spesifikasi CDS v2.2](Spesifikasi_CDS_CampusWell_v2_2.md)
- [Desain UI](DesainUI.md)
- [Urutan pengerjaan](UrutanPengerjaan.md)
