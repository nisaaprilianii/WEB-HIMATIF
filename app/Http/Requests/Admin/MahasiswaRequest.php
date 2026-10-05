<?php

namespace App\Http\Requests\Admin;

use App\Models\Mahasiswa;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class MahasiswaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Diperiksa oleh middleware `can:kelola-mahasiswa` di route.
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nim' => preg_replace('/\s+/', '', (string) $this->input('nim')),
            'whatsapp' => $this->filled('whatsapp') ? preg_replace('/\D+/', '', (string) $this->input('whatsapp')) : null,
            'email' => $this->filled('email') ? strtolower(trim((string) $this->input('email'))) : null,
            'buat_akun' => $this->boolean('buat_akun') && ! $this->mahasiswa()?->user_id,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $buatAkun = $this->boolean('buat_akun');

        return [
            'nim' => ['required', 'alpha_num', 'max:20', Rule::unique('mahasiswas', 'nim')->ignore($this->mahasiswa())],
            'nama' => ['required', 'string', 'max:255'],
            'angkatan' => ['required', 'integer', 'between:2000,' . (date('Y') + 1)],
            'kelas' => ['required', 'string', 'max:30'],
            'email' => array_filter([
                $buatAkun ? 'required' : 'nullable',
                'email',
                'max:255',
                // Email akun login harus unik di tabel users.
                $buatAkun ? Rule::unique('users', 'email') : null,
            ]),
            'whatsapp' => ['nullable', 'regex:/^[0-9]{9,15}$/'],

            // "Data Akun" — wajib hanya bila membuat akun.
            'buat_akun' => ['boolean'],
            'password' => [Rule::requiredIf($buatAkun), 'nullable', 'confirmed', Password::min(8)],

            // "Verifikasi Keanggotaan" — opsional. Diunggah admin = langsung Anggota Aktif,
            // jadi admin wajib menyatakan sudah memeriksanya.
            'sertifikat' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'persetujuan' => [$this->hasFile('sertifikat') ? 'accepted' : 'nullable'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nim.unique' => 'NIM ini sudah terdaftar.',
            'email.unique' => 'Email ini sudah dipakai akun lain.',
            'whatsapp.regex' => 'Nomor WhatsApp harus 9–15 digit angka.',
            'persetujuan.accepted' => 'Centang pernyataan bahwa sertifikat sudah Anda periksa.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['sertifikat' => 'sertifikat PEKMAT'];
    }

    private function mahasiswa(): ?Mahasiswa
    {
        return $this->route('mahasiswa');
    }
}
