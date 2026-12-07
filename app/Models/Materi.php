<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Materi yang sudah disampaikan pada satu pertemuan (1 kelas, 1 tanggal).
 * Diisi tentor bersama absensi setelah sesi selesai, lalu bisa dibagikan ke grup WA orang tua.
 */
class Materi extends Model
{
    protected $fillable = ['tanggal', 'program_id', 'isi', 'user_id'];

    protected $casts = ['tanggal' => 'date'];

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function pengisi(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function pesanWa(): string
    {
        $this->loadMissing('program');

        return "Yth. Bapak/Ibu wali siswa kelas *{$this->program->nama}*,\n\n"
            .'Materi yang sudah disampaikan pada pertemuan *'.tanggal_id($this->tanggal, true)."*:\n"
            ."{$this->isi}\n\n"
            ."Mohon didampingi saat mengulang pelajaran di rumah. Terima kasih.\n".Pengaturan::aktif()->nama_bimbel;
    }

    /** Tanpa nomor tujuan: tentor/admin memilih sendiri grup WA orang tua kelas ini. */
    public function linkWa(): string
    {
        return wa_bagikan($this->pesanWa());
    }
}
