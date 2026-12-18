<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Departemen;
use App\Models\Periode;
use App\Support\RekapKehadiran;
use App\Support\Spreadsheet\XlsxWriter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use App\Support\HakAkses;

class RekapKehadiranController extends Controller
{
    public function index(Request $request): View
    {
        [$periode, $departemenId, $dari, $sampai, $semua] = $this->filter($request);

        return view('pages.admin.rekap-kehadiran.index', [
            'rekap' => RekapKehadiran::ambil($periode, $departemenId, $dari, $sampai),
            'periode' => $periode,
            'periodes' => Periode::terbaru()->get(['id', 'nama']),
            'departemens' => $semua ? Departemen::urut()->get(['id', 'kode']) : collect(),
            'departemenId' => $departemenId,
            'dari' => $dari,
            'sampai' => $sampai,
            'semua' => $semua,
            'queryEkspor' => array_filter([
                'periode' => $periode->id,
                'departemen' => $semua ? $departemenId : null,
                'dari' => $dari,
                'sampai' => $sampai,
            ]),
        ]);
    }

    public function ekspor(Request $request): BinaryFileResponse
    {
        [$periode, $departemenId, $dari, $sampai] = $this->filter($request);

        $rekap = RekapKehadiran::ambil($periode, $departemenId, $dari, $sampai);

        $rows = $rekap['baris']->values()->map(fn(array $r, int $i) => [
            $i + 1,
            $r['pengurus']->mahasiswa->nim,
            $r['pengurus']->mahasiswa->nama,
            $r['pengurus']->jabatan->label(),
            $r['pengurus']->departemen?->kode ?? 'Pengurus Inti',
            $r['total'],
            $r['hadir'],
            $r['terlambat'],
            $r['izin'],
            $r['sakit'],
            $r['alpa'],
            $r['menunggu'],
            $r['persen'] === null ? '-' : number_format($r['persen'], 1, ',', '') . '%',
        ]);

        $path = XlsxWriter::create(
            ['No', 'NIM', 'Nama', 'Jabatan', 'Departemen', 'Total Rapat', 'Hadir', 'Terlambat', 'Izin', 'Sakit', 'Alpa', 'Izin Menunggu', 'Kehadiran'],
            $rows,
            'Rekap Kehadiran',
        );

        return response()
            ->download($path, 'rekap-kehadiran-' . Str::slug($periode->nama) . '-' . now()->format('Y-m-d') . '.xlsx')
            ->deleteFileAfterSend();
    }

    /**
     * Kepala Departemen otomatis dikunci ke departemennya; Ketua/Wakil/Sekum/admin bebas.
     *
     * @return array{0: Periode, 1: ?int, 2: ?string, 3: ?string, 4: bool}
     */
    private function filter(Request $request): array
    {
        $data = $request->validate([
            'periode' => ['nullable', 'integer', 'exists:periodes,id'],
            'departemen' => ['nullable', 'integer', 'exists:departemens,id'],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
        ], [
            'sampai.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
        ]);

        $user = $request->user();
        $semua = HakAkses::rekapSemuaDepartemen($user);

        $departemenId = $semua
            ? ($data['departemen'] ?? null)
            : $user->pengurusAktif()?->departemen_id;

        abort_if(! $semua && ! $departemenId, 403);

        $periode = isset($data['periode'])
            ? Periode::findOrFail($data['periode'])
            : (Periode::aktif() ?? Periode::terbaru()->first());

        abort_unless($periode, 404, 'Belum ada periode.');

        return [$periode, $departemenId ? (int) $departemenId : null, $data['dari'] ?? null, $data['sampai'] ?? null, $semua];
    }
}
