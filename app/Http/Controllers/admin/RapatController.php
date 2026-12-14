<?php

namespace App\Http\Controllers\Admin;

use App\Enums\JenisRapat;
use App\Enums\StatusRapat;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RapatRequest;
use App\Models\Departemen;
use App\Models\Periode;
use App\Models\Rapat;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class RapatController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Rapat::class);

        $user = $request->user();
        $filter = $request->only(['q', 'jenis', 'status', 'waktu', 'periode']);
        $periodes = Periode::terbaru()->get();
        $periode = $periodes->firstWhere('id', (int) ($filter['periode'] ?? 0)) ?? $periodes->firstWhere('is_aktif', true);

        $rapats = Rapat::query()
            ->dapatDilihatOleh($user)
            ->with(['departemen:id,kode', 'divisi:id,nama'])
            ->when($periode, fn($q) => $q->where('periode_id', $periode->id), fn($q) => $q->whereRaw('1 = 0'))
            ->filter($filter)
            ->when(
                ($filter['waktu'] ?? null) === 'mendatang',
                fn($q) => $q->orderBy('tanggal')->orderBy('jam_mulai'),
                fn($q) => $q->orderByDesc('tanggal')->orderByDesc('jam_mulai'),
            )
            ->paginate(10)
            ->withQueryString();

        return view('pages.admin.rapat.index', [
            'rapats' => $rapats,
            'filter' => $filter,
            'periodes' => $periodes,
            'periode' => $periode,
            'bisaKelola' => $user->can('create', Rapat::class),
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        Gate::authorize('create', Rapat::class);

        if (! Periode::aktif()) {
            return redirect()->route('admin.rapat.index')
                ->withErrors(['periode' => 'Belum ada periode aktif. Aktifkan satu periode di menu Sejarah dulu.']);
        }

        $user = $request->user();

        $rapat = new Rapat([
            'jenis' => Rapat::jenisUntuk($user)[0],
            'status' => StatusRapat::Dijadwalkan,
            'tanggal' => now()->toDateString(),
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
        ]);

        return view('pages.admin.rapat.form', $this->dataForm($user, $rapat));
    }

    public function store(RapatRequest $request): RedirectResponse
    {
        Gate::authorize('create', Rapat::class);

        $periode = Periode::aktif();

        if (! $periode) {
            return back()->withInput()->withErrors(['periode' => 'Belum ada periode aktif.']);
        }

        $rapat = new Rapat($request->safe()->except('status'));
        $rapat->periode_id = $periode->id;
        $rapat->dibuat_oleh = $request->user()->id;
        $rapat->status = StatusRapat::Dijadwalkan;
        $rapat->save();

        return redirect()->route('admin.rapat.show', $rapat)
            ->with('status', "Rapat \"{$rapat->judul}\" dijadwalkan.");
    }

    public function show(Rapat $rapat): View
    {
        Gate::authorize('view', $rapat);

        $rapat->load(['periode:id,nama', 'departemen:id,kode,nama', 'divisi:id,nama', 'pembuat:id,name']);

        return view('pages.admin.rapat.show', [
            'rapat' => $rapat,
            'peserta' => $rapat->pesertaPengurus()
                ->urut()
                ->with(['mahasiswa:id,nama,nim', 'departemen:id,kode', 'divisi:id,nama'])
                ->get(),
            'bisaKelola' => Gate::allows('update', $rapat),
        ]);
    }

    public function edit(Request $request, Rapat $rapat): View
    {
        Gate::authorize('update', $rapat);

        return view('pages.admin.rapat.form', $this->dataForm($request->user(), $rapat));
    }

    public function update(RapatRequest $request, Rapat $rapat): RedirectResponse
    {
        Gate::authorize('update', $rapat);

        $rapat->fill($request->validated())->save();

        return redirect()->route('admin.rapat.show', $rapat)
            ->with('status', "Rapat \"{$rapat->judul}\" diperbarui.");
    }

    public function destroy(Rapat $rapat): RedirectResponse
    {
        Gate::authorize('delete', $rapat);

        // TODO (Langkah 2-3): tolak hapus bila sudah ada berita acara / absensi; sarankan status "Dibatalkan".
        $judul = $rapat->judul;
        $rapat->delete();

        return redirect()->route('admin.rapat.index')->with('status', "Rapat \"{$judul}\" dihapus.");
    }

    /**
     * @return array<string, mixed>
     */
    private function dataForm(User $user, Rapat $rapat): array
    {
        $departemens = Departemen::urut()->with('divisis')->get();

        return [
            'rapat' => $rapat,
            'jenisOptions' => collect(Rapat::jenisUntuk($user))
                ->mapWithKeys(fn(JenisRapat $j) => [$j->value => $j->label()])
                ->all(),
            'departemens' => $departemens,
            'departemenTerkunci' => Rapat::departemenTerkunci($user),
            // {departemen_id: [{id, nama}, ...]} untuk dropdown divisi yang mengikuti departemen (Alpine).
            'divisiMap' => $departemens->mapWithKeys(fn(Departemen $d) => [
                $d->id => $d->divisis->map(fn($v) => ['id' => $v->id, 'nama' => $v->nama])->values(),
            ]),
        ];
    }
}