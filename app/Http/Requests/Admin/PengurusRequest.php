<?php

namespace App\Http\Requests\Admin;

use App\Enums\Jabatan;
use App\Models\Pengurus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class PengurusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Diperiksa oleh middleware `can:kelola-bph` di route.
    }

    protected function prepareForValidation(): void
    {
        $jabatan = Jabatan::tryFrom((string) $this->input('jabatan'));

        $this->merge([
            // Data yang tidak relevan dengan jabatannya dikosongkan, bukan ditolak:
            // mis. memilih Ketua lalu masih ada departemen tertinggal dari pilihan sebelumnya.
            'departemen_id' => $jabatan?->isInti() ? null : ($this->input('departemen_id') ?: null),
            'divisi_id' => $jabatan?->bolehDivisi() ? ($this->input('divisi_id') ?: null) : null,
            'nim' => $this->filled('nim') ? preg_replace('/\s+/', '', (string) $this->input('nim')) : null,
            'whatsapp' => $this->filled('whatsapp') ? preg_replace('/\D+/', '', (string) $this->input('whatsapp')) : null,
            'email' => $this->filled('email') ? strtolower(trim((string) $this->input('email'))) : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $baru = $this->pengurus() === null;
        $manual = $baru && $this->input('sumber') === 'manual';
        $jabatan = Jabatan::tryFrom((string) $this->input('jabatan'));

        return [
            // Sumber data hanya dipilih saat menambah. Saat edit, mahasiswanya tetap.
            'sumber' => [Rule::requiredIf($baru), Rule::in(['mahasiswa', 'manual'])],
            'mahasiswa_id' => [Rule::requiredIf($baru && ! $manual), 'nullable', 'integer', 'exists:mahasiswas,id'],

            // Input manual → sekaligus menambah Data Mahasiswa. Selain manual: `exclude` = diabaikan total.
            'nama' => $manual ? ['required', 'string', 'max:255'] : ['exclude'],
            'nim' => $manual ? ['required', 'alpha_num', 'max:20', Rule::unique('mahasiswas', 'nim')] : ['exclude'],
            'angkatan' => $manual ? ['required', 'integer', 'between:2000,' . (date('Y') + 1)] : ['exclude'],
            'kelas' => $manual ? ['required', 'string', 'max:30'] : ['exclude'],
            'email' => $manual ? ['required', 'email', 'max:255'] : ['exclude'],
            'whatsapp' => $manual ? ['required', 'regex:/^[0-9]{9,15}$/'] : ['exclude'],

            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'hapus_foto' => ['boolean'],

            'jabatan' => ['required', Rule::enum(Jabatan::class)],
            'periode_id' => ['required', 'integer', 'exists:periodes,id'],
            'departemen_id' => [Rule::requiredIf($jabatan && ! $jabatan->isInti()), 'nullable', 'integer', 'exists:departemens,id'],
            'divisi_id' => [
                Rule::requiredIf($jabatan?->wajibDivisi() ?? false),
                'nullable',
                'integer',
                // Divisi harus milik departemen yang dipilih.
                Rule::exists('divisis', 'id')->where('departemen_id', $this->input('departemen_id')),
            ],
            'is_aktif' => ['required', 'boolean'],
        ];
    }

    /**
     * Aturan yang melibatkan data lain di database.
     *
     * @return array<int, \Closure>
     */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $this->cekSatuJabatanPerOrang($validator);
            $this->cekJabatanTunggal($validator);
        }];
    }

    /**
     * Satu mahasiswa hanya boleh punya satu jabatan di satu periode.
     */
    private function cekSatuJabatanPerOrang(Validator $validator): void
    {
        $mahasiswaId = $this->pengurus()?->mahasiswa_id ?? $this->input('mahasiswa_id');

        if (! $mahasiswaId) {
            return; // input manual = mahasiswa baru, pasti belum menjabat
        }

        $sudah = Pengurus::where('periode_id', $this->input('periode_id'))
            ->where('mahasiswa_id', $mahasiswaId)
            ->whereKeyNot($this->pengurus()?->getKey())
            ->first();

        if ($sudah) {
            $validator->errors()->add('mahasiswa_id', "Mahasiswa ini sudah tercatat sebagai {$sudah->jabatan->label()} di periode tersebut.");
        }
    }

    /**
     * Ketua/Wakil/Sekum/Bendum satu per periode, Kadep/Sekdep satu per departemen,
     * Kadiv satu per divisi. Hanya pengurus AKTIF yang dihitung, supaya pengganti
     * bisa ditambahkan setelah pengurus lama ditandai "Tidak Aktif".
     */
    private function cekJabatanTunggal(Validator $validator): void
    {
        if (! $this->boolean('is_aktif')) {
            return;
        }

        $jabatan = Jabatan::from($this->input('jabatan'));
        $cakupan = $jabatan->tunggalPer();

        if ($cakupan === null) {
            return;
        }

        $pemegang = Pengurus::with('mahasiswa:id,nama')
            ->where('periode_id', $this->input('periode_id'))
            ->where('jabatan', $jabatan)
            ->where('is_aktif', true)
            ->when($cakupan === 'departemen', fn($q) => $q->where('departemen_id', $this->input('departemen_id')))
            ->when($cakupan === 'divisi', fn($q) => $q->where('divisi_id', $this->input('divisi_id')))
            ->whereKeyNot($this->pengurus()?->getKey())
            ->first();

        if ($pemegang) {
            $di = ['periode' => 'di periode ini', 'departemen' => 'di departemen ini', 'divisi' => 'di divisi ini'][$cakupan];
            $validator->errors()->add('jabatan', "{$jabatan->label()} {$di} sudah dipegang {$pemegang->mahasiswa->nama}. Tandai yang lama \"Tidak Aktif\" dulu bila ingin mengganti.");
        }
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'mahasiswa_id.required' => 'Pilih mahasiswa dari daftar.',
            'nim.unique' => 'NIM ini sudah ada di Data Mahasiswa. Pilih sumber "Pilih dari Data Mahasiswa".',
            'whatsapp.regex' => 'Nomor WhatsApp harus 9–15 digit angka.',
            'departemen_id.required' => 'Jabatan ini wajib memilih departemen.',
            'divisi_id.required' => 'Kepala Divisi wajib memilih divisi.',
            'divisi_id.exists' => 'Divisi tidak ada di departemen yang dipilih.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['periode_id' => 'periode', 'departemen_id' => 'departemen', 'divisi_id' => 'divisi', 'is_aktif' => 'status'];
    }

    private function pengurus(): ?Pengurus
    {
        return $this->route('pengurus');
    }
}
