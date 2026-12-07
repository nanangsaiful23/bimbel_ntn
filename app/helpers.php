<?php

/*
 | Fungsi bantu kecil yang dipakai di seluruh aplikasi.
 */

use App\Models\Jadwal;
use Illuminate\Support\Carbon;

if (! function_exists('rupiah')) {
    function rupiah(int|float|null $n): string
    {
        return 'Rp '.number_format((float) $n, 0, ',', '.');
    }
}

if (! function_exists('nama_bulan')) {
    function nama_bulan(int $bulan): string
    {
        return ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli',
            'Agustus', 'September', 'Oktober', 'November', 'Desember'][$bulan] ?? '';
    }
}

if (! function_exists('bulan_label')) {
    /** "2026-12" => "Desember 2026" */
    function bulan_label(string $bulan): string
    {
        [$y, $m] = array_map('intval', explode('-', $bulan));

        return nama_bulan($m).' '.$y;
    }
}

if (! function_exists('bulan_valid')) {
    /** Ambil "YYYY-MM" dari input; jika tidak valid pakai bulan ini. */
    function bulan_valid(?string $bulan): string
    {
        return $bulan && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan) ? $bulan : now()->format('Y-m');
    }
}

if (! function_exists('tanggal_id')) {
    /** "2026-12-06" => "6 Desember 2026" (opsional dengan nama hari) */
    function tanggal_id(Carbon|string|null $tgl, bool $denganHari = false): string
    {
        if (! $tgl) {
            return '-';
        }
        $t = $tgl instanceof Carbon ? $tgl : Carbon::parse($tgl);
        $teks = $t->day.' '.nama_bulan($t->month).' '.$t->year;

        return $denganHari ? Jadwal::HARI[$t->dayOfWeekIso].', '.$teks : $teks;
    }
}

if (! function_exists('wa_nomor')) {
    /** "0812-3456 789" => "628123456789" */
    function wa_nomor(?string $no): string
    {
        $angka = preg_replace('/\D/', '', (string) $no);
        if (str_starts_with($angka, '0')) {
            $angka = '62'.substr($angka, 1);
        } elseif (str_starts_with($angka, '8')) {
            $angka = '62'.$angka;
        }

        return $angka;
    }
}

if (! function_exists('wa_link')) {
    function wa_link(?string $no, string $pesan): string
    {
        return 'https://wa.me/'.wa_nomor($no).'?text='.rawurlencode($pesan);
    }
}

if (! function_exists('wa_bagikan')) {
    /** Link WA tanpa nomor tujuan: pengguna memilih sendiri chat/grup (mis. grup WA orang tua). */
    function wa_bagikan(string $pesan): string
    {
        return 'https://wa.me/?text='.rawurlencode($pesan);
    }
}

if (! function_exists('terbilang')) {
    /** 150000 => "seratus lima puluh ribu" (untuk kuitansi). */
    function terbilang(int $n): string
    {
        if ($n === 0) {
            return 'nol';
        }
        $kata = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];
        $eja = function (int $n) use (&$eja, $kata): string {
            return match (true) {
                $n < 12 => $kata[$n],
                $n < 20 => $eja($n - 10).' belas',
                $n < 100 => $eja(intdiv($n, 10)).' puluh '.$eja($n % 10),
                $n < 200 => 'seratus '.$eja($n - 100),
                $n < 1000 => $eja(intdiv($n, 100)).' ratus '.$eja($n % 100),
                $n < 2000 => 'seribu '.$eja($n - 1000),
                $n < 1_000_000 => $eja(intdiv($n, 1000)).' ribu '.$eja($n % 1000),
                $n < 1_000_000_000 => $eja(intdiv($n, 1_000_000)).' juta '.$eja($n % 1_000_000),
                $n < 1_000_000_000_000 => $eja(intdiv($n, 1_000_000_000)).' miliar '.$eja($n % 1_000_000_000),
                default => $eja(intdiv($n, 1_000_000_000_000)).' triliun '.$eja($n % 1_000_000_000_000),
            };
        };

        return ($n < 0 ? 'minus ' : '').trim(preg_replace('/\s+/', ' ', $eja(abs($n))));
    }
}
