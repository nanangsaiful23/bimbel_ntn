<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Rapor extends Model
{
    protected $fillable = ['siswa_id', 'tahun_ajaran', 'semester', 'program_id', 'nilai', 'catatan', 'user_id'];

    protected $casts = ['nilai' => 'array'];

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public static function predikat(?int $nilai): string
    {
        return match (true) {
            $nilai === null => '-',
            $nilai >= 90 => 'A',
            $nilai >= 80 => 'B',
            $nilai >= 70 => 'C',
            default => 'D',
        };
    }

    public static function keteranganPredikat(string $predikat): string
    {
        return ['A' => 'Sangat Baik', 'B' => 'Baik', 'C' => 'Cukup', 'D' => 'Perlu Bimbingan'][$predikat] ?? '-';
    }
}
