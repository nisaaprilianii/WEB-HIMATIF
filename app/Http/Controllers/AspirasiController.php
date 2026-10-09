<?php

namespace App\Http\Controllers;

use App\Models\Aspirasi;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AspirasiController extends Controller
{
    /**
     * Halaman Aspirasi. Tamu boleh melihat, tapi form hanya untuk yang sudah login.
     */
    public function index(Request $request): View
    {
        return view('pages.aspirasi.index', [
            'jenisAspirasi' => config('himatif.jenis_aspirasi'),
            'mahasiswa' => $request->user()?->mahasiswa,
        ]);
    }

    /**
     * Simpan aspirasi (wajib login — lihat routes/web.php).
     * Identitas mahasiswa diambil dari akun, bukan dari input, agar tidak bisa dipalsukan.
     */
    public function store(Request $request): RedirectResponse
    {
        $mahasiswa = $request->user()->mahasiswa;

        $validated = $request->validate([
            // Akun tanpa data mahasiswa (mis. admin) tetap mengisi identitas manual.
            'nama' => [Rule::requiredIf(! $mahasiswa), 'nullable', 'string', 'max:255'],
            'nim' => [Rule::requiredIf(! $mahasiswa), 'nullable', 'string', 'max:50'],
            'kelas' => [Rule::requiredIf(! $mahasiswa), 'nullable', 'string', 'max:100'],
            'jenis_aspirasi' => ['required', Rule::in(array_keys(config('himatif.jenis_aspirasi')))],
            'judul_aspirasi' => ['required', 'string', 'max:255'],
            'isi_aspirasi' => ['required', 'string', 'max:5000'],
        ]);

        $identitas = $mahasiswa
            ? $mahasiswa->only(['nama', 'nim', 'kelas'])
            : collect($validated)->only(['nama', 'nim', 'kelas'])->all();

        $aspirasi = new Aspirasi([
            ...$identitas,
            'jenis' => $validated['jenis_aspirasi'],
            'judul' => $validated['judul_aspirasi'],
            'isi' => $validated['isi_aspirasi'],
        ]);
        $aspirasi->user()->associate($request->user());
        $aspirasi->save();

        return redirect()
            ->route('aspirasi.index')
            ->with('status', 'Terima kasih! Aspirasi Anda telah dikirim. Pantau status dan tanggapannya di halaman Profil Saya.');
    }
}
