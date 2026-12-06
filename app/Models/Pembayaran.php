<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Pembayaran SPP. Setiap pembayaran otomatis punya 1 baris pemasukan di Kas
 * (dibuat, diubah, dan dihapus bersama pembayarannya).
 */
class Pembayaran extends Model
{
    protected $fillable = ['siswa_id', 'bulan', 'nominal', 'tanggal_bayar', 'keterangan', 'user_id'];

    protected $casts = ['tanggal_bayar' => 'date', 'nominal' => 'integer'];

    protected static function booted(): void
    {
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

    public function kas(): HasOne
    {
        return $this->hasOne(Kas::class);
    }
}
