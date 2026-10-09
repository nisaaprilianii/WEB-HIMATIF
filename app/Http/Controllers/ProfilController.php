<?php

namespace App\Http\Controllers;

use App\Models\Aspirasi;
use App\Models\Mahasiswa;
use Illuminate\Contracts\View\View;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Halaman "Profil Saya" untuk semua akun yang login.
 * Bagian data mahasiswa & sertifikat hanya muncul bila akun terhubung ke Data Mahasiswa.
 */
class ProfilController extends Controller
{
    public function show(Request $request): View
    {
        return view('pages.profil.show', [
            'user' => $request->user(),
            'mahasiswa' => $request->user()->mahasiswa,
            'aspirasis' => Aspirasi::where('user_id', $request->user()->id)->latest()->latest('id')->take(10)->get(),
        ]);
    }

    /**
     * Mahasiswa hanya boleh mengubah kelas & WhatsApp. Nama, NIM, angkatan = data resmi (admin).
     */
    public function update(Request $request): RedirectResponse
    {
        $mahasiswa = $this->mahasiswa($request);

        $request->merge(['whatsapp' => preg_replace('/\D+/', '', (string) $request->input('whatsapp'))]);

        $mahasiswa->update($request->validate([
            'kelas' => ['required', 'string', 'max:30'],
            'whatsapp' => ['required', 'regex:/^[0-9]{9,15}$/'],
        ], [
            'whatsapp.regex' => 'Nomor WhatsApp harus 9–15 digit angka.',
        ]));

        return back()->with('status', 'Data diri diperbarui.');
    }

    public function unggahSertifikat(Request $request): RedirectResponse
    {
        $mahasiswa = $this->mahasiswa($request);

        abort_if($mahasiswa->isAnggotaAktif(), 403, 'Sertifikat Anda sudah disetujui.');

        $request->validate([
            'file_sertifikat' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [], ['file_sertifikat' => 'sertifikat PEKMAT']);

        $mahasiswa->gantiSertifikat($request->file('file_sertifikat'));
        $mahasiswa->save();

        return back()->with('status', 'Sertifikat terkirim dan menunggu verifikasi pengurus.');
    }

    /**
     * Mahasiswa melihat file sertifikatnya sendiri (file private).
     */

    private function diskPrivat(): FilesystemAdapter
    {
        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('local');

        return $disk;
    }

    public function lihatSertifikat(Request $request): StreamedResponse
    {
        $mahasiswa = $this->mahasiswa($request);

        abort_unless($mahasiswa->punyaSertifikat() && Storage::disk('local')->exists($mahasiswa->sertifikat_pekmat), 404);

        return $this->diskPrivat()->response($mahasiswa->sertifikat_pekmat, null, ['Content-Disposition' => 'inline']);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'password_lama' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8), 'different:password_lama'],
        ], [
            'password_lama.current_password' => 'Password lama salah.',
            'password.different' => 'Password baru harus berbeda dari password lama.',
        ]);

        $request->user()->update(['password' => $data['password']]);

        return back()->with('status', 'Password berhasil diganti.');
    }

    private function mahasiswa(Request $request): Mahasiswa
    {
        // Akun admin tanpa data mahasiswa tidak punya bagian ini.
        return $request->user()->mahasiswa ?? abort(404);
    }
}
