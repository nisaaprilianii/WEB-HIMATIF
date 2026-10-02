<?php

namespace App\Http\Controllers;

use App\Models\Departemen;
use App\Models\Periode;
use App\Support\DemoContent;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class SejarahController extends Controller
{
    /**
     * Tampilkan halaman Sejarah & Struktur Organisasi HIMATIF.
     */
    public function index(Request $request): View
    {
        $periodes = Periode::orderBy('tanggal_mulai')->get();

        // ?periode=2024 - 2025 memilih periode tertentu; default = periode aktif (atau terbaru).
        $periode = $periodes->firstWhere('nama', $request->query('periode'))
            ?? $periodes->firstWhere('is_aktif', true)
            ?? $periodes->last();

        // TODO (F4): pengurus inti & anggota departemen dari tabel `pengurus`.
        // TODO (F8): program kerja dari tabel `program_kerjas`.
        $demo = DemoContent::enabled($request);
        $pengurusInti = $demo ? DemoContent::pengurusInti() : [];

        return view('pages.sejarah.index', [
            'periodes' => $periodes,
            'periode' => $periode,
            'pengurusInti' => collect(config('himatif.jabatan_inti'))
                ->map(fn(string $jabatan) => ['role' => $jabatan] + ($pengurusInti[$jabatan] ?? ['name' => null, 'photo' => null])),
            'departemens' => Departemen::urut()->with('divisis')->get(),
            'anggota' => $demo ? DemoContent::anggotaDepartemen() : [],
            'prokers' => $demo ? DemoContent::programKerja() : collect(),
        ]);
    }
}
