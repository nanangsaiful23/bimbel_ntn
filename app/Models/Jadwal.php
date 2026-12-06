<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class Jadwal extends Model
{
    public const HARI = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

    protected $fillable = ['hari', 'jam_mulai', 'jam_selesai', 'program_id', 'user_id', 'ruangan_id'];

    protected $casts = ['hari' => 'integer'];

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function tentor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function ruangan(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class);
    }

    public function namaHari(): string
    {
        return self::HARI[$this->hari] ?? '-';
    }

    public function mulai(): string
    {
        return substr((string) $this->jam_mulai, 0, 5);
    }

    public function selesai(): string
    {
        return substr((string) $this->jam_selesai, 0, 5);
    }

    public function jam(): string
    {
        return $this->mulai().'–'.$this->selesai();
    }

    public function durasiMenit(): int
    {
        [$h1, $m1] = array_map('intval', explode(':', $this->mulai()));
        [$h2, $m2] = array_map('intval', explode(':', $this->selesai()));

        return max(0, ($h2 * 60 + $m2) - ($h1 * 60 + $m1));
    }

    /** Dua jadwal bertabrakan waktunya (hari sama & jam beririsan). */
    public function beririsan(Jadwal $lain): bool
    {
        return $this->hari === $lain->hari
            && $this->mulai() < $lain->selesai()
            && $lain->mulai() < $this->selesai();
    }

    /**
     * Daftar pesan bentrok jadwal ini terhadap jadwal lain:
     * tentor yang sama atau ruangan yang sama pada jam yang beririsan.
     */
    public function pesanBentrok(Collection $semua): array
    {
        $pesan = [];
        foreach ($semua as $lain) {
            if ($lain->id === $this->id || ! $this->beririsan($lain)) {
                continue;
            }
            if ($this->user_id && $this->user_id === $lain->user_id) {
                $pesan[] = 'Tentor '.$this->tentor?->name.' juga mengajar '.$lain->program?->nama.' ('.$lain->jam().')';
            }
            if ($this->ruangan_id && $this->ruangan_id === $lain->ruangan_id) {
                $pesan[] = $this->ruangan?->nama.' juga dipakai '.$lain->program?->nama.' ('.$lain->jam().')';
            }
        }

        return $pesan;
    }

    /** Peta id jadwal => pesan bentrok, untuk semua jadwal sekaligus. */
    public static function petaBentrok(Collection $semua): array
    {
        $peta = [];
        foreach ($semua as $j) {
            if ($pesan = $j->pesanBentrok($semua)) {
                $peta[$j->id] = $pesan;
            }
        }

        return $peta;
    }
}
