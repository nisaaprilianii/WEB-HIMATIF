<?php

namespace App\Http\Controllers;

use App\Models\ProgramKerja;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ProgramKerjaController extends Controller
{
    /**
     * Detail program kerja (wajib login). Yang belum Terbit hanya bisa dibuka BPH yang berhak (pratinjau).
     */
    public function show(Request $request, ProgramKerja $programKerja): View
    {
        abort_unless($programKerja->isTerbit() || $request->user()->can('view', $programKerja), 404);

        $programKerja->load(['departemen:id,kode,nama', 'ketuaPelaksana.mahasiswa:id,nama']);

        return view('pages.program-kerja.show', ['pk' => $programKerja]);
    }
}