<?php

namespace App\Imports;

use App\Enums\StatusMahasiswa;
use App\Models\Mahasiswa;
use App\Support\Spreadsheet\SpreadsheetReader;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Impor daftar mahasiswa dari .xlsx / .csv.
 *
 * - Baris pertama yang terisi = header. Nama kolom fleksibel (lihat ALIASES).
 * - NIM yang sudah ada → DIPERBARUI, NIM baru → DITAMBAHKAN.
 * - Baris tidak valid DILEWATI dan dilaporkan; baris valid tetap masuk.
 * - Kolom yang tidak ada di file tidak menimpa data lama (mis. tanpa kolom status,
 *   status mahasiswa yang sudah ada tidak berubah).
 */
class MahasiswaImport
{
    public const MAKS_BARIS = 5000;

    public const KOLOM_WAJIB = ['nim', 'nama', 'angkatan'];

    /** @var array<string, list<string>> nama kolom standar → variasi header yang diterima */
    private const ALIASES = [
        'nim' => ['nim', 'no_induk', 'nomor_induk_mahasiswa'],
        'nama' => ['nama', 'nama_lengkap', 'nama_mahasiswa'],
        'angkatan' => ['angkatan', 'tahun_masuk', 'tahun_angkatan'],
        'kelas' => ['kelas'],
        'email' => ['email', 'e_mail', 'surel'],
        'whatsapp' => ['whatsapp', 'no_wa', 'nomor_wa', 'wa', 'no_hp', 'nomor_whatsapp', 'no_whatsapp', 'hp'],
        'status' => ['status'],
    ];

    /** @var list<array{baris:int, pesan:string}> */
    private array $gagal = [];

    /**
     * @return array{ditambah:int, diperbarui:int, dilewati:int, gagal:list<array{baris:int, pesan:string}>}
     *
     * @throws ValidationException bila file/headernya tidak bisa dipakai sama sekali
     */
    public function import(UploadedFile $file): array
    {
        [$kolom, $baris] = $this->baca($file);

        $valid = [];
        $nimDiFile = [];

        foreach ($baris as $nomor => $sel) {
            $data = $this->normalisasi($kolom, $sel);

            $validator = Validator::make($data, [
                'nim' => ['required', 'alpha_num', 'max:20'],
                'nama' => ['required', 'string', 'max:255'],
                'angkatan' => ['required', 'integer', 'between:2000,' . (date('Y') + 1)],
                'kelas' => ['nullable', 'string', 'max:30'],
                'email' => ['nullable', 'email', 'max:255'],
                'whatsapp' => ['nullable', 'regex:/^[0-9]{9,15}$/'],
                'status' => ['nullable', Rule::enum(StatusMahasiswa::class)],
            ], [
                'whatsapp.regex' => 'Nomor WhatsApp harus 9–15 digit.',
                'status.enum' => 'Status harus salah satu dari: ' . implode(', ', array_keys(StatusMahasiswa::options())) . '.',
            ]);

            if ($validator->fails()) {
                $this->gagal($nomor, $validator->errors()->first());

                continue;
            }

            if (isset($nimDiFile[$data['nim']])) {
                $this->gagal($nomor, "NIM {$data['nim']} sudah muncul di baris {$nimDiFile[$data['nim']]}.");

                continue;
            }

            $nimDiFile[$data['nim']] = $nomor;
            $valid[] = $data;
        }

        return $this->simpan($kolom, $valid) + [
            'dilewati' => count($this->gagal),
            'gagal' => $this->gagal,
        ];
    }

    /**
     * @return array{0: array<string, int>, 1: array<int, list<string>>} [kolom => indeks], [nomorBarisExcel => sel]
     */
    private function baca(UploadedFile $file): array
    {
        $kolom = null;
        $baris = [];

        try {
            foreach (SpreadsheetReader::rows($file->getRealPath(), $file->getClientOriginalExtension()) as $i => $sel) {
                if (implode('', $sel) === '') {
                    continue; // baris kosong
                }

                if ($kolom === null) {
                    $kolom = $this->petakanHeader($sel);

                    continue;
                }

                $baris[$i + 1] = $sel; // nomor baris seperti di Excel (mulai 1)

                if (count($baris) > self::MAKS_BARIS) {
                    throw ValidationException::withMessages(['file' => 'Maksimal ' . self::MAKS_BARIS . ' baris per impor. Pecah file menjadi beberapa bagian.']);
                }
            }
        } catch (\RuntimeException $e) {
            throw ValidationException::withMessages(['file' => $e->getMessage()]);
        }

        if ($kolom === null || $baris === []) {
            throw ValidationException::withMessages(['file' => 'File kosong atau tidak memiliki baris data.']);
        }

        return [$kolom, $baris];
    }

