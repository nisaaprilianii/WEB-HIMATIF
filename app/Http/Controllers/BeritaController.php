<?php

namespace App\Http\Controllers;

use App\Support\CollectionPaginator;
use App\Support\DemoContent;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BeritaController extends Controller
{
    /**
     * Tampilkan halaman Berita & Informasi HIMATIF.
     */
    public function index(Request $request): View
    {
        $kategori = $request->query('kategori');
        $search = trim((string) $request->query('q'));

        // TODO: ganti dengan query model Berita setelah dashboard admin tersedia.
        $beritas = DemoContent::enabled($request) ? DemoContent::berita() : collect();

        $beritas = $beritas
            ->when($kategori, fn($items) => $items->where('category', $kategori))
            ->when($search !== '', fn($items) => $items->filter(
                fn($item) => Str::contains($item['title'] . ' ' . $item['excerpt'], $search, ignoreCase: true)
            ));

        return view('pages.berita.index', [
            'beritas' => CollectionPaginator::make($beritas->values(), $request),
            'kategoris' => config('himatif.kategori_berita'),
            'kategori' => $kategori,
            'search' => $search,
        ]);
    }

    /**
     * Detail berita (wajib login — lihat routes/web.php).
     */
    public function show(Request $request, int $berita): View
    {
        // TODO: ganti dengan Berita::findOrFail() setelah modul Berita dibuat.
        $semua = DemoContent::enabled($request) ? DemoContent::berita() : collect();
        $item = $semua->firstWhere('id', $berita);

        abort_if($item === null, 404);

        return view('pages.berita.show', [
            'berita' => $item,
            'lainnya' => $semua->where('id', '!=', $berita)->take(3),
        ]);
    }
}
