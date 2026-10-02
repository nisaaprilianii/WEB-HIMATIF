<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PeriodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Diperiksa oleh middleware `can:kelola-organisasi` di route.
    }

    /**
     * Misi diketik satu poin per baris → ubah jadi array sebelum divalidasi.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'misi' => collect(preg_split('/\r\n|\r|\n/', (string) $this->input('misi_teks')))
                ->map(fn($baris) => trim($baris))
                ->filter()
                ->values()
                ->all(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nama' => [
                'required',
                'string',
                'max:20',
                'regex:/^\d{4} - \d{4}$/',
                Rule::unique('periodes', 'nama')->ignore($this->route('periode')),
            ],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after:tanggal_mulai'],
            'sejarah' => ['nullable', 'string', 'max:5000'],
            'visi' => ['nullable', 'string', 'max:2000'],
            'misi' => ['array', 'max:15'],
            'misi.*' => ['string', 'max:500'],
            'banner' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'hapus_banner' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.regex' => 'Format nama periode harus seperti "2025 - 2026".',
            'tanggal_selesai.after' => 'Tanggal selesai harus setelah tanggal mulai.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nama' => 'nama periode',
            'tanggal_mulai' => 'tanggal mulai',
            'tanggal_selesai' => 'tanggal selesai',
            'misi.*' => 'poin misi',
        ];
    }
}
