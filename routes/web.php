<?php

use App\Http\Controllers\Admin\AspirasiController as AdminAspirasiController;
use App\Http\Controllers\Admin\BeritaController as AdminBeritaController;
use App\Http\Controllers\Admin\BphController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DepartemenController;
use App\Http\Controllers\Admin\DivisiController;
use App\Http\Controllers\Admin\MahasiswaController;
use App\Http\Controllers\Admin\MataKuliahController;
use App\Http\Controllers\Admin\MateriController as AdminMateriController;
use App\Http\Controllers\Admin\PenggunaController;
use App\Http\Controllers\Admin\PeriodeController;
use App\Http\Controllers\Admin\RapatController;
use App\Http\Controllers\AspirasiController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BeritaController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MateriController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\SejarahController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\BeritaAcaraController;
use App\Http\Middleware\SinkronkanStatusRapat;
use App\Http\Controllers\Admin\AbsensiController;
use App\Http\Controllers\Admin\RapatAbsensiController;
use App\Http\Controllers\Admin\IzinController;
use App\Http\Controllers\Admin\VerifikasiIzinController;
use App\Http\Controllers\Admin\RekapKehadiranController;
use App\Http\Controllers\Admin\ProgramKerjaController as AdminProgramKerjaController;
use App\Http\Controllers\ProgramKerjaController;
use App\Http\Controllers\Admin\KepanitiaanController;

Route::get('/', [HomeController::class, 'index'])->name('home');

// Daftar berita & materi + halaman aspirasi: boleh dilihat tamu.
Route::get('/berita', [BeritaController::class, 'index'])->name('berita.index');
Route::get('/sejarah', [SejarahController::class, 'index'])->name('sejarah.index');
Route::get('/materi', [MateriController::class, 'index'])->name('materi.index');
Route::get('/aspirasi', [AspirasiController::class, 'index'])->name('aspirasi.index');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1')->name('register.store');
});

/*
| Wajib login. Tamu yang membuka link ini diarahkan ke /login, lalu
| dikembalikan ke halaman semula setelah berhasil masuk (redirect()->intended()).
*/
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/berita/{berita:slug}', [BeritaController::class, 'show'])->name('berita.show');
    Route::get('/materi/{materi}', [MateriController::class, 'show'])->whereNumber('materi')->name('materi.show');
    Route::get('/materi/{materi}/unduh', [MateriController::class, 'unduh'])->whereNumber('materi')->name('materi.unduh');
    Route::post('/aspirasi', [AspirasiController::class, 'store'])->middleware('throttle:5,1')->name('aspirasi.store');

    Route::get('/profil', [ProfilController::class, 'show'])->name('profil.show');
    Route::patch('/profil', [ProfilController::class, 'update'])->name('profil.update');
    Route::get('/profil/sertifikat', [ProfilController::class, 'lihatSertifikat'])->name('profil.sertifikat');
    Route::post('/profil/sertifikat', [ProfilController::class, 'unggahSertifikat'])->name('profil.sertifikat.store');
    Route::put('/profil/password', [ProfilController::class, 'updatePassword'])->name('profil.password');
    Route::get('/program-kerja/{programKerja:slug}', [ProgramKerjaController::class, 'show'])->name('program-kerja.show');
});

