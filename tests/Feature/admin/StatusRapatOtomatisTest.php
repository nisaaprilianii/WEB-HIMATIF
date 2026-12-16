<?php

namespace Tests\Feature\Admin;

use App\Enums\Jabatan;
use App\Enums\StatusRapat;
use App\Models\Periode;
use App\Models\Rapat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\MembuatPengurus;
use Tests\TestCase;

class StatusRapatOtomatisTest extends TestCase
{
    use MembuatPengurus, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Periode::factory()->create()->jadikanAktif();
    }

    /**
     * Rapat: 17 Des 2026, 09:00-11:00.
     *
     * @return array<string, array{string, string}>
     */
    public static function jadwalStatus(): array
    {
        return [
            'H-7' => ['2026-12-10 08:00', 'dijadwalkan'],
            'H-3 sampai akhir hari' => ['2026-12-14 23:59', 'dijadwalkan'],
            'H-2' => ['2026-12-15 12:00', 'dijadwalkan'],
            'awal H-1' => ['2026-12-16 00:00', 'segera'],
            'malam sebelum hari H' => ['2026-12-16 23:59', 'segera'],
            'hari H sebelum mulai' => ['2026-12-17 08:59', 'segera'],
            'tepat jam mulai' => ['2026-12-17 09:00', 'berlangsung'],
            'menjelang selesai' => ['2026-12-17 10:59', 'berlangsung'],
            'tepat jam selesai' => ['2026-12-17 11:00', 'selesai'],
            'hari berikutnya' => ['2026-12-18 08:00', 'selesai'],
        ];
    }

    #[DataProvider('jadwalStatus')]
    public function test_status_mengikuti_jadwal(string $sekarang, string $diharapkan): void
    {
        $rapat = Rapat::factory()->make(['tanggal' => '2026-12-17', 'jam_mulai' => '09:00', 'jam_selesai' => '11:00']);

        $this->assertSame($diharapkan, $rapat->hitungStatus(Carbon::parse($sekarang))->value);
    }

    public function test_sinkron_memperbarui_status_di_database(): void
    {
        $rapat = Rapat::factory()->create(['tanggal' => '2026-12-17', 'jam_mulai' => '09:00', 'jam_selesai' => '11:00']);

        $this->travelTo(Carbon::parse('2026-12-16 10:00'));
        $this->assertSame(1, Rapat::sinkronkanStatus());
        $this->assertSame(StatusRapat::Segera, $rapat->fresh()->status);

        $this->travelTo(Carbon::parse('2026-12-17 09:30'));
        Rapat::sinkronkanStatus();
        $this->assertSame(StatusRapat::Berlangsung, $rapat->fresh()->status);

        $this->travelTo(Carbon::parse('2026-12-17 11:01'));
        Rapat::sinkronkanStatus();
        $this->assertSame(StatusRapat::Selesai, $rapat->fresh()->status);
    }

    public function test_rapat_dibatalkan_tidak_ikut_otomatis(): void
    {
        $rapat = Rapat::factory()->create([
            'tanggal' => '2026-12-17', 'jam_mulai' => '09:00', 'jam_selesai' => '11:00',
            'status' => StatusRapat::Dibatalkan,
        ]);

        $this->travelTo(Carbon::parse('2026-12-17 10:00'));
        Rapat::sinkronkanStatus();

        $this->assertSame(StatusRapat::Dibatalkan, $rapat->fresh()->status);
    }

    public function test_command_memperbarui_status(): void
    {
        $rapat = Rapat::factory()->create([
            'tanggal' => now()->subDays(2)->toDateString(), 'status' => StatusRapat::Dijadwalkan,
        ]);

        $this->artisan('rapat:perbarui-status')->assertSuccessful();

        $this->assertSame(StatusRapat::Selesai, $rapat->fresh()->status);
    }

    public function test_membuka_halaman_admin_menyinkronkan_status_tanpa_cron(): void
    {
        $sekum = $this->buatPengurus(Jabatan::SekretarisUmum);
        $rapat = Rapat::factory()->create([
            'tanggal' => now()->subDays(2)->toDateString(), 'status' => StatusRapat::Dijadwalkan,
        ]);

        $this->actingAs($sekum)->get(route('admin.rapat.index'))->assertOk();

        $this->assertSame(StatusRapat::Selesai, $rapat->fresh()->status);
    }

    public function test_membuat_rapat_tanggal_lampau_langsung_selesai_dan_pembatalan_bisa_dicabut(): void
    {
        $sekum = $this->buatPengurus(Jabatan::SekretarisUmum);
        $tanggal = now()->subDays(3)->toDateString();
        $payload = [
            'jenis' => 'bph', 'judul' => 'Rapat Lampau', 'tanggal' => $tanggal,
            'jam_mulai' => '09:00', 'jam_selesai' => '11:00',
        ];

        $this->actingAs($sekum)->post(route('admin.rapat.store'), $payload)->assertRedirect();
        $rapat = Rapat::where('judul', 'Rapat Lampau')->firstOrFail();
        $this->assertSame(StatusRapat::Selesai, $rapat->status);

        $this->actingAs($sekum)->put(route('admin.rapat.update', $rapat), $payload + ['status' => 'dibatalkan'])->assertRedirect();
        $this->assertSame(StatusRapat::Dibatalkan, $rapat->fresh()->status);

        $this->actingAs($sekum)->put(route('admin.rapat.update', $rapat), $payload + ['status' => 'aktif'])->assertRedirect();
        $this->assertSame(StatusRapat::Selesai, $rapat->fresh()->status);
    }
}