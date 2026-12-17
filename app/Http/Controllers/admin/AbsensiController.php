<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusKehadiran;
use App\Enums\StatusRapat;
use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\Pengurus;
use App\Models\Rapat;
use App\Support\KodeAbsen;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AbsensiController extends Controller
{
    /**
     * "Absensi Saya": absensi yang sedang dibuka, pengajuan izin, ringkasan, dan riwayat kehadiran periode ini.
     */
    public function index(Request $request): View
    {
        $pengurus = $request->user()->pengurusAktif();

        $terbuka = collect();
        $bisaIzin = collect();
        $riwayat = null;
        $ringkasan = [];
        $persen = null;

        if ($pengurus) {
            $tuntasIds = Absensi::where('pengurus_id', $pengurus->id)->tuntas()->pluck('rapat_id');

            $terbuka = Rapat::query()
                ->where('periode_id', $pengurus->periode_id)
                ->where('status', '!=', StatusRapat::Dibatalkan->value)
                ->whereDate('tanggal', today())
                ->whereNotIn('id', $tuntasIds)
                ->get()
                ->filter(fn(Rapat $r) => $r->absensiTerbuka() && $r->pesertaPengurus()->whereKey($pengurus->id)->exists())
                ->values();

            // Rapat yang masih bisa diajukan izinnya (belum lewat batas susulan), termasuk yang pengajuannya perlu diperbaiki.
            $bisaIzin = Rapat::query()
                ->where('periode_id', $pengurus->periode_id)
                ->where('status', '!=', StatusRapat::Dibatalkan->value)
                ->whereDate('tanggal', '>=', now()->subDays(3)->toDateString()) // kandidat; batas pastinya dicek di model
                ->with(['absensis' => fn($q) => $q->where('pengurus_id', $pengurus->id)])
                ->orderBy('tanggal')
                ->orderBy('jam_mulai')
                ->get()
                ->filter(fn(Rapat $r) => $r->pesanTidakBisaAjukanIzin($pengurus, $r->absensis->first()) === null)
                ->take(10)
                ->values();

            $dasar = fn() => Absensi::query()
                ->join('rapats', 'rapats.id', '=', 'absensis.rapat_id')
                ->where('absensis.pengurus_id', $pengurus->id)
                ->where('rapats.periode_id', $pengurus->periode_id);

            $riwayat = $dasar()
                ->select('absensis.*')
                ->with('rapat.departemen:id,kode')
                ->orderByDesc('rapats.tanggal')
                ->orderByDesc('rapats.jam_mulai')
                ->paginate(10)
                ->withQueryString();

            $hitung = $dasar()->selectRaw('absensis.status as status, count(*) as total')->groupBy('absensis.status')->pluck('total', 'status');

            foreach (StatusKehadiran::cases() as $status) {
                $ringkasan[$status->value] = (int) ($hitung[$status->value] ?? 0);
            }

            $total = array_sum($ringkasan);
            $hadir = $ringkasan['hadir'] + $ringkasan['terlambat'];
            $persen = $total > 0 ? (int) round($hadir / $total * 100) : null;
        }

        return view('pages.admin.absensi.saya', compact('pengurus', 'terbuka', 'bisaIzin', 'riwayat', 'ringkasan', 'persen'));
    }

    /**
     * Tujuan QR: halaman konfirmasi (tidak mencatat apa pun sebelum tombol ditekan).
     */
    public function konfirmasi(Request $request, Rapat $rapat): View|RedirectResponse
    {
        $hasil = $this->siap($request, $rapat);

        if ($hasil instanceof RedirectResponse) {
            return $hasil;
        }

        return view('pages.admin.absensi.konfirmasi', [
            'rapat' => $rapat,
            'pengurus' => $hasil->load('mahasiswa:id,nama'),
            'token' => (string) $request->query('t'),
            'statusAkanDicatat' => $rapat->statusKehadiranSekarang(),
        ]);
    }

    public function simpan(Request $request, Rapat $rapat): RedirectResponse
    {
        $hasil = $this->siap($request, $rapat);

        if ($hasil instanceof RedirectResponse) {
            return $hasil;
        }

        $absensi = $rapat->catatHadir($hasil);

        if (! $absensi) {
            return redirect()->route('admin.absen.index')->with('status', 'Kehadiran Anda sudah tercatat untuk rapat ini.');
        }

        return redirect()->route('admin.absen.index')->with(
            'status',
            "Kehadiran dicatat: {$absensi->status->label()} pukul {$absensi->waktu_absen->format('H:i')} untuk \"{$rapat->judul}\"."
        );
    }

    /**
     * Semua pemeriksaan sebelum absen. Mengembalikan Pengurus bila lolos, atau redirect berisi alasannya.
     */
    private function siap(Request $request, Rapat $rapat): Pengurus|RedirectResponse
    {
        $kembali = fn(string $pesan) => redirect()->route('admin.absen.index')->withErrors(['absen' => $pesan]);

        $pengurus = $request->user()->pengurusAktif();

        if (! $pengurus) {
            return $kembali('Akun ini tidak terdaftar sebagai pengurus aktif, jadi tidak bisa melakukan absensi.');
        }

        if (! $rapat->pesertaPengurus()->whereKey($pengurus->id)->exists()) {
            return $kembali('Anda bukan peserta rapat ini.');
        }

        if (! $rapat->absensiTerbuka()) {
            return $kembali(sprintf(
                'Absensi rapat ini hanya bisa dilakukan pukul %s sampai %s WIB pada %s.',
                $rapat->bukaAbsensiAt()->format('H:i'),
                $rapat->selesaiAt()->format('H:i'),
                $rapat->tanggal->locale('id')->translatedFormat('d F Y'),
            ));
        }

        $sudah = $rapat->absensis()
            ->where('pengurus_id', $pengurus->id)
            ->whereIn('metode', ['qr', 'manual'])
            ->first();

        if ($sudah) {
            return redirect()->route('admin.absen.index')
                ->with('status', "Anda sudah tercatat {$sudah->status->label()} untuk rapat ini.");
        }

        if (! KodeAbsen::valid($rapat, $request->input('t'))) {
            return $kembali('QR sudah kedaluwarsa atau tidak valid. Scan ulang QR yang sedang tampil di layar sekretaris.');
        }

        return $pengurus;
    }
}
