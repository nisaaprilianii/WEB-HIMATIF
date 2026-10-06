<?php

namespace App\Http\Requests\Admin;

use App\Enums\StatusBerita;
use App\Support\HtmlBersih;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BeritaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Diperiksa oleh middleware `can:kelola-berita` di route.
    }

    protected function prepareForValidation(): void
    {
        // Bersihkan HTML SEBELUM divalidasi, supaya "wajib diisi" mengecek isi yang tersisa
        // (konten yang isinya cuma <script> dianggap kosong).
        $this->merge(['konten' => HtmlBersih::bersihkan($this->input('konten'))]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $baru = $this->route('berita') === null;

        return [
            'judul' => ['required', 'string', 'max:255'],
            'kategori' => ['required', Rule::in(config('himatif.kategori_berita'))],
            // Wajib saat menambah; saat edit boleh kosong = pakai gambar lama.
            'thumbnail' => [Rule::requiredIf($baru), 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'diterbitkan_at' => ['required', 'date'],
            'status' => ['required', Rule::enum(StatusBerita::class)],
            'ringkasan' => ['required', 'string', 'max:200'],
            'konten' => ['required', 'string', function ($attribute, $value, $fail) {
                if (trim(strip_tags($value, '<img>')) === '') {
                    $fail('Isi berita wajib diisi.');
                }
            }],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'thumbnail.required' => 'Thumbnail berita wajib diunggah.',
            'konten.required' => 'Isi berita wajib diisi.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['diterbitkan_at' => 'tanggal publish', 'konten' => 'isi berita'];
    }
}
