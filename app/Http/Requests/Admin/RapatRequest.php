<?php

namespace App\Http\Requests\Admin;

use App\Enums\JenisRapat;
use App\Enums\StatusRapat;
use App\Models\Rapat;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RapatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Diperiksa RapatPolicy di controller.
    }

    protected function prepareForValidation(): void
    {
        $jenis = JenisRapat::tryFrom((string) $this->input('jenis'));
        $terkunci = Rapat::departemenTerkunci($this->user());

        $this->merge([
            // Kadep/Sekdep selalu dikunci ke departemennya, apa pun isi form.
            'departemen_id' => $jenis?->butuhDepartemen() ? ($terkunci ?? ($this->input('departemen_id') ?: null)) : null,
            'divisi_id' => $jenis?->butuhDivisi() ? ($this->input('divisi_id') ?: null) : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $jenis = JenisRapat::tryFrom((string) $this->input('jenis'));
        $jenisBoleh = array_map(fn(JenisRapat $j) => $j->value, Rapat::jenisUntuk($this->user()));

        return [
            'jenis' => ['required', Rule::in($jenisBoleh)],
            'departemen_id' => [Rule::requiredIf($jenis?->butuhDepartemen() ?? false), 'nullable', 'integer', 'exists:departemens,id'],
            'divisi_id' => [
                Rule::requiredIf($jenis?->butuhDivisi() ?? false),
                'nullable',
                'integer',
                Rule::exists('divisis', 'id')->where('departemen_id', $this->input('departemen_id')),
            ],
            'judul' => ['required', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'tanggal' => ['required', 'date'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'lokasi' => ['nullable', 'string', 'max:255'],
            'tautan_online' => ['nullable', 'url:http,https', 'max:255'],
            'status' => ['sometimes', Rule::enum(StatusRapat::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'departemen_id.required' => 'Jenis rapat ini wajib memilih departemen.',
            'divisi_id.required' => 'Rapat divisi wajib memilih divisi.',
            'divisi_id.exists' => 'Divisi tidak ada di departemen yang dipilih.',
            'jam_selesai.after' => 'Jam selesai harus setelah jam mulai.',
            'jenis.in' => 'Anda tidak berhak membuat rapat dengan jenis ini.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'departemen_id' => 'departemen',
            'divisi_id' => 'divisi',
            'jam_mulai' => 'jam mulai',
            'jam_selesai' => 'jam selesai',
            'tautan_online' => 'tautan online',
        ];
    }
}