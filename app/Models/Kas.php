<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Kas extends Model
{
    protected $table = 'kas';

    public const KATEGORI_MASUK = ['SPP', 'Pendaftaran', 'Penjualan Buku/Modul', 'Saldo Awal', 'Lainnya'];

    public const KATEGORI_KELUAR = ['Sewa Tempat', 'Listrik', 'Air', 'Internet', 'ATK', 'Fotokopi/Modul', 'Honor Tentor', 'Kebersihan', 'Perawatan', 'Lainnya'];

    protected $fillable = ['tanggal', 'jenis', 'kategori', 'keterangan', 'nominal', 'pembayaran_id', 'user_id'];

    protected $casts = ['tanggal' => 'date', 'nominal' => 'integer'];

    public function pembayaran(): BelongsTo
    {
        return $this->belongsTo(Pembayaran::class);
    }

    public function dariSpp(): bool
    {
        return $this->pembayaran_id !== null;
    }

    /** Saldo (masuk - keluar) sebelum tanggal tertentu. */
    public static function saldoSebelum(string $tanggal): int
    {
        return (int) static::query()->where('tanggal', '<', $tanggal)
            ->selectRaw("COALESCE(SUM(CASE WHEN jenis = 'masuk' THEN nominal ELSE -nominal END), 0) AS saldo")
            ->value('saldo');
    }

    public static function saldoTotal(): int
    {
        return (int) static::query()
            ->selectRaw("COALESCE(SUM(CASE WHEN jenis = 'masuk' THEN nominal ELSE -nominal END), 0) AS saldo")
            ->value('saldo');
    }
}
