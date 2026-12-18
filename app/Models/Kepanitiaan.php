<?php

namespace App\Models;

use App\Enums\StatusKepanitiaan;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['judul', 'pelindung', 'pembina', 'pengawas'])]
class Kepanitiaan extends Model
{
    protected $table = 'kepanitiaans';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => StatusKepanitiaan::class,
            'dibagikan_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<ProgramKerja, $this> */
    public function programKerja(): BelongsTo
    {
        return $this->belongsTo(ProgramKerja::class);
    }

    /** @return BelongsTo<User, $this> */
    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    /** @return HasMany<KepanitiaanDivisi, $this> */
    public function divisis(): HasMany
    {
        return $this->hasMany(KepanitiaanDivisi::class)->orderBy('urutan')->orderBy('id');
    }

    public function isDibagikan(): bool
    {
        return $this->status === StatusKepanitiaan::Dibagikan;
    }

    /**
     * Jobdesk: satu tugas per baris; penanda "-", "•", "1." di awal dibuang, spasi dirapatkan,
     * huruf pertama dikapitalkan.
     *
     * @return list<string>
     */
    public static function poinJobdesk(?string $teks): array
    {
        return array_map(
            fn(string $b) => mb_strtoupper(mb_substr($b, 0, 1)) . mb_substr($b, 1),
            self::baris($teks),
        );
    }

    /**
     * Daftar nama (pelindung, pembina, pengawas): satu per baris, tanpa mengubah huruf (gelar tetap utuh).
     *
     * @return list<string>
     */
    public static function daftarNama(?string $teks): array
    {
        return self::baris($teks);
    }

    /**
     * @return list<string>
     */
    private static function baris(?string $teks): array
    {
        $hasil = [];

        foreach (preg_split('/\R/u', (string) $teks) ?: [] as $baris) {
            $baris = preg_replace('/^\s*(?:[-*•–—]+|\d+\s*[.)])\s*/u', '', $baris);
            $baris = trim((string) preg_replace('/\s+/u', ' ', (string) $baris));

            if ($baris !== '') {
                $hasil[] = $baris;
            }
        }

        return $hasil;
    }
}