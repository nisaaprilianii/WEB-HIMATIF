<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nim' => preg_replace('/\s+/', '', (string) $this->input('nim')),
            'whatsapp' => preg_replace('/\D+/', '', (string) $this->input('whatsapp')),
            'email' => strtolower(trim((string) $this->input('email'))),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nama_lengkap' => ['required', 'string', 'max:255'],
            // NIM boleh sudah ada di data mahasiswa (hasil impor), asal BELUM punya akun.
            'nim' => ['required', 'alpha_num', 'max:20', Rule::unique('mahasiswas', 'nim')->whereNotNull('user_id')],
            'angkatan' => ['required', 'integer', 'between:2000,' . date('Y')],
            'kelas' => ['required', 'string', 'max:30'],
            'whatsapp' => ['required', 'regex:/^[0-9]{9,15}$/'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'confirmed', Password::min(8)],
            // Opsional: tanpa sertifikat tetap bisa daftar, keterangannya "Mahasiswa TIF".
            'file_sertifikat' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'agreement' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nim.unique' => 'NIM ini sudah memiliki akun. Silakan masuk, atau hubungi pengurus HIMATIF bila itu bukan Anda.',
            'email.unique' => 'Email ini sudah dipakai akun lain.',
            'whatsapp.regex' => 'Nomor WhatsApp harus 9–15 digit angka.',
            'agreement.accepted' => 'Centang pernyataan bahwa data yang Anda isi benar.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['nama_lengkap' => 'nama lengkap', 'file_sertifikat' => 'sertifikat PEKMAT'];
    }
}
