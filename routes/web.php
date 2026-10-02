<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DepartemenController;
use App\Http\Controllers\Admin\DivisiController;
use App\Http\Controllers\Admin\MahasiswaController;
use App\Http\Controllers\Admin\PeriodeController;
use App\Http\Controllers\AspirasiController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BeritaController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MateriController;
use App\Http\Controllers\SejarahController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/berita', [BeritaController::class, 'index'])->name('berita.index');
Route::get('/sejarah', [SejarahController::class, 'index'])->name('sejarah.index');
Route::get('/materi', [MateriController::class, 'index'])->name('materi.index');
Route::get('/aspirasi', [AspirasiController::class, 'index'])->name('aspirasi.index');
Route::post('/aspirasi', [AspirasiController::class, 'store'])->name('aspirasi.store');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'can:akses-dashboard'])
    ->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::middleware('can:kelola-organisasi')->group(function () {
            Route::resource('periode', PeriodeController::class)->except('show')
                ->parameters(['periode' => 'periode']);
            Route::patch('periode/{periode}/aktifkan', [PeriodeController::class, 'aktifkan'])->name('periode.aktifkan');

            // `parameters()` wajib: tanpa ini Laravel men-singular-kan "departemen" jadi {departeman}.
            Route::resource('departemen', DepartemenController::class)->except('show')
                ->parameters(['departemen' => 'departemen']);
            Route::resource('departemen.divisi', DivisiController::class)->only(['store', 'update', 'destroy'])
                ->parameters(['departemen' => 'departemen', 'divisi' => 'divisi'])
            ->scoped(['divisi' => 'id']);
        });
        Route::middleware('can:kelola-mahasiswa')->group(function () {
            Route::get('mahasiswa/impor', [MahasiswaController::class, 'imporForm'])->name('mahasiswa.impor');
            Route::post('mahasiswa/impor', [MahasiswaController::class, 'impor'])->name('mahasiswa.impor.store');
            Route::get('mahasiswa/template', [MahasiswaController::class, 'template'])->name('mahasiswa.template');
            Route::get('mahasiswa/ekspor', [MahasiswaController::class, 'ekspor'])->name('mahasiswa.ekspor');
            Route::resource('mahasiswa', MahasiswaController::class)->except('show')
                ->parameters(['mahasiswa' => 'mahasiswa']);
        });
    });

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
