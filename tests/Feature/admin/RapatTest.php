<?php

namespace Tests\Feature\Admin;

use App\Enums\Jabatan;
use App\Models\Departemen;
use App\Models\Mahasiswa;
use App\Models\Pengurus;
use App\Models\Periode;
use App\Models\Rapat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RapatTest extends TestCase
{
    use RefreshDatabase;

    private Periode $periode;

    protected function setUp(): void
    {
        parent::setUp();

        $this->periode = Periode::factory()->create();
        $this->periode->jadikanAktif();
    }

    private function buatPengurus(Jabatan $jabatan, ?Departemen $departemen = null): User
    {
        $user = User::factory()->create();
        $mahasiswa = Mahasiswa::factory()->create();
        $mahasiswa->forceFill(['user_id' => $user->id])->save();

        $pengurus = new Pengurus([
            'periode_id' => $this->periode->id,
            'jabatan' => $jabatan,
            'departemen_id' => $departemen?->id,
            'is_aktif' => true,
        ]);
        $pengurus->mahasiswa_id = $mahasiswa->id;
        $pengurus->save();

        return $user;
    }

    /**
     * @param  array<string, mixed>  $override
     * @return array<string, mixed>
     */
    private function payload(array $override = []): array
    {
        return array_merge([
            'jenis' => 'pleno',
            'judul' => 'Rapat Evaluasi',
            'tanggal' => now()->addDay()->toDateString(),
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
        ], $override);
    }

    public function test_mahasiswa_biasa_tidak_bisa_membuka_daftar_rapat(): void
    {
        /** @var \App\Models\User $user */
        $user = User::factory()->create();
        $this->actingAs($user)
            ->get(route('admin.rapat.index'))
            ->assertForbidden();
    }

    public function test_sekretaris_umum_bisa_menjadwalkan_rapat(): void
    {
        $sekum = $this->buatPengurus(Jabatan::SekretarisUmum);

        $this->actingAs($sekum)
            ->post(route('admin.rapat.store'), $this->payload())
            ->assertRedirect();

        $this->assertDatabaseHas('rapats', [
            'judul' => 'Rapat Evaluasi',
            'periode_id' => $this->periode->id,
            'dibuat_oleh' => $sekum->id,
        ]);
    }

    public function test_staff_bisa_melihat_daftar_tapi_tidak_bisa_membuat_rapat(): void
    {
        $dept = Departemen::factory()->create();
        $staff = $this->buatPengurus(Jabatan::Staff, $dept);

        $this->actingAs($staff)->get(route('admin.rapat.index'))->assertOk();
        $this->actingAs($staff)->get(route('admin.rapat.create'))->assertForbidden();
        $this->actingAs($staff)->post(route('admin.rapat.store'), $this->payload())->assertForbidden();
    }

    public function test_kadep_hanya_bisa_membuat_rapat_departemennya(): void
    {
        $a = Departemen::factory()->create();
        $b = Departemen::factory()->create();
        $kadep = $this->buatPengurus(Jabatan::KepalaDepartemen, $a);

        $this->actingAs($kadep)
            ->post(route('admin.rapat.store'), $this->payload(['jenis' => 'inti']))
            ->assertSessionHasErrors('jenis');

        // Mencoba memakai departemen lain: dipaksa kembali ke departemen sendiri.
        $this->actingAs($kadep)
            ->post(route('admin.rapat.store'), $this->payload(['jenis' => 'departemen', 'departemen_id' => $b->id]))
            ->assertRedirect();

        $this->assertDatabaseHas('rapats', ['jenis' => 'departemen', 'departemen_id' => $a->id]);
        $this->assertDatabaseMissing('rapats', ['departemen_id' => $b->id]);
    }

    public function test_jam_selesai_harus_setelah_jam_mulai(): void
    {
        $sekum = $this->buatPengurus(Jabatan::SekretarisUmum);

        $this->actingAs($sekum)
            ->post(route('admin.rapat.store'), $this->payload(['jam_mulai' => '11:00', 'jam_selesai' => '09:00']))
            ->assertSessionHasErrors('jam_selesai');
    }

    public function test_staff_hanya_melihat_rapat_yang_relevan(): void
    {
        $dept = Departemen::factory()->create();
        $lain = Departemen::factory()->create();
        $staff = $this->buatPengurus(Jabatan::Staff, $dept);

        Rapat::factory()->create(['judul' => 'Rapat Pleno Terbuka']);
        Rapat::factory()->untukDepartemen($dept)->create(['judul' => 'Rapat Dept Saya']);
        Rapat::factory()->untukDepartemen($lain)->create(['judul' => 'Rapat Dept Lain']);
        Rapat::factory()->inti()->create(['judul' => 'Rapat Inti Tertutup']);

        $this->actingAs($staff)
            ->get(route('admin.rapat.index'))
            ->assertOk()
            ->assertSee('Rapat Pleno Terbuka')
            ->assertSee('Rapat Dept Saya')
            ->assertDontSee('Rapat Dept Lain')
            ->assertDontSee('Rapat Inti Tertutup');
    }

    public function test_kadep_tidak_bisa_mengubah_rapat_departemen_lain(): void
    {
        $a = Departemen::factory()->create();
        $b = Departemen::factory()->create();
        $kadep = $this->buatPengurus(Jabatan::KepalaDepartemen, $a);
        $rapatB = Rapat::factory()->untukDepartemen($b)->create();

        $this->actingAs($kadep)->get(route('admin.rapat.edit', $rapatB))->assertForbidden();
        $this->actingAs($kadep)->delete(route('admin.rapat.destroy', $rapatB))->assertForbidden();
    }
}