<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DepartemenRequest;
use App\Models\ArsipPengurus;
use App\Models\Departemen;
use App\Support\BerkasPublik;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class DepartemenController extends Controller
{
    public function index(): View
    {
        return view('pages.admin.departemen.index', [
            'departemens' => Departemen::urut()->withCount('divisis')->get(),
        ]);
    }

    public function create(): View
    {
        return view('pages.admin.departemen.form', [
            'departemen' => new Departemen(['urutan' => Departemen::max('urutan') + 1]),
        ]);
    }

    public function store(DepartemenRequest $request): RedirectResponse
    {
        $departemen = new Departemen($request->safe()->except(['logo', 'hapus_logo']));
        $departemen->logo = BerkasPublik::ganti(null, $request->file('logo'), false, 'departemen');
        $departemen->save();

        // Langsung ke halaman edit supaya admin bisa menambah divisi.
        return redirect()->route('admin.departemen.edit', $departemen)
            ->with('status', "Departemen {$departemen->kode} ditambahkan. Silakan tambahkan divisinya.");
    }

    public function edit(Departemen $departemen): View
    {
        return view('pages.admin.departemen.form', [
            'departemen' => $departemen->load('divisis'),
        ]);
    }

    public function update(DepartemenRequest $request, Departemen $departemen): RedirectResponse
    {
        $departemen->fill($request->safe()->except(['logo', 'hapus_logo']));
        $departemen->logo = BerkasPublik::ganti($departemen->logo, $request->file('logo'), $request->boolean('hapus_logo'), 'departemen');
        $departemen->save();

        return redirect()->route('admin.departemen.index')->with('status', "Departemen {$departemen->kode} diperbarui.");
    }

    public function destroy(Departemen $departemen): RedirectResponse
    {
        // DepartemenController::destroy()
        if ($departemen->pengurus()->exists() || ArsipPengurus::where('departemen_id', $departemen->id)->exists()) {
            return back()->withErrors(['departemen' => "Departemen {$departemen->kode} masih punya pengurus (termasuk periode lama). Pindahkan atau hapus pengurusnya dulu."]);
        }
        BerkasPublik::hapus($departemen->logo);
        $departemen->delete(); // divisi ikut terhapus (cascadeOnDelete)

        return redirect()->route('admin.departemen.index')->with('status', "Departemen {$departemen->kode} dihapus.");
    }
}
