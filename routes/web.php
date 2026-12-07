<?php

use App\Http\Controllers\AbsensiController;
use App\Http\Controllers\AkunController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\JadwalController;
use App\Http\Controllers\KasController;
use App\Http\Controllers\PembayaranController;
use App\Http\Controllers\PendaftaranController;
use App\Http\Controllers\Pengaturan\PengaturanController;
use App\Http\Controllers\Pengaturan\ProgramController;
use App\Http\Controllers\Pengaturan\RuanganController;
use App\Http\Controllers\Pengaturan\TentorController;
use App\Http\Controllers\RaporController;
use App\Http\Controllers\SiswaController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'form'])->name('login');
    Route::post('/masuk', [AuthController::class, 'masuk'])->middleware('throttle:10,1');
});

// Link rapor yang dikirim ke WA orang tua (bertanda tangan digital, tanpa login).
Route::get('/r/{siswa}', [RaporController::class, 'unduhPublik'])->name('rapor.publik')->middleware('signed');
// Link kuitansi SPP yang dikirim ke WA orang tua (juga bertanda tangan digital).
Route::get('/k/{nomor}', [PembayaranController::class, 'kuitansiPublik'])->name('kuitansi.publik')->middleware('signed');

// Formulir pendaftaran online: link dibagikan admin, diisi orang tua tanpa login.
Route::get('/daftar', [PendaftaranController::class, 'form'])->name('daftar');
Route::post('/daftar', [PendaftaranController::class, 'kirim'])->middleware('throttle:5,1');
Route::get('/daftar/terkirim', [PendaftaranController::class, 'terkirim'])->name('daftar.terkirim');

Route::middleware('auth')->group(function () {
    Route::post('/keluar', [AuthController::class, 'keluar'])->name('logout');
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('/akun', [AkunController::class, 'edit'])->name('akun');
    Route::put('/akun', [AkunController::class, 'update']);

    // ---- Menu untuk admin & tentor ----
    Route::get('/jadwal', [JadwalController::class, 'index'])->name('jadwal.index');

    Route::get('/absensi', [AbsensiController::class, 'index'])->name('absensi.index');
    Route::get('/absensi/{program}', [AbsensiController::class, 'isi'])->name('absensi.isi');
    Route::post('/absensi/{program}', [AbsensiController::class, 'simpan'])->name('absensi.simpan');
    Route::get('/absensi/{program}/rekap', [AbsensiController::class, 'rekap'])->name('absensi.rekap');

    Route::get('/rapor', [RaporController::class, 'index'])->name('rapor.index');
    Route::get('/rapor/{program}/nilai', [RaporController::class, 'nilai'])->name('rapor.nilai');
    Route::post('/rapor/{program}/nilai', [RaporController::class, 'simpanNilai'])->name('rapor.simpan');
    Route::get('/rapor/{program}/cetak', [RaporController::class, 'cetakKelas'])->name('rapor.cetak');
    Route::get('/rapor/siswa/{siswa}', [RaporController::class, 'cetakSiswa'])->name('rapor.siswa');

    // ---- Menu khusus admin/pemilik ----
    Route::middleware('admin')->group(function () {
        Route::get('/siswa/pendaftar', [PendaftaranController::class, 'index'])->name('pendaftar.index');
        Route::get('/siswa/pendaftar/{pendaftaran}', [PendaftaranController::class, 'show'])->name('pendaftar.show');
        Route::post('/siswa/pendaftar/{pendaftaran}', [PendaftaranController::class, 'terima'])->name('pendaftar.terima');
        Route::delete('/siswa/pendaftar/{pendaftaran}', [PendaftaranController::class, 'destroy'])->name('pendaftar.destroy');
        Route::get('/siswa/import', [SiswaController::class, 'importForm'])->name('siswa.import');
        Route::post('/siswa/import', [SiswaController::class, 'import']);
        Route::get('/siswa/import/contoh', [SiswaController::class, 'contohExcel'])->name('siswa.contoh');
        Route::resource('siswa', SiswaController::class)->except('show')->parameters(['siswa' => 'siswa']);

        Route::get('/jadwal/rekap', [JadwalController::class, 'rekap'])->name('jadwal.rekap');
        Route::resource('jadwal', JadwalController::class)->except(['index', 'show']);

        Route::get('/spp', [PembayaranController::class, 'index'])->name('spp.index');
        Route::get('/spp/bayar', [PembayaranController::class, 'create'])->name('spp.create');
        Route::post('/spp', [PembayaranController::class, 'store'])->name('spp.store');
        Route::get('/spp/kuitansi/{nomor}', [PembayaranController::class, 'kuitansi'])->name('spp.kuitansi');
        Route::delete('/spp/{pembayaran}', [PembayaranController::class, 'destroy'])->name('spp.destroy');

        Route::resource('kas', KasController::class)->except('show')->parameters(['kas' => 'kas']);

        Route::prefix('pengaturan')->name('pengaturan.')->group(function () {
            Route::get('/', [PengaturanController::class, 'index'])->name('index');
            Route::resource('program', ProgramController::class)->except(['show', 'create']);
            Route::resource('ruangan', RuanganController::class)->except(['show', 'create']);
            Route::resource('tentor', TentorController::class)->except('show')->parameters(['tentor' => 'user']);
            Route::get('/{bagian}', [PengaturanController::class, 'edit'])->name('edit')
                ->whereIn('bagian', PengaturanController::BAGIAN);
            Route::put('/{bagian}', [PengaturanController::class, 'update'])->name('update')
                ->whereIn('bagian', PengaturanController::BAGIAN);
        });
    });
});
