<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Jabatan;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PengurusRequest;
use App\Models\Departemen;
use App\Models\Mahasiswa;
use App\Models\Pengurus;
use App\Models\Periode;
use App\Support\BerkasPublik;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Data BPH (pengurus per periode).
 */
class BphController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->only(['q', 'periode', 'departemen', 'jabatan']);

        return view('pages.admin.bph.index', [
            'penguruses' => Pengurus::filter($filter)
                ->with(['mahasiswa:id,nim,nama', 'periode:id,nama', 'departemen:id,kode', 'divisi:id,nama'])
                ->urut()
                ->paginate(20)
                ->withQueryString(),
            'filter' => $filter,
            'periodes' => Periode::terbaru()->pluck('nama', 'id'),
            'departemens' => Departemen::urut()->pluck('kode', 'id'),
        ]);
    }

    public function create(): View
    {
        return view('pages.admin.bph.form', $this->dataForm(new Pengurus([
            'periode_id' => Periode::aktif()?->id,
            'is_aktif' => true,
        ])));
    }

    public function store(PengurusRequest $request): RedirectResponse
    {
        $pengurus = DB::transaction(function () use ($request) {
            $mahasiswa = $request->validated('sumber') === 'manual'
                ? Mahasiswa::create($request->safe()->only(['nim', 'nama', 'angkatan', 'kelas', 'email', 'whatsapp']))
                : Mahasiswa::findOrFail($request->validated('mahasiswa_id'));

            $pengurus = new Pengurus($request->safe()->only(['periode_id', 'jabatan', 'departemen_id', 'divisi_id', 'is_aktif']));
            $pengurus->mahasiswa()->associate($mahasiswa);
            $pengurus->foto = BerkasPublik::ganti(null, $request->file('foto'), false, 'pengurus');
            $pengurus->save();

            return $pengurus;
        });

        return redirect()->route('admin.bph.show', $pengurus)
            ->with('status', "{$pengurus->mahasiswa->nama} ditambahkan sebagai {$pengurus->jabatan->label()}.");
    }

    public function show(Pengurus $pengurus): View
    {
        return view('pages.admin.bph.show', [
            'pengurus' => $pengurus->load(['mahasiswa.user', 'periode', 'departemen', 'divisi']),
            // Riwayat jabatan orang yang sama di periode lain.
            'riwayat' => Pengurus::where('mahasiswa_id', $pengurus->mahasiswa_id)
                ->whereKeyNot($pengurus->id)
                ->with(['periode:id,nama', 'departemen:id,kode'])
                ->urut()
                ->get(),
        ]);
    }

    public function edit(Pengurus $pengurus): View
    {
        return view('pages.admin.bph.form', $this->dataForm($pengurus->load('mahasiswa')));
    }

    public function update(PengurusRequest $request, Pengurus $pengurus): RedirectResponse
    {
        $pengurus->fill($request->safe()->only(['periode_id', 'jabatan', 'departemen_id', 'divisi_id', 'is_aktif']));
        $pengurus->foto = BerkasPublik::ganti($pengurus->foto, $request->file('foto'), $request->boolean('hapus_foto'), 'pengurus');
        $pengurus->save();

        return redirect()->route('admin.bph.show', $pengurus)->with('status', 'Data kepengurusan diperbarui.');
    }

    public function destroy(Pengurus $pengurus): RedirectResponse
    {
        if ($pengurus->absensis()->exists()) {
            return back()->withErrors([
                'pengurus' => "{$pengurus->mahasiswa->nama} punya riwayat absensi sehingga tidak bisa dihapus. Ubah statusnya menjadi Tidak Aktif.",
            ]);
        }

        BerkasPublik::hapus($pengurus->foto);
        $pengurus->delete();

        return redirect()->route('admin.bph.index')
            ->with('status', "{$pengurus->mahasiswa->nama} dihapus dari Data BPH. Data mahasiswanya tetap ada.");
    }

    /**
     * Pencarian untuk kotak "Cari Mahasiswa" di form (dipanggil lewat fetch, balasan JSON).
     */
    public function cariMahasiswa(Request $request): JsonResponse
    {
        $cari = trim((string) $request->query('q'));

        if (mb_strlen($cari) < 2) {
            return response()->json([]);
        }

        return response()->json(
            Mahasiswa::where(fn($q) => $q->where('nim', 'like', "%{$cari}%")->orWhere('nama', 'like', "%{$cari}%"))
                ->orderBy('nama')
                ->limit(10)
                ->get(['id', 'nim', 'nama', 'angkatan', 'kelas', 'email', 'whatsapp'])
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function dataForm(Pengurus $pengurus): array
    {
        $departemens = Departemen::urut()->with('divisis:id,departemen_id,nama')->get();

        return [
            'pengurus' => $pengurus,
            'periodes' => Periode::terbaru()->pluck('nama', 'id'),
            'departemens' => $departemens,
            // { departemen_id: [{id, nama}, ...] } untuk dropdown Divisi yang mengikuti Departemen (Alpine).
            'divisiPerDepartemen' => $departemens->mapWithKeys(fn(Departemen $d) => [
                $d->id => $d->divisis->map(fn($v) => ['id' => $v->id, 'nama' => $v->nama])->values(),
            ]),
            // { value: {label, inti, divisi} } supaya form tahu field mana yang perlu ditampilkan.
            'jabatans' => collect(Jabatan::cases())->mapWithKeys(fn(Jabatan $j) => [$j->value => [
                'label' => $j->label(),
                'inti' => $j->isInti(),
                'divisi' => $j->bolehDivisi(),
            ]]),
            'angkatans' => array_combine($tahun = range((int) date('Y'), 2010), $tahun),
            // Setelah validasi gagal, tampilkan lagi mahasiswa yang tadi dipilih.
            'terpilih' => old('mahasiswa_id') ? Mahasiswa::find(old('mahasiswa_id')) : null,
        ];
    }
}
