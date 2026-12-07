<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/** Calon siswa yang mengisi formulir pendaftaran online, menunggu diterima admin. */
class Pendaftaran extends Model
{
    protected $fillable = ['nama', 'tanggal_lahir', 'sekolah', 'program_id', 'nama_ortu', 'no_wa_ortu', 'alamat', 'catatan'];

    protected $casts = ['tanggal_lahir' => 'date'];

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    /** Info tambahan yang tidak punya kolom di data siswa, digabung ke catatan siswa. */
    public function catatanSiswa(): ?string
    {
        $baris = array_filter([
            $this->nama_ortu ? 'Orang tua: '.$this->nama_ortu : null,
            $this->tanggal_lahir ? 'Lahir: '.tanggal_id($this->tanggal_lahir) : null,
            $this->sekolah ? 'Sekolah: '.$this->sekolah : null,
            $this->alamat ? 'Alamat: '.$this->alamat : null,
            $this->catatan ? 'Catatan: '.$this->catatan : null,
        ]);

        return $baris ? Str::limit(implode("\n", $baris), 499, '…') : null;
    }
}
