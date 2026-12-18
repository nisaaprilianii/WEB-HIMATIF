<?php

namespace App\Http\Controllers;

use App\Enums\Jabatan;
use App\Models\ArsipPengurus;
use App\Models\Departemen;
use App\Models\Pengurus;
use App\Models\Periode;
use App\Support\DemoContent;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use App\Models\ProgramKerja;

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

        // Sumber struktur, berurutan: Data BPH (yang aktif) → arsip manual → data contoh (?demo=1).
        $pengurus = $this->strukturPeriode($periode);
        $demo = DemoContent::enabled($request) && $pengurus->isEmpty();

        $prokers = $periode
            ? ProgramKerja::terbit()->where('periode_id', $periode->id)
            ->with('departemen:id,kode')->orderBy('tanggal_mulai')->get()
            ->map(fn(ProgramKerja $p) => $p->kartuProker())
            : collect();

        if ($prokers->isEmpty() && DemoContent::enabled($request)) {
            $prokers = DemoContent::programKerja();
        }

        return view('pages.sejarah.index', [
            'periodes' => $periodes,
            'periode' => $periode,
            'pengurusInti' => $demo ? $this->intiDemo() : $this->inti($pengurus),
            'departemens' => $departemens,
            'anggota' => $demo ? $this->anggotaDemo($departemens) : $this->anggota($pengurus, $departemens),
        ]);
    }

    /**
     * Data BPH dan arsip manual diseragamkan jadi array yang sama:
     * {jabatan: Jabatan, departemen_id, divisi_id, name, photo}.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function strukturPeriode(?Periode $periode): Collection
    {
        if (! $periode) {
            return collect();
        }

        // Pengurus "Tidak Aktif" (mundur/diganti) tidak ditampilkan ke publik.
        $bph = $periode->pengurus()->where('is_aktif', true)->with('mahasiswa:id,nama')->get();

        if ($bph->isNotEmpty()) {
            return $bph->map(fn(Pengurus $p) => [
                'jabatan' => $p->jabatan,
                'departemen_id' => $p->departemen_id,
                'divisi_id' => $p->divisi_id,
                'name' => $p->mahasiswa->nama,
                'photo' => $p->fotoUrl(),
            ]);
        }

        return $periode->arsipPengurus->map(fn(ArsipPengurus $a) => [
            'jabatan' => $a->jabatan,
            'departemen_id' => $a->departemen_id,
            'divisi_id' => $a->divisi_id,
            'name' => $a->nama,
            'photo' => $a->fotoUrl(),
        ]);
    }

    /**
     * Format yang dipakai <x-card.pengurus>.
     *
     * @param  array<string, mixed>|null  $p
     * @return array{name: ?string, role: string, photo: ?string}
     */
    private function orang(?array $p, string $role = ''): array
    {
        return $p
            ? ['name' => $p['name'], 'role' => $p['jabatan']->label(), 'photo' => $p['photo']]
            : ['name' => null, 'role' => $role, 'photo' => null];
    }

    /**
     * Empat kartu "Top Man". Jabatan yang belum terisi tetap tampil sebagai "Belum ditentukan".
     *
     * @param  Collection<int, array<string, mixed>>  $pengurus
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
     * @param  Collection<int, array<string, mixed>>  $pengurus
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
                fn(array $p) => $p['jabatan'] === $j && ($divisiId === null || $p['divisi_id'] === $divisiId)
            );
            $staff = fn(?int $divisiId) => $milik
                ->filter(fn(array $p) => $p['jabatan'] === Jabatan::Staff && $p['divisi_id'] === $divisiId)
                ->sortBy('name')
                ->map(fn(array $p) => $this->orang($p))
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
