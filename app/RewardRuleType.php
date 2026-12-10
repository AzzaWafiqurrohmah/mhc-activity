<?php

// app/RewardRuleType.php
namespace App;

enum RewardRuleType: string
{
    case MinPurchase     = 'min_purchase';
    case SpecificProduct = 'specific_product';
    case Discretionary   = 'discretionary';

    public function label(): string
    {
        return match ($this) {
            self::MinPurchase     => 'Minimal belanja',
            self::SpecificProduct => 'Beli produk tertentu',
            self::Discretionary   => 'Kebijakan sales',
        };
    }

    /** True when the system can decide this rule by itself from the purchase amount. */
    public function isAutomatic(): bool
    {
        return $this === self::MinPurchase;
    }

    /** @return array<string, string> value => label, for <select> options. */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all();
    }
}