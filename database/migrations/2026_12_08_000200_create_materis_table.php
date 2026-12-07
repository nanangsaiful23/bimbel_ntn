<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Materi yang sudah disampaikan per pertemuan (pengganti buku agenda kelas).
 * Diisi tentor di halaman Absensi setelah sesi selesai; 1 baris per kelas per tanggal.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('materis', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
            $table->foreignId('program_id')->constrained()->cascadeOnDelete();
            $table->text('isi');                           // mis. "Perkalian 6–10, sampai hal. 24"
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // yang mengisi
            $table->timestamps();
            $table->unique(['program_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('materis');
    }
};
