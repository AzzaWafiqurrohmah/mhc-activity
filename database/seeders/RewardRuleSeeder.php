<?php

// database/seeders/RewardRuleSeeder.php
namespace Database\Seeders;

use App\Models\Reward;
use App\Models\User;
use App\Role;
use App\RewardRuleType;
use Illuminate\Database\Seeder;

/**
 * Sample ketentuan for the rewards from RewardSeeder. Run RewardSeeder first.
 * Each reward covers a different case so Cek Hadiah can be tested end to end.
 */
class RewardRuleSeeder extends Seeder
{
    /** [brand, type, choice_group, rules[]] */
    private const RULES = [
        // Kelipatan + maks: 1jt = 1 topi, maks 3 per struk.
        ['Nippon Paint', 'Topi', null, [
            ['type' => RewardRuleType::MinPurchase, 'min_amount' => 1_000_000, 'is_multiple' => true, 'max_qty' => 3],
        ]],

        // Grup pilihan: kalau dua-duanya lolos, customer pilih salah satu.
        // Tumbler kelipatan tanpa batas, buat ngetes peringatan "stok tidak cukup".
        ['Kansai', 'Tumbler', 'Bonus Kansai', [
            ['type' => RewardRuleType::MinPurchase, 'min_amount' => 500_000, 'is_multiple' => true],
        ]],
        ['Kansai', 'Payung', 'Bonus Kansai', [
            ['type' => RewardRuleType::MinPurchase, 'min_amount' => 750_000],
        ]],

        // Dua ketentuan (ATAU): min belanja 1jt, atau beli produk tertentu.
        ['Dulux', 'Jas Hujan', null, [
            ['type' => RewardRuleType::MinPurchase, 'min_amount' => 1_000_000],
            ['type' => RewardRuleType::SpecificProduct, 'product_note' => 'Dulux Weathershield', 'min_qty' => 2],
        ]],

        // Stok 0 di RewardSeeder: tidak boleh muncul di Cek Hadiah sampai direstok.
        ['Avian', 'Handuk', null, [
            ['type' => RewardRuleType::MinPurchase, 'min_amount' => 750_000],
        ]],

        // Tanpa syarat belanja, tergantung sales.
        ['Mowilex', 'Tote Bag', null, [
            ['type' => RewardRuleType::Discretionary, 'notes' => 'Biasanya untuk customer proyek'],
        ]],
    ];

    public function run(): void
    {
        $user = User::where('role', Role::Staff->value)->first() ?? User::firstOrFail();

        foreach (self::RULES as [$brand, $type, $group, $rules]) {
            $reward = Reward::where('brand', $brand)->where('type', $type)->first();

            // Safe to run more than once: skip missing rewards and ones that already have rules.
            if (! $reward || $reward->rules()->exists()) {
                continue;
            }

            $reward->update(['choice_group' => $group, 'is_active' => true]);

            foreach ($rules as $rule) {
                $reward->rules()->create($rule + ['created_by' => $user->id, 'updated_by' => $user->id]);
            }
        }
    }
}