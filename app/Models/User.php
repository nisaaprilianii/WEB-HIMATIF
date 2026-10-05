<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use Database\Factories\UserFactory;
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
    /** @use HasFactory<UserFactory> */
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

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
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

    public function isAktif(): bool
    {
        return $this->status === UserStatus::Aktif;
    }

    /**
     * Boleh membuka dashboard admin: role admin/pengurus DAN akunnya aktif.
     * Cakupan per departemen ditambahkan di F4 (Data BPH).
     */
    public function bisaAksesDashboard(): bool
    {
        return $this->isAktif() && $this->role->bisaAksesDashboard();
    }
}
