<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Akun login. Akun dibuat lewat pendaftaran mandiri atau form Data Mahasiswa;
 * di sini admin hanya mengatur role, status (nonaktifkan), dan reset password.
 */
class PenggunaController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->only(['q', 'role', 'status']);

        $penggunas = User::query()
            ->with(['mahasiswa' => fn($q) => $q->select('id', 'user_id', 'nim')
            ->withExists(['pengurus as bph_aktif' => fn($q) => $q->aktifSekarang()])])
            ->when($filter['q'] ?? null, fn(Builder $q, string $cari) => $q->where(
                fn(Builder $q) => $q->where('name', 'like', "%{$cari}%")
                    ->orWhere('email', 'like', "%{$cari}%")
                    ->orWhereRelation('mahasiswa', 'nim', 'like', "%{$cari}%")
            ))
            ->when($filter['role'] ?? null, fn(Builder $q, $role) => $q->where('role', $role))
            ->when($filter['status'] ?? null, fn(Builder $q, $status) => $q->where('status', $status))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('pages.admin.pengguna.index', ['penggunas' => $penggunas, 'filter' => $filter]);
    }

    public function edit(User $pengguna): View
    {
        return view('pages.admin.pengguna.edit', ['pengguna' => $pengguna->load('mahasiswa')]);
    }

    public function update(Request $request, User $pengguna): RedirectResponse
    {
        $diriSendiri = $pengguna->is($request->user());

        $data = $request->validate([
            'role' => ['required', Rule::enum(UserRole::class)],
            'status' => ['required', Rule::enum(UserStatus::class)],
            'password' => ['nullable', 'confirmed', Password::min(8)],
        ]);

        // Admin tidak boleh menurunkan/menonaktifkan dirinya sendiri → mencegah tidak ada admin sama sekali.
        if ($diriSendiri && ($data['role'] !== UserRole::Admin->value || $data['status'] !== UserStatus::Aktif->value)) {
            return back()->withErrors(['role' => 'Anda tidak bisa mengubah role atau status akun Anda sendiri.']);
        }

        // role & status sengaja tidak ada di #[Fillable] → wajib forceFill.
        $pengguna->forceFill(['role' => $data['role'], 'status' => $data['status']]);

        if (filled($data['password'])) {
            $pengguna->password = $data['password'];
        }

        $pengguna->save();

        return redirect()->route('admin.pengguna.index')->with('status', "Akun {$pengguna->name} diperbarui.");
    }
}
