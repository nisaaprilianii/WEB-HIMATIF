<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusKepanitiaan;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\KepanitiaanRequest;
use App\Models\Kepanitiaan;
use App\Models\Pengurus;
use App\Models\ProgramKerja;
use App\Support\DokumenKepanitiaan;
use App\Support\EksporKepanitiaan;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class KepanitiaanController extends Controller
{
    /**
     * Pratinjau dokumen (pengelola: kapan saja; BPH: setelah dibagikan).
     */
    public function show(ProgramKerja $programKerja): View|RedirectResponse
    {
        Gate::authorize('lihatKepanitiaan', $programKerja);

        $kp = $this->muat($programKerja);

        if (! $kp) {
            return redirect()->route('admin.kepanitiaan.edit', $programKerja);
        }

        return view('pages.admin.kepanitiaan.show', [
            'pk' => $programKerja,
            'kp' => $kp,
            'd' => DokumenKepanitiaan::data($programKerja, $kp),
            'bisaKelola' => Gate::allows('kelolaKepanitiaan', $programKerja),
        ]);
    }

    public function edit(ProgramKerja $programKerja): View|RedirectResponse
    {
        Gate::authorize('kelolaKepanitiaan', $programKerja);

        $kp = $this->muat($programKerja);

        if ($kp?->isDibagikan()) {
            return redirect()->route('admin.kepanitiaan.show', $programKerja)
                ->withErrors(['kepanitiaan' => 'Tarik ke Draft dulu sebelum mengubah daftar kepanitiaan.']);
        }

        $orang = fn(?int $id, ?string $nama) => [
            'pengurus_id' => $id,
            'nama' => $nama,
            'manual' => $id === null && filled($nama),
        ];

        return view('pages.admin.kepanitiaan.form', [
            'pk' => $programKerja,
            'kp' => $kp,
            'penanggungJawab' => DokumenKepanitiaan::penanggungJawab($programKerja),
            'ketua' => $programKerja->ketuaPelaksana?->mahasiswa?->nama,
            'awal' => [
                'judul' => $kp?->judul ?? 'Kepanitiaan ' . $programKerja->nama,
                'pelindung' => $kp?->pelindung ?? '',
                'pembina' => $kp?->pembina ?? '',
                'pengawas' => $kp?->pengawas ?? '',
                'sekretaris' => $orang($kp?->sekretaris_pengurus_id, $kp?->sekretaris_nama),
                'bendahara' => $orang($kp?->bendahara_pengurus_id, $kp?->bendahara_nama),
                'divisis' => $kp
                    ? $kp->divisis->map(fn($d) => [
                        'nama' => $d->nama,
                        'jobdesk' => $d->jobdesk,
                        'anggotas' => $d->anggotas->map(fn($a) => [
                            'pengurus_id' => $a->pengurus_id,
                            'nama' => $a->nama,
                            'peran' => $a->peran,
                            'manual' => $a->pengurus_id === null,
                        ])->all(),
                    ])->all()
                    : [],
            ],
        ]);
    }

    public function simpan(KepanitiaanRequest $request, ProgramKerja $programKerja): RedirectResponse
    {
        Gate::authorize('kelolaKepanitiaan', $programKerja);

        $kp = $programKerja->kepanitiaan ?? new Kepanitiaan;

        if ($kp->isDibagikan()) {
            return back()->withErrors(['kepanitiaan' => 'Tarik ke Draft dulu sebelum mengubah daftar kepanitiaan.']);
        }

        $data = $request->validated();

        // Anggota dari BPH: nama diambil dari database (bukan dari input), hanya pengurus periode proker ini.
        $idPengurus = collect($data['divisis'])
            ->flatMap(fn($d) => collect($d['anggotas'] ?? [])->pluck('pengurus_id'))
            ->push($data['sekretaris']['pengurus_id'] ?? null, $data['bendahara']['pengurus_id'] ?? null)
            ->filter()->unique()->all();

        $pengurus = Pengurus::query()
            ->where('periode_id', $programKerja->periode_id)
            ->whereIn('id', $idPengurus)
            ->with('mahasiswa:id,nama')
            ->get()
            ->keyBy('id');

        $sekretaris = $this->orang($data['sekretaris'] ?? [], $pengurus);
        $bendahara = $this->orang($data['bendahara'] ?? [], $pengurus);

        DB::transaction(function () use ($kp, $programKerja, $data, $pengurus, $request, $sekretaris, $bendahara) {
            $kp->fill([
                'judul' => $this->rapi($data['judul']),
                'pelindung' => $this->baris($data['pelindung'] ?? null),
                'pembina' => $this->baris($data['pembina'] ?? null),
                'pengawas' => $this->baris($data['pengawas'] ?? null),
            ]);
            $kp->forceFill([
                'program_kerja_id' => $programKerja->id,
                'status' => $kp->status ?? StatusKepanitiaan::Draft,
                'dibuat_oleh' => $kp->dibuat_oleh ?? $request->user()->id,
                'sekretaris_pengurus_id' => $sekretaris['id'],
                'sekretaris_nama' => $sekretaris['nama'],
                'bendahara_pengurus_id' => $bendahara['id'],
                'bendahara_nama' => $bendahara['nama'],
            ])->save();

            $kp->divisis()->delete();

            foreach (array_values($data['divisis']) as $i => $d) {
                $divisi = $kp->divisis()->create([
                    'nama' => $this->rapi($d['nama']),
                    'jobdesk' => trim((string) ($d['jobdesk'] ?? '')) ?: null,
                    'urutan' => $i,
                ]);

                $sudah = [];

                foreach (array_values($d['anggotas'] ?? []) as $a) {
                    $p = $pengurus->get($a['pengurus_id'] ?? null);
                    $nama = $p ? $p->mahasiswa->nama : $this->rapi($a['nama']);
                    $kunci = $p ? 'p' . $p->id : 'n' . mb_strtolower($nama);

                    if (isset($sudah[$kunci])) {
                        continue; // anggota ganda di divisi yang sama dibuang
                    }
                    $sudah[$kunci] = true;

                    $divisi->anggotas()->create([
                        'pengurus_id' => $p?->id,
                        'nama' => $nama,
                        'peran' => $a['peran'],
                        'urutan' => count($sudah),
                    ]);
                }
            }
        });

        return redirect()->route('admin.kepanitiaan.show', $programKerja)
            ->with('status', 'Daftar kepanitiaan disimpan sebagai Draft. Periksa pratinjau, lalu klik Bagikan ke BPH.');
    }

    public function bagikan(ProgramKerja $programKerja): RedirectResponse
    {
        Gate::authorize('kelolaKepanitiaan', $programKerja);

        $kp = $this->muat($programKerja);
        abort_unless($kp, 404);

        if ($kp->divisis->isEmpty()) {
            return back()->withErrors(['kepanitiaan' => 'Tambahkan minimal satu divisi sebelum dibagikan.']);
        }

        $kp->forceFill(['status' => StatusKepanitiaan::Dibagikan, 'dibagikan_at' => now()])->save();

        return back()->with('status', 'Daftar kepanitiaan dibagikan. Seluruh BPH kini bisa melihat dan mengekspornya.');
    }

    public function tarik(ProgramKerja $programKerja): RedirectResponse
    {
        Gate::authorize('kelolaKepanitiaan', $programKerja);

        $kp = $this->muat($programKerja);
        abort_unless($kp, 404);

        $kp->forceFill(['status' => StatusKepanitiaan::Draft, 'dibagikan_at' => null])->save();

        return back()->with('status', 'Dikembalikan ke Draft. Daftar kepanitiaan hanya terlihat oleh pengelola.');
    }

    public function destroy(ProgramKerja $programKerja): RedirectResponse
    {
        Gate::authorize('kelolaKepanitiaan', $programKerja);

        $kp = $this->muat($programKerja);
        abort_unless($kp, 404);

        if ($kp->isDibagikan()) {
            return back()->withErrors(['kepanitiaan' => 'Tarik ke Draft dulu sebelum menghapus.']);
        }

        $kp->delete();

        return redirect()->route('admin.program-kerja.show', $programKerja)->with('status', 'Daftar kepanitiaan dihapus.');
    }

    public function pdf(ProgramKerja $programKerja): Response
    {
        Gate::authorize('lihatKepanitiaan', $programKerja);

        $kp = $this->muat($programKerja);
        abort_unless($kp, 404);

        return response(EksporKepanitiaan::pdf(DokumenKepanitiaan::data($programKerja, $kp)), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $this->namaBerkas($programKerja) . '.pdf"',
        ]);
    }

    public function word(ProgramKerja $programKerja): BinaryFileResponse
    {
        Gate::authorize('lihatKepanitiaan', $programKerja);

        $kp = $this->muat($programKerja);
        abort_unless($kp, 404);

        return response()->download(
            EksporKepanitiaan::word(DokumenKepanitiaan::data($programKerja, $kp)),
            $this->namaBerkas($programKerja) . '.docx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
        )->deleteFileAfterSend(true);
    }

    /**
     * Pencarian pengurus aktif (periode proker ini); dipanggil form lewat fetch.
     */
    public function cariPengurus(Request $request, ProgramKerja $programKerja): JsonResponse
    {
        Gate::authorize('kelolaKepanitiaan', $programKerja);

        $cari = trim((string) $request->query('q'));

        if (mb_strlen($cari) < 2) {
            return response()->json([]);
        }

        return response()->json(
            Pengurus::query()
                ->where('periode_id', $programKerja->periode_id)
                ->where('is_aktif', true)
                ->whereHas('mahasiswa', fn($q) => $q->where(
                    fn($w) => $w->where('nama', 'like', "%{$cari}%")->orWhere('nim', 'like', "%{$cari}%")
                ))
                ->with(['mahasiswa:id,nama,nim', 'departemen:id,kode'])
                ->urut()
                ->limit(8)
                ->get()
                ->map(fn(Pengurus $p) => [
                    'id' => $p->id,
                    'nama' => $p->mahasiswa->nama,
                    'info' => $p->mahasiswa->nim . ' · ' . $p->jabatan->label() . ($p->departemen ? ' ' . $p->departemen->kode : ''),
                ])
                ->values()
        );
    }

    private function muat(ProgramKerja $pk): ?Kepanitiaan
    {
        $pk->loadMissing('ketuaPelaksana.mahasiswa:id,nama');

        return $pk->kepanitiaan()->with(['divisis.anggotas', 'pembuat:id,name'])->first();
    }

    /**
     * Satu orang (sekretaris/bendahara): dari BPH (nama dari database) atau ketikan manual.
     *
     * @param  array<string, mixed>  $input
     * @param  Collection<int, Pengurus>  $pengurus
     * @return array{id: ?int, nama: ?string}
     */
    private function orang(array $input, Collection $pengurus): array
    {
        $p = $pengurus->get($input['pengurus_id'] ?? null);
        $nama = $p ? $p->mahasiswa->nama : $this->rapi($input['nama'] ?? '');

        return ['id' => $p?->id, 'nama' => $nama !== '' ? $nama : null];
    }

    private function rapi(?string $teks): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', (string) $teks));
    }

    private function baris(?string $teks): ?string
    {
        return implode("\n", Kepanitiaan::daftarNama($teks)) ?: null;
    }

    private function namaBerkas(ProgramKerja $pk): string
    {
        return Str::slug('kepanitiaan ' . $pk->nama) ?: 'kepanitiaan';
    }
}