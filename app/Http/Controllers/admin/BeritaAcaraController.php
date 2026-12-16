<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusBeritaAcara;
use App\Enums\StatusRapat;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BeritaAcaraRequest;
use App\Models\BeritaAcara;
use App\Models\Periode;
use App\Models\Rapat;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class BeritaAcaraController extends Controller
{
    /**
     * Semua orang: berita acara yang sudah dikirim.
     * Penulis: ditambah rapat yang menjadi tanggung jawabnya (belum dibuat / draft).
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $periode = Periode::aktif();

        $rapats = Rapat::query()
            ->with(['departemen:id,kode', 'penyelenggara:id,kode', 'beritaAcara'])
            ->when($periode, fn($q) => $q->where('periode_id', $periode->id), fn($q) => $q->whereRaw('1 = 0'))
            ->where('status', '!=', StatusRapat::Dibatalkan->value)
            ->whereDate('tanggal', '<=', today())
            ->where(function (Builder $q) use ($user) {
                $q->whereHas('beritaAcara', fn($b) => $b->where('status', StatusBeritaAcara::Terkirim->value))
                    ->orWhere(fn(Builder $w) => $w->dapatDitulisOleh($user));
            })
            ->orderByDesc('tanggal')
            ->orderByDesc('jam_mulai')
            ->paginate(10)
            ->withQueryString();

        return view('pages.admin.berita-acara.index', ['rapats' => $rapats]);
    }

    public function show(Rapat $rapat): View
    {
        Gate::authorize('lihatBeritaAcara', $rapat);

        $rapat->load([
            'periode:id,nama',
            'departemen:id,kode,nama',
            'penyelenggara:id,kode,nama',
            'beritaAcara.penulis:id,name',
            'beritaAcara.pengirim:id,name',
        ]);

        return view('pages.admin.berita-acara.show', [
            'rapat' => $rapat,
            'ba' => $rapat->beritaAcara,
            'bisaMenulis' => Gate::allows('tulisBeritaAcara', $rapat),
        ]);
    }

    public function edit(Rapat $rapat): View|RedirectResponse
    {
        Gate::authorize('tulisBeritaAcara', $rapat);

        $ba = $rapat->beritaAcara ?? new BeritaAcara();

        if ($ba->isTerkirim()) {
            return redirect()->route('admin.berita-acara.show', $rapat)
                ->withErrors(['berita_acara' => 'Berita acara sudah dikirim dan terkunci. Tarik kembali ke draft bila perlu merevisi.']);
        }

        return view('pages.admin.berita-acara.form', ['rapat' => $rapat->load('penyelenggara:id,kode'), 'ba' => $ba]);
    }

    public function update(BeritaAcaraRequest $request, Rapat $rapat): RedirectResponse
    {
        $ba = $rapat->beritaAcara ?? $rapat->beritaAcara()->make();

        if ($ba->isTerkirim()) {
            return redirect()->route('admin.berita-acara.show', $rapat)
                ->withErrors(['berita_acara' => 'Berita acara sudah dikirim dan terkunci. Tarik kembali ke draft bila perlu merevisi.']);
        }

        $ba->fill($request->safe()->only(['pembahasan', 'keputusan', 'tindak_lanjut']));

        if (! $ba->exists) {
            $ba->ditulis_oleh = $request->user()->id;
        }

        $kirim = $request->input('aksi') === 'kirim';

        if ($kirim) {
            $ba->status = StatusBeritaAcara::Terkirim;
            $ba->disubmit_oleh = $request->user()->id;
            $ba->disubmit_at = now();
        } else {
            $ba->status = StatusBeritaAcara::Draft;
        }

        $ba->save();

        return $kirim
            ? redirect()->route('admin.berita-acara.show', $rapat)->with('status', 'Berita acara dikirim dan sekarang bisa dibaca seluruh pengurus.')
            : redirect()->route('admin.berita-acara.edit', $rapat)->with('status', 'Draft berita acara disimpan.');
    }

    /**
     * Tarik berita acara yang sudah dikirim kembali menjadi draft (tersembunyi dari pengurus lain).
     */
    public function tarik(Rapat $rapat): RedirectResponse
    {
        Gate::authorize('tulisBeritaAcara', $rapat);

        $ba = $rapat->beritaAcara;
        abort_unless($ba?->isTerkirim(), 404);

        $ba->forceFill([
            'status' => StatusBeritaAcara::Draft,
            'disubmit_at' => null,
            'disubmit_oleh' => null,
        ])->save();

        return redirect()->route('admin.berita-acara.edit', $rapat)
            ->with('status', 'Berita acara ditarik kembali menjadi draft dan tidak lagi terlihat oleh pengurus lain.');
    }
}