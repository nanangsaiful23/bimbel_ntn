<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel inti aplikasi bimbel.
 * Satu buku manual = satu tabel utama:
 *   buku induk  -> siswas
 *   jadwal      -> jadwals
 *   absen       -> absensis
 *   SPP         -> pembayarans
 *   kas         -> kas
 *   rapor       -> rapors
 */
return new class extends Migration
{
    public function up(): void
    {
        // Pengaturan bimbel: selalu hanya 1 baris.
        Schema::create('pengaturans', function (Blueprint $table) {
            $table->id();
            // Identitas
            $table->string('nama_bimbel');
            $table->string('tagline')->nullable();
            $table->text('alamat')->nullable();
            $table->string('telepon', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('logo')->nullable();          // path di public/uploads
            // Kop & tanda tangan rapor
            $table->string('nama_pimpinan')->nullable();
            $table->string('jabatan_pimpinan')->nullable();
            $table->string('kota')->nullable();
            $table->string('ttd')->nullable();           // gambar tanda tangan / stempel
            $table->string('judul_rapor')->nullable();
            $table->json('kolom_nilai')->nullable();     // ["Pemahaman Materi", ...]
            $table->string('tahun_ajaran', 20)->nullable();
            $table->string('semester', 10)->nullable();  // Ganjil | Genap
            // WA & jam operasional
            $table->text('template_wa')->nullable();
            $table->time('jam_buka')->default('14:00');
            $table->time('jam_tutup')->default('20:00');
            $table->json('hari_buka')->nullable();       // [1..7], 1 = Senin
            $table->timestamps();
        });

        Schema::create('programs', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->unsignedInteger('spp')->default(0);   // nominal SPP default per bulan
            $table->timestamps();
        });

        Schema::create('ruangans', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->timestamps();
        });

        Schema::create('siswas', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->foreignId('program_id')->nullable()->constrained()->nullOnDelete();
            $table->string('no_wa_ortu', 20);
            $table->date('tanggal_masuk')->nullable();
            $table->string('status', 10)->default('aktif'); // aktif | keluar
            $table->text('catatan')->nullable();
            $table->timestamps();
            $table->index(['status', 'program_id']);
        });

        Schema::create('jadwals', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('hari');           // 1 = Senin ... 7 = Minggu
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->foreignId('program_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // tentor
            $table->foreignId('ruangan_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->index(['hari', 'jam_mulai']);
        });

        Schema::create('absensis', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
            $table->foreignId('program_id')->constrained()->cascadeOnDelete();
            $table->foreignId('siswa_id')->constrained()->cascadeOnDelete();
            $table->string('status', 10);                  // hadir | izin | alpa
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // yang mengisi
            $table->timestamps();
            $table->unique(['tanggal', 'program_id', 'siswa_id']);
            $table->index(['siswa_id', 'tanggal']);
        });

        Schema::create('pembayarans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained()->cascadeOnDelete();
            $table->char('bulan', 7);                      // "2026-12"
            $table->unsignedInteger('nominal');
            $table->date('tanggal_bayar');
            $table->string('keterangan')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->unique(['siswa_id', 'bulan']);
            $table->index('bulan');
        });

        Schema::create('kas', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
            $table->string('jenis', 6);                    // masuk | keluar
            $table->string('kategori', 50);
            $table->string('keterangan')->nullable();
            $table->unsignedBigInteger('nominal');
            // Terisi jika baris ini dibuat otomatis dari pembayaran SPP.
            $table->foreignId('pembayaran_id')->nullable()->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->index(['tanggal', 'jenis']);
        });

        Schema::create('rapors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained()->cascadeOnDelete();
            $table->string('tahun_ajaran', 20);
            $table->string('semester', 10);
            $table->foreignId('program_id')->nullable()->constrained()->nullOnDelete();
            $table->json('nilai')->nullable();             // {"Pemahaman Materi": 85, ...}
            $table->text('catatan')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->unique(['siswa_id', 'tahun_ajaran', 'semester']);
        });
    }

    public function down(): void
    {
        foreach (['rapors', 'kas', 'pembayarans', 'absensis', 'jadwals', 'siswas', 'ruangans', 'programs', 'pengaturans'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
