<?php

namespace App\Http\Controllers;

use App\Models\Materi;
use Illuminate\Contracts\View\View;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MateriController extends Controller
{
    /**
     * Daftar materi (boleh dilihat tamu).
     */
    public function index(Request $request): View
    {
        $semester = $request->integer('semester') ?: null;
        $search = trim((string) $request->query('q'));
        $sort = $request->query('urut', 'terbaru');

        $materis = Materi::terbit()
            ->with('mataKuliah')
            ->filter(['q' => $search, 'semester' => $semester])
            ->when($sort === 'nama', fn($q) => $q->orderBy('judul'), fn($q) => $q->latest('diterbitkan_at'))
            ->paginate(12)
            ->withQueryString()
            ->through(fn(Materi $m) => $m->kartu());

        return view('pages.materi.index', [
            'materis' => $materis,
            'semesters' => range(1, 8),
            'semester' => $semester,
            'search' => $search,
            'sort' => $sort,
        ]);
    }

    /**
     * Detail materi (wajib login). Draft hanya bisa dibuka admin untuk pratinjau.
     */
    public function show(Request $request, Materi $materi): View
    {
        abort_unless($materi->isTerbit() || $request->user()->can('kelola-materi'), 404);

        return view('pages.materi.show', ['materi' => $materi->load('mataKuliah')]);
    }

    /**
     * Unduh file (file private, tidak punya URL langsung). ?buka=1 → PDF dibuka di tab browser.
     */
    public function unduh(Request $request, Materi $materi): StreamedResponse
    {
        abort_unless($materi->isTerbit() || $request->user()->can('kelola-materi'), 404);
        abort_unless(Storage::disk('local')->exists($materi->file_path), 404);

        $buka = $request->boolean('buka') && $materi->file_tipe === 'pdf';

        // Hanya unduhan mahasiswa yang dihitung (admin yang memeriksa file tidak menambah angka).
        if ($materi->isTerbit() && ! $request->user()->can('kelola-materi')) {
            $materi->increment('jumlah_unduh');
        }

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('local');

        return $disk->response(
            $materi->file_path,
            $materi->namaUnduhan(),
            [],
            $buka ? 'inline' : 'attachment',
        );
    }
}
