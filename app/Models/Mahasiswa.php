<?php

namespace App\Models;

use App\Enums\StatusMahasiswa;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['nim', 'nama', 'angkatan', 'kelas', 'email', 'whatsapp', 'status'])]
class Mahasiswa extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'angkatan' => 'integer',
            'status' => StatusMahasiswa::class,
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Filter daftar admin: ?q=, ?angkatan=, ?status=
     *
     * @param  Builder<self>  $query
     * @param  array<string, mixed>  $filter
     */
    public function scopeFilter(Builder $query, array $filter): void
    {
        $query
            ->when($filter['q'] ?? null, fn(Builder $q, string $cari) => $q->where(
                fn(Builder $q) => $q->where('nim', 'like', "%{$cari}%")->orWhere('nama', 'like', "%{$cari}%")
            ))
            ->when($filter['angkatan'] ?? null, fn(Builder $q, $angkatan) => $q->where('angkatan', $angkatan))
            ->when($filter['status'] ?? null, fn(Builder $q, $status) => $q->where('status', $status));
    }
}