/*
| Dashboard admin. Semua Gate (`akses-dashboard`, `kelola-*`) ada di App\Support\HakAkses:
| admin, atau pengurus aktif di periode aktif (Data BPH).
*/
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'can:akses-dashboard', SinkronkanStatusRapat::class])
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
            Route::get('mahasiswa/{mahasiswa}/sertifikat', [MahasiswaController::class, 'sertifikat'])->name('mahasiswa.sertifikat');
            Route::patch('mahasiswa/{mahasiswa}/verifikasi', [MahasiswaController::class, 'verifikasi'])->name('mahasiswa.verifikasi');
            // Route khusus di atas WAJIB sebelum resource: sekarang `show` aktif,
            // tanpa urutan ini /mahasiswa/impor akan dianggap mahasiswa ber-ID "impor".
            Route::resource('mahasiswa', MahasiswaController::class)
                ->parameters(['mahasiswa' => 'mahasiswa']);
        });

        Route::middleware('can:kelola-bph')->group(function () {
            Route::get('bph/cari-mahasiswa', [BphController::class, 'cariMahasiswa'])->name('bph.cari-mahasiswa');
            Route::resource('bph', BphController::class)->parameters(['bph' => 'pengurus']);
        });

        Route::middleware('can:kelola-berita')->group(function () {
            Route::post('berita/gambar', [AdminBeritaController::class, 'unggahGambar'])->name('berita.gambar');
            Route::resource('berita', AdminBeritaController::class)->except('show')
                ->parameters(['berita' => 'berita']);
        });

        Route::middleware('can:kelola-materi')->group(function () {
            Route::resource('mata-kuliah', MataKuliahController::class)->only(['index', 'store', 'update', 'destroy'])
                ->parameters(['mata-kuliah' => 'mataKuliah']);
            Route::resource('materi', AdminMateriController::class)->except('show')
                ->parameters(['materi' => 'materi']);
        });

        Route::middleware('can:kelola-aspirasi')->group(function () {
            Route::resource('aspirasi', AdminAspirasiController::class)->only(['index', 'show', 'update', 'destroy']);
        });

        Route::middleware('can:kelola-pengguna')->group(function () {
            Route::resource('pengguna', PenggunaController::class)->only(['index', 'edit', 'update'])
                ->parameters(['pengguna' => 'pengguna']);
        });


        Route::middleware('can:lihat-rapat')->group(function () {
            Route::get('rapat/cek-jadwal', [RapatController::class, 'cekJadwal'])->name('rapat.cek-jadwal');
            Route::resource('rapat', RapatController::class)->parameters(['rapat' => 'rapat']);
            Route::prefix('berita-acara')->name('berita-acara.')->group(function () {
                Route::get('/', [BeritaAcaraController::class, 'index'])->name('index');
                Route::get('{rapat}', [BeritaAcaraController::class, 'show'])->name('show');
                Route::get('{rapat}/edit', [BeritaAcaraController::class, 'edit'])->name('edit');
                Route::put('{rapat}', [BeritaAcaraController::class, 'update'])->name('update');
                Route::post('{rapat}/tarik', [BeritaAcaraController::class, 'tarik'])->name('tarik');
                Route::get('{rapat}/pdf', [BeritaAcaraController::class, 'pdf'])->name('pdf');
                Route::get('{rapat}/word', [BeritaAcaraController::class, 'word'])->name('word');
                Route::get('{rapat}/dokumentasi/{dokumentasi}', [BeritaAcaraController::class, 'gambar'])->name('gambar');
            });
            Route::get('rapat/{rapat}/absensi', [RapatAbsensiController::class, 'index'])->name('rapat.absensi.index');
            Route::get('rapat/{rapat}/absensi/layar', [RapatAbsensiController::class, 'layar'])->name('rapat.absensi.layar');
            Route::get('rapat/{rapat}/absensi/qr', [RapatAbsensiController::class, 'qr'])->name('rapat.absensi.qr');
            Route::put('rapat/{rapat}/absensi/{pengurus}', [RapatAbsensiController::class, 'update'])->name('rapat.absensi.update');

            Route::get('absen', [AbsensiController::class, 'index'])->name('absen.index');
            Route::get('absen/{rapat}', [AbsensiController::class, 'konfirmasi'])->name('absen.konfirmasi');
            Route::post('absen/{rapat}', [AbsensiController::class, 'simpan'])->middleware('throttle:10,1')->name('absen.simpan');

            // Pengajuan izin (pengurus)
            Route::get('absen/izin/{rapat}', [IzinController::class, 'create'])->name('absen.izin.create');
            Route::post('absen/izin/{rapat}', [IzinController::class, 'store'])->middleware('throttle:10,1')->name('absen.izin.store');
            Route::delete('absen/izin/{rapat}', [IzinController::class, 'destroy'])->name('absen.izin.destroy');
            Route::get('izin/{absensi}/bukti', [IzinController::class, 'bukti'])->name('izin.bukti'); // dicek AbsensiPolicy::lihatBukti

            // Verifikasi izin (Divisi PPO + admin)
            Route::middleware('can:verifikasi-izin')->prefix('izin')->name('izin.')->group(function () {
                Route::get('/', [VerifikasiIzinController::class, 'index'])->name('index');
                Route::post('{absensi}/setujui', [VerifikasiIzinController::class, 'setujui'])->name('setujui');
                Route::post('{absensi}/tolak', [VerifikasiIzinController::class, 'tolak'])->name('tolak');
            });
        });

        Route::middleware('can:lihat-rekap-kehadiran')->prefix('rekap-kehadiran')->name('rekap-kehadiran.')->group(function () {
            Route::get('/', [RekapKehadiranController::class, 'index'])->name('index');
            Route::get('ekspor', [RekapKehadiranController::class, 'ekspor'])->name('ekspor');
        });

        Route::middleware('can:lihat-program-kerja')->group(function () {
            Route::patch('program-kerja/{programKerja}/visibilitas', [AdminProgramKerjaController::class, 'visibilitas'])->name('program-kerja.visibilitas');
            Route::prefix('program-kerja/{programKerja}/kepanitiaan')->name('kepanitiaan.')->group(function () {
                Route::get('/', [KepanitiaanController::class, 'show'])->name('show');
                Route::get('edit', [KepanitiaanController::class, 'edit'])->name('edit');
                Route::put('/', [KepanitiaanController::class, 'simpan'])->name('simpan');
                Route::delete('/', [KepanitiaanController::class, 'destroy'])->name('destroy');
                Route::post('bagikan', [KepanitiaanController::class, 'bagikan'])->name('bagikan');
                Route::post('tarik', [KepanitiaanController::class, 'tarik'])->name('tarik');
                Route::get('pdf', [KepanitiaanController::class, 'pdf'])->name('pdf');
                Route::get('word', [KepanitiaanController::class, 'word'])->name('word');
                Route::get('cari-pengurus', [KepanitiaanController::class, 'cariPengurus'])->name('cari');
            });
            Route::resource('program-kerja', AdminProgramKerjaController::class)
                ->parameters(['program-kerja' => 'programKerja']);
        });
    });
