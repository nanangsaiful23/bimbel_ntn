<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Siswa extends Model
{
    protected $fillable = ['nama', 'program_id', 'no_wa_ortu', 'tanggal_masuk', 'status', 'catatan'];

    protected $casts = ['tanggal_masuk' => 'date'];

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function pembayarans(): HasMany
    {
        return $this->hasMany(Pembayaran::class);
    }

    public function absensis(): HasMany
    {
        return $this->hasMany(Absensi::class);
    }

    public function rapors(): HasMany
    {
        return $this->hasMany(Rapor::class);
    }

    public function scopeAktif(Builder $q): Builder
    {
        return $q->where('status', 'aktif');
    }

    /** Siswa aktif yang belum bayar SPP untuk bulan "YYYY-MM". */
    public function scopeBelumBayar(Builder $q, string $bulan): Builder
    {
        $akhirBulan = Carbon::createFromFormat('Y-m-d', $bulan.'-01')->endOfMonth();

        return $q->aktif()
            ->where(fn ($w) => $w->whereNull('tanggal_masuk')->orWhere('tanggal_masuk', '<=', $akhirBulan))
            ->whereDoesntHave('pembayarans', fn ($p) => $p->where('bulan', $bulan));
    }

    public function nominalSpp(): int
    {
        return (int) ($this->program?->spp ?? 0);
    }
}
