<?php

namespace App\Models;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\URL;

/**
 * Kuitansi SPP (bukan tabel sendiri): semua pembayaran dengan no_kuitansi yang sama.
 * Bayar beberapa bulan sekaligus = 1 kuitansi.
 */
class Kuitansi
{
    /** @param  Collection<int, Pembayaran>  $pembayaran */
    public function __construct(public readonly string $nomor, public readonly Collection $pembayaran) {}

    public static function cari(string $nomor): ?self
    {
        $pembayaran = Pembayaran::with(['siswa.program', 'pencatat'])
            ->where('no_kuitansi', $nomor)->orderBy('bulan')->get();

        return $pembayaran->isEmpty() ? null : new self($nomor, $pembayaran);
    }

    public function siswa(): Siswa
    {
        return $this->pembayaran->first()->siswa;
    }

    public function tanggal(): Carbon
    {
        return $this->pembayaran->first()->tanggal_bayar;
    }

    public function total(): int
    {
        return (int) $this->pembayaran->sum('nominal');
    }

    /** "Desember 2026, Januari 2027" */
    public function daftarBulan(): string
    {
        return $this->pembayaran->map(fn ($p) => bulan_label($p->bulan))->implode(', ');
    }

    public function keterangan(): ?string
    {
        return $this->pembayaran->pluck('keterangan')->filter()->unique()->implode('; ') ?: null;
    }

    public function penerima(): string
    {
        return $this->pembayaran->first()->pencatat?->name ?? 'Admin';
    }

    /** Link untuk orang tua: bertanda tangan digital, bisa dibuka tanpa login, tidak bisa diubah-ubah. */
    public function linkPublik(): string
    {
        return URL::signedRoute('kuitansi.publik', ['nomor' => $this->nomor]);
    }

    public function linkWa(): string
    {
        $bimbel = Pengaturan::aktif();
        $pesan = "Yth. Bapak/Ibu wali dari *{$this->siswa()->nama}*,\n\n"
            .'Pembayaran SPP bulan *'.$this->daftarBulan().'* sebesar *'.rupiah($this->total()).'* '
            .'sudah kami terima pada '.tanggal_id($this->tanggal()).".\n\n"
            ."Kuitansi pembayaran (no. {$this->nomor}) bisa dilihat dan disimpan di sini:\n{$this->linkPublik()}\n\n"
            ."Terima kasih.\n{$bimbel->nama_bimbel}";

        return wa_link($this->siswa()->no_wa_ortu, $pesan);
    }
}
