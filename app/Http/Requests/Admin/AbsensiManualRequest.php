<?php

namespace App\Http\Requests\Admin;

use App\Enums\StatusKehadiran;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AbsensiManualRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Diperiksa RapatPolicy::kelolaAbsensi di controller.
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(StatusKehadiran::class)],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ];
    }
}