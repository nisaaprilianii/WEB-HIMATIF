<?php

namespace Tests\Feature\Admin;

use App\Enums\Jabatan;
use App\Enums\StatusRapat;
use App\Models\Departemen;
use App\Models\Mahasiswa;
use App\Models\Pengurus;
use App\Models\Periode;
use App\Models\Rapat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardRapatTest extends TestCase
{
    use RefreshDatabase;

    private Periode $periode;

    protected function setUp(): void
    {
        parent::setUp();

        $this->periode = Periode::factory()->create();
        $this->periode->jadikanAktif();
    }

    private function buatStaff(Departemen $departemen): User
    {
        $user = User::factory()->create();
        $mahasiswa = Mahasiswa::factory()->create();
        $mahasiswa->forceFill(['user_id' => $user->id])->save();

        $pengurus = new Pengurus([
            'periode_id' => $this->periode->id,
            'jabatan' => Jabatan::Staff,
            'departemen_id' => $departemen->id,
            'is_aktif' => true,
        ]);
        $pengurus->mahasiswa_id = $mahasiswa->id;
        $pengurus->save();

        return $user;
    }

    public function test_dashboard_menampilkan_rapat_mendatang_yang_relevan(): void
    {
        $dept = Departemen::factory()->create();
        $lain = Departemen::factory()->create();
        $staff = $this->buatStaff($dept);

        Rapat::factory()->create(['judul' => 'Rapat BPH Bulanan', 'tanggal' => now()->addDays(2)->toDateString()]);
        Rapat::factory()->untukDepartemen($dept)->create(['judul' => 'Rapat Dept Saya', 'tanggal' => now()->addDays(3)->toDateString()]);
        Rapat::factory()->untukDepartemen($lain)->create(['judul' => 'Rapat Dept Lain', 'tanggal' => now()->addDays(3)->toDateString()]);

        $this->actingAs($staff)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Rapat BPH Bulanan')
            ->assertSee('Rapat Dept Saya')
            ->assertDontSee('Rapat Dept Lain');
    }

    public function test_rapat_lewat_dan_dibatalkan_tidak_tampil(): void
    {
        $dept = Departemen::factory()->create();
        $staff = $this->buatStaff($dept);

        Rapat::factory()->create(['judul' => 'Rapat Kemarin', 'tanggal' => now()->subDay()->toDateString()]);
        Rapat::factory()->create([
            'judul' => 'Rapat Batal',
            'tanggal' => now()->addDay()->toDateString(),
            'status' => StatusRapat::Dibatalkan,
        ]);

        $this->actingAs($staff)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('Rapat Kemarin')
            ->assertDontSee('Rapat Batal');
    }

    public function test_rapat_hari_ini_muncul_di_perlu_perhatian(): void
    {
        $dept = Departemen::factory()->create();
        $staff = $this->buatStaff($dept);

        Rapat::factory()->create(['judul' => 'Rapat Sore Ini', 'tanggal' => today()->toDateString()]);

        $this->actingAs($staff)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('1 rapat hari ini');
    }
}