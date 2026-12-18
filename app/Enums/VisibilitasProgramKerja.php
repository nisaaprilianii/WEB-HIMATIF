<?php

namespace App\Enums;

enum VisibilitasProgramKerja: string
{
    case Internal = 'internal';
    case Terbit = 'terbit';

    public function label(): string
    {
        return match ($this) {
            self::Internal => 'Internal BPH',
            self::Terbit => 'Terbit',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Internal => 'info',
            self::Terbit => 'success',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn(self $s) => [$s->value => $s->label()])->all();
    }
}