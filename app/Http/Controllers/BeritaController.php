<?php

namespace App\Http\Controllers;

use App\Models\Berita;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class BeritaController extends Controller
{
    /**
     * Daftar berita publik (boleh dilihat tamu).
     */
    public function index(Request $request): View
    {
        $kategori = $request->query('kategori');
        $search = trim((string) $request->query('q'));

        $beritas = Berita::tayang()
            ->when($kategori, fn($q) => $q->where('kategori', $kategori))
            ->when($search !== '', fn($q) => $q->where(
                fn($q) => $q->where('judul', 'like', "%{$search}%")->orWhere('ringkasan', 'like', "%{$search}%")
            ))
            ->latest('diterbitkan_at')
            ->paginate(9)
            ->withQueryString()
            ->through(fn(Berita $berita) => $berita->kartu());

        return view('pages.berita.index', [
            'beritas' => $beritas,
            'kategoris' => config('himatif.kategori_berita'),
            'kategori' => $kategori,
            'search' => $search,
        ]);
    }

    /**
     * Detail berita (wajib login — lihat routes/web.php).
     * Draft & berita terjadwal hanya bisa dibuka admin (untuk pratinjau).
     */
    public function show(Request $request, Berita $berita): View
    {
        abort_unless($berita->isTayang() || $request->user()->can('kelola-berita'), 404);

        return view('pages.berita.show', [
            'berita' => $berita,
            // Utamakan kategori yang sama, lalu terbaru.
            'lainnya' => Berita::tayang()
                ->whereKeyNot($berita->id)
                ->orderByRaw('kategori = ? desc', [$berita->kategori])
                ->latest('diterbitkan_at')
                ->take(3)
                ->get()
                ->map(fn(Berita $b) => $b->kartu()),
        ]);
    }
}
