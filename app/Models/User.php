<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory */
    use HasFactory, Notifiable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'status' => UserStatus::class,
        ];
    }

    /**
     * Data induk mahasiswa yang terhubung dengan akun ini (null untuk admin tanpa NIM).
     *
     * @return HasOne<Mahasiswa, $this>
     */
    public function mahasiswa(): HasOne
    {
        return $this->hasOne(Mahasiswa::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isAktif(): bool
    {
        return $this->status === UserStatus::Aktif;
    }

    /**
     * Jabatan BPH akun ini di periode AKTIF (null bila bukan pengurus / sudah tidak aktif).
     * once(): query hanya jalan sekali per request walau dipanggil di banyak Gate & view.
     */
    public function pengurusAktif(): ?Pengurus
    {
        return once(fn() => Pengurus::aktifSekarang()
            ->whereRelation('mahasiswa', 'user_id', $this->id)
            ->with(['departemen', 'divisi'])
            ->first());
    }

    /**
     * Boleh membuka dashboard admin: akun aktif DAN (admin ATAU pengurus aktif periode ini).
     * Begitu periode berganti, pengurus lama otomatis kehilangan akses.
     */
    public function bisaAksesDashboard(): bool
    {
        return $this->isAktif() && ($this->isAdmin() || $this->pengurusAktif() !== null);
    }
}
