<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Pengaturan bimbel (selalu 1 baris). Semua nama, logo, kop rapor, template WA
 * diambil dari sini, sehingga aplikasi bisa dipakai bimbel lain tanpa ubah kode.
 */
class Pengaturan extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'kolom_nilai' => 'array',
        'hari_buka' => 'array',
    ];

    private static ?Pengaturan $cache = null;

    public const TEMPLATE_WA_BAWAAN = "Yth. Bapak/Ibu wali dari *{nama_siswa}*,\n\n"
        ."Kami informasikan bahwa SPP bulan *{bulan}* sebesar *{nominal}* belum kami terima.\n"
        ."Mohon dapat dibayarkan. Abaikan pesan ini bila sudah membayar.\n\n"
        ."Terima kasih.\n{nama_bimbel}";

    public static function aktif(): self
    {
        return static::$cache ??= static::query()->first() ?? static::create(static::bawaan());
    }

    public static function lupakanCache(): void
    {
        static::$cache = null;
    }

    public static function bawaan(): array
    {
        $now = now();
        $tahun = $now->month >= 7 ? $now->year : $now->year - 1;

        return [
            'nama_bimbel' => 'Nama Bimbel',
            'jabatan_pimpinan' => 'Pimpinan',
            'judul_rapor' => 'Laporan Perkembangan Belajar',
            'kolom_nilai' => ['Pemahaman Materi', 'Latihan Soal', 'Keaktifan', 'Kedisiplinan', 'Sikap'],
            'tahun_ajaran' => $tahun.'/'.($tahun + 1),
            'semester' => $now->month >= 7 ? 'Ganjil' : 'Genap',
            'template_wa' => self::TEMPLATE_WA_BAWAAN,
            'jam_buka' => '14:00',
            'jam_tutup' => '20:00',
            'hari_buka' => [1, 2, 3, 4, 5, 6],
        ];
    }

    public function kolomNilai(): array
    {
        return array_values(array_filter($this->kolom_nilai ?? []));
    }

    public function hariBuka(): array
    {
        $hari = array_map('intval', $this->hari_buka ?? [1, 2, 3, 4, 5, 6]);
        sort($hari);

        return $hari;
    }

    /** Lama buka per hari, dalam menit. */
    public function menitBukaPerHari(): int
    {
        $buka = Carbon::parse($this->jam_buka);
        $tutup = Carbon::parse($this->jam_tutup);

        return max(0, (int) $buka->diffInMinutes($tutup, false));
    }

    public function urlBerkas(?string $path): ?string
    {
        return $path ? asset('uploads/'.$path).'?v='.$this->updated_at?->timestamp : null;
    }

    /** Untuk PDF: gambar dibenamkan sebagai data URI agar tidak perlu akses jaringan. */
    public function dataUri(?string $path): ?string
    {
        if (! $path || ! is_file($file = public_path('uploads/'.$path))) {
            return null;
        }
        // getimagesize() bawaan PHP; tidak butuh ekstensi fileinfo yang sering mati di hosting.
        $mime = @getimagesize($file)['mime'] ?? 'image/png';

        return 'data:'.$mime.';base64,'.base64_encode(file_get_contents($file));
    }

    public function pesanTagihan(string $namaSiswa, string $bulan, int $nominal): string
    {
        return strtr($this->template_wa ?: self::TEMPLATE_WA_BAWAAN, [
            '{nama_siswa}' => $namaSiswa,
            '{bulan}' => bulan_label($bulan),
            '{nominal}' => rupiah($nominal),
            '{nama_bimbel}' => $this->nama_bimbel,
        ]);
    }

    /**
     * Rentang tanggal semester aktif, dipakai untuk rekap kehadiran di rapor.
     * Ganjil: Juli–Desember tahun pertama. Genap: Januari–Juni tahun kedua.
     */
    public function periodeSemester(): array
    {
        $awal = (int) substr((string) $this->tahun_ajaran, 0, 4) ?: now()->year;
        if (strtolower((string) $this->semester) === 'genap') {
            return [Carbon::create($awal + 1, 1, 1), Carbon::create($awal + 1, 6, 30)];
        }

        return [Carbon::create($awal, 7, 1), Carbon::create($awal, 12, 31)];
    }
}
