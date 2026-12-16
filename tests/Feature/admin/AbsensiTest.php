<?php

namespace Tests\Feature\Admin;

use App\Enums\Jabatan;
use App\Enums\StatusKehadiran;
use App\Models\Departemen;
use App\Models\Periode;
use App\Models\Rapat;
use App\Support\KodeAbsen;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\MembuatPengurus;
use Tests\TestCase;

class AbsensiTest extends TestCase
{
    use MembuatPengurus, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Periode::factory()->create()->jadikanAktif();
    }

    /** Rapat Seluruh BPH hari ini 09:00-11:00 (absen dibuka 08:45). */
    private function rapatHariIni(array $override = []): Rapat
    {
        return Rapat::factory()->create(array_merge([
            'tanggal' => today()->toDateString(), 'jam_mulai' => '09:00', 'jam_selesai' => '11:00',
        ], $override));
    }

    private function jam(string $jam): void
    {
        $this->travelTo(Carbon::parse(today()->toDateString() . " {$jam}"));
    }

    public function test_scan_qr_mencatat_hadir_lalu_terlambat(): void
    {
        $a = $this->buatPengurus(Jabatan::Staff, Departemen::factory()->create());
        $b = $this->buatPengurus(Jabatan::Staff, Departemen::factory()->create());
        $rapat = $this->rapatHariIni();

        $this->jam('09:05');
        $token = KodeAbsen::tokenSekarang($rapat);

        $this->actingAs($a)->get(route('admin.absen.konfirmasi', [$rapat, 't' => $token]))
            ->assertOk()->assertSee($rapat->judul);
        $this->actingAs($a)->post(route('admin.absen.simpan', $rapat), ['t' => $token])
            ->assertRedirect(route('admin.absen.index'));

        $this->assertDatabaseHas('absensis', [
            'rapat_id' => $rapat->id, 'pengurus_id' => $a->pengurusAktif()->id, 'status' => 'hadir', 'metode' => 'qr',
        ]);

        $this->jam('09:30'); // lewat toleransi 15 menit
        $this->actingAs($b)->post(route('admin.absen.simpan', $rapat), ['t' => KodeAbsen::tokenSekarang($rapat)])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('absensis', ['pengurus_id' => $b->pengurusAktif()->id, 'status' => 'terlambat']);
    }

    public function test_token_kedaluwarsa_ditolak(): void
    {
        $user = $this->buatPengurus(Jabatan::Staff, Departemen::factory()->create());
        $rapat = $this->rapatHariIni();

        $this->jam('09:05');
        $token = KodeAbsen::tokenSekarang($rapat);

        $this->jam('09:07'); // 2 menit kemudian: screenshot sudah tidak berlaku
        $this->actingAs($user)->post(route('admin.absen.simpan', $rapat), ['t' => $token])
            ->assertSessionHasErrors('absen');

        $this->actingAs($user)->post(route('admin.absen.simpan', $rapat), ['t' => 'asal-asalan'])
            ->assertSessionHasErrors('absen');

        $this->assertDatabaseCount('absensis', 0);
    }

    public function test_token_rapat_lain_tidak_berlaku(): void
    {
        $user = $this->buatPengurus(Jabatan::Staff, Departemen::factory()->create());
        $rapat = $this->rapatHariIni();
        $lain = $this->rapatHariIni(['jam_mulai' => '13:00', 'jam_selesai' => '15:00']);

        $this->jam('09:05');

        $this->actingAs($user)->post(route('admin.absen.simpan', $rapat), ['t' => KodeAbsen::tokenSekarang($lain)])
            ->assertSessionHasErrors('absen');
    }

    public function test_absen_hanya_saat_jendela_dibuka(): void
    {
        $user = $this->buatPengurus(Jabatan::Staff, Departemen::factory()->create());
        $rapat = $this->rapatHariIni();

        $this->jam('08:30'); // belum dibuka (buka 08:45)
        $this->actingAs($user)->post(route('admin.absen.simpan', $rapat), ['t' => KodeAbsen::tokenSekarang($rapat)])
            ->assertSessionHasErrors('absen');

        $this->jam('11:00'); // sudah selesai
        $this->actingAs($user)->post(route('admin.absen.simpan', $rapat), ['t' => KodeAbsen::tokenSekarang($rapat)])
            ->assertSessionHasErrors('absen');

        $this->assertDatabaseMissing('absensis', ['status' => 'hadir']);
        $this->assertDatabaseMissing('absensis', ['status' => 'terlambat']);
    }

    public function test_bukan_peserta_tidak_bisa_absen(): void
    {
        $a = Departemen::factory()->create();
        $b = Departemen::factory()->create();
        $staffA = $this->buatPengurus(Jabatan::Staff, $a);
        $rapatB = Rapat::factory()->untukDepartemen($b)->create([
            'tanggal' => today()->toDateString(), 'jam_mulai' => '09:00', 'jam_selesai' => '11:00',
        ]);

        $this->jam('09:05');

        $this->actingAs($staffA)->post(route('admin.absen.simpan', $rapatB), ['t' => KodeAbsen::tokenSekarang($rapatB)])
            ->assertSessionHasErrors('absen');
    }

    public function test_tidak_bisa_absen_dua_kali(): void
    {
        $user = $this->buatPengurus(Jabatan::Staff, Departemen::factory()->create());
        $rapat = $this->rapatHariIni();

        $this->jam('09:05');
        $token = KodeAbsen::tokenSekarang($rapat);

        $this->actingAs($user)->post(route('admin.absen.simpan', $rapat), ['t' => $token])->assertSessionHasNoErrors();
        $this->actingAs($user)->post(route('admin.absen.simpan', $rapat), ['t' => $token])->assertSessionHas('status');

        $this->assertDatabaseCount('absensis', 1);
    }

    public function test_qr_hanya_untuk_sekretaris_penyelenggara_dan_sekum(): void
    {
        $a = Departemen::factory()->create();
        $b = Departemen::factory()->create();
        $sekdepA = $this->buatPengurus(Jabatan::SekretarisDepartemen, $a);
        $sekdepB = $this->buatPengurus(Jabatan::SekretarisDepartemen, $b);
        $staffA = $this->buatPengurus(Jabatan::Staff, $a);
        $sekum = $this->buatPengurus(Jabatan::SekretarisUmum);

        $rapat = Rapat::factory()->untukDepartemen($a)->create([
            'tanggal' => today()->toDateString(), 'jam_mulai' => '09:00', 'jam_selesai' => '11:00',
        ]);

        $this->jam('09:05');

        $this->actingAs($sekdepA)->getJson(route('admin.rapat.absensi.qr', $rapat))
            ->assertOk()->assertJsonStructure(['svg', 'sisa', 'hadir', 'total']);
        $this->actingAs($sekum)->getJson(route('admin.rapat.absensi.qr', $rapat))->assertOk();
        $this->actingAs($sekdepB)->getJson(route('admin.rapat.absensi.qr', $rapat))->assertForbidden();
        $this->actingAs($staffA)->getJson(route('admin.rapat.absensi.qr', $rapat))->assertForbidden();

        $svg = $this->actingAs($sekum)->getJson(route('admin.rapat.absensi.qr', $rapat))->json('svg');
        $this->assertStringContainsString('<svg', $svg);
        $this->assertStringNotContainsString('<?xml', $svg);

        $this->actingAs($sekum)->get(route('admin.rapat.absensi.layar', $rapat))
            ->assertOk()->assertSee('Scan dengan kamera HP');
    }

    public function test_qr_ditolak_di_luar_jendela_absen(): void
    {
        $sekum = $this->buatPengurus(Jabatan::SekretarisUmum);
        $rapat = $this->rapatHariIni();

        $this->jam('12:00');

        $this->actingAs($sekum)->getJson(route('admin.rapat.absensi.qr', $rapat))->assertStatus(409);
    }

    public function test_koreksi_manual_oleh_sekretaris(): void
    {
        $sekum = $this->buatPengurus(Jabatan::SekretarisUmum);
        $staff = $this->buatPengurus(Jabatan::Staff, Departemen::factory()->create());
        $rapat = $this->rapatHariIni();
        $pengurus = $staff->pengurusAktif();

        $this->jam('08:00');
        $this->actingAs($sekum)
            ->put(route('admin.rapat.absensi.update', [$rapat, $pengurus]), ['status' => 'izin'])
            ->assertSessionHasErrors('absensi');

        $this->jam('09:10');
        $this->actingAs($staff)
            ->put(route('admin.rapat.absensi.update', [$rapat, $pengurus]), ['status' => 'hadir'])
            ->assertForbidden();

        $this->actingAs($sekum)
            ->put(route('admin.rapat.absensi.update', [$rapat, $pengurus]), ['status' => 'izin', 'keterangan' => 'Kuliah pengganti'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('absensis', [
            'rapat_id' => $rapat->id, 'pengurus_id' => $pengurus->id, 'status' => 'izin',
            'metode' => 'manual', 'keterangan' => 'Kuliah pengganti', 'dicatat_oleh' => $sekum->id,
        ]);
    }

    public function test_rapat_selesai_mengisi_alpa_untuk_yang_tidak_hadir(): void
    {
        $hadir = $this->buatPengurus(Jabatan::Staff, Departemen::factory()->create());
        $absen = $this->buatPengurus(Jabatan::Staff, Departemen::factory()->create());
        $rapat = $this->rapatHariIni();

        $rapat->absensis()->getRelated()->forceFill([
            'rapat_id' => $rapat->id, 'pengurus_id' => $hadir->pengurusAktif()->id,
            'status' => StatusKehadiran::Hadir, 'metode' => 'qr', 'waktu_absen' => now(),
        ])->save();

        $this->jam('11:05');
        Rapat::sinkronkanStatus();

        $this->assertDatabaseHas('absensis', ['pengurus_id' => $hadir->pengurusAktif()->id, 'status' => 'hadir']);
        $this->assertDatabaseHas('absensis', ['pengurus_id' => $absen->pengurusAktif()->id, 'status' => 'alpa', 'metode' => 'sistem']);
    }

    public function test_hak_lihat_rekap_kehadiran(): void
    {
        $ketua = $this->buatPengurus(Jabatan::Ketua);
        $sekum = $this->buatPengurus(Jabatan::SekretarisUmum);
        $staff = $this->buatPengurus(Jabatan::Staff, Departemen::factory()->create());
        $rapat = $this->rapatHariIni();

        $this->actingAs($ketua)->get(route('admin.rapat.absensi.index', $rapat))->assertOk();
        $this->actingAs($sekum)->get(route('admin.rapat.absensi.index', $rapat))->assertOk();
        $this->actingAs($staff)->get(route('admin.rapat.absensi.index', $rapat))->assertForbidden();
    }

    public function test_rapat_dan_pengurus_berriwayat_absensi_tidak_bisa_dihapus(): void
    {
        $sekum = $this->buatPengurus(Jabatan::SekretarisUmum);
        $staff = $this->buatPengurus(Jabatan::Staff, Departemen::factory()->create());
        $rapat = $this->rapatHariIni();

        $rapat->absensis()->getRelated()->forceFill([
            'rapat_id' => $rapat->id, 'pengurus_id' => $staff->pengurusAktif()->id,
            'status' => StatusKehadiran::Hadir, 'metode' => 'manual',
        ])->save();

        $this->actingAs($sekum)->delete(route('admin.rapat.destroy', $rapat))->assertSessionHasErrors('rapat');
        $this->assertDatabaseHas('rapats', ['id' => $rapat->id]);

        $this->actingAs($sekum)->delete(route('admin.bph.destroy', $staff->pengurusAktif()))->assertSessionHasErrors('pengurus');
        $this->assertDatabaseHas('pengurus', ['id' => $staff->pengurusAktif()->id]);
    }

    public function test_dashboard_mengingatkan_absensi_yang_sedang_dibuka(): void
    {
        $staff = $this->buatPengurus(Jabatan::Staff, Departemen::factory()->create());
        $this->rapatHariIni();

        $this->jam('09:05');

        $this->actingAs($staff)->get(route('admin.dashboard'))->assertOk()->assertSee('Absensi dibuka');
    }

    public function test_halaman_absensi_saya_menampilkan_riwayat(): void
    {
        $staff = $this->buatPengurus(Jabatan::Staff, Departemen::factory()->create());
        $rapat = $this->rapatHariIni(['judul' => 'Rapat Riwayat Saya', 'tanggal' => now()->subDays(2)->toDateString()]);

        $rapat->absensis()->getRelated()->forceFill([
            'rapat_id' => $rapat->id, 'pengurus_id' => $staff->pengurusAktif()->id,
            'status' => StatusKehadiran::Hadir, 'metode' => 'qr', 'waktu_absen' => now(),
        ])->save();

        $this->actingAs($staff)->get(route('admin.absen.index'))
            ->assertOk()->assertSee('Rapat Riwayat Saya')->assertSee('100%');
    }
}