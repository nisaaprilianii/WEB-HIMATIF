<?php

namespace App\Http\Controllers;

use App\Models\Berita;
use App\Models\Materi;
use App\Support\DemoContent;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    /**
     * Tampilkan halaman beranda HIMATIF.
     */
    public function index(Request $request): View
    {
        $demo = DemoContent::enabled($request);

        return view('pages.home', [
            'beritas' => Berita::tayang()->latest('diterbitkan_at')->take(3)->get()->map(fn(Berita $b) => $b->kartu()),
            'materis' => Materi::terbit()->with('mataKuliah')->latest('diterbitkan_at')->take(3)->get()->map(fn(Materi $m) => $m->kartu()),
            'kegiatans' => $demo ? DemoContent::kegiatan() : collect(),
        ]);
    }
}
