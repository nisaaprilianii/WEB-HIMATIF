<?php

namespace App\Http\Requests\Admin;

use App\Models\Pengurus;
use App\Models\Periode;
use App\Models\ProgramKerja;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ProgramKerjaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Diperiksa ProgramKerjaPolicy di controller.
    }

    protected function prepareForValidation(): void
    {
        $terkunci = ProgramKerja::departemenTerkunci($this->user());

        $this->merge([
            // Kadep/Sekdep selalu dikunci ke departemennya, apa pun isi form.
            'departemen_id' => $terkunci ?? ($this->input('departemen_id') ?: null),
            'ketua_pelaksana_id' => $this->input('ketua_pelaksana_id') ?: null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:150'],
            'departemen_id' => ['nullable', 'integer', 'exists:departemens,id'],
            'ketua_pelaksana_id' => ['nullable', 'integer', 'exists:pengurus,id'],
            'kategori' => ['nullable', Rule::in(config('himatif.kategori_proker'))],
            'deskripsi' => ['nullable', 'string', 'max:5000'],
            'lokasi' => ['nullable', 'string', 'max:255'],
            'target_peserta' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'thumbnail' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'hapus_thumbnail' => ['nullable', 'boolean'],
            'tautan_dokumentasi' => ['nullable', 'url:http,https', 'max:500'],
            'tautan_pendaftaran' => ['nullable', 'url:http,https', 'max:500'],
            'dibatalkan' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Ketua pelaksana harus pengurus aktif di periode proker, dan dari departemen yang sama bila proker berdepartemen.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty() || ! $this->input('ketua_pelaksana_id')) {
                    return;
                }

                $periodeId = $this->route('programKerja')?->periode_id ?? Periode::aktif()?->id;

                $valid = Pengurus::query()
                    ->whereKey($this->input('ketua_pelaksana_id'))
                    ->where('periode_id', $periodeId)
                    ->where('is_aktif', true)
                    ->when($this->input('departemen_id'), fn($q, $d) => $q->where('departemen_id', $d))
                    ->exists();

                if (! $valid) {
                    $validator->errors()->add('ketua_pelaksana_id', 'Ketua pelaksana harus pengurus aktif periode ini dan berasal dari departemen penyelenggara.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama program kerja wajib diisi.',
            'tanggal_mulai.required' => 'Tanggal mulai wajib diisi.',
            'tanggal_selesai.required' => 'Tanggal selesai wajib diisi.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'tautan_dokumentasi.url' => 'Tautan dokumentasi harus berupa URL (https://...).',
            'tautan_pendaftaran.url' => 'Tautan pendaftaran harus berupa URL (https://...).',
        ];
    }
}