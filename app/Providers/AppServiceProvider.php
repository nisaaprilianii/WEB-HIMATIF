<?php

namespace App\Providers;

use App\Support\HakAkses;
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
        // Semua Gate (akses-dashboard, kelola-*) didefinisikan di satu tempat.
        HakAkses::daftarkan();
    }
}
