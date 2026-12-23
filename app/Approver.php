<?php

// app/Approver.php
namespace App;

/** Siapa yang menyetujui pengeluaran di luar ketentuan. Kosong = sesuai ketentuan. */
enum Approver: string
{
    case Mod = 'mod';
    case Sm  = 'sm';
    case Rm  = 'rm';

    public function label(): string
    {
        return match ($this) {
            self::Mod => 'MOD',
            self::Sm  => 'SM',
            self::Rm  => 'RM',
        };
    }

    /** @return array<string, string> value => label, for <select> options. */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all();
    }
}