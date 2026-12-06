<?php

use App\Models\Pengaturan;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

/*
 | Perintah khusus aplikasi bimbel.
 |   php artisan demo:reset      Hapus SEMUA data lalu isi ulang data contoh
 |   php artisan bimbel:admin    Buat akun admin baru (untuk pemakaian sungguhan)
 */

Artisan::command('demo:reset {--paksa : Lewati pertanyaan konfirmasi}', function () {
    if (! $this->option('paksa') && ! $this->confirm('Semua data di database akan DIHAPUS lalu diisi data contoh. Lanjutkan?', app()->environment('local'))) {
        return 1;
    }

    // Hapus gambar hasil unggahan (logo, tanda tangan) kecuali penanda folder.
    foreach (File::files(public_path('uploads')) as $f) {
        if ($f->getFilename() !== '.gitkeep') {
            File::delete($f->getPathname());
        }
    }

    $this->info('Menghapus data & membuat ulang tabel…');
    $this->call('migrate:fresh', ['--force' => true]);
    $this->info('Mengisi data contoh…');
    $this->call('db:seed', ['--class' => DemoSeeder::class, '--force' => true]);
    Pengaturan::lupakanCache();

    $this->newLine();
    $this->info('Selesai! Silakan masuk dengan:');
    $this->table(['Peran', 'Email', 'Kata sandi'], [
        ['Admin', DemoSeeder::ADMIN_EMAIL, DemoSeeder::ADMIN_PASSWORD],
        ['Tentor', DemoSeeder::TENTOR_EMAIL, DemoSeeder::TENTOR_PASSWORD],
    ]);

    return 0;
})->purpose('Hapus semua data lalu isi ulang data contoh (dummy)');

Artisan::command('bimbel:admin', function () {
    $nama = $this->ask('Nama admin');
    $email = $this->ask('Email untuk masuk');
    if (! filter_var($email, FILTER_VALIDATE_EMAIL) || User::where('email', $email)->exists()) {
        $this->error('Email tidak valid atau sudah dipakai.');

        return 1;
    }
    $sandi = $this->secret('Kata sandi (min. 6 huruf)');
    if (strlen((string) $sandi) < 6) {
        $this->error('Kata sandi terlalu pendek.');

        return 1;
    }
    User::create(['name' => $nama, 'email' => $email, 'password' => $sandi, 'role' => 'admin', 'aktif' => true]);
    $this->info("Admin {$nama} berhasil dibuat. Silakan masuk lalu lengkapi menu Pengaturan.");

    return 0;
})->purpose('Buat akun admin baru');
