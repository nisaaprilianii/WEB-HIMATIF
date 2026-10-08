<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DivisiRequest;
use App\Models\ArsipPengurus;
use App\Models\Departemen;
use App\Models\Divisi;
use Illuminate\Http\RedirectResponse;

/**
 * Divisi dikelola langsung dari halaman edit departemen.
 */
class DivisiController extends Controller
{
    public function store(DivisiRequest $request, Departemen $departemen): RedirectResponse
    {
        $departemen->divisis()->create([
            'nama' => $request->validated('nama'),
            'urutan' => $request->validated('urutan') ?? $departemen->divisis()->max('urutan') + 1,
        ]);

        return back()->with('status', 'Divisi ditambahkan.');
    }

    public function update(DivisiRequest $request, Departemen $departemen, Divisi $divisi): RedirectResponse
    {
        $divisi->update([
            'nama' => $request->validated('nama'),
            'urutan' => $request->validated('urutan') ?? $divisi->urutan,
        ]);

        return back()->with('status', 'Divisi diperbarui.');
    }

    public function destroy(Departemen $departemen, Divisi $divisi): RedirectResponse
    {
        // DivisiController::destroy()
        if ($divisi->pengurus()->exists() || ArsipPengurus::where('divisi_id', $divisi->id)->exists()) {
            return back()->withErrors(['divisi' => "{$divisi->nama} masih punya pengurus. Pindahkan pengurusnya ke divisi lain dulu."]);
        }
        $divisi->delete();

        return back()->with('status', "{$divisi->nama} dihapus.");
    }
}
