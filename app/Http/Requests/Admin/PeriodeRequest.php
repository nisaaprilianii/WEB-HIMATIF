<?php

namespace App\Http\Requests\Admin;

use App\Enums\Jabatan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PeriodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Diperiksa oleh middleware `can:kelola-organisasi` di route.
    }

    /**
     * Poin misi yang dikosongkan dibuang, lalu nomornya dirapikan.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'misi' => collect($this->input('misi', []))
                ->map(fn($poin) => trim((string) $poin))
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
            'judul' => ['nullable', 'string', 'max:150'],
            'sejarah' => ['nullable', 'string', 'max:5000'],
            'visi' => ['nullable', 'string', 'max:2000'],
            'misi' => ['array', 'max:15'],
            'misi.*' => ['string', 'max:500'],
            'banner' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'hapus_banner' => ['boolean'],

            // Struktur manual (hanya dipakai bila periode belum punya Data BPH).
            'struktur' => ['array', 'max:200'],
            'struktur.*.id' => ['nullable', 'integer'],
            'struktur.*.jabatan' => ['required', Rule::enum(Jabatan::class)],
            'struktur.*.departemen_id' => ['nullable', 'integer', 'exists:departemens,id'],
            'struktur.*.divisi_id' => ['nullable', 'integer', 'exists:divisis,id'],
            'struktur.*.nama' => ['nullable', 'string', 'max:255'],
            'struktur.*.foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'struktur.*.hapus_foto' => ['boolean'],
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
            'judul' => 'judul sejarah',
            'struktur.*.nama' => 'nama pengurus',
            'struktur.*.foto' => 'foto pengurus',
        ];
    }
}
