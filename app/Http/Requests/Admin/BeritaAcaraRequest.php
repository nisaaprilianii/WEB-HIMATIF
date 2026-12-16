<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BeritaAcaraRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('tulisBeritaAcara', $this->route('rapat'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'aksi' => ['required', Rule::in(['draft', 'kirim'])],
            // Draft boleh setengah jadi; saat dikirim, pembahasan wajib terisi.
            'pembahasan' => [Rule::requiredIf($this->input('aksi') === 'kirim'), 'nullable', 'string', 'max:20000'],
            'keputusan' => ['nullable', 'string', 'max:10000'],
            'tindak_lanjut' => ['nullable', 'string', 'max:10000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'pembahasan.required' => 'Pembahasan wajib diisi sebelum berita acara dikirim.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['tindak_lanjut' => 'tindak lanjut'];
    }
}