<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MataKuliah;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Daftar mata kuliah (master untuk materi). Ditambah/diubah langsung di satu halaman.
 */
class MataKuliahController extends Controller
{
    public function index(): View
    {
        return view('pages.admin.materi.mata-kuliah', [
            'mataKuliahs' => MataKuliah::withCount('materis')->orderBy('semester')->orderBy('nama')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $mk = MataKuliah::create($this->validasi($request));

        return back()->with('status', "Mata kuliah {$mk->nama} ditambahkan.");
    }

    public function update(Request $request, MataKuliah $mataKuliah): RedirectResponse
    {
        $mataKuliah->update($this->validasi($request, $mataKuliah));

        return back()->with('status', "Mata kuliah {$mataKuliah->nama} diperbarui.");
    }

    public function destroy(MataKuliah $mataKuliah): RedirectResponse
    {
        if ($mataKuliah->materis()->exists()) {
            return back()->withErrors(['mata_kuliah' => "{$mataKuliah->nama} masih punya materi. Hapus atau pindahkan materinya dulu."]);
        }

        $mataKuliah->delete();

        return back()->with('status', "Mata kuliah {$mataKuliah->nama} dihapus.");
    }

    /**
     * @return array{nama: string, semester: int}
     */
    private function validasi(Request $request, ?MataKuliah $mk = null): array
    {
        return $request->validate([
            'nama' => ['required', 'string', 'max:100', Rule::unique('mata_kuliahs', 'nama')->ignore($mk)],
            'semester' => ['required', 'integer', 'between:1,8'],
        ], ['nama.unique' => 'Mata kuliah ini sudah ada.']);
    }
}
