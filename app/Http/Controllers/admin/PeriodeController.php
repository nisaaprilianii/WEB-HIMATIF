<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PeriodeRequest;
use App\Models\Periode;
use App\Support\BerkasPublik;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Menu "Sejarah": kelola periode kepengurusan beserta sejarah, visi, dan misinya.
 */
class PeriodeController extends Controller
{
    public function index(): View
    {
        return view('pages.admin.periode.index', [
            'periodes' => Periode::terbaru()->get(),
        ]);
    }

    public function create(): View
    {
        return view('pages.admin.periode.form', ['periode' => new Periode]);
    }

    public function store(PeriodeRequest $request): RedirectResponse
    {
        $periode = new Periode($request->safe()->except(['banner', 'hapus_banner']));
        $periode->banner = BerkasPublik::ganti(null, $request->file('banner'), false, 'periode');
        $periode->save();

        // Periode pertama otomatis aktif supaya halaman publik langsung punya data.
        if (Periode::count() === 1) {
            $periode->jadikanAktif();
        }

        return redirect()->route('admin.periode.index')->with('status', "Periode {$periode->nama} berhasil ditambahkan.");
    }

    public function edit(Periode $periode): View
    {
        return view('pages.admin.periode.form', ['periode' => $periode]);
    }

    public function update(PeriodeRequest $request, Periode $periode): RedirectResponse
    {
        $periode->fill($request->safe()->except(['banner', 'hapus_banner']));
        $periode->banner = BerkasPublik::ganti($periode->banner, $request->file('banner'), $request->boolean('hapus_banner'), 'periode');
        $periode->save();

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
        
        BerkasPublik::hapus($periode->banner);
        $periode->delete();

        return redirect()->route('admin.periode.index')->with('status', "Periode {$periode->nama} dihapus.");
    }

    public function aktifkan(Periode $periode): RedirectResponse
    {
        $periode->jadikanAktif();

        return back()->with('status', "Periode {$periode->nama} sekarang menjadi periode aktif.");
    }
}
