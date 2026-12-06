<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Program / kelas, mis. "Calistung", "SD Kelas 4–6". */
class Program extends Model
{
    protected $fillable = ['nama', 'spp'];

    protected $casts = ['spp' => 'integer'];

    public function siswas(): HasMany
    {
        return $this->hasMany(Siswa::class);
    }

    public function siswaAktif(): HasMany
    {
        return $this->siswas()->where('status', 'aktif')->orderBy('nama');
    }

    public function jadwals(): HasMany
    {
        return $this->hasMany(Jadwal::class);
    }
}
