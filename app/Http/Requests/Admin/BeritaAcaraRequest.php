<?php

namespace App\Http\Requests\Admin;

use App\Support\HtmlBersih;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class BeritaAcaraRequest extends FormRequest
{
    private const MAKS_FOTO = 10;

    public function authorize(): bool
    {
        return $this->user()->can('tulisBeritaAcara', $this->route('rapat'));
    }

    protected function prepareForValidation(): void
    {
        $html = HtmlBersih::bersihkan($this->input('hasil_kegiatan'));

        // Editor kosong menghasilkan "<div><br></div>": anggap tidak diisi.
        $teks = preg_replace('/[\s\x{00A0}]+/u', '', strip_tags($html));

        $this->merge(['hasil_kegiatan' => $teks === '' ? null : $html]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'aksi' => ['required', Rule::in(['draft', 'kirim'])],
            // Draft boleh setengah jadi; saat dikirim, hasil kegiatan wajib terisi.
            'hasil_kegiatan' => [Rule::requiredIf(fn() => $this->input('aksi') === 'kirim'), 'nullable', 'string', 'max:200000'],
            'dokumentasi' => ['nullable', 'array', 'max:' . self::MAKS_FOTO],
            'dokumentasi.*' => ['file', 'mimes:jpg,jpeg,png', 'max:5120'],
            'keterangan' => ['nullable', 'array'],
            'keterangan.*' => ['nullable', 'string', 'max:200'],
            'hapus' => ['nullable', 'array'],
            'hapus.*' => ['integer'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $ada = (int) ($this->route('rapat')->beritaAcara?->dokumentasis()->count() ?? 0);
                $hapus = count(array_unique((array) $this->input('hapus', [])));
                $baru = count((array) $this->file('dokumentasi', []));

                if ($ada - $hapus + $baru > self::MAKS_FOTO) {
                    $validator->errors()->add('dokumentasi', 'Maksimal ' . self::MAKS_FOTO . ' foto dokumentasi per berita acara.');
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
            'hasil_kegiatan.required' => 'Hasil kegiatan wajib diisi sebelum berita acara dikirim.',
            'dokumentasi.max' => 'Maksimal ' . self::MAKS_FOTO . ' foto dokumentasi per berita acara.',
            'dokumentasi.*.mimes' => 'Foto dokumentasi harus berformat JPG atau PNG.',
            'dokumentasi.*.max' => 'Setiap foto dokumentasi maksimal 5 MB.',
            'dokumentasi.*.file' => 'Berkas dokumentasi gagal diunggah.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['hasil_kegiatan' => 'hasil kegiatan'];
    }
}