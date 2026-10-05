<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Mahasiswa;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AuthController extends Controller
{
    /**
     * Tampilkan halaman login HIMATIF.
     */
    public function showLoginForm(Request $request): View
    {
        // Setelah login, kembalikan ke halaman asal (mis. tombol "Masuk" di halaman Aspirasi).
        // Syarat: halaman di situs ini (bukan beranda — previous() juga mengembalikan beranda bila
        // asalnya tidak diketahui), bukan login/daftar, dan tidak menimpa tujuan dari middleware `auth`.
        $asal = url()->previous();
        $halamanDalam = str_starts_with($asal, url('/') . '/');

        if ($halamanDalam && ! $request->session()->has('url.intended') && ! in_array($asal, [route('login'), route('register')], true)) {
            $request->session()->put('url.intended', $asal);
        }

        return view('pages.auth.login');
    }

    /**
     * Proses login menggunakan tabel users bawaan Laravel.
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Email atau password yang Anda masukkan salah.']);
        }

        /** @var User $user */
        $user = Auth::user();

        // Password benar tapi akun belum/tidak aktif: keluarkan lagi dengan pesan yang jelas.
        if (! $user->isAktif()) {
            Auth::logout();

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => $user->status === UserStatus::Menunggu
                    ? 'Akun Anda masih menunggu verifikasi pengurus.'
                    : 'Akun Anda dinonaktifkan. Hubungi pengurus HIMATIF.']);
        }

        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        return redirect()->intended(
            $user->bisaAksesDashboard() ? route('admin.dashboard') : route('home')
        );
    }

    /**
     * Keluar dari akun.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    /**
     * Tampilkan halaman registrasi akun HIMATIF.
     */
    public function showRegistrationForm(): View
    {
        return view('pages.auth.register', [
            'angkatans' => range((int) date('Y'), (int) date('Y') - 5),
        ]);
    }

    /**
     * Pendaftaran akun mahasiswa (tanpa persetujuan admin).
     *
     * - NIM sudah ada di Data Mahasiswa (mis. hasil impor) → akun DIHUBUNGKAN ke data itu;
     *   nama & angkatan resmi tidak ditimpa, hanya kolom yang masih kosong yang dilengkapi.
     * - NIM belum ada → data mahasiswa baru dibuat otomatis.
     * - Sertifikat PEKMAT (opsional) berstatus "menunggu" sampai disetujui admin.
     */
    public function register(RegisterRequest $request): RedirectResponse
    {
        $user = DB::transaction(function () use ($request) {
            $mahasiswa = Mahasiswa::firstOrNew(['nim' => $request->validated('nim')]);

            if (! $mahasiswa->exists) {
                $mahasiswa->fill([
                    'nama' => $request->validated('nama_lengkap'),
                    'angkatan' => $request->validated('angkatan'),
                ]);
            }

            // Lengkapi yang masih kosong saja.
            foreach (['kelas', 'whatsapp', 'email'] as $kolom) {
                $mahasiswa->{$kolom} ??= $request->validated($kolom);
            }

            $user = User::forceCreate([
                'name' => $mahasiswa->nama,
                'email' => $request->validated('email'),
                'password' => $request->validated('password'),
                'role' => UserRole::Mahasiswa,
                'status' => UserStatus::Aktif,
            ]);

            $mahasiswa->user()->associate($user);

            // Jangan menurunkan status yang sudah disetujui admin.
            if ($request->hasFile('file_sertifikat') && ! $mahasiswa->isAnggotaAktif()) {
                $mahasiswa->gantiSertifikat($request->file('file_sertifikat'));
            }

            $mahasiswa->save();

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        return redirect()->route('profil.show')->with('status', $request->hasFile('file_sertifikat')
            ? 'Akun berhasil dibuat. Sertifikat PEKMAT Anda sedang menunggu verifikasi pengurus.'
            : 'Akun berhasil dibuat. Unggah sertifikat PEKMAT kapan saja dari halaman ini untuk menjadi Anggota Aktif.');
    }
}
