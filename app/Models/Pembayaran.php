<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Pembayaran SPP. Setiap pembayaran otomatis punya 1 baris pemasukan di Kas
 * (dibuat, diubah, dan dihapus bersama pembayarannya) dan nomor kuitansi.
 */
class Pembayaran extends Model
{
    protected $fillable = ['siswa_id', 'bulan', 'nominal', 'tanggal_bayar', 'keterangan', 'no_kuitansi', 'user_id'];

    protected $casts = ['tanggal_bayar' => 'date', 'nominal' => 'integer'];

    protected static function booted(): void
    {
        // Tanpa nomor kuitansi = pembayaran pertama dari satu transaksi; nomornya dari id.
        // Bulan-bulan berikutnya di transaksi yang sama memakai nomor ini (lihat PembayaranController).
        static::created(function (Pembayaran $p) {
            if (! $p->no_kuitansi) {
                $p->forceFill(['no_kuitansi' => 'KW-'.str_pad((string) $p->id, 5, '0', STR_PAD_LEFT)])->saveQuietly();
            }
        });

        static::saved(function (Pembayaran $p) {
            $p->loadMissing('siswa');
            Kas::updateOrCreate(['pembayaran_id' => $p->id], [
                'tanggal' => $p->tanggal_bayar,
                'jenis' => 'masuk',
                'kategori' => 'SPP',
                'keterangan' => 'SPP '.$p->siswa?->nama.' – '.bulan_label($p->bulan),
                'nominal' => $p->nominal,
                'user_id' => $p->user_id,
            ]);
        });

        static::deleting(fn (Pembayaran $p) => $p->kas()->delete());
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }

    /** Admin yang menerima/mencatat pembayaran. */
    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function kas(): HasOne
    {
        return $this->hasOne(Kas::class);
    }
}
