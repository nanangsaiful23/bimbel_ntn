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

    /** "16:30" => 990 (menit sejak 00:00) */
    public static function keMenit(string $jam): int
    {
        [$h, $m] = array_map('intval', explode(':', substr($jam, 0, 5)));

        return $h * 60 + $m;
    }

    /**
     * Posisi tiap jadwal di tampilan garis waktu (kalender mingguan).
     * Kelas yang jamnya beririsan di hari yang sama diletakkan berdampingan,
     * sehingga bentrok terlihat sejajar. Hasil: [hari => [[jadwal, atas%, tinggi%, kiri%, lebar%], ...]].
     */
    public static function tataLetak(Collection $jadwals, int $menitAwal, int $menitAkhir): array
    {
        $total = max(1, $menitAkhir - $menitAwal);
        $hasil = [];

        foreach ($jadwals->groupBy('hari') as $hari => $daftar) {
            // 1. Kelompokkan jadwal yang saling beririsan (berantai).
            $kelompok = [];
            $sekarang = [];
            $batas = '';
            foreach ($daftar->sortBy(fn ($j) => $j->mulai().$j->selesai())->values() as $j) {
                if ($sekarang && $j->mulai() >= $batas) {
                    $kelompok[] = $sekarang;
                    $sekarang = [];
                    $batas = '';
                }
                $sekarang[] = $j;
                $batas = max($batas, $j->selesai());
            }
            if ($sekarang) {
                $kelompok[] = $sekarang;
            }

            // 2. Dalam satu kelompok, bagi ke lajur berdampingan.
            foreach ($kelompok as $grup) {
                $lajur = [];   // nomor lajur => jam selesai terakhir di lajur itu
                $posisi = [];
                foreach ($grup as $j) {
                    $l = 0;
                    while (isset($lajur[$l]) && $lajur[$l] > $j->mulai()) {
                        $l++;
                    }
                    $lajur[$l] = $j->selesai();
                    $posisi[] = [$j, $l];
                }
                $jumlahLajur = count($lajur);
                foreach ($posisi as [$j, $l]) {
                    $hasil[$hari][] = [
                        'jadwal' => $j,
                        'atas' => round((self::keMenit($j->mulai()) - $menitAwal) / $total * 100, 3),
                        'tinggi' => round($j->durasiMenit() / $total * 100, 3),
                        'kiri' => round($l / $jumlahLajur * 100, 3),
                        'lebar' => round(100 / $jumlahLajur, 3),
                    ];
                }
            }
        }

        return $hasil;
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
