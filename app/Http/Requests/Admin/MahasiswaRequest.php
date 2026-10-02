<?php

namespace App\Http\Requests\Admin;

use App\Enums\StatusMahasiswa;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nim' => ['required', 'alpha_num', 'max:20', Rule::unique('mahasiswas', 'nim')->ignore($this->route('mahasiswa'))],
            'nama' => ['required', 'string', 'max:255'],
            'angkatan' => ['required', 'integer', 'between:2000,'.(date('Y') + 1)],
            'kelas' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'whatsapp' => ['nullable', 'regex:/^[0-9]{9,15}$/'],
            'status' => ['required', Rule::enum(StatusMahasiswa::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nim.unique' => 'NIM ini sudah terdaftar.',
            'whatsapp.regex' => 'Nomor WhatsApp harus 9–15 digit angka.',
        ];
    }
}