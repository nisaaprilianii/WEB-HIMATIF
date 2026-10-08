<?php

namespace App\Http\Requests\Admin;

use App\Enums\StatusBerita;
use App\Models\Materi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MateriRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Diperiksa oleh middleware `can:kelola-materi` di route.
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $baru = $this->route('materi') === null;

        return [
            'mata_kuliah_id' => ['required', 'integer', 'exists:mata_kuliahs,id'],
            'judul' => ['required', 'string', 'max:150'],
            'tahun_ajaran' => ['required', Rule::in(Materi::pilihanTahunAjaran())],
            'dosen' => ['nullable', 'string', 'max:100'],
            'deskripsi' => ['required', 'string', 'max:500'],
            // `extensions` mengecek nama file, `mimes` mengecek isi file. Keduanya dipakai karena
            // file .pptx sebenarnya ZIP: tanpa `extensions`, ZIP biasa yang di-rename bisa lolos.
            'file' => [Rule::requiredIf($baru), 'nullable', 'file', 'extensions:pdf,ppt,pptx', 'mimes:pdf,ppt,pptx', 'max:' . Materi::MAKS_KB],
            'status' => ['required', Rule::enum(StatusBerita::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => 'File materi wajib diunggah.',
            'file.max' => 'Ukuran file maksimal 20 MB.',
            'file.uploaded' => 'File gagal diunggah. Kemungkinan melebihi batas upload server (upload_max_filesize di php.ini).',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['mata_kuliah_id' => 'mata kuliah', 'tahun_ajaran' => 'tahun akademik', 'file' => 'file materi'];
    }
}
