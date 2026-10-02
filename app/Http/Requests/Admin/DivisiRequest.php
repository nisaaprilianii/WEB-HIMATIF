<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DivisiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Diperiksa oleh middleware `can:kelola-organisasi` di route.
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $departemen = $this->route('departemen');

        return [
            'nama' => [
                'required',
                'string',
                'max:100',
                Rule::unique('divisis', 'nama')
                    ->where('departemen_id', $departemen->id)
                    ->ignore($this->route('divisi')),
            ],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
        ];
    }
}
