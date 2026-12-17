<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusBeritaAcara;
use App\Enums\StatusRapat;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BeritaAcaraRequest;
use App\Models\BeritaAcara;
use App\Models\BeritaAcaraDokumentasi;
use App\Models\Periode;
use App\Models\Rapat;
use App\Support\DokumenBeritaAcara;
use App\Support\EksporBeritaAcara;
use App\Support\GambarDokumentasi;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BeritaAcaraController extends Controller
{
    private const PESAN_TERKUNCI = 'Berita acara sudah dikirim dan terkunci. Tarik kembali ke draft bila perlu merevisi.';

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

    /**
     * Pratinjau dokumen (tampilan kertas) + tombol unduh PDF/Word.
     */
    public function show(Rapat $rapat): View
    {
        Gate::authorize('lihatBeritaAcara', $rapat);

        $ba = $this->muat($rapat);

        return view('pages.admin.berita-acara.show', [
            'rapat' => $rapat,
            'ba' => $ba,
            'bisaMenulis' => Gate::allows('tulisBeritaAcara', $rapat),
            'd' => $ba ? DokumenBeritaAcara::data($rapat, $ba) : null,
        ]);
    }

    public function edit(Rapat $rapat): View|RedirectResponse
    {
        Gate::authorize('tulisBeritaAcara', $rapat);

        $ba = $this->muat($rapat) ?? new BeritaAcara;

        if ($ba->isTerkirim()) {
            return redirect()->route('admin.berita-acara.show', $rapat)
                ->withErrors(['berita_acara' => self::PESAN_TERKUNCI]);
        }

        return view('pages.admin.berita-acara.form', [
            'rapat' => $rapat,
            'ba' => $ba,
            'otomatis' => DokumenBeritaAcara::data($rapat, $ba),
        ]);
    }

    public function update(BeritaAcaraRequest $request, Rapat $rapat): RedirectResponse
    {
        $ba = $rapat->beritaAcara ?? $rapat->beritaAcara()->make();

        if ($ba->isTerkirim()) {
            return redirect()->route('admin.berita-acara.show', $rapat)
                ->withErrors(['berita_acara' => self::PESAN_TERKUNCI]);
        }

        $kirim = $request->input('aksi') === 'kirim';

        $ba->hasil_kegiatan = $request->validated('hasil_kegiatan'); // sudah dibersihkan di request

        if (! $ba->exists) {
            $ba->ditulis_oleh = $request->user()->id;
        }

        if ($kirim) {
            $ba->status = StatusBeritaAcara::Terkirim;
            $ba->disubmit_oleh = $request->user()->id;
            $ba->disubmit_at = now();
            $ba->peserta = DokumenBeritaAcara::pesertaHadir($rapat); // dibekukan saat dikirim
        } else {
            $ba->status = StatusBeritaAcara::Draft;
            $ba->peserta = null; // draft selalu mengikuti absensi terbaru
        }

        DB::transaction(function () use ($ba, $request) {
            $ba->save();
            $disk = Storage::disk('local');

            $hapusIds = collect((array) $request->input('hapus', []))->map(fn($id) => (int) $id)->all();

            if ($hapusIds !== []) {
                $ba->dokumentasis()->whereIn('id', $hapusIds)->get()->each(function (BeritaAcaraDokumentasi $dok) use ($disk) {
                    $disk->delete($dok->path);
                    $dok->delete();
                });
            }

            foreach ((array) $request->input('keterangan', []) as $id => $teks) {
                $ba->dokumentasis()->whereKey((int) $id)->update(['keterangan' => filled($teks) ? trim($teks) : null]);
            }

            foreach ((array) $request->file('dokumentasi', []) as $file) {
                $ba->dokumentasis()->create(['path' => GambarDokumentasi::simpan($file)]);
            }
        });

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
            'peserta' => null,
        ])->save();

        return redirect()->route('admin.berita-acara.edit', $rapat)
            ->with('status', 'Berita acara ditarik kembali menjadi draft dan tidak lagi terlihat oleh pengurus lain.');
    }

    public function pdf(Rapat $rapat): Response
    {
        Gate::authorize('lihatBeritaAcara', $rapat);

        $ba = $this->muat($rapat);
        abort_unless($ba, 404);

        $d = DokumenBeritaAcara::data($rapat, $ba, 'pdf');

        return response(EksporBeritaAcara::pdf($d), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $this->namaBerkas($rapat, $d) . '.pdf"',
        ]);
    }

    public function word(Rapat $rapat): BinaryFileResponse
    {
        Gate::authorize('lihatBeritaAcara', $rapat);

        $ba = $this->muat($rapat);
        abort_unless($ba, 404);

        $d = DokumenBeritaAcara::data($rapat, $ba, 'word');

        return response()->download(
            EksporBeritaAcara::word($d),
            $this->namaBerkas($rapat, $d) . '.docx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
        )->deleteFileAfterSend(true);
    }

    /**
     * Foto dokumentasi (disk privat) diperiksa hak lihatnya sama seperti berita acaranya.
     */
    public function gambar(Rapat $rapat, BeritaAcaraDokumentasi $dokumentasi): StreamedResponse
    {
        Gate::authorize('lihatBeritaAcara', $rapat);

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('local');

        abort_unless($dokumentasi->beritaAcara?->rapat_id === $rapat->id, 404);
        abort_unless($disk->exists($dokumentasi->path), 404);

        return $disk->response($dokumentasi->path, null, [
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    private function muat(Rapat $rapat): ?BeritaAcara
    {
        $rapat->load([
            'periode:id,nama',
            'departemen:id,kode,nama',
            'penyelenggara:id,kode,nama',
            'beritaAcara.penulis:id,name',
            'beritaAcara.pengirim:id,name',
            'beritaAcara.dokumentasis',
        ]);

        return $rapat->beritaAcara;
    }

    /**
     * @param  array<string, mixed>  $d
     */
    private function namaBerkas(Rapat $rapat, array $d): string
    {
        return Str::slug('Berita Acara ' . $d['subjudul']) . '-' . $rapat->tanggal->format('Y-m-d');
    }
}
