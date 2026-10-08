<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusBerita;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MateriRequest;
use App\Models\MataKuliah;
use App\Models\Materi;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MateriController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->only(['q', 'mata_kuliah', 'semester', 'tahun']);

        return view('pages.admin.materi.index', [
            'materis' => Materi::filter($filter)->with('mataKuliah')->latest()->paginate(10)->withQueryString(),
            'filter' => $filter,
            'statistik' => [
                'total' => Materi::count(),
                'terbit' => Materi::terbit()->count(),
                'draft' => Materi::where('status', StatusBerita::Draft)->count(),
                'mata_kuliah' => MataKuliah::whereHas('materis', fn($q) => $q->terbit())->count(),
            ],
            'mataKuliahs' => MataKuliah::orderBy('nama')->pluck('nama', 'id'),
            'tahuns' => Materi::distinct()->orderByDesc('tahun_ajaran')->pluck('tahun_ajaran'),
        ]);
    }

    public function create(): View
    {
        return view('pages.admin.materi.form', $this->dataForm(new Materi([
            'status' => StatusBerita::Draft,
            'tahun_ajaran' => Materi::pilihanTahunAjaran()[0],
        ])));
    }

    public function store(MateriRequest $request): RedirectResponse
    {
        $materi = new Materi($request->safe()->except('file'));
        $materi->gantiFile($request->file('file'));
        $materi->penulis()->associate($request->user());
        $materi->save();

        return redirect()->route('admin.materi.index')->with('status', $this->pesan($materi, 'ditambahkan'));
    }

    public function edit(Materi $materi): View
    {
        return view('pages.admin.materi.form', $this->dataForm($materi));
    }

    public function update(MateriRequest $request, Materi $materi): RedirectResponse
    {
        $materi->fill($request->safe()->except('file'));

        if ($request->hasFile('file')) {
            $materi->gantiFile($request->file('file'));
        }

        $materi->save();

        return redirect()->route('admin.materi.index')->with('status', $this->pesan($materi, 'diperbarui'));
    }

    public function destroy(Materi $materi): RedirectResponse
    {
        $materi->hapusFile();
        $materi->delete();

        return redirect()->route('admin.materi.index')->with('status', "Materi \"{$materi->judul}\" dan file-nya dihapus.");
    }

    /**
     * @return array<string, mixed>
     */
    private function dataForm(Materi $materi): array
    {
        $mataKuliahs = MataKuliah::orderBy('nama')->get(['id', 'nama', 'semester']);

        return [
            'materi' => $materi,
            'mataKuliahs' => $mataKuliahs,
            // { id: {nama, semester} } untuk preview & semester otomatis (Alpine).
            'infoMataKuliah' => $mataKuliahs->mapWithKeys(fn(MataKuliah $mk) => [$mk->id => ['nama' => $mk->nama, 'semester' => $mk->semester]]),
            'tahuns' => Materi::pilihanTahunAjaran(),
        ];
    }

    private function pesan(Materi $materi, string $aksi): string
    {
        return "Materi \"{$materi->judul}\" {$aksi}" . ($materi->isTerbit() ? ' dan sudah tampil di website.' : ' sebagai draft.');
    }
}
