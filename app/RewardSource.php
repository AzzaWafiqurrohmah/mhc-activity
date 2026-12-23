<?php

// app/RewardSource.php
namespace App;

enum RewardSource: string
{
    case Brand = 'brand';
    case Store = 'store';   // hadiah toko (hadiah Pak Grek)

    public function label(): string
    {
        return match ($this) {
            self::Brand => 'Hadiah Brand',
            self::Store => 'Hadiah Toko',
        };
    }
}