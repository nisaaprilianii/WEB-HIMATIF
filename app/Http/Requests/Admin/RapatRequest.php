<?php

namespace App\Http\Requests\Admin;

use App\Enums\JenisRapat;
use App\Enums\StatusRapat;
use App\Models\Rapat;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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
            // Sekdep selalu dikunci ke departemennya, apa pun isi form.
            'departemen_id' => $jenis?->butuhDepartemen() ? ($terkunci ?? ($this->input('departemen_id') ?: null)) : null,
            // Rapikan spasi supaya penomoran "Rapat ke-N" tidak terpecah oleh salah ketik spasi.
            'nama_kegiatan' => filled($this->input('nama_kegiatan'))
                ? preg_replace('/\s+/u', ' ', trim((string) $this->input('nama_kegiatan')))
                : null,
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
            'judul' => ['required', 'string', 'max:150'],
            'nama_kegiatan' => ['nullable', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'tanggal' => ['required', 'date'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'lokasi' => ['nullable', 'string', 'max:255'],
            'tautan_online' => ['nullable', 'url:http,https', 'max:255'],
            'status' => ['sometimes', Rule::in(['aktif', 'dibatalkan'])],
        ];
    }

    /**
     * Cek bentrok jadwal. Hanya jalan bila semua field sudah valid.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                // Rapat yang dibatalkan tidak memakai slot jadwal.
                if ($this->input('status') === StatusRapat::Dibatalkan->value) {
                    return;
                }

                $jenis = JenisRapat::from((string) $this->input('jenis'));
                $tanggal = (string) $this->input('tanggal');

                $bentrok = Rapat::cariBentrok(
                    $jenis,
                    $this->input('departemen_id') ? (int) $this->input('departemen_id') : null,
                    $tanggal,
                    (string) $this->input('jam_mulai'),
                    (string) $this->input('jam_selesai'),
                    $this->route('rapat')?->getKey(),
                );

                if ($hasil = Rapat::pesanBentrok($bentrok, $jenis, $tanggal)) {
                    $validator->errors()->add($hasil['field'], $hasil['pesan']);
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
            'departemen_id.required' => 'Rapat departemen wajib memilih departemen.',
            'jam_selesai.after' => 'Jam selesai harus setelah jam mulai.',
            'jenis.in' => 'Jenis rapat tidak valid.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'departemen_id' => 'departemen',
            'jam_mulai' => 'jam mulai',
            'jam_selesai' => 'jam selesai',
            'tautan_online' => 'tautan online',
        ];
    }
}
