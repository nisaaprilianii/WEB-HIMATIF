<?php

namespace App\Http\Controllers;

use App\Enums\Jabatan;
use App\Models\Departemen;
use App\Models\Pengurus;
use App\Models\Periode;
use App\Support\DemoContent;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class SejarahController extends Controller
{
    /**
     * Tampilkan halaman Sejarah & Struktur Organisasi HIMATIF.
     */
    public function index(Request $request): View
    {
        $periodes = Periode::orderBy('tanggal_mulai')->get();

        // ?periode=2024 - 2025 memilih periode tertentu; default = periode aktif (atau terbaru).
        $periode = $periodes->firstWhere('nama', $request->query('periode'))
            ?? $periodes->firstWhere('is_aktif', true)
            ?? $periodes->last();

        $departemens = Departemen::urut()->with('divisis')->get();

        // Pengurus AKTIF pada periode yang sedang dilihat (yang "Tidak Aktif" tidak ditampilkan ke publik).
        $pengurus = $periode
            ? $periode->pengurus()->where('is_aktif', true)->with('mahasiswa:id,nama')->get()
            : collect();

        // Data contoh hanya dipakai bila periode ini belum punya data BPH sama sekali.
        $demo = DemoContent::enabled($request) && $pengurus->isEmpty();

        return view('pages.sejarah.index', [
            'periodes' => $periodes,
            'periode' => $periode,
            'pengurusInti' => $demo ? $this->intiDemo() : $this->inti($pengurus),
            'departemens' => $departemens,
            'anggota' => $demo ? $this->anggotaDemo($departemens) : $this->anggota($pengurus, $departemens),
            // TODO (F8): program kerja dari tabel `program_kerjas`.
            'prokers' => DemoContent::enabled($request) ? DemoContent::programKerja() : collect(),
        ]);
    }

    /**
     * Format yang dipakai <x-card.pengurus>.
     *
     * @return array{name: ?string, role: string, photo: ?string}
     */
    private function orang(?Pengurus $p, string $role = ''): array
    {
        return $p
            ? ['name' => $p->mahasiswa->nama, 'role' => $p->jabatan->label(), 'photo' => $p->fotoUrl()]
            : ['name' => null, 'role' => $role, 'photo' => null];
    }

    /**
     * Empat kartu "Top Man". Jabatan yang belum terisi tetap tampil sebagai "Belum ditentukan".
     *
     * @param  Collection<int, Pengurus>  $pengurus
     */
    private function inti(Collection $pengurus): Collection
    {
        return collect(Jabatan::cases())
            ->filter(fn(Jabatan $j) => $j->isInti())
            ->map(fn(Jabatan $j) => $this->orang($pengurus->firstWhere('jabatan', $j), $j->label()))
            ->values();
    }

    /**
     * Susunan per departemen: [departemen_id => null | {kadep, sekdep, divisi[], staff[]}].
     *
     * @param  Collection<int, Pengurus>  $pengurus
     * @param  Collection<int, Departemen>  $departemens
     */
    private function anggota(Collection $pengurus, Collection $departemens): Collection
    {
        return $departemens->mapWithKeys(function (Departemen $d) use ($pengurus) {
            $milik = $pengurus->where('departemen_id', $d->id);

            if ($milik->isEmpty()) {
                return [$d->id => null];
            }

            $cari = fn(Jabatan $j, ?int $divisiId = null) => $milik->first(
                fn(Pengurus $p) => $p->jabatan === $j && ($divisiId === null || $p->divisi_id === $divisiId)
            );
            $staff = fn(?int $divisiId) => $milik
                ->filter(fn(Pengurus $p) => $p->jabatan === Jabatan::Staff && $p->divisi_id === $divisiId)
                ->sortBy('mahasiswa.nama')
                ->map(fn(Pengurus $p) => $this->orang($p))
                ->values();

            return [$d->id => [
                'kadep' => $this->orang($cari(Jabatan::KepalaDepartemen), Jabatan::KepalaDepartemen->label()),
                'sekdep' => $this->orang($cari(Jabatan::SekretarisDepartemen), Jabatan::SekretarisDepartemen->label()),
                'divisi' => $d->divisis
                    ->map(fn($divisi) => [
                        'name' => $divisi->nama,
                        'kadiv' => ($kadiv = $cari(Jabatan::KepalaDivisi, $divisi->id)) ? $this->orang($kadiv) : null,
                        'staff' => $staff($divisi->id),
                    ])
                    ->filter(fn(array $divisi) => $divisi['kadiv'] || $divisi['staff']->isNotEmpty())
                    ->values(),
                'staff' => $staff(null), // staff departemen yang tidak masuk divisi mana pun
            ]];
        });
    }

    private function intiDemo(): Collection
    {
        return collect(DemoContent::pengurusInti())->map(fn(array $p, string $role) => ['role' => $role] + $p)->values();
    }

    /**
     * Data contoh disimpan per kode departemen (mis. "posdm") → dipetakan ke id.
     *
     * @param  Collection<int, Departemen>  $departemens
     */
    private function anggotaDemo(Collection $departemens): Collection
    {
        $demo = DemoContent::anggotaDepartemen();

        return $departemens->mapWithKeys(fn(Departemen $d) => [
            $d->id => isset($demo[strtolower($d->kode)]) ? $demo[strtolower($d->kode)] + ['staff' => []] : null,
        ]);
    }
}
