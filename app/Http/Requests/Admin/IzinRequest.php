<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IzinRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Kelayakan (peserta, batas waktu, dst.) diperiksa di controller lewat Rapat::pesanTidakBisaAjukanIzin().
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'jenis' => ['required', Rule::in(['izin', 'sakit'])],
            'alasan' => ['required', 'string', 'min:5', 'max:255'],
            'bukti' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'bukti.required' => 'Bukti wajib dilampirkan (surat izin, surat dokter, atau dokumen pendukung lain).',
            'bukti.mimes' => 'Bukti harus berformat JPG, PNG, atau PDF.',
            'bukti.max' => 'Ukuran bukti maksimal 5 MB.',
            'alasan.min' => 'Jelaskan alasan Anda dengan lebih jelas (minimal 5 karakter).',
        ];
    }
}