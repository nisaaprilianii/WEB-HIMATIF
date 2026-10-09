<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusAspirasi;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AspirasiRequest;
use App\Models\Aspirasi;
use App\Models\Departemen;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AspirasiController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->only(['q', 'jenis', 'status', 'departemen']);
        $jumlah = Aspirasi::toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('pages.admin.aspirasi.index', [
            'aspirasis' => Aspirasi::filter($filter, $request->user()->can('lihat-identitas-aspirasi'))
                ->with('departemen:id,nama')
                ->paginate(10)
                ->withQueryString(),
            'filter' => $filter,
            'statistik' => [
                'total' => $jumlah->sum(),
                'baru' => $jumlah[StatusAspirasi::Baru->value] ?? 0,
                'diproses' => $jumlah[StatusAspirasi::Diproses->value] ?? 0,
                'selesai' => ($jumlah[StatusAspirasi::Selesai->value] ?? 0) + ($jumlah[StatusAspirasi::Ditolak->value] ?? 0),
            ],
            'departemens' => Departemen::urut()->pluck('nama', 'id'),
        ]);
    }

    public function show(Aspirasi $aspirasi): View
    {
        return view('pages.admin.aspirasi.show', [
            'aspirasi' => $aspirasi->load(['departemen:id,nama', 'penanggap:id,name', 'user:id,email']),
            'departemens' => Departemen::urut()->pluck('nama', 'id'),
        ]);
    }

    public function update(AspirasiRequest $request, Aspirasi $aspirasi): RedirectResponse
    {
        $aspirasi->tanggapi(
            $request->enum('status', StatusAspirasi::class),
            $request->validated('tanggapan'),
            $request->integer('departemen_id') ?: null,
            $request->user(),
        );

        return redirect()
            ->route('admin.aspirasi.show', $aspirasi)
            ->with('status', "Aspirasi ditandai \"{$aspirasi->status->label()}\"." . ($aspirasi->tanggapan ? ' Tanggapan terlihat oleh pengirim di Profil Saya.' : ''));
    }

    public function destroy(Aspirasi $aspirasi): RedirectResponse
    {
        $aspirasi->delete();

        return redirect()->route('admin.aspirasi.index')->with('status', "Aspirasi \"{$aspirasi->judul}\" dihapus.");
    }
}
