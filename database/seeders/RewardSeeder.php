<?php

// database/seeders/RewardSeeder.php
namespace Database\Seeders;

use App\Models\Reward;
use App\Models\User;
use App\Role;
use App\RewardSource;
use App\Services\RewardStockService;
use Illuminate\Database\Seeder;

class RewardSeeder extends Seeder
{
    /** [brand, type, opening stock, source] */
    private const REWARDS = [
        // Hadiah brand
        ['Kansai',       'Tumbler',   10, RewardSource::Brand],
        ['Kansai',       'Payung',     4, RewardSource::Brand],   // menipis
        ['Nippon Paint', 'Topi',      25, RewardSource::Brand],
        ['Dulux',        'Jas Hujan', 15, RewardSource::Brand],
        ['Avian',        'Handuk',     0, RewardSource::Brand],   // habis
        ['Mowilex',      'Tote Bag',   8, RewardSource::Brand],

        // Hadiah toko (Pak Grek): brand selalu "Hadiah Toko", tanpa ketentuan, wajib acc
        [Reward::STORE_BRAND, 'Payung',  12, RewardSource::Store],
        [Reward::STORE_BRAND, 'Kaos',     6, RewardSource::Store],
        [Reward::STORE_BRAND, 'Tumbler',  3, RewardSource::Store],   // menipis
    ];

    public function run(RewardStockService $stock): void
    {
        // The stock-in log needs a user for created_by / created_by_name.
        $user = User::where('role', Role::Staff->value)->first() ?? User::firstOrFail();

        foreach (self::REWARDS as [$brand, $type, $openingStock, $source]) {
            // Safe to run more than once: existing rewards are left untouched.
            if (Reward::where('brand', $brand)->where('type', $type)->exists()) {
                continue;
            }

            $stock->create($brand, $type, $openingStock, $user, source: $source);
        }
    }
}