# Sistem Informasi Bimbel — catatan untuk agen

Laravel 13 + MySQL (XAMPP lokal: root tanpa sandi, database `bimbel`, tes memakai `bimbel_test`).
Blade + CSS/JS biasa di `public/` — tidak ada build step (jangan menambah Vite/Tailwind tanpa diminta).

Prinsip produk: SEDERHANA. Satu buku manual = satu menu. Bahasa sehari-hari ("Bayar SPP", bukan "Transaksi"),
mobile-first, tombol besar. Semua istilah di kode & UI berbahasa Indonesia.

Aturan penting:
- Jangan hardcode nama/logo/teks bimbel apa pun; ambil dari `Pengaturan::aktif()` (di view tersedia sebagai `$bimbel`).
- Pembayaran SPP selalu punya 1 baris Kas (event di `app/Models/Pembayaran.php`); jangan buat Kas SPP manual.
- Fitur yang ditunda (jangan dibuat tanpa diminta): honor tentor, portal ortu, notifikasi kedatangan,
  kelas pengganti, poin/reward, multi-cabang.

Perintah: `php artisan demo:reset --paksa` (isi ulang data contoh), `php artisan test`, `vendor/bin/pint`.
