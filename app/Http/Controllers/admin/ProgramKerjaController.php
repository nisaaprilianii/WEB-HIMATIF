<?php

namespace App\Http\Controllers\Admin;

use App\Enums\VisibilitasProgramKerja as Visibilitas;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProgramKerjaRequest;
use App\Models\Departemen;
use App\Models\Pengurus;
use App\Models\Periode;
use App\Models\ProgramKerja;
use App\Support\BerkasPublik;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ProgramKerjaController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', ProgramKerja::class);

        $filter = $request->only(['q', 'visibilitas', 'departemen', 'status', 'periode']);
        $filter['periode'] ??= Periode::aktif()?->id;

        return view('pages.admin.program-kerja.index', [
            'prokers' => ProgramKerja::query()
                ->dapatDilihatOleh($request->user())
                ->filter($filter)
                ->with(['departemen:id,kode', 'ketuaPelaksana.mahasiswa:id,nama'])
                ->orderByDesc('tanggal_mulai')
                ->paginate(10)
                ->withQueryString(),
            'filter' => $filter,
            'periodes' => Periode::terbaru()->get(['id', 'nama']),
            'departemens' => Departemen::urut()->get(['id', 'kode']),
            'bisaBuat' => $request->user()->can('create', ProgramKerja::class),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', ProgramKerja::class);

        $periode = Periode::aktif();
        abort_unless($periode, 422, 'Belum ada periode aktif. Aktifkan periode di menu Sejarah terlebih dahulu.');

        return view('pages.admin.program-kerja.form', $this->dataForm(
            new ProgramKerja([
                'departemen_id' => ProgramKerja::departemenTerkunci($request->user()),
                'tanggal_mulai' => today(),
                'tanggal_selesai' => today(),
            ]),
            $periode->id,
            $request,
        ));
    }

    public function store(ProgramKerjaRequest $request): RedirectResponse
    {
        Gate::authorize('create', ProgramKerja::class);

        $pk = new ProgramKerja($request->safe()->except(['thumbnail', 'hapus_thumbnail', 'dibatalkan']));
        $pk->forceFill([
            'periode_id' => Periode::aktif()->id,
            'visibilitas' => Visibilitas::Internal,
            'dibatalkan' => false,
            'dibuat_oleh' => $request->user()->id,
            'thumbnail' => $request->file('thumbnail')?->store('program-kerja', 'public'),
        ])->save();

        return redirect()->route('admin.program-kerja.show', $pk)
            ->with('status', "Program kerja \"{$pk->nama}\" ditambahkan dan sudah terlihat oleh seluruh BPH. Klik Publish untuk menampilkannya di website.");
    }

    public function show(ProgramKerja $programKerja): View
    {
        Gate::authorize('view', $programKerja);

        $programKerja->load(['periode:id,nama', 'departemen:id,kode,nama', 'ketuaPelaksana.mahasiswa:id,nama,nim', 'pembuat:id,name']);

        return view('pages.admin.program-kerja.show', ['pk' => $programKerja]);
    }

    public function edit(Request $request, ProgramKerja $programKerja): View
    {
        Gate::authorize('update', $programKerja);

        return view('pages.admin.program-kerja.form', $this->dataForm($programKerja, $programKerja->periode_id, $request));
    }

    public function update(ProgramKerjaRequest $request, ProgramKerja $programKerja): RedirectResponse
    {
        Gate::authorize('update', $programKerja);

        $programKerja->fill($request->safe()->except(['thumbnail', 'hapus_thumbnail', 'dibatalkan']));
        $programKerja->dibatalkan = $request->boolean('dibatalkan');
        $programKerja->thumbnail = BerkasPublik::ganti(
            $programKerja->thumbnail,
            $request->file('thumbnail'),
            $request->boolean('hapus_thumbnail'),
            'program-kerja',
        );
        $programKerja->save();

        return redirect()->route('admin.program-kerja.show', $programKerja)->with('status', 'Program kerja diperbarui.');
    }

    public function destroy(ProgramKerja $programKerja): RedirectResponse
    {
        Gate::authorize('delete', $programKerja);

        BerkasPublik::hapus($programKerja->thumbnail);
        $programKerja->delete();

        return redirect()->route('admin.program-kerja.index')->with('status', "Program kerja \"{$programKerja->nama}\" dihapus.");
    }
    /**
     * Publish (Internal → Terbit) atau Batal Publish (Terbit → Internal).
     */
    public function visibilitas(Request $request, ProgramKerja $programKerja): RedirectResponse
    {
        Gate::authorize('terbitkan', $programKerja);

        $target = Visibilitas::from($request->validate([
            'visibilitas' => ['required', Rule::enum(Visibilitas::class)],
        ])['visibilitas']);

        if ($target === $programKerja->visibilitas) {
            return back();
        }

        if ($target === Visibilitas::Terbit && (! $programKerja->ketua_pelaksana_id || blank($programKerja->deskripsi))) {
            return back()->withErrors(['visibilitas' => 'Ketua pelaksana dan deskripsi wajib diisi sebelum dipublish.']);
        }

        $programKerja->forceFill([
            'visibilitas' => $target,
            'diterbitkan_at' => $target === Visibilitas::Terbit ? now() : null,
        ])->save();

        return back()->with('status', $target === Visibilitas::Terbit
            ? 'Program kerja dipublish dan tampil di website.'
            : 'Publish dibatalkan. Program kerja kembali hanya terlihat oleh BPH.');
    }

    /**
     * @return array<string, mixed>
     */
    private function dataForm(ProgramKerja $pk, int $periodeId, Request $request): array
    {
        return [
            'pk' => $pk,
            'terkunci' => ProgramKerja::departemenTerkunci($request->user()),
            'departemens' => Departemen::urut()->get(['id', 'kode', 'nama']),
            'pengurusOpsi' => Pengurus::query()
                ->where('periode_id', $periodeId)
                ->where('is_aktif', true)
                ->urut()
                ->with(['mahasiswa:id,nama', 'departemen:id,kode'])
                ->get()
                ->map(fn(Pengurus $p) => [
                    'id' => $p->id,
                    'departemen_id' => $p->departemen_id,
                    'label' => $p->mahasiswa->nama . ' · ' . $p->jabatan->label() . ($p->departemen ? ' ' . $p->departemen->kode : ''),
                ])
                ->values(),
        ];
    }
}
