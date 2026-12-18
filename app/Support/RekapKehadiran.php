<?php

namespace App\Support;

use App\Enums\StatusRapat;
use App\Models\Absensi;
use App\Models\Pengurus;
use App\Models\Periode;
use Illuminate\Support\Collection;

/**
 * Rekap kehadiran lintas rapat (hanya rapat berstatus Selesai) per pengurus & per departemen.
 */
class RekapKehadiran
{
    private const DIKECUALIKAN = "absensis.status IN ('izin','sakit') AND (absensis.izin_status IS NULL OR absensis.izin_status = 'disetujui')";

    /**
     * @return array{baris: Collection<int, array<string, mixed>>, departemen: Collection<int, array<string, mixed>>, ringkasan: array<string, mixed>}
     */
    public static function ambil(Periode $periode, ?int $departemenId = null, ?string $dari = null, ?string $sampai = null): array
    {
        $pengurus = Pengurus::query()
            ->where('periode_id', $periode->id)
            ->when($departemenId, fn($q) => $q->where('departemen_id', $departemenId))
            ->urut()
            ->with(['mahasiswa:id,nama,nim', 'departemen:id,kode,nama'])
            ->get();

        $dikecualikan = self::DIKECUALIKAN;

        $stat = Absensi::query()
            ->join('rapats', 'rapats.id', '=', 'absensis.rapat_id')
            ->where('rapats.periode_id', $periode->id)
            ->where('rapats.status', StatusRapat::Selesai->value)
            ->whereIn('absensis.pengurus_id', $pengurus->pluck('id'))
            ->when($dari, fn($q, $v) => $q->whereDate('rapats.tanggal', '>=', $v))
            ->when($sampai, fn($q, $v) => $q->whereDate('rapats.tanggal', '<=', $v))
            ->groupBy('absensis.pengurus_id')
            ->selectRaw("
                absensis.pengurus_id,
                COUNT(*) AS total,
                SUM(CASE WHEN absensis.status = 'hadir' THEN 1 ELSE 0 END) AS hadir,
                SUM(CASE WHEN absensis.status = 'terlambat' THEN 1 ELSE 0 END) AS terlambat,
                SUM(CASE WHEN absensis.status = 'izin' AND ({$dikecualikan}) THEN 1 ELSE 0 END) AS izin,
                SUM(CASE WHEN absensis.status = 'sakit' AND ({$dikecualikan}) THEN 1 ELSE 0 END) AS sakit,
                SUM(CASE WHEN absensis.izin_status = 'menunggu' THEN 1 ELSE 0 END) AS menunggu,
                SUM(CASE WHEN absensis.status = 'alpa' THEN 1 ELSE 0 END) AS alpa
            ")
            ->get()
            ->keyBy('pengurus_id');

        $batas = (int) config('himatif.absensi.batas_alpa', 3);

        $baris = $pengurus
            ->filter(fn(Pengurus $p) => $p->is_aktif || $stat->has($p->id))
            ->map(function (Pengurus $p) use ($stat, $batas) {
                $s = $stat->get($p->id);
                $r = [
                    'pengurus' => $p,
                    'total' => (int) ($s->total ?? 0),
                    'hadir' => (int) ($s->hadir ?? 0),
                    'terlambat' => (int) ($s->terlambat ?? 0),
                    'izin' => (int) ($s->izin ?? 0),
                    'sakit' => (int) ($s->sakit ?? 0),
                    'menunggu' => (int) ($s->menunggu ?? 0),
                    'alpa' => (int) ($s->alpa ?? 0),
                ];
                $r['persen'] = self::persen($r['hadir'] + $r['terlambat'], $r['total'] - $r['izin'] - $r['sakit']);
                $r['sorot'] = $r['alpa'] >= $batas;

                return $r;
            })
            ->values();

        $departemen = $baris
            ->groupBy(fn(array $r) => $r['pengurus']->departemen?->kode ?? 'Pengurus Inti')
            ->map(function (Collection $g, string $nama) {
                $hadir = $g->sum(fn($r) => $r['hadir'] + $r['terlambat']);
                $penyebut = $g->sum(fn($r) => $r['total'] - $r['izin'] - $r['sakit']);

                return [
                    'nama' => $nama,
                    'pengurus' => $g->count(),
                    'alpa' => $g->sum('alpa'),
                    'persen' => self::persen($hadir, $penyebut),
                ];
            })
            ->values();

        $hadirSemua = $baris->sum(fn($r) => $r['hadir'] + $r['terlambat']);
        $penyebutSemua = $baris->sum(fn($r) => $r['total'] - $r['izin'] - $r['sakit']);

        return [
            'baris' => $baris,
            'departemen' => $departemen,
            'ringkasan' => [
                'persen' => self::persen($hadirSemua, $penyebutSemua),
                'sorot' => $baris->where('sorot', true)->count(),
                'menunggu' => $baris->sum('menunggu'),
                'batas_alpa' => $batas,
            ],
        ];
    }

    public static function persen(int $hadir, int $penyebut): ?float
    {
        return $penyebut > 0 ? round($hadir / $penyebut * 100, 1) : null;
    }
}