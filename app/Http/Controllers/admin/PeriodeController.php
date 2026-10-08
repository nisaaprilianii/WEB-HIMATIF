<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Jabatan;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PeriodeRequest;
use App\Models\ArsipPengurus;
use App\Models\Departemen;
use App\Models\Periode;
use App\Support\BerkasPublik;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

/**
 * Menu "Sejarah": kelola periode kepengurusan beserta sejarah, visi, misi,
 * dan (untuk periode lama) susunan pengurus yang diketik manual.
 */
class PeriodeController extends Controller
{
    public function index(): View
    {
        return view('pages.admin.periode.index', [
            'periodes' => Periode::terbaru()->withCount(['pengurus', 'arsipPengurus'])->get(),
        ]);
    }

    public function create(): View
    {
        return view('pages.admin.periode.form', $this->dataForm(new Periode));
    }

    public function store(PeriodeRequest $request): RedirectResponse
    {
        $periode = DB::transaction(function () use ($request) {
            $periode = new Periode($request->safe()->except(['banner', 'hapus_banner', 'struktur']));
            $periode->banner = BerkasPublik::ganti(null, $request->file('banner'), false, 'periode');
            $periode->save();

            $this->simpanArsip($request, $periode);

            return $periode;
        });

        // Periode pertama otomatis aktif supaya halaman publik langsung punya data.
        if (Periode::count() === 1) {
            $periode->jadikanAktif();
        }

        return redirect()->route('admin.periode.index')->with('status', "Periode {$periode->nama} berhasil ditambahkan.");
    }

    public function edit(Periode $periode): View
    {
        return view('pages.admin.periode.form', $this->dataForm($periode));
    }

    public function update(PeriodeRequest $request, Periode $periode): RedirectResponse
    {
        DB::transaction(function () use ($request, $periode) {
            $periode->fill($request->safe()->except(['banner', 'hapus_banner', 'struktur']));
            $periode->banner = BerkasPublik::ganti($periode->banner, $request->file('banner'), $request->boolean('hapus_banner'), 'periode');
            $periode->save();

            $this->simpanArsip($request, $periode);
        });

        return redirect()->route('admin.periode.index')->with('status', "Periode {$periode->nama} berhasil diperbarui.");
    }

    public function destroy(Periode $periode): RedirectResponse
    {
        if ($periode->is_aktif) {
            return back()->withErrors(['periode' => 'Periode yang sedang aktif tidak bisa dihapus. Aktifkan periode lain terlebih dahulu.']);
        }

        if ($periode->pengurus()->exists()) {
            return back()->withErrors(['periode' => "Periode {$periode->nama} masih punya data BPH. Hapus pengurusnya dulu di menu Data BPH."]);
        }

        // Arsip pengurus ikut terhapus (cascade); fotonya dihapus manual.
        $periode->arsipPengurus->each(fn(ArsipPengurus $a) => BerkasPublik::hapus($a->foto));
        BerkasPublik::hapus($periode->banner);
        $periode->delete();

        return redirect()->route('admin.periode.index')->with('status', "Periode {$periode->nama} dihapus.");
    }

    public function aktifkan(Periode $periode): RedirectResponse
    {
        $periode->jadikanAktif();

        return back()->with('status', "Periode {$periode->nama} sekarang menjadi periode aktif.");
    }

    /**
     * Sinkronkan struktur manual dengan isian form:
     * baris berisi nama → simpan/perbarui; baris dikosongkan atau dihapus dari form → dihapus.
     * Periode yang sudah punya Data BPH dilewati (struktur selalu dari Data BPH).
     */
    private function simpanArsip(PeriodeRequest $request, Periode $periode): void
    {
        if ($periode->pengurus()->exists() || ! $request->has('struktur')) {
            return;
        }

        $lama = $periode->arsipPengurus()->get()->keyBy('id');
        $dipakai = [];
        $urutan = 0;

        foreach ($request->validated('struktur', []) as $kunci => $baris) {
            $arsip = $lama->get($baris['id'] ?? 0);

            if (blank($baris['nama'] ?? null)) {
                continue; // tidak dipakai → kalau baris lama, ikut terhapus di bawah
            }

            $jabatan = Jabatan::from($baris['jabatan']);
            $arsip ??= $periode->arsipPengurus()->make();
            $arsip->fill([
                'jabatan' => $jabatan,
                'departemen_id' => $jabatan->isInti() ? null : ($baris['departemen_id'] ?? null),
                'divisi_id' => $jabatan->bolehDivisi() ? ($baris['divisi_id'] ?? null) : null,
                'nama' => trim($baris['nama']),
                'urutan' => $urutan++,
            ]);
            $arsip->foto = BerkasPublik::ganti(
                $arsip->foto,
                $request->file("struktur.{$kunci}.foto"),
                (bool) ($baris['hapus_foto'] ?? false),
                'arsip-pengurus',
            );
            $arsip->save();

            $dipakai[] = $arsip->id;
        }

        $lama->except($dipakai)->each(function (ArsipPengurus $arsip) {
            BerkasPublik::hapus($arsip->foto);
            $arsip->delete();
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function dataForm(Periode $periode): array
    {
        return [
            'periode' => $periode,
            'pakaiDataBph' => $periode->exists && $periode->pengurus()->exists(),
            'jumlahBph' => $periode->exists ? $periode->pengurus()->count() : 0,
            'departemens' => Departemen::urut()->with('divisis')->get(),
            'arsip' => $periode->exists ? $periode->arsipPengurus()->get() : collect(),
        ];
    }
}
