<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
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
            ->with(['periode:id,nama', 'departemen:id,kode,nama', 'pembuat:id,name'])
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
        $rapat->penyelenggara_id = Rapat::penyelenggaraUntuk($request->user(), $rapat->jenis, $rapat->departemen_id);
        $rapat->status = StatusRapat::Dijadwalkan;
        $rapat->save();
        $rapat->perbaruiStatus(); // rapat dengan tanggal lampau langsung menjadi Selesai, dst.

        return redirect()->route('admin.rapat.show', $rapat)
            ->with('status', "Rapat \"{$rapat->judul}\" dijadwalkan.");
    }

    public function show(Rapat $rapat): View
    {
        Gate::authorize('view', $rapat);

        $rapat->load(['periode:id,nama', 'departemen:id,kode,nama', 'penyelenggara:id,kode,nama', 'pembuat:id,name']);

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

        $rapat->fill($request->safe()->except('status'));

        // Rapat Departemen: penyelenggaranya selalu departemen itu. Rapat BPH mempertahankan penyelenggara asalnya.
        if ($rapat->jenis->butuhDepartemen()) {
            $rapat->penyelenggara_id = $rapat->departemen_id;
        }

        $batal = $request->input('status') === 'dibatalkan';

        if ($batal) {
            $rapat->status = StatusRapat::Dibatalkan;
        }

        $rapat->save();

        if (! $batal) {
            $rapat->perbaruiStatus(aktifkanKembali: true);
        }

        return redirect()->route('admin.rapat.show', $rapat)
            ->with('status', "Rapat \"{$rapat->judul}\" diperbarui.");
    }

    public function destroy(Rapat $rapat): RedirectResponse
    {
        Gate::authorize('delete', $rapat);

        if ($rapat->beritaAcara()->exists() || $rapat->absensis()->exists()) {
            return back()->withErrors([
                'rapat' => 'Rapat ini sudah punya berita acara atau data absensi sehingga tidak bisa dihapus. Ubah statusnya menjadi Dibatalkan bila perlu.',
            ]);
        }
        // TODO (Langkah 3): tolak juga bila sudah ada absensi.

        $judul = $rapat->judul;
        $rapat->delete();

        return redirect()->route('admin.rapat.index')->with('status', "Rapat \"{$judul}\" dihapus.");
    }

    /**
     * Cek bentrok jadwal secara langsung (dipanggil form saat tanggal/jam/jenis berubah).
     * Mengembalikan {"pesan": "..."} bila bentrok, {"pesan": null} bila aman.
     */
    public function cekJadwal(Request $request): JsonResponse
    {
        Gate::authorize('create', Rapat::class);

        $validator = Validator::make($request->all(), [
            'jenis' => ['required', Rule::enum(JenisRapat::class)],
            'departemen_id' => ['nullable', 'integer'],
            'tanggal' => ['required', 'date'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'abaikan' => ['nullable', 'integer'],
        ]);

        // Input belum lengkap/valid: biarkan validasi form yang berbicara.
        if ($validator->fails()) {
            return response()->json(['pesan' => null]);
        }

        $jenis = JenisRapat::from($request->string('jenis')->toString());
        $departemenId = $jenis->butuhDepartemen()
            ? (Rapat::departemenTerkunci($request->user()) ?? ($request->integer('departemen_id') ?: null))
            : null;

        $bentrok = Rapat::cariBentrok(
            $jenis,
            $departemenId,
            $request->string('tanggal')->toString(),
            $request->string('jam_mulai')->toString(),
            $request->string('jam_selesai')->toString(),
            $request->integer('abaikan') ?: null,
        );

        return response()->json([
            'pesan' => Rapat::pesanBentrok($bentrok, $jenis, $request->string('tanggal')->toString())['pesan'] ?? null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    /**
     * @return array<string, mixed>
     */
    private function dataForm(User $user, Rapat $rapat): array
    {
        return [
            'rapat' => $rapat,
            'jenisOptions' => collect(Rapat::jenisUntuk($user))
                ->mapWithKeys(fn(JenisRapat $j) => [$j->value => $j->label()])
                ->all(),
            'departemens' => Departemen::urut()->get(['id', 'kode', 'nama']),
            'departemenTerkunci' => Rapat::departemenTerkunci($user),
            'namaKegiatanSaran' => Rapat::query()->whereNotNull('nama_kegiatan')->distinct()->orderBy('nama_kegiatan')->pluck('nama_kegiatan'),
        ];
    }
}
