<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/** Pengguna: admin/pemilik atau tentor. Daftar tentor = user dengan role "tentor". */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'role', 'no_wa', 'aktif'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'aktif' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function jadwals(): HasMany
    {
        return $this->hasMany(Jadwal::class);
    }

    public function scopeTentor(Builder $q): Builder
    {
        return $q->where('role', 'tentor');
    }

    /** Id program yang diajar tentor ini (dari jadwal). */
    public function programDiajar(): array
    {
        return $this->jadwals()->distinct()->pluck('program_id')->all();
    }

    public function bolehAksesProgram(int $programId): bool
    {
        return $this->isAdmin() || in_array($programId, $this->programDiajar(), true);
    }
}
