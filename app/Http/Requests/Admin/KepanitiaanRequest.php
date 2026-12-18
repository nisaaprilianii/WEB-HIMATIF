<?php

namespace App\Http\Requests\Admin;

use App\Models\KepanitiaanAnggota;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KepanitiaanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Diperiksa ProgramKerjaPolicy::kelolaKepanitiaan di controller.
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'judul' => ['required', 'string', 'max:150'],
            'pelindung' => ['nullable', 'string', 'max:1000'],
            'pembina' => ['nullable', 'string', 'max:1000'],
            'pengawas' => ['nullable', 'string', 'max:1000'],
            'sekretaris' => ['nullable', 'array'],
            'sekretaris.pengurus_id' => ['nullable', 'integer'],
            'sekretaris.nama' => ['nullable', 'string', 'max:100'],
            'bendahara' => ['nullable', 'array'],
            'bendahara.pengurus_id' => ['nullable', 'integer'],
            'bendahara.nama' => ['nullable', 'string', 'max:100'],
            'divisis' => ['required', 'array', 'min:1', 'max:30'],
            'divisis.*.nama' => ['required', 'string', 'max:100'],
            'divisis.*.jobdesk' => ['nullable', 'string', 'max:5000'],
            'divisis.*.anggotas' => ['nullable', 'array', 'max:100'],
            'divisis.*.anggotas.*.pengurus_id' => ['nullable', 'integer'],
            'divisis.*.anggotas.*.nama' => ['required', 'string', 'max:100'],
            'divisis.*.anggotas.*.peran' => ['required', Rule::in(array_keys(KepanitiaanAnggota::PERAN))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'judul.required' => 'Judul daftar kepanitiaan wajib diisi.',
            'divisis.required' => 'Tambahkan minimal satu divisi.',
            'divisis.min' => 'Tambahkan minimal satu divisi.',
            'divisis.*.nama.required' => 'Nama divisi wajib diisi.',
            'divisis.*.anggotas.*.nama.required' => 'Nama anggota panitia wajib diisi (pilih dari BPH atau ketik manual).',
            'divisis.*.anggotas.*.peran.required' => 'Pilih peran anggota (Koordinator Divisi atau Anggota).',
        ];
    }
}