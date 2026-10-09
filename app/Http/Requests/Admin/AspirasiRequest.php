<?php

namespace App\Http\Requests\Admin;

use App\Enums\StatusAspirasi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Tanggapan admin: status, disposisi departemen, dan isi tanggapan.
 * Izin dicek di route (can:kelola-aspirasi).
 */
class AspirasiRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(StatusAspirasi::class)],
            'departemen_id' => ['nullable', 'integer', Rule::exists('departemens', 'id')],
            'tanggapan' => [
                Rule::requiredIf(fn() => StatusAspirasi::tryFrom((string) $this->input('status'))?->wajibTanggapan()),
                'nullable',
                'string',
                'max:5000',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tanggapan.required' => 'Tanggapan wajib diisi bila status Selesai atau Ditolak, agar pengirim tahu hasilnya.',
        ];
    }
}
