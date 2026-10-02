<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DepartemenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Diperiksa oleh middleware `can:kelola-organisasi` di route.
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['kode' => strtoupper(trim((string) $this->input('kode')))]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'kode' => [
                'required',
                'string',
                'max:20',
                'alpha_dash:ascii',
                Rule::unique('departemens', 'kode')->ignore($this->route('departemen')),
            ],
            'nama' => ['required', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'urutan' => ['required', 'integer', 'min:0', 'max:999'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:1024'],
            'hapus_logo' => ['boolean'],
        ];
    }
}
