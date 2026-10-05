<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusSertifikat;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MahasiswaRequest;
use App\Imports\MahasiswaImport;
use App\Models\Mahasiswa;
use App\Models\User;
use App\Support\Spreadsheet\XlsxWriter;
use Illuminate\Contracts\View\View;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MahasiswaController extends Controller
{
    private function diskPrivat(): FilesystemAdapter
    {
        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('local');

        return $disk;
    }

    public function index(Request $request): View
    {
        $filter = $request->only(['q', 'angkatan', 'kelas', 'keterangan']);

        return view('pages.admin.mahasiswa.index', [
            'mahasiswas' => Mahasiswa::filter($filter)
                ->with('user:id,status')
                ->withExists('pengurus')
                ->orderByDesc('angkatan')
                ->orderBy('nama')
                ->paginate(20)
                ->withQueryString(),
            'filter' => $filter,
            'angkatans' => Mahasiswa::distinct()->orderByDesc('angkatan')->pluck('angkatan'),
            'kelases' => Mahasiswa::whereNotNull('kelas')->distinct()->orderBy('kelas')->pluck('kelas'),
        ]);
    }

    public function create(): View
    {
        return view('pages.admin.mahasiswa.form', [
            'mahasiswa' => new Mahasiswa,
            'angkatans' => $this->pilihanAngkatan(),
        ]);
    }

    public function store(MahasiswaRequest $request): RedirectResponse
    {
        $mahasiswa = DB::transaction(function () use ($request) {
            $mahasiswa = new Mahasiswa($request->safe()->only(['nim', 'nama', 'angkatan', 'kelas', 'email', 'whatsapp']));

            if ($request->hasFile('sertifikat')) {
                // Diunggah admin = sudah diperiksa admin → langsung Anggota Aktif.
                $mahasiswa->gantiSertifikat($request->file('sertifikat'), $request->user());
            }

            if ($request->validated('buat_akun')) {
                $mahasiswa->user()->associate($this->buatAkun($mahasiswa, $request->validated('password')));
            }

            $mahasiswa->save();

            return $mahasiswa;
        });

        $pesan = "{$mahasiswa->nama} ({$mahasiswa->nim}) ditambahkan" . ($mahasiswa->user_id ? ' beserta akun loginnya.' : '.');

        return redirect()->route('admin.mahasiswa.show', $mahasiswa)->with('status', $pesan);
    }

    public function show(Mahasiswa $mahasiswa): View
    {
        return view('pages.admin.mahasiswa.show', ['mahasiswa' => $mahasiswa->load(['user', 'verifikator'])]);
    }

    public function edit(Mahasiswa $mahasiswa): View
    {
        return view('pages.admin.mahasiswa.form', [
            'mahasiswa' => $mahasiswa->load('user'),
            'angkatans' => $this->pilihanAngkatan($mahasiswa->angkatan),
        ]);
    }

    public function update(MahasiswaRequest $request, Mahasiswa $mahasiswa): RedirectResponse
    {
        DB::transaction(function () use ($request, $mahasiswa) {
            $mahasiswa->fill($request->safe()->only(['nim', 'nama', 'angkatan', 'kelas', 'email', 'whatsapp']));

            if ($request->hasFile('sertifikat')) {
                $mahasiswa->gantiSertifikat($request->file('sertifikat'), $request->user());
            }

            if ($request->validated('buat_akun')) {
                $mahasiswa->user()->associate($this->buatAkun($mahasiswa, $request->validated('password')));
            }

            $mahasiswa->save();
        });

        return redirect()->route('admin.mahasiswa.show', $mahasiswa)->with('status', "Data {$mahasiswa->nama} diperbarui.");
    }

    public function destroy(Mahasiswa $mahasiswa): RedirectResponse
    {
        if ($mahasiswa->user_id) {
            return back()->withErrors(['mahasiswa' => "{$mahasiswa->nama} sudah memiliki akun. Nonaktifkan statusnya, jangan dihapus."]);
        }

        if ($mahasiswa->pengurus()->exists()) {
            return back()->withErrors(['mahasiswa' => "{$mahasiswa->nama} tercatat di Data BPH, jadi tidak bisa dihapus."]);
        }
        $mahasiswa->hapusFileSertifikat();
        $mahasiswa->delete();

        return redirect()->route('admin.mahasiswa.index')->with('status', "{$mahasiswa->nama} ({$mahasiswa->nim}) dihapus.");
    }

    /**
     * Buka sertifikat PEKMAT (file private) — hanya lewat route ber-Gate ini.
     */
    public function sertifikat(Mahasiswa $mahasiswa): StreamedResponse
    {
        abort_unless($mahasiswa->punyaSertifikat() && Storage::disk('local')->exists($mahasiswa->sertifikat_pekmat), 404);

        $ekstensi = pathinfo($mahasiswa->sertifikat_pekmat, PATHINFO_EXTENSION);

        return $this->diskPrivat()->response(
            $mahasiswa->sertifikat_pekmat,
            "sertifikat-pekmat-{$mahasiswa->nim}.{$ekstensi}",
            ['Content-Disposition' => 'inline'],
        );
    }

    /**
     * Setujui / tolak sertifikat PEKMAT. Menolak sertifikat yang sebelumnya
     * disetujui = mencabut status Anggota Aktif.
     */
    public function verifikasi(Request $request, Mahasiswa $mahasiswa): RedirectResponse
    {
        abort_unless($mahasiswa->punyaSertifikat(), 404);

        $data = $request->validate([
            'keputusan' => ['required', Rule::in(['setujui', 'tolak'])],
            'catatan' => ['nullable', 'required_if:keputusan,tolak', 'string', 'max:255'],
        ], [
            'catatan.required_if' => 'Tuliskan alasan penolakan agar mahasiswa tahu apa yang harus diperbaiki.',
        ]);

        $disetujui = $data['keputusan'] === 'setujui';

        $mahasiswa->tandaiSertifikat(
            $disetujui ? StatusSertifikat::Disetujui : StatusSertifikat::Ditolak,
            $request->user(),
            $disetujui ? null : $data['catatan'],
        );
        $mahasiswa->save();

        return back()->with('status', $disetujui
            ? "Sertifikat {$mahasiswa->nama} disetujui. Keterangannya sekarang Anggota Aktif."
            : "Sertifikat {$mahasiswa->nama} ditolak.");
    }

    public function imporForm(): View
    {
        return view('pages.admin.mahasiswa.impor');
    }

    public function impor(Request $request, MahasiswaImport $import): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:5120', 'mimes:xlsx,csv,txt'],
        ], [
            'file.mimes' => 'File harus berformat .xlsx atau .csv.',
        ]);

        $hasil = $import->import($request->file('file'));

        return redirect()->route('admin.mahasiswa.impor')->with('hasil_impor', $hasil);
    }

    public function template(): BinaryFileResponse
    {
        $path = XlsxWriter::create(
            ['NIM', 'Nama', 'Angkatan', 'Kelas', 'Email', 'WhatsApp'],
            [['2410631170001', 'Contoh Nama Mahasiswa', '2024', 'TIF RP 24A', 'nama@contoh.ac.id', '081234567890']],
            'Mahasiswa',
        );

        return response()->download($path, 'template-impor-mahasiswa.xlsx')->deleteFileAfterSend();
    }

    public function ekspor(Request $request): BinaryFileResponse
    {
        $rows = Mahasiswa::filter($request->only(['q', 'angkatan', 'kelas', 'keterangan']))
            ->orderByDesc('angkatan')->orderBy('nama')
            ->lazy()
            ->map(fn(Mahasiswa $m) => [$m->nim, $m->nama, $m->angkatan, $m->kelas, $m->email, $m->whatsapp, $m->keterangan()['label']]);

        // Kolom "Keterangan" hanya informasi; saat file ini diimpor ulang kolom itu diabaikan.
        $path = XlsxWriter::create(['NIM', 'Nama', 'Angkatan', 'Kelas', 'Email', 'WhatsApp', 'Keterangan'], $rows, 'Mahasiswa');

        return response()->download($path, 'data-mahasiswa-' . now()->format('Y-m-d') . '.xlsx')->deleteFileAfterSend();
    }

    /**
     * Akun dibuat langsung aktif (sama seperti pendaftaran mandiri).
     */
    private function buatAkun(Mahasiswa $mahasiswa, string $password): User
    {
        return User::forceCreate([
            'name' => $mahasiswa->nama,
            'email' => $mahasiswa->email,
            'password' => $password,
            'role' => UserRole::Mahasiswa,
            'status' => UserStatus::Aktif,
        ]);
    }

    /**
     * @return array<int, int> pilihan angkatan untuk <select>: tahun depan s/d 7 tahun ke belakang
     */
    private function pilihanAngkatan(?int $tambahan = null): array
    {
        $tahun = range((int) date('Y') + 1, (int) date('Y') - 7);
        if ($tambahan && ! in_array($tambahan, $tahun, true)) {
            $tahun[] = $tambahan;
        }

        return array_combine($tahun, $tahun);
    }
}