    /**
     * @param  list<string>  $header
     * @return array<string, int>
     */
    private function petakanHeader(array $header): array
    {
        $kolom = [];
        foreach ($header as $indeks => $nama) {
            $kunci = Str::of($nama)->lower()->ascii()->replaceMatches('/[^a-z0-9]+/', '_')->trim('_')->toString();
            foreach (self::ALIASES as $standar => $variasi) {
                if (in_array($kunci, $variasi, true) && ! isset($kolom[$standar])) {
                    $kolom[$standar] = $indeks;
                }
            }
        }

        $hilang = array_diff(self::KOLOM_WAJIB, array_keys($kolom));
        if ($hilang !== []) {
            throw ValidationException::withMessages([
                'file' => 'Kolom wajib tidak ditemukan di baris header: ' . implode(', ', $hilang) . '. Gunakan template yang disediakan.',
            ]);
        }

        return $kolom;
    }

    /**
     * @param  array<string, int>  $kolom
     * @param  list<string>  $sel
     * @return array<string, string|null>
     */
    private function normalisasi(array $kolom, array $sel): array
    {
        $ambil = fn(string $nama) => isset($kolom[$nama]) ? trim($sel[$kolom[$nama]] ?? '') : null;

        $whatsapp = $ambil('whatsapp');
        if ($whatsapp !== null && $whatsapp !== '') {
            $whatsapp = preg_replace('/\D+/', '', $whatsapp);            // buang spasi, tanda hubung, "+"
            $whatsapp = preg_replace('/^62/', '0', $whatsapp);           // 62812… → 0812…
            $whatsapp = preg_match('/^8\d+$/', $whatsapp) ? '0' . $whatsapp : $whatsapp; // 812… (nol hilang di Excel)
        }

        $status = $ambil('status');

        return [
            'nim' => preg_replace('/\s+/', '', ltrim((string) $ambil('nim'), "'")),
            'nama' => preg_replace('/\s+/', ' ', (string) $ambil('nama')),
            'angkatan' => $ambil('angkatan'),
            'kelas' => $ambil('kelas') ?: null,
            'email' => $ambil('email') ? Str::lower($ambil('email')) : null,
            'whatsapp' => $whatsapp ?: null,
            'status' => $status ? Str::lower($status) : null,
        ];
    }

    /**
     * @param  array<string, int>  $kolom
     * @param  list<array<string, string|null>>  $valid
     * @return array{ditambah:int, diperbarui:int}
     */
    private function simpan(array $kolom, array $valid): array
    {
        if ($valid === []) {
            return ['ditambah' => 0, 'diperbarui' => 0];
        }

        $sudahAda = Mahasiswa::whereIn('nim', array_column($valid, 'nim'))->pluck('nim')->flip();

        // Hanya kolom yang ADA di file yang boleh menimpa data lama.
        $diperbarui = array_values(array_intersect(
            ['nama', 'angkatan', 'kelas', 'email', 'whatsapp', 'status'],
            array_keys($kolom),
        ));
        $sekarang = now();

        $rows = array_map(fn(array $data) => [
            'nim' => $data['nim'],
            'nama' => $data['nama'],
            'angkatan' => (int) $data['angkatan'],
            'kelas' => $data['kelas'],
            'email' => $data['email'],
            'whatsapp' => $data['whatsapp'],
            'status' => $data['status'] ?? StatusMahasiswa::Aktif->value,
            'created_at' => $sekarang,
            'updated_at' => $sekarang,
        ], $valid);

        DB::transaction(function () use ($rows, $diperbarui) {
            foreach (array_chunk($rows, 500) as $chunk) {
                Mahasiswa::upsert($chunk, ['nim'], [...$diperbarui, 'updated_at']);
            }
        });

        $jumlahLama = count(array_filter($valid, fn($data) => $sudahAda->has($data['nim'])));

        return ['ditambah' => count($valid) - $jumlahLama, 'diperbarui' => $jumlahLama];
    }

    private function gagal(int $baris, string $pesan): void
    {
        $this->gagal[] = ['baris' => $baris, 'pesan' => $pesan];
    }
}
