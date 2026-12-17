<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusIzin;
use App\Enums\StatusKehadiran;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\IzinRequest;
use App\Models\Absensi;
use App\Models\Pengurus;
use App\Models\Rapat;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class IzinController extends Controller
{
    public function create(Request $request, Rapat $rapat): View|RedirectResponse
    {
        $hasil = $this->siap($request, $rapat);

        if ($hasil instanceof RedirectResponse) {
            return $hasil;
        }

        return view('pages.admin.izin.form', [
            'rapat' => $rapat,
            'absensi' => $rapat->absensis()->where('pengurus_id', $hasil->id)->first(),
        ]);
    }

    public function store(IzinRequest $request, Rapat $rapat): RedirectResponse
    {
        $hasil = $this->siap($request, $rapat);

        if ($hasil instanceof RedirectResponse) {
            return $hasil;
        }

        $path = $request->file('bukti')->store('izin/bukti', 'local');

        $absensi = $rapat->ajukanIzin(
            $hasil,
            StatusKehadiran::from($request->string('jenis')->toString()),
            trim($request->string('alasan')->toString()),
            $path,
        );

        return redirect()->route('admin.absen.index')->with(
            'status',
            "Pengajuan {$absensi->status->label()} untuk \"{$rapat->judul}\" terkirim dan menunggu verifikasi Divisi PPO."
        );
    }

    /**
     * Batalkan pengajuan yang masih menunggu.
     */
    public function destroy(Request $request, Rapat $rapat): RedirectResponse
    {
        $pengurus = $request->user()->pengurusAktif();
        abort_unless($pengurus, 403);

        $absensi = $rapat->absensis()->where('pengurus_id', $pengurus->id)->first();

        if (! $absensi || $absensi->metode !== 'izin' || $absensi->izin_status !== StatusIzin::Menunggu) {
            return redirect()->route('admin.absen.index')
                ->withErrors(['izin' => 'Hanya pengajuan yang masih menunggu verifikasi yang bisa dibatalkan.']);
        }

        $rapat->batalkanIzin($absensi);

        return redirect()->route('admin.absen.index')->with('status', 'Pengajuan izin dibatalkan.');
    }

    /**
     * File bukti (disk privat): hanya pengaju dan verifikator.
     */
    public function bukti(Absensi $absensi): StreamedResponse
    {
        $absensi->loadMissing('pengurus.mahasiswa:id,user_id');

        Gate::authorize('lihatBukti', $absensi);

        abort_unless(Storage::disk('local')->exists($absensi->bukti), 404);

        return Storage::disk('local')->response($absensi->bukti, null, ['Cache-Control' => 'private, no-store']);
    }

    /**
     * Pemeriksaan sebelum mengajukan: Pengurus bila lolos, atau redirect berisi alasannya.
     */
    private function siap(Request $request, Rapat $rapat): Pengurus|RedirectResponse
    {
        $kembali = fn(string $pesan) => redirect()->route('admin.absen.index')->withErrors(['izin' => $pesan]);

        $pengurus = $request->user()->pengurusAktif();

        if (! $pengurus) {
            return $kembali('Akun ini tidak terdaftar sebagai pengurus aktif, jadi tidak bisa mengajukan izin.');
        }

        $absensi = $rapat->absensis()->where('pengurus_id', $pengurus->id)->first();

        if ($pesan = $rapat->pesanTidakBisaAjukanIzin($pengurus, $absensi)) {
            return $kembali($pesan);
        }

        return $pengurus;
    }
}