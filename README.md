# Sistem Informasi Bimbel

Aplikasi pengganti buku-buku manual bimbel: **satu buku = satu menu**.
Dibuat dengan Laravel 13 + MySQL, tampilan ramah HP, tanpa proses build (tidak perlu npm).

Nama bimbel, logo, kop rapor, tanda tangan, daftar kelas, ruangan, tentor, SPP,
dan template pesan WA semuanya diatur di menu **Pengaturan** — tidak ada yang tertulis di kode,
sehingga aplikasi bisa dipakai bimbel lain cukup dengan mengganti pengaturan.

## Menu

| Menu | Pengganti buku | Isi |
|---|---|---|
| Data Siswa | Buku induk | Nama, kelas, no. WA ortu, tanggal masuk, status. Import dari Excel. Formulir pendaftaran online (`/daftar`) yang diisi sendiri oleh orang tua, admin tinggal menekan **Terima**. |
| Jadwal | Papan jadwal | Tabel hari × jam, peringatan bentrok tentor/ruangan, rekap jam mengajar & pemakaian ruangan. |
| Absensi | Buku absen & agenda kelas | Kelas hari ini muncul otomatis; tentor tinggal centang yang hadir lalu mencatat **materi yang sudah disampaikan** (bisa dikirim ke grup WA ortu). Rekap bulanan beserta daftar materi. |
| Bayar SPP | Buku SPP & kuitansi | Catat pembayaran, daftar "belum bayar", tombol **Kirim WA tagihan**. Setiap pembayaran punya **kuitansi** (bisa dicetak, link-nya dikirim ke WA ortu). Otomatis masuk Kas. |
| Kas | Buku kas | Uang masuk & keluar, saldo otomatis. |
| Rapor | Buku rapor | Isi nilai per kelas, cetak 1 PDF (1 halaman A4 per siswa), kirim link rapor ke WA ortu. |

**Peran:** Admin/pemilik → semua menu. Tentor → jadwal miliknya, absensi, dan isi nilai kelas yang ia ajar.

## Kebutuhan

- PHP 8.2+ dengan ekstensi `pdo_mysql`, `gd`, `zip`, `mbstring`, `fileinfo`
- Composer
- MySQL / MariaDB (mis. dari XAMPP)

## Memasang pertama kali (komputer lokal)

```bash
composer install
cp .env.example .env          # lalu sesuaikan DB_DATABASE, DB_USERNAME, DB_PASSWORD
php artisan key:generate
```

Buat database kosong (mis. `bimbel`) di phpMyAdmin, lalu pilih salah satu:

**A. Coba dengan data contoh (dummy)**

```bash
php artisan demo:reset
php artisan serve
```

Buka http://localhost:8000 dan masuk dengan:

| Peran | Email | Kata sandi |
|---|---|---|
| Admin | `admin@bimbel.test` | `admin123` |
| Tentor | `tentor@bimbel.test` | `tentor123` |

**B. Mulai dengan data asli (kosong)**

```bash
php artisan migrate
php artisan bimbel:admin       # membuat akun admin pertama
php artisan serve
```

Setelah masuk, isi menu **Pengaturan** (identitas, kelas & SPP, ruangan, tentor, rapor).

## Deploy ke server

1. Arahkan *document root* domain ke folder **`public/`** (bukan ke folder proyek).
2. Di server (butuh PHP 8.2+, Composer, MySQL):

   ```bash
   git clone <alamat-repo> bimbel && cd bimbel
   composer install --no-dev --optimize-autoloader
   cp .env.example .env
   ```

3. Edit `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://domain-anda`,
   serta `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` sesuai database di server.
4. Lanjutkan:

   ```bash
   php artisan key:generate
   php artisan migrate --force
   php artisan bimbel:admin            # atau: php artisan demo:reset --paksa  (untuk uji coba)
   php artisan config:cache && php artisan route:cache && php artisan view:cache
   ```

5. Pastikan folder `storage/`, `bootstrap/cache/`, dan `public/uploads/` bisa ditulis oleh web server
   (mis. `chmod -R 775 storage bootstrap/cache public/uploads`).

