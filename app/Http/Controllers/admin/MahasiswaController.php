<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusMahasiswa;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MahasiswaRequest;
use App\Imports\MahasiswaImport;
use App\Models\Mahasiswa;
use App\Support\Spreadsheet\XlsxWriter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MahasiswaController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->only(['q', 'angkatan', 'status']);

        return view('pages.admin.mahasiswa.index', [
            'mahasiswas' => Mahasiswa::filter($filter)
                ->with('user:id')
                ->orderByDesc('angkatan')
                ->orderBy('nim')
                ->paginate(20)
                ->withQueryString(),
            'filter' => $filter,
            'angkatans' => Mahasiswa::distinct()->orderByDesc('angkatan')->pluck('angkatan'),
            // Ringkasan per status mengikuti filter pencarian & angkatan (bukan filter status itu sendiri).
            'ringkasan' => Mahasiswa::filter(array_diff_key($filter, ['status' => true]))
                ->selectRaw('status, count(*) as jumlah')->groupBy('status')->pluck('jumlah', 'status'),
        ]);
    }

    public function create(): View
    {
        return view('pages.admin.mahasiswa.form', [
            'mahasiswa' => new Mahasiswa(['status' => StatusMahasiswa::Aktif, 'angkatan' => date('Y')]),
        ]);
    }

    public function store(MahasiswaRequest $request): RedirectResponse
    {
        $mahasiswa = Mahasiswa::create($request->validated());

        return redirect()->route('admin.mahasiswa.index')->with('status', "{$mahasiswa->nama} ({$mahasiswa->nim}) ditambahkan.");
    }

    public function edit(Mahasiswa $mahasiswa): View
    {
        return view('pages.admin.mahasiswa.form', ['mahasiswa' => $mahasiswa->load('user')]);
    }

    public function update(MahasiswaRequest $request, Mahasiswa $mahasiswa): RedirectResponse
    {
        $mahasiswa->update($request->validated());

        return redirect()->route('admin.mahasiswa.index')->with('status', "Data {$mahasiswa->nama} diperbarui.");
    }

    public function destroy(Mahasiswa $mahasiswa): RedirectResponse
    {
        if ($mahasiswa->user_id) {
            return back()->withErrors(['mahasiswa' => "{$mahasiswa->nama} sudah memiliki akun. Nonaktifkan statusnya, jangan dihapus."]);
        }

        // TODO (F4): tolak juga bila mahasiswa tercatat sebagai pengurus.
        $mahasiswa->delete();

        return back()->with('status', "{$mahasiswa->nama} ({$mahasiswa->nim}) dihapus.");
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
            ['NIM', 'Nama', 'Angkatan', 'Kelas', 'Email', 'WhatsApp', 'Status'],
            [['2410631170001', 'Contoh Nama Mahasiswa', '2024', 'TIF RP 24A', 'nama@contoh.ac.id', '081234567890', 'aktif']],
            'Mahasiswa',
        );

        return response()->download($path, 'template-impor-mahasiswa.xlsx')->deleteFileAfterSend();
    }

    public function ekspor(Request $request): BinaryFileResponse
    {
        $rows = Mahasiswa::filter($request->only(['q', 'angkatan', 'status']))
            ->orderByDesc('angkatan')->orderBy('nim')
            ->lazy()
            ->map(fn(Mahasiswa $m) => [$m->nim, $m->nama, $m->angkatan, $m->kelas, $m->email, $m->whatsapp, $m->status->value]);

        $path = XlsxWriter::create(['NIM', 'Nama', 'Angkatan', 'Kelas', 'Email', 'WhatsApp', 'Status'], $rows, 'Mahasiswa');

        return response()->download($path, 'data-mahasiswa-' . now()->format('Y-m-d') . '.xlsx')->deleteFileAfterSend();
    }
}
