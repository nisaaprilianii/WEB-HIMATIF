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
use PHPUnit\Framework\Attributes\DataProvider;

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
            'jenis' => 'bph',
            'judul' => 'Rapat Evaluasi',
            'tanggal' => now()->addDays(60)->toDateString(),
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
        ], $override);
    }

        private function buatRapatBph(string $tanggal, string $mulai = '09:00', string $selesai = '14:00'): Rapat
    {
        return Rapat::factory()->create([
            'judul' => 'Rapat BPH Utama',
            'tanggal' => $tanggal,
            'jam_mulai' => $mulai,
            'jam_selesai' => $selesai,
        ]);
    }

    public function test_tidak_boleh_ada_dua_rapat_seluruh_bph_di_hari_yang_sama(): void
    {
        $sekum = $this->buatPengurus(Jabatan::SekretarisUmum);
        $tanggal = now()->addDays(40)->toDateString();
        $this->buatRapatBph($tanggal, '09:00', '11:00');

        // Walau jamnya jauh berbeda, tetap ditolak.
        $this->actingAs($sekum)
            ->post(route('admin.rapat.store'), $this->payload([
                'judul' => 'Rapat BPH Kedua',
                'tanggal' => $tanggal,
                'jam_mulai' => '19:00',
                'jam_selesai' => '20:00',
            ]))
            ->assertSessionHasErrors('tanggal');

        $this->assertStringContainsString('Rapat BPH Utama', session('errors')->first('tanggal'));
        $this->assertDatabaseMissing('rapats', ['judul' => 'Rapat BPH Kedua']);
    }

    /**
     * @return array<string, array{string, string, bool}>
     */
    public static function jamRapatDepartemen(): array
    {
        // Rapat BPH 09:00-14:00, jeda 30 menit.
        return [
            'di tengah rapat BPH' => ['10:00', '11:00', false],
            'menutupi rapat BPH' => ['08:00', '15:00', false],
            'tepat saat BPH selesai' => ['14:00', '15:00', false],
            'masih dalam jeda sesudah BPH' => ['14:29', '15:30', false],
            'tepat di batas jeda sesudah BPH' => ['14:30', '15:30', true],
            'selesai tepat saat BPH mulai' => ['08:00', '09:00', false],
            'masih dalam jeda sebelum BPH' => ['07:00', '08:31', false],
            'selesai tepat di batas jeda sebelum BPH' => ['07:00', '08:30', true],
        ];
    }

    #[DataProvider('jamRapatDepartemen')]
    public function test_rapat_departemen_di_hari_rapat_bph_harus_beda_jam_dan_berjeda(string $mulai, string $selesai, bool $diterima): void
    {
        $dept = Departemen::factory()->create();
        $sekdep = $this->buatPengurus(Jabatan::SekretarisDepartemen, $dept);
        $tanggal = now()->addDays(40)->toDateString();
        $this->buatRapatBph($tanggal, '09:00', '14:00');

        $response = $this->actingAs($sekdep)->post(route('admin.rapat.store'), $this->payload([
            'judul' => 'Rapat Dept Uji',
            'jenis' => 'departemen',
            'tanggal' => $tanggal,
            'jam_mulai' => $mulai,
            'jam_selesai' => $selesai,
        ]));

        if ($diterima) {
            $response->assertSessionHasNoErrors();
            $this->assertDatabaseHas('rapats', ['judul' => 'Rapat Dept Uji']);

            return;
        }

        $response->assertSessionHasErrors('jam_mulai');
        $this->assertStringContainsString('Rapat BPH Utama', session('errors')->first('jam_mulai'));
        $this->assertStringContainsString('30 menit', session('errors')->first('jam_mulai'));
        $this->assertDatabaseMissing('rapats', ['judul' => 'Rapat Dept Uji']);
    }

    public function test_rapat_bph_baru_tidak_boleh_bentrok_dengan_rapat_departemen(): void
    {
        $dept = Departemen::factory()->create();
        $sekum = $this->buatPengurus(Jabatan::SekretarisUmum);
        $tanggal = now()->addDays(40)->toDateString();

        Rapat::factory()->untukDepartemen($dept)->create([
            'judul' => 'Rapat Dept Existing',
            'tanggal' => $tanggal,
            'jam_mulai' => '10:00',
            'jam_selesai' => '11:00',
        ]);

        $this->actingAs($sekum)
            ->post(route('admin.rapat.store'), $this->payload(['tanggal' => $tanggal, 'jam_mulai' => '09:00', 'jam_selesai' => '12:00']))
            ->assertSessionHasErrors('jam_mulai');

        $this->actingAs($sekum)
            ->post(route('admin.rapat.store'), $this->payload(['tanggal' => $tanggal, 'jam_mulai' => '13:00', 'jam_selesai' => '15:00']))
            ->assertSessionHasNoErrors();
    }

    public function test_rapat_departemen_berbeda_boleh_di_hari_dan_jam_yang_sama(): void
    {
        $a = Departemen::factory()->create();
        $b = Departemen::factory()->create();
        $sekdepB = $this->buatPengurus(Jabatan::SekretarisDepartemen, $b);
        $tanggal = now()->addDays(40)->toDateString();

        Rapat::factory()->untukDepartemen($a)->create(['tanggal' => $tanggal, 'jam_mulai' => '10:00', 'jam_selesai' => '12:00']);

        $this->actingAs($sekdepB)
            ->post(route('admin.rapat.store'), $this->payload([
                'jenis' => 'departemen',
                'tanggal' => $tanggal,
                'jam_mulai' => '10:00',
                'jam_selesai' => '12:00',
            ]))
            ->assertSessionHasNoErrors();
    }

    public function test_dua_rapat_departemen_yang_sama_tidak_boleh_bentrok(): void
    {
        $dept = Departemen::factory()->create();
        $sekdep = $this->buatPengurus(Jabatan::SekretarisDepartemen, $dept);
        $tanggal = now()->addDays(40)->toDateString();

        Rapat::factory()->untukDepartemen($dept)->create(['tanggal' => $tanggal, 'jam_mulai' => '10:00', 'jam_selesai' => '12:00']);

        $this->actingAs($sekdep)
            ->post(route('admin.rapat.store'), $this->payload([
                'jenis' => 'departemen',
                'tanggal' => $tanggal,
                'jam_mulai' => '11:00',
                'jam_selesai' => '13:00',
            ]))
            ->assertSessionHasErrors('jam_mulai');
    }

    public function test_cek_jadwal_langsung_mengembalikan_pesan_lalu_hilang_saat_jam_aman(): void
    {
        $dept = Departemen::factory()->create();
        $sekdep = $this->buatPengurus(Jabatan::SekretarisDepartemen, $dept);
        $tanggal = now()->addDays(40)->toDateString();
        $this->buatRapatBph($tanggal, '09:00', '14:00');

        $query = ['jenis' => 'departemen', 'tanggal' => $tanggal];

        $this->actingAs($sekdep)
            ->getJson(route('admin.rapat.cek-jadwal', $query + ['jam_mulai' => '09:00', 'jam_selesai' => '11:00']))
            ->assertOk()
            ->assertJsonPath('pesan', fn($pesan) => str_contains((string) $pesan, 'Rapat BPH Utama') && str_contains((string) $pesan, '09:00 - 14:00'));

        $this->actingAs($sekdep)
            ->getJson(route('admin.rapat.cek-jadwal', $query + ['jam_mulai' => '15:00', 'jam_selesai' => '16:00']))
            ->assertOk()
            ->assertJsonPath('pesan', null);
    }

    public function test_cek_jadwal_hanya_untuk_yang_boleh_membuat_rapat(): void
    {
        $dept = Departemen::factory()->create();
        $staff = $this->buatPengurus(Jabatan::Staff, $dept);

        $this->actingAs($staff)
            ->getJson(route('admin.rapat.cek-jadwal', [
                'jenis' => 'bph', 'tanggal' => now()->addDays(40)->toDateString(),
                'jam_mulai' => '09:00', 'jam_selesai' => '10:00',
            ]))
            ->assertForbidden();
    }

    public function test_rapat_dibatalkan_tidak_menghalangi_tanggalnya(): void
    {
        $sekum = $this->buatPengurus(Jabatan::SekretarisUmum);
        $tanggal = now()->addDays(40)->toDateString();

        Rapat::factory()->create([
            'judul' => 'Rapat Batal',
            'tanggal' => $tanggal,
            'status' => \App\Enums\StatusRapat::Dibatalkan,
        ]);

        $this->actingAs($sekum)
            ->post(route('admin.rapat.store'), $this->payload(['judul' => 'Rapat Pengganti', 'tanggal' => $tanggal]))
            ->assertRedirect();

        $this->assertDatabaseHas('rapats', ['judul' => 'Rapat Pengganti']);
    }

    public function test_edit_rapat_sendiri_di_tanggal_yang_sama_tidak_dianggap_bentrok(): void
    {
        $sekum = $this->buatPengurus(Jabatan::SekretarisUmum);
        $rapat = Rapat::factory()->create(['tanggal' => now()->addDays(40)->toDateString()]);

        $this->actingAs($sekum)
            ->put(route('admin.rapat.update', $rapat), $this->payload([
                'judul' => 'Judul Baru',
                'tanggal' => $rapat->tanggal->toDateString(),
                'status' => 'dijadwalkan',
            ]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('rapats', ['id' => $rapat->id, 'judul' => 'Judul Baru']);
    }

    public function test_memindahkan_rapat_ke_tanggal_rapat_lain_ditolak(): void
    {
        $sekum = $this->buatPengurus(Jabatan::SekretarisUmum);
        $a = Rapat::factory()->create(['judul' => 'Rapat A', 'tanggal' => now()->addDays(40)->toDateString()]);
        $b = Rapat::factory()->create(['judul' => 'Rapat B', 'tanggal' => now()->addDays(41)->toDateString()]);

        $this->actingAs($sekum)
            ->put(route('admin.rapat.update', $b), $this->payload([
                'tanggal' => $a->tanggal->toDateString(),
                'status' => 'dijadwalkan',
            ]))
            ->assertSessionHasErrors('tanggal');

        $this->assertSame($b->tanggal->toDateString(), $b->fresh()->tanggal->toDateString());
    }

    public function test_mahasiswa_biasa_tidak_bisa_membuka_daftar_rapat(): void
    {
        /** @var \App\Models\User $user */
        $user = User::factory()->create();
        $this->actingAs($user)
            ->get(route('admin.rapat.index'))
            ->assertForbidden();
    }

    public function test_sekretaris_umum_bisa_menjadwalkan_rapat_seluruh_bph(): void
    {
        $sekum = $this->buatPengurus(Jabatan::SekretarisUmum);

        $this->actingAs($sekum)
            ->post(route('admin.rapat.store'), $this->payload())
            ->assertRedirect();

        $this->assertDatabaseHas('rapats', [
            'judul' => 'Rapat Evaluasi',
            'jenis' => 'bph',
            'periode_id' => $this->periode->id,
            'dibuat_oleh' => $sekum->id,
        ]);
    }

    public function test_sekretaris_umum_bisa_membuat_rapat_departemen_mana_pun(): void
    {
        $dept = Departemen::factory()->create();
        $sekum = $this->buatPengurus(Jabatan::SekretarisUmum);

        $this->actingAs($sekum)
            ->post(route('admin.rapat.store'), $this->payload(['jenis' => 'departemen', 'departemen_id' => $dept->id]))
            ->assertRedirect();

        $this->assertDatabaseHas('rapats', ['jenis' => 'departemen', 'departemen_id' => $dept->id]);
    }

    public function test_sekretaris_departemen_bisa_membuat_rapat_seluruh_bph(): void
    {
        $dept = Departemen::factory()->create();
        $sekdep = $this->buatPengurus(Jabatan::SekretarisDepartemen, $dept);

        // departemen_id yang ikut terkirim diabaikan untuk rapat BPH.
        $this->actingAs($sekdep)
            ->post(route('admin.rapat.store'), $this->payload(['jenis' => 'bph', 'departemen_id' => $dept->id]))
            ->assertRedirect();

        $this->assertDatabaseHas('rapats', [
            'jenis' => 'bph',
            'departemen_id' => null,
            'dibuat_oleh' => $sekdep->id,
        ]);
    }

    public function test_rapat_departemen_sekdep_dikunci_ke_departemennya(): void
    {
        $a = Departemen::factory()->create();
        $b = Departemen::factory()->create();
        $sekdep = $this->buatPengurus(Jabatan::SekretarisDepartemen, $a);

        // Mencoba memakai departemen lain: dipaksa kembali ke departemen sendiri.
        $this->actingAs($sekdep)
            ->post(route('admin.rapat.store'), $this->payload(['jenis' => 'departemen', 'departemen_id' => $b->id]))
            ->assertRedirect();

        $this->assertDatabaseHas('rapats', ['jenis' => 'departemen', 'departemen_id' => $a->id]);
        $this->assertDatabaseMissing('rapats', ['departemen_id' => $b->id]);
    }

    public function test_jabatan_selain_sekretaris_tidak_bisa_membuat_rapat(): void
    {
        $dept = Departemen::factory()->create();

        $pelaku = [
            $this->buatPengurus(Jabatan::Ketua),
            $this->buatPengurus(Jabatan::WakilKetua),
            $this->buatPengurus(Jabatan::KepalaDepartemen, $dept),
            $this->buatPengurus(Jabatan::Staff, $dept),
        ];

        foreach ($pelaku as $user) {
            $this->actingAs($user)->get(route('admin.rapat.create'))->assertForbidden();
            $this->actingAs($user)->post(route('admin.rapat.store'), $this->payload())->assertForbidden();
        }

        $this->assertDatabaseCount('rapats', 0);
    }

    public function test_ketua_tetap_bisa_melihat_semua_rapat(): void
    {
        $dept = Departemen::factory()->create();
        $ketua = $this->buatPengurus(Jabatan::Ketua);

        Rapat::factory()->create(['judul' => 'Rapat BPH Bulanan']);
        Rapat::factory()->untukDepartemen($dept)->create(['judul' => 'Rapat Dept Kominfo']);

        $this->actingAs($ketua)
            ->get(route('admin.rapat.index'))
            ->assertOk()
            ->assertSee('Rapat BPH Bulanan')
            ->assertSee('Rapat Dept Kominfo')
            ->assertDontSee('Jadwalkan Rapat');
    }

    public function test_jenis_lama_tidak_lagi_diterima(): void
    {
        $sekum = $this->buatPengurus(Jabatan::SekretarisUmum);

        foreach (['inti', 'pleno', 'divisi'] as $jenis) {
            $this->actingAs($sekum)
                ->post(route('admin.rapat.store'), $this->payload(['jenis' => $jenis]))
                ->assertSessionHasErrors('jenis');
        }
    }

    public function test_rapat_departemen_wajib_memilih_departemen(): void
    {
        $sekum = $this->buatPengurus(Jabatan::SekretarisUmum);

        $this->actingAs($sekum)
            ->post(route('admin.rapat.store'), $this->payload(['jenis' => 'departemen']))
            ->assertSessionHasErrors('departemen_id');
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

        Rapat::factory()->create(['judul' => 'Rapat Seluruh BPH Terbuka']);
        Rapat::factory()->untukDepartemen($dept)->create(['judul' => 'Rapat Dept Saya']);
        Rapat::factory()->untukDepartemen($lain)->create(['judul' => 'Rapat Dept Lain']);

        $this->actingAs($staff)
            ->get(route('admin.rapat.index'))
            ->assertOk()
            ->assertSee('Rapat Seluruh BPH Terbuka')
            ->assertSee('Rapat Dept Saya')
            ->assertDontSee('Rapat Dept Lain');
    }

    public function test_sekdep_hanya_mengelola_rapat_departemennya_dan_rapat_buatannya(): void
    {
        $a = Departemen::factory()->create();
        $b = Departemen::factory()->create();
        $sekdep = $this->buatPengurus(Jabatan::SekretarisDepartemen, $a);

        $rapatDeptSaya = Rapat::factory()->untukDepartemen($a)->create();
        $rapatDeptLain = Rapat::factory()->untukDepartemen($b)->create();
        $rapatBphOrangLain = Rapat::factory()->create();

        // Boleh: rapat departemennya sendiri.
        $this->actingAs($sekdep)->get(route('admin.rapat.edit', $rapatDeptSaya))->assertOk();

        // Tidak boleh: rapat departemen lain & rapat BPH buatan orang lain.
        $this->actingAs($sekdep)->get(route('admin.rapat.edit', $rapatDeptLain))->assertForbidden();
        $this->actingAs($sekdep)->delete(route('admin.rapat.destroy', $rapatDeptLain))->assertForbidden();
        $this->actingAs($sekdep)->get(route('admin.rapat.edit', $rapatBphOrangLain))->assertForbidden();
        $this->actingAs($sekdep)->delete(route('admin.rapat.destroy', $rapatBphOrangLain))->assertForbidden();

        // Boleh: rapat BPH yang ia buat sendiri.
        $this->actingAs($sekdep)->post(route('admin.rapat.store'), $this->payload(['judul' => 'Rapat BPH Buatan Sekdep']))->assertRedirect();
        $milikSendiri = Rapat::where('judul', 'Rapat BPH Buatan Sekdep')->firstOrFail();
        $this->actingAs($sekdep)->get(route('admin.rapat.edit', $milikSendiri))->assertOk();
    }

    public function test_peserta_rapat_seluruh_bph_mencakup_semua_pengurus_aktif(): void
    {
        $dept = Departemen::factory()->create();
        $sekum = $this->buatPengurus(Jabatan::SekretarisUmum);
        $this->buatPengurus(Jabatan::Staff, $dept);

        $rapat = Rapat::factory()->create();

        $this->assertSame(2, $rapat->pesertaPengurus()->count());
        $this->actingAs($sekum)->get(route('admin.rapat.show', $rapat))->assertOk();
    }
}
