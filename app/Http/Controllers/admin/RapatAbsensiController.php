<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusKehadiran;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AbsensiManualRequest;
use App\Models\Absensi;
use App\Models\Pengurus;
use App\Models\Rapat;
use App\Support\KodeAbsen;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class RapatAbsensiController extends Controller
{
    /**
     * Rekap kehadiran satu rapat + koreksi manual (untuk yang berhak).
     */
    public function index(Rapat $rapat): View
    {
        Gate::authorize('lihatAbsensi', $rapat);

        $rapat->load(['departemen:id,kode', 'penyelenggara:id,kode']);

        $peserta = $rapat->pesertaPengurus()
            ->urut()
            ->with(['mahasiswa:id,nama,nim', 'departemen:id,kode', 'divisi:id,nama'])
            ->get();

        $absensis = $rapat->absensis()->get()->keyBy('pengurus_id');

        $ringkasan = collect(StatusKehadiran::cases())->mapWithKeys(fn(StatusKehadiran $s) => [
            $s->value => $peserta->filter(fn(Pengurus $p) => $absensis->get($p->id)?->status === $s)->count(),
        ]);

        return view('pages.admin.absensi.rapat', [
            'rapat' => $rapat,
            'peserta' => $peserta,
            'absensis' => $absensis,
            'ringkasan' => $ringkasan,
            'belumAbsen' => $peserta->filter(fn(Pengurus $p) => ! $absensis->has($p->id))->count(),
            'bisaKelola' => Gate::allows('kelolaAbsensi', $rapat),
            'bisaCatat' => now()->gte($rapat->bukaAbsensiAt()),
        ]);
    }

    /**
     * Layar yang ditampilkan sekretaris saat rapat (diproyeksikan).
     */
    public function layar(Rapat $rapat): View
    {
        Gate::authorize('kelolaAbsensi', $rapat);

        return view('pages.admin.absensi.layar', [
            'rapat' => $rapat,
            'terbuka' => $rapat->absensiTerbuka(),
        ]);
    }

    /**
     * Data QR terbaru (dipanggil layar lewat fetch).
     */
    public function qr(Rapat $rapat): JsonResponse
    {
        Gate::authorize('kelolaAbsensi', $rapat);

        if (! $rapat->absensiTerbuka()) {
            return response()->json(['pesan' => 'Absensi sedang tidak dibuka untuk rapat ini.'], 409);
        }

        $peserta = $rapat->pesertaPengurus()->pluck('id');

        return response()->json([
            'svg' => KodeAbsen::svg($rapat),
            'sisa' => KodeAbsen::detikSisa(),
            'hadir' => $rapat->absensis()
                ->whereIn('pengurus_id', $peserta)
                ->whereIn('status', [StatusKehadiran::Hadir->value, StatusKehadiran::Terlambat->value])
                ->count(),
            'total' => $peserta->count(),
        ]);
    }

    /**
     * Koreksi/pencatatan manual oleh sekretaris (pengurus tanpa HP, izin, salah scan, dsb).
     */
    public function update(AbsensiManualRequest $request, Rapat $rapat, Pengurus $pengurus): RedirectResponse
    {
        Gate::authorize('kelolaAbsensi', $rapat);

        abort_unless($rapat->pesertaPengurus()->whereKey($pengurus->id)->exists(), 404);

        if (now()->lt($rapat->bukaAbsensiAt())) {
            return back()->withErrors([
                'absensi' => 'Kehadiran baru bisa dicatat mulai ' . $rapat->bukaAbsensiAt()->format('H:i') . ' WIB pada hari rapat.',
            ]);
        }

        $status = StatusKehadiran::from($request->string('status')->toString());

        $absensi = $rapat->absensis()->where('pengurus_id', $pengurus->id)->first() ?? new Absensi();
        $absensi->forceFill([
            'rapat_id' => $rapat->id,
            'pengurus_id' => $pengurus->id,
            'status' => $status,
            'metode' => 'manual',
            'keterangan' => $request->input('keterangan') ?: null,
            'dicatat_oleh' => $request->user()->id,
            'waktu_absen' => $status->dihitungHadir() ? ($absensi->waktu_absen ?? now()) : null,
            'izin_status' => null,
            'diverifikasi_oleh' => null,
            'diverifikasi_at' => null,
            'catatan_verifikasi' => null,
        ])->save();

        return back()->with('status', "Kehadiran {$pengurus->mahasiswa->nama} dicatat: {$status->label()}.");
    }
}
