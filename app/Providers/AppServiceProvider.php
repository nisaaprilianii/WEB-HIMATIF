<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Dipakai sebagai middleware `can:akses-dashboard` dan di Blade (@can).
        Gate::define('akses-dashboard', fn(User $user) => $user->bisaAksesDashboard());

        // F1: periode, departemen, divisi. Diperluas ke Sekretaris Umum di F4.
        Gate::define('kelola-organisasi', fn(User $user) => $user->isAdmin() && $user->isAktif());

        Gate::define('kelola-mahasiswa', fn(User $user) => $user->isAdmin() && $user->isAktif());

        // F3: akun login (role & status) — hanya admin.
        Gate::define('kelola-pengguna', fn(User $user) => $user->isAdmin() && $user->isAktif());
    }
}