6. Aktifkan pembaruan otomatis (cukup sekali):

   ```bash
   git config core.hooksPath .githooks
   ```

**Update berikutnya cukup `git pull`.** Setelah pull membawa perubahan, skrip `.githooks/post-merge`
otomatis menjalankan `composer install` (hanya bila `composer.lock` berubah), `php artisan migrate --force`,
dan `php artisan optimize`. Skrip memakai PHP 8.4 cPanel (`/opt/cpanel/ea-php84/root/usr/bin/php`) bila ada;
di server lain atur sendiri, mis. `PHP_BIN=/usr/bin/php8.4 git pull`.
Bila hook belum diaktifkan, jalankan manual: `composer install --no-dev -o && php artisan migrate --force && php artisan optimize`.

## Data contoh

`php artisan demo:reset` **menghapus semua data** lalu mengisi ulang data contoh yang terlihat seperti
bimbel yang sudah berjalan ±3 bulan (semua tanggal dihitung dari hari ini):

- Pengaturan bimbel contoh ("Bimbel Cahaya Ilmu") dengan logo & tanda tangan contoh
- 5 kelas, 3 ruangan, 5 tentor, 60 siswa (56 aktif, 4 keluar, beberapa siswa baru)
- Jadwal mingguan lengkap, termasuk **2 jadwal bentrok** (1 tentor bentrok, 1 ruangan bentrok)
- Absensi 3 bulan terakhir (hadir / izin / alpa)
- Pembayaran SPP 3 bulan terakhir — sebagian siswa sengaja **belum bayar bulan ini**
- Transaksi kas: saldo awal, sewa, listrik, air, internet, ATK, fotokopi, honor, dll.
- Nilai rapor semester aktif untuk semua siswa aktif

Tanpa pertanyaan konfirmasi: `php artisan demo:reset --paksa`.

## Perintah lain

```bash
php artisan test               # menjalankan tes otomatis (memakai database terpisah: bimbel_test)
php artisan bimbel:admin       # menambah akun admin
```

Sebelum `php artisan test`, buat database kosong `bimbel_test` (lihat `phpunit.xml`).

## Catatan

- **Kirim WA** memakai link `wa.me` — membuka WhatsApp di HP/PC dengan pesan yang sudah jadi; tidak perlu API berbayar.
- **Kirim rapor ke WA** mengirim *link* unduhan PDF (link bertanda tangan digital, tidak bisa ditebak).
  Link ini hanya bisa dibuka orang tua bila aplikasi sudah di-hosting/online dan `APP_URL` di `.env` diisi alamat situsnya.
- Logo & tanda tangan tersimpan di `public/uploads/` — ikut dicadangkan saat backup.
- Siswa yang berhenti sebaiknya diubah statusnya menjadi **Keluar**, bukan dihapus, agar riwayatnya tetap ada.

## Peta kode (untuk pengembang)

| Bagian | Lokasi |
|---|---|
| Tabel database | `database/migrations/2026_12_06_000100_create_bimbel_tables.php` |
| Model & aturan (bentrok jadwal, SPP → Kas, predikat nilai) | `app/Models/` |
| Halaman per menu | `app/Http/Controllers/` + `resources/views/<menu>/` |
| Pengaturan bimbel | `app/Models/Pengaturan.php`, `app/Http/Controllers/Pengaturan/` |
| Template PDF rapor (layout A4 terkunci) | `resources/views/rapor/pdf.blade.php` |
| Tampilan (CSS) & interaksi (JS) | `public/css/app.css`, `public/js/app.js` |
| Fungsi bantu (`rupiah()`, `wa_link()`, `bulan_label()`, …) | `app/helpers.php` |
| Data contoh | `database/seeders/DemoSeeder.php` |
| Perintah `demo:reset`, `bimbel:admin` | `routes/console.php` |
| Tes otomatis | `tests/Feature/AlurUtamaTest.php` |

Fitur yang sengaja **belum** dibuat (ditambahkan bila diminta pengguna): honor tentor, portal ortu,
notifikasi kedatangan/kepulangan, kelas pengganti, poin/reward anak, multi-cabang.
