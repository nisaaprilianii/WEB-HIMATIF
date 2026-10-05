<?php

namespace App\Enums;

/**
 * Jabatan di struktur BPH. Urutan case = urutan tampil (Ketua paling atas).
 */
enum Jabatan: string
{
    case Ketua = 'ketua';
    case WakilKetua = 'wakil_ketua';
    case SekretarisUmum = 'sekretaris_umum';
    case BendaharaUmum = 'bendahara_umum';
    case KepalaDepartemen = 'kepala_departemen';
    case SekretarisDepartemen = 'sekretaris_departemen';
    case KepalaDivisi = 'kepala_divisi';
    case Staff = 'staff';

    public function label(): string
    {
        return match ($this) {
            self::Ketua => 'Ketua',
            self::WakilKetua => 'Wakil Ketua',
            self::SekretarisUmum => 'Sekretaris Umum',
            self::BendaharaUmum => 'Bendahara Umum',
            self::KepalaDepartemen => 'Kepala Departemen',
            self::SekretarisDepartemen => 'Sekretaris Departemen',
            self::KepalaDivisi => 'Kepala Divisi',
            self::Staff => 'Staff',
        };
    }

    /**
     * Warna badge mengikuti desain Data BPH.
     */
    public function badge(): string
    {
        return match ($this) {
            self::Ketua, self::WakilKetua => 'info',
            self::SekretarisUmum => 'success',
            self::BendaharaUmum => 'warning',
            default => 'neutral',
        };
    }

    /**
     * Pengurus inti ("Top Man"): tidak berada di departemen mana pun.
     */
    public function isInti(): bool
    {
        return in_array($this, [self::Ketua, self::WakilKetua, self::SekretarisUmum, self::BendaharaUmum], true);
    }

    public function wajibDivisi(): bool
    {
        return $this === self::KepalaDivisi;
    }

    /**
     * Boleh punya divisi? Kadiv wajib, Staff opsional, sisanya tidak.
     */
    public function bolehDivisi(): bool
    {
        return in_array($this, [self::KepalaDivisi, self::Staff], true);
    }

    /**
     * Jabatan yang hanya boleh dipegang SATU pengurus aktif dalam cakupannya:
     * 'periode' (mis. Ketua), 'departemen' (Kadep/Sekdep), 'divisi' (Kadiv). Staff: null = boleh banyak.
     */
    public function tunggalPer(): ?string
    {
        return match (true) {
            $this->isInti() => 'periode',
            $this === self::KepalaDepartemen, $this === self::SekretarisDepartemen => 'departemen',
            $this === self::KepalaDivisi => 'divisi',
            default => null,
        };
    }

    /**
     * Potongan SQL untuk mengurutkan berdasarkan jabatan (Ketua dulu, Staff terakhir).
     */
    public static function sqlUrutan(string $kolom = 'jabatan'): string
    {
        $when = collect(self::cases())->map(fn(self $j, int $i) => "WHEN '{$j->value}' THEN {$i}")->implode(' ');

        return "CASE {$kolom} {$when} END";
    }

    /**
     * @return array<string, string> [value => label] untuk <select>
     */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn(self $j) => [$j->value => $j->label()])->all();
    }
}
