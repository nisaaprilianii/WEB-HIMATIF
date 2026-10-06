<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusBerita;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BeritaRequest;
use App\Models\Berita;
use App\Support\BerkasPublik;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BeritaController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->only(['q', 'kategori', 'status', 'urut']);

        return view('pages.admin.berita.index', [
            'beritas' => Berita::filter($filter)->paginate(10)->withQueryString(),
            'filter' => $filter,
        ]);
    }

    public function create(): View
    {
        return view('pages.admin.berita.form', ['berita' => new Berita([
            'kategori' => config('himatif.kategori_berita')[0],
            'status' => StatusBerita::Terbit,
            'diterbitkan_at' => now()->startOfMinute(),
        ])]);
    }

    public function store(BeritaRequest $request): RedirectResponse
    {
        $berita = new Berita($request->safe()->except('thumbnail'));
        $berita->thumbnail = $request->file('thumbnail')->store('berita', 'public');
        $berita->penulis()->associate($request->user());
        $berita->save();

        return redirect()->route('admin.berita.index')->with('status', $this->pesan($berita, 'ditambahkan'));
    }

    public function edit(Berita $berita): View
    {
        return view('pages.admin.berita.form', ['berita' => $berita]);
    }

    public function update(BeritaRequest $request, Berita $berita): RedirectResponse
    {
        $berita->fill($request->safe()->except('thumbnail'));
        $berita->thumbnail = BerkasPublik::ganti($berita->thumbnail, $request->file('thumbnail'), false, 'berita');
        $berita->save();

        return redirect()->route('admin.berita.index')->with('status', $this->pesan($berita, 'diperbarui'));
    }

    public function destroy(Berita $berita): RedirectResponse
    {
        BerkasPublik::hapus($berita->thumbnail);
        // Catatan: gambar di dalam isi berita (berita/konten) tidak ikut dihapus, karena
        // bisa saja dipakai ulang di berita lain lewat salin-tempel.
        $berita->delete();

        return redirect()->route('admin.berita.index')->with('status', "Berita \"{$berita->judul}\" dihapus.");
    }

    /**
     * Unggahan gambar dari editor Trix (dipanggil lewat fetch, balasan JSON).
     */
    public function unggahGambar(Request $request): JsonResponse
    {
        $request->validate(['gambar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048']]);

        $path = $request->file('gambar')->store('berita/konten', 'public');

        // URL relatif (/storage/...), bukan absolut: HTML berita tetap benar walau APP_URL/domain berganti.
        return response()->json(['url' => '/storage/' . $path]);
    }

    private function pesan(Berita $berita, string $aksi): string
    {
        $keterangan = match (true) {
            $berita->status === StatusBerita::Draft => 'sebagai draft (belum tampil di website)',
            $berita->isTerjadwal() => 'dan akan tampil otomatis pada ' . $berita->diterbitkan_at->translatedFormat('d F Y, H.i'),
            default => 'dan sudah tampil di website',
        };

        return "Berita \"{$berita->judul}\" {$aksi} {$keterangan}.";
    }
}
