<?php

namespace Tests\Feature\Admin;

use App\Enums\Jabatan;
use App\Enums\StatusBeritaAcara;
use App\Enums\StatusRapat;
use App\Models\Departemen;
use App\Models\Mahasiswa;
use App\Models\Pengurus;
use App\Models\Periode;
use App\Models\Rapat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BeritaAcaraTest extends TestCase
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

    /** Rapat Seluruh BPH yang sudah lewat, tanpa penyelenggara (milik Sekum). */
    private function rapatBph(array $override = []): Rapat
    {
        return Rapat::factory()->create(array_merge(['tanggal' => now()->subDay()->toDateString()], $override));
    }

    private function rapatDepartemen(Departemen $dept, array $override = []): Rapat
    {
        return Rapat::factory()->untukDepartemen($dept)->create(
            array_merge(['tanggal' => now()->subDay()->toDateString()], $override)
        );
    }

    private function buatBa(Rapat $rapat, StatusBeritaAcara $status, string $isi = 'Isi pembahasan'): void
    {
        $rapat->beritaAcara()->forceCreate([
            'pembahasan' => $isi,
            'status' => $status,
            'disubmit_at' => $status === StatusBeritaAcara::Terkirim ? now() : null,
        ]);
    }

    public function test_sekdep_yang_membuat_rapat_bph_menjadi_penulis_berita_acaranya(): void
    {
        $dept = Departemen::factory()->create();
        $sekdep = $this->buatPengurus(Jabatan::SekretarisDepartemen, $dept);

        $this->actingAs($sekdep)->post(route('admin.rapat.store'), [
            'jenis' => 'bph',
            'judul' => 'Rapat BPH Proker PI',
            'tanggal' => now()->subDay()->toDateString(),
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
        ])->assertRedirect();

        $rapat = Rapat::where('judul', 'Rapat BPH Proker PI')->firstOrFail();
        $this->assertSame($dept->id, $rapat->penyelenggara_id);

        $this->actingAs($sekdep)
            ->put(route('admin.berita-acara.update', $rapat), [
                'aksi' => 'kirim',
                'pembahasan' => 'Pembahasan proker PI',
                'keputusan' => 'Proker disetujui',
            ])
            ->assertRedirect(route('admin.berita-acara.show', $rapat));

        $this->assertDatabaseHas('berita_acaras', [
            'rapat_id' => $rapat->id,
            'status' => 'terkirim',
            'ditulis_oleh' => $sekdep->id,
            'disubmit_oleh' => $sekdep->id,
        ]);
    }

    public function test_sekdep_lain_tidak_bisa_menulis_berita_acara_departemen_orang(): void
    {
        $a = Departemen::factory()->create();
        $b = Departemen::factory()->create();
        $sekdepB = $this->buatPengurus(Jabatan::SekretarisDepartemen, $b);
        $rapat = $this->rapatDepartemen($a);

        $this->actingAs($sekdepB)->get(route('admin.berita-acara.edit', $rapat))->assertForbidden();
        $this->actingAs($sekdepB)
            ->put(route('admin.berita-acara.update', $rapat), ['aksi' => 'draft'])
            ->assertForbidden();
    }

    public function test_rapat_bph_buatan_sekum_hanya_ditulis_sekum_dan_sekum_jadi_cadangan_departemen(): void
    {
        $dept = Departemen::factory()->create();
        $sekum = $this->buatPengurus(Jabatan::SekretarisUmum);
        $sekdep = $this->buatPengurus(Jabatan::SekretarisDepartemen, $dept);

        $rapatBph = $this->rapatBph();
        $rapatDept = $this->rapatDepartemen($dept);

        $this->actingAs($sekum)->get(route('admin.berita-acara.edit', $rapatBph))->assertOk();
        $this->actingAs($sekdep)->get(route('admin.berita-acara.edit', $rapatBph))->assertForbidden();

        $this->actingAs($sekdep)->get(route('admin.berita-acara.edit', $rapatDept))->assertOk();
        $this->actingAs($sekum)->get(route('admin.berita-acara.edit', $rapatDept))->assertOk();
    }

    public function test_tidak_bisa_menulis_sebelum_hari_rapat_atau_saat_rapat_dibatalkan(): void
    {
        $sekum = $this->buatPengurus(Jabatan::SekretarisUmum);

        $akanDatang = $this->rapatBph(['tanggal' => now()->addDays(3)->toDateString()]);
        $dibatalkan = $this->rapatBph(['status' => StatusRapat::Dibatalkan]);
        $hariIni = $this->rapatBph(['tanggal' => today()->toDateString()]);

        $this->actingAs($sekum)->get(route('admin.berita-acara.edit', $akanDatang))->assertForbidden();
        $this->actingAs($sekum)->get(route('admin.berita-acara.edit', $dibatalkan))->assertForbidden();
        $this->actingAs($sekum)->get(route('admin.berita-acara.edit', $hariIni))->assertOk();
    }

    public function test_pembahasan_wajib_saat_kirim_tapi_tidak_saat_draft(): void
    {
        $sekum = $this->buatPengurus(Jabatan::SekretarisUmum);
        $rapat = $this->rapatBph();

        $this->actingAs($sekum)
            ->put(route('admin.berita-acara.update', $rapat), ['aksi' => 'kirim', 'pembahasan' => ''])
            ->assertSessionHasErrors('pembahasan');

        $this->actingAs($sekum)
            ->put(route('admin.berita-acara.update', $rapat), ['aksi' => 'draft', 'pembahasan' => ''])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('berita_acaras', ['rapat_id' => $rapat->id, 'status' => 'draft']);
    }

    public function test_draft_tersembunyi_dan_terkirim_terbaca_seluruh_pengurus(): void
    {
        $a = Departemen::factory()->create();
        $b = Departemen::factory()->create();
        $sekdepA = $this->buatPengurus(Jabatan::SekretarisDepartemen, $a);
        $staffB = $this->buatPengurus(Jabatan::Staff, $b);
        $rapat = $this->rapatDepartemen($a);

        $this->actingAs($sekdepA)
            ->put(route('admin.berita-acara.update', $rapat), ['aksi' => 'draft', 'pembahasan' => 'Rahasia Draft'])
            ->assertRedirect();

        // Draft: pengurus departemen lain tidak bisa membaca.
        $this->actingAs($staffB)->get(route('admin.berita-acara.show', $rapat))->assertForbidden();

        $this->actingAs($sekdepA)
            ->put(route('admin.berita-acara.update', $rapat), ['aksi' => 'kirim', 'pembahasan' => 'Hasil Final'])
            ->assertRedirect();

        // Terkirim: terbaca seluruh pengurus, termasuk dari departemen lain.
        $this->actingAs($staffB)
            ->get(route('admin.berita-acara.show', $rapat))
            ->assertOk()
            ->assertSee('Hasil Final');

        $this->actingAs($staffB)->get(route('admin.rapat.show', $rapat))->assertOk();
    }

    public function test_berita_acara_terkirim_terkunci_sampai_ditarik_kembali(): void
    {
        $dept = Departemen::factory()->create();
        $sekdep = $this->buatPengurus(Jabatan::SekretarisDepartemen, $dept);
        $staff = $this->buatPengurus(Jabatan::Staff, Departemen::factory()->create());
        $rapat = $this->rapatDepartemen($dept);
        $this->buatBa($rapat, StatusBeritaAcara::Terkirim, 'Versi Pertama');

        $this->actingAs($sekdep)
            ->get(route('admin.berita-acara.edit', $rapat))
            ->assertRedirect(route('admin.berita-acara.show', $rapat));

        $this->actingAs($sekdep)
            ->put(route('admin.berita-acara.update', $rapat), ['aksi' => 'draft', 'pembahasan' => 'Diubah Paksa'])
            ->assertSessionHasErrors('berita_acara');
        $this->assertDatabaseHas('berita_acaras', ['rapat_id' => $rapat->id, 'pembahasan' => 'Versi Pertama']);

        $this->actingAs($sekdep)->post(route('admin.berita-acara.tarik', $rapat))->assertRedirect();
        $this->assertDatabaseHas('berita_acaras', ['rapat_id' => $rapat->id, 'status' => 'draft', 'disubmit_at' => null]);

        // Setelah ditarik, pengurus lain tidak bisa membacanya lagi.
        $this->actingAs($staff)->get(route('admin.berita-acara.show', $rapat))->assertForbidden();
    }

    public function test_rapat_yang_sudah_punya_berita_acara_tidak_bisa_dihapus(): void
    {
        $sekum = $this->buatPengurus(Jabatan::SekretarisUmum);
        $rapat = $this->rapatBph();
        $this->buatBa($rapat, StatusBeritaAcara::Draft);

        $this->actingAs($sekum)
            ->delete(route('admin.rapat.destroy', $rapat))
            ->assertSessionHasErrors('rapat');

        $this->assertDatabaseHas('rapats', ['id' => $rapat->id]);
    }

    public function test_daftar_berita_acara_pengurus_biasa_hanya_menampilkan_yang_terkirim(): void
    {
        $staff = $this->buatPengurus(Jabatan::Staff, Departemen::factory()->create());

        $terkirim = $this->rapatBph(['judul' => 'Rapat Sudah Ada BA', 'tanggal' => now()->subDays(2)->toDateString()]);
        $draft = $this->rapatBph(['judul' => 'Rapat BA Masih Draft', 'tanggal' => now()->subDays(3)->toDateString()]);
        $this->rapatBph(['judul' => 'Rapat Belum Ada BA', 'tanggal' => now()->subDays(4)->toDateString()]);

        $this->buatBa($terkirim, StatusBeritaAcara::Terkirim);
        $this->buatBa($draft, StatusBeritaAcara::Draft);

        $this->actingAs($staff)
            ->get(route('admin.berita-acara.index'))
            ->assertOk()
            ->assertSee('Rapat Sudah Ada BA')
            ->assertDontSee('Rapat BA Masih Draft')
            ->assertDontSee('Rapat Belum Ada BA');
    }

    public function test_dashboard_mengingatkan_penulis_untuk_rapat_tanpa_berita_acara_terkirim(): void
    {
        $dept = Departemen::factory()->create();
        $sekum = $this->buatPengurus(Jabatan::SekretarisUmum);
        $sekdep = $this->buatPengurus(Jabatan::SekretarisDepartemen, $dept);

        $this->rapatBph(['tanggal' => now()->subDay()->toDateString()]);       // tanggungan Sekum
        $this->rapatDepartemen($dept, ['tanggal' => now()->subDays(2)->toDateString()]); // tanggungan Sekdep

        $this->actingAs($sekum)->get(route('admin.dashboard'))->assertOk()->assertSee('1 rapat belum punya berita acara');
        $this->actingAs($sekdep)->get(route('admin.dashboard'))->assertOk()->assertSee('1 rapat belum punya berita acara');
    }
}