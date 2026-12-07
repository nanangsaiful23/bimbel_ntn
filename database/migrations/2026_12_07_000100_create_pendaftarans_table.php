<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Formulir pendaftaran online (pengganti formulir kertas).
 * Orang tua mengisi sendiri lewat link dari admin; setelah admin menekan "Terima",
 * datanya dipindah ke tabel siswas dan baris di sini dihapus.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pendaftarans', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->date('tanggal_lahir')->nullable();
            $table->string('sekolah')->nullable();         // asal sekolah & kelas, mis. "SDN 1 Kuncen, kelas 3"
            $table->foreignId('program_id')->nullable()->constrained()->nullOnDelete(); // kelas yang diminati
            $table->string('nama_ortu')->nullable();
            $table->string('no_wa_ortu', 20);
            $table->text('alamat')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pendaftarans');
    }
};
