<?php

namespace Tests\Feature\Admin;

use App\Enums\Jabatan;
use App\Enums\StatusKehadiran;
use App\Models\Departemen;
use App\Models\Periode;
use App\Models\Pengurus;
use App\Models\Rapat;
use App\Models\User;
use App\Support\GambarDokumentasi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Tests\Concerns\MembuatPengurus;
use Tests\TestCase;

class BeritaAcaraDokumenTest extends TestCase
{
    use MembuatPengurus, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Periode::factory()->create()->jadikanAktif();
        Storage::fake('local');
    }

    private function rapatLampau(array $override = []): Rapat
    {
        return Rapat::factory()->create(array_merge([
            'tanggal' => now()->subDays(3)->toDateString(),
            'jam_mulai' => '19:15',
            'jam_selesai' => '22:05',
        ], $override));
    }

    private function catatAbsen(Rapat $rapat, User $user, StatusKehadiran $status): void
    {
        $rapat->absensis()->getRelated()->forceFill([
            'rapat_id' => $rapat->id,
            'pengurus_id' => $user->pengurusAktif()->id,
            'status' => $status,
            'metode' => 'manual',
            'waktu_absen' => $status->dihitungHadir() ? now() : null,
        ])->save();
    }

    private function foto(string $nama = 'foto.jpg'): UploadedFile
    {
        return UploadedFile::fake()->image($nama, 800, 600);
    }

    public function test_pratinjau_memuat_semua_data_otomatis(): void
    {
        $dept = Departemen::factory()->create();
        $sekum = $this->buatPengurus(Jabatan::SekretarisUmum, null, 'Sekum Tester');
        $zahra = $this->buatPengurus(Jabatan::Staff, $dept, 'Zahra Tester');
        $adrian = $this->buatPengurus(Jabatan::Staff, $dept, 'Adrian Tester');
        $izin = $this->buatPengurus(Jabatan::Staff, $dept, 'Izin Tester');
        $alpa = $this->buatPengurus(Jabatan::Staff, $dept, 'Alpa Tester');

        $this->rapatLampau([
            'nama_kegiatan' => 'IT HOLIC 2026',
            'judul' => 'Rapat 1',
            'tanggal' => now()->subDays(10)->toDateString(),
        ]);
        $rapat = $this->rapatLampau([
            'nama_kegiatan' => 'it holic 2026',
            'judul' => 'Rapat Finalisasi',
            'deskripsi' => 'Finalisasi rundown acara',
            'lokasi' => 'Google Meet',
        ]);

        $this->catatAbsen($rapat, $zahra, StatusKehadiran::Hadir);
        $this->catatAbsen($rapat, $adrian, StatusKehadiran::Terlambat);
        $this->catatAbsen($rapat, $izin, StatusKehadiran::Izin);
        $this->catatAbsen($rapat, $alpa, StatusKehadiran::Alpa);

        $rapat->beritaAcara()->forceCreate([
            'hasil_kegiatan' => '<div><strong>Divisi Acara</strong></div>',
            'status' => 'draft',
        ]);

        $this->actingAs($sekum)
            ->get(route('admin.berita-acara.show', $rapat))
            ->assertOk()
            ->assertSee('HIMPUNAN MAHASISWA TEKNIK INFORMATIKA')
            ->assertSee('BERITA ACARA RAPAT')
            ->assertSee('KE – 2 IT HOLIC 2026')
            ->assertSee('Kegiatan ini merupakan it holic 2026')
            ->assertSee('Finalisasi rundown acara')
            ->assertSee('Google Meet')
            ->assertSee($rapat->tanggal->locale('id')->translatedFormat('d F Y'))
            ->assertSee('pukul 19.15 s.d. 22.05 WIB')
            ->assertSeeInOrder(['Adrian Tester', 'Zahra Tester'])
            ->assertDontSee('Izin Tester')
            ->assertDontSee('Alpa Tester')
            ->assertSee('Divisi Acara');
    }

    public function test_hasil_kegiatan_dibersihkan_dari_script(): void
    {
        $sekum = $this->buatPengurus(Jabatan::SekretarisUmum);
        $rapat = $this->rapatLampau();

        $this->actingAs($sekum)->put(route('admin.berita-acara.update', $rapat), [
            'aksi' => 'draft',
            'hasil_kegiatan' => '<div>Poin <strong>penting</strong><script>alert(1)</script></div>',
        ])->assertRedirect();

        $isi = $rapat->fresh()->beritaAcara->hasil_kegiatan;

        $this->assertStringContainsString('penting', $isi);
        $this->assertStringNotContainsString('<script', $isi);
    }

    public function test_peserta_dibekukan_saat_kirim_dan_mengikuti_absensi_lagi_saat_ditarik(): void
    {
        $dept = Departemen::factory()->create();
        $sekum = $this->buatPengurus(Jabatan::SekretarisUmum);
        $a = $this->buatPengurus(Jabatan::Staff, $dept, 'Hadir Awal');
        $b = $this->buatPengurus(Jabatan::Staff, $dept, 'Hadir Belakangan');
        $pembaca = $this->buatPengurus(Jabatan::Staff, $dept, 'Pembaca Biasa');
        $rapat = $this->rapatLampau();

        $this->catatAbsen($rapat, $a, StatusKehadiran::Hadir);

        $this->actingAs($sekum)->put(route('admin.berita-acara.update', $rapat), [
            'aksi' => 'kirim',
            'hasil_kegiatan' => '<div>Hasil</div>',
        ])->assertRedirect();

        $this->assertSame(['Hadir Awal'], $rapat->fresh()->beritaAcara->peserta);

        // Koreksi absensi setelah dikirim tidak mengubah dokumen resmi.
        $this->catatAbsen($rapat, $b, StatusKehadiran::Hadir);

        $this->actingAs($pembaca)->get(route('admin.berita-acara.show', $rapat))
            ->assertOk()->assertSee('Hadir Awal')->assertDontSee('Hadir Belakangan');

        $this->actingAs($sekum)->post(route('admin.berita-acara.tarik', $rapat))->assertRedirect();
        $this->assertNull($rapat->fresh()->beritaAcara->peserta);

        $this->actingAs($sekum)->get(route('admin.berita-acara.show', $rapat))
            ->assertOk()->assertSee('Hadir Awal')->assertSee('Hadir Belakangan');
    }

    public function test_unggah_foto_dokumentasi_dan_hak_aksesnya(): void
    {
        $sekum = $this->buatPengurus(Jabatan::SekretarisUmum);
        $staff = $this->buatPengurus(Jabatan::Staff, Departemen::factory()->create());
        $rapat = $this->rapatLampau();

        $this->actingAs($sekum)->put(route('admin.berita-acara.update', $rapat), [
            'aksi' => 'draft',
            'dokumentasi' => [$this->foto()],
        ])->assertRedirect();

        $dok = $rapat->fresh()->beritaAcara->dokumentasis()->firstOrFail();
        $this->assertTrue(Storage::disk('local')->exists($dok->path));

        $this->actingAs($sekum)->get(route('admin.berita-acara.gambar', [$rapat, $dok]))->assertOk();
        // Masih draft: pengurus lain tidak boleh melihat fotonya.
        $this->actingAs($staff)->get(route('admin.berita-acara.gambar', [$rapat, $dok]))->assertForbidden();

        $this->actingAs($sekum)->put(route('admin.berita-acara.update', $rapat), [
            'aksi' => 'kirim',
            'hasil_kegiatan' => '<div>Hasil</div>',
            'keterangan' => [$dok->id => 'Foto bersama'],
        ])->assertRedirect();

        $this->assertSame('Foto bersama', $dok->fresh()->keterangan);
        $this->actingAs($staff)->get(route('admin.berita-acara.gambar', [$rapat, $dok]))->assertOk();
    }

    public function test_hapus_foto_menghapus_berkas_dan_barisnya(): void
    {
        $sekum = $this->buatPengurus(Jabatan::SekretarisUmum);
        $rapat = $this->rapatLampau();

        $this->actingAs($sekum)->put(route('admin.berita-acara.update', $rapat), [
            'aksi' => 'draft',
            'dokumentasi' => [$this->foto()],
        ]);
        $dok = $rapat->fresh()->beritaAcara->dokumentasis()->firstOrFail();

        $this->actingAs($sekum)->put(route('admin.berita-acara.update', $rapat), [
            'aksi' => 'draft',
            'hapus' => [$dok->id],
        ])->assertRedirect();

        $this->assertDatabaseMissing('berita_acara_dokumentasis', ['id' => $dok->id]);
        $this->assertFalse(Storage::disk('local')->exists($dok->path));
    }

    public function test_batas_jumlah_dan_jenis_berkas_dokumentasi(): void
    {
        $sekum = $this->buatPengurus(Jabatan::SekretarisUmum);
        $rapat = $this->rapatLampau();

        $terlalu = array_map(fn($i) => $this->foto("f{$i}.jpg"), range(1, 11));

        $this->actingAs($sekum)->put(route('admin.berita-acara.update', $rapat), [
            'aksi' => 'draft',
            'dokumentasi' => $terlalu,
        ])->assertSessionHasErrors('dokumentasi');

        $this->actingAs($sekum)->put(route('admin.berita-acara.update', $rapat), [
            'aksi' => 'draft',
            'dokumentasi' => [UploadedFile::fake()->create('rahasia.pdf', 10, 'application/pdf')],
        ])->assertSessionHasErrors('dokumentasi.0');

        $this->assertDatabaseCount('berita_acara_dokumentasis', 0);
    }

    public function test_unduh_pdf_dan_hak_aksesnya(): void
    {
        $sekum = $this->buatPengurus(Jabatan::SekretarisUmum);
        $staff = $this->buatPengurus(Jabatan::Staff, Departemen::factory()->create());
        $rapat = $this->rapatLampau(['nama_kegiatan' => 'IT HOLIC 2026']);

        $this->actingAs($sekum)->put(route('admin.berita-acara.update', $rapat), [
            'aksi' => 'draft',
            'hasil_kegiatan' => '<h1>A. Divisi Acara</h1><ul><li>Rundown final</li></ul><div>Catatan</div>',
            'dokumentasi' => [$this->foto()],
        ])->assertRedirect();

        $response = $this->actingAs($sekum)->get(route('admin.berita-acara.pdf', $rapat))->assertOk();
        $this->assertStringContainsString('application/pdf', $response->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF', $response->getContent());

        // Draft: pengurus lain tidak boleh mengunduh.
        $this->actingAs($staff)->get(route('admin.berita-acara.pdf', $rapat))->assertForbidden();

        $this->actingAs($sekum)->put(route('admin.berita-acara.update', $rapat), [
            'aksi' => 'kirim',
            'hasil_kegiatan' => '<div>Hasil akhir</div>',
        ]);

        $this->actingAs($staff)->get(route('admin.berita-acara.pdf', $rapat))->assertOk();
    }

    public function test_unduh_word_menghasilkan_berkas_docx(): void
    {
        $sekum = $this->buatPengurus(Jabatan::SekretarisUmum);
        $staff = $this->buatPengurus(Jabatan::Staff, Departemen::factory()->create());
        $rapat = $this->rapatLampau();

        $this->actingAs($sekum)->put(route('admin.berita-acara.update', $rapat), [
            'aksi' => 'draft',
            'hasil_kegiatan' => '<h1>B. Pemateri</h1><ol><li>Konfirmasi</li><li>Briefing</li></ol><div>Teks <strong>tebal</strong><br>baris baru</div>',
            'dokumentasi' => [$this->foto()],
        ])->assertRedirect();

        $response = $this->actingAs($sekum)->get(route('admin.berita-acara.word', $rapat))->assertOk();
        $this->assertStringContainsString('wordprocessingml', $response->headers->get('content-type'));

        /** @var BinaryFileResponse $baseResponse */
        $baseResponse = $response->baseResponse;
        $berkas = $baseResponse->getFile()->getPathname();
        $this->assertStringStartsWith('PK', (string) file_get_contents($berkas)); // docx = arsip zip
        @unlink($berkas);

        $this->actingAs($staff)->get(route('admin.berita-acara.word', $rapat))->assertForbidden();
    }

    public function test_gambar_dokumentasi_diperkecil_dan_disimpan_privat(): void
    {
        $path = GambarDokumentasi::simpan(UploadedFile::fake()->image('besar.png', 3200, 2400));

        $this->assertTrue(Storage::disk('local')->exists($path));
        $this->assertStringStartsWith('berita-acara/dokumentasi/', $path);

        if (function_exists('imagecreatefromstring')) {
            [$lebar] = getimagesizefromstring(Storage::disk('local')->get($path));
            $this->assertLessThanOrEqual(1600, $lebar);
        }
    }
}
