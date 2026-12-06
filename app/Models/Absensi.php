<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Absensi extends Model
{
    public const STATUS = ['hadir' => 'Hadir', 'izin' => 'Izin', 'alpa' => 'Alpa'];

    protected $fillable = ['tanggal', 'program_id', 'siswa_id', 'status', 'user_id'];

    protected $casts = ['tanggal' => 'date'];

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }
}
