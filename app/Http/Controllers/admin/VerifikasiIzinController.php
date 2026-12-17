<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusIzin;
use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\Periode;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class VerifikasiIzinController extends Controller
{
    public function index(Request $request): View
    {
        $tampil = $request->query('tampil') === 'riwayat' ? 'riwayat' : 'menunggu';
        $periode = Periode::aktif();

        $daftar = Absensi::query()
            ->whereNotNull('izin_status')
            ->when(
                $tampil === 'riwayat',
                fn($q) => $q->whereIn('izin_status', [StatusIzin::Disetujui->value, StatusIzin::Ditolak->value])->orderByDesc('diverifikasi_at'),
                fn($q) => $q->where('izin_status', StatusIzin::Menunggu->value)->orderBy('diajukan_at'), // yang paling lama menunggu di atas
            )
            ->when($periode, fn($q) => $q->whereHas('rapat', fn($r) => $r->where('periode_id', $periode->id)), fn($q) => $q->whereRaw('1 = 0'))
            ->with([
                'rapat:id,judul,tanggal,jam_mulai,jam_selesai,jenis,departemen_id',
                'rapat.departemen:id,kode',
                'pengurus.mahasiswa:id,nama,nim,user_id',
                'pengurus.departemen:id,kode',
                'pengurus.divisi:id,nama',
                'verifikator:id,name',
            ])
            ->paginate(15)
            ->withQueryString();

        return view('pages.admin.izin.verifikasi', [
            'daftar' => $daftar,
            'tampil' => $tampil,
            'jumlahMenunggu' => $periode
                ? Absensi::where('izin_status', StatusIzin::Menunggu->value)
                    ->whereHas('rapat', fn($r) => $r->where('periode_id', $periode->id))->count()
                : 0,
        ]);
    }

    public function setujui(Request $request, Absensi $absensi): RedirectResponse
    {
        Gate::authorize('verifikasiIzin', $absensi);

        if ($absensi->izin_status !== StatusIzin::Menunggu) {
            return back()->withErrors(['izin' => 'Pengajuan ini sudah diproses.']);
        }

        $absensi->setujuiIzin($request->user());

        return back()->with('status', 'Izin disetujui.');
    }

    public function tolak(Request $request, Absensi $absensi): RedirectResponse
    {
        Gate::authorize('verifikasiIzin', $absensi);

        if ($absensi->izin_status !== StatusIzin::Menunggu) {
            return back()->withErrors(['izin' => 'Pengajuan ini sudah diproses.']);
        }

        $data = $request->validate(
            ['catatan' => ['required', 'string', 'min:3', 'max:255']],
            ['catatan.required' => 'Catatan penolakan wajib diisi agar pengurus tahu alasannya.'],
            ['catatan' => 'catatan penolakan'],
        );

        $absensi->tolakIzin($request->user(), trim($data['catatan']));

        return back()->with('status', 'Izin ditolak dan status kehadiran menjadi Alpa.');
    }
}