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
    /**
     * [brand, type, choice_group, rules[]]
     * Periode memakai offset hari dari hari ini: 'from' dan 'until' (negatif = lampau).
     */
    private const RULES = [
        // Kelipatan + maks: 1jt = 1 topi, maks 3 per struk.
        // Periode berjalan: sudah mulai, berakhir 3 hari lagi (badge "Berakhir dd/mm" muncul).
        ['Nippon Paint', 'Topi', null, [
            ['type' => RewardRuleType::MinPurchase, 'min_amount' => 1_000_000, 'is_multiple' => true, 'max_qty' => 3,
             'from' => -30, 'until' => 3],
        ]],

        // Grup pilihan: kalau dua-duanya lolos, customer pilih salah satu.
        // Tumbler kelipatan tanpa batas, buat ngetes peringatan "stok tidak cukup".
        // Tanpa periode = berlaku terus.
        ['Kansai', 'Tumbler', 'Bonus Kansai', [
            ['type' => RewardRuleType::MinPurchase, 'min_amount' => 500_000, 'is_multiple' => true],
        ]],
        ['Kansai', 'Payung', 'Bonus Kansai', [
            ['type' => RewardRuleType::MinPurchase, 'min_amount' => 750_000],
        ]],

        // Dua ketentuan (ATAU): min belanja 1jt, atau beli produk tertentu.
        // Yang kedua periodenya sudah lewat dan tidak dilanjutkan: harus masuk "Sudah berakhir"
        // dan tidak dipakai Cek Hadiah.
        ['Dulux', 'Jas Hujan', null, [
            ['type' => RewardRuleType::MinPurchase, 'min_amount' => 1_000_000],
            ['type' => RewardRuleType::SpecificProduct, 'product_note' => 'Dulux Weathershield', 'min_qty' => 2,
             'from' => -90, 'until' => -10],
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

    /**
     * Contoh periode lewat tapi "lanjut sampai stok habis" dan contoh belum mulai.
     * Ditambahkan ke hadiah yang sudah ada di RewardSeeder, tanpa mengubah hadiah di atas.
     * [brand, type, rule]
     */
    private const PERIOD_EXAMPLES = [
        // Periode lewat 5 hari lalu, toko lanjut sampai stok habis (stok 8 > 0, jadi masih berlaku).
        ['Mowilex', 'Tote Bag', [
            'type' => RewardRuleType::MinPurchase, 'min_amount' => 2_000_000,
            'notes' => 'Promo akhir tahun', 'from' => -60, 'until' => -5, 'until_stock_out' => true,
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

            $reward->update(['choice_group' => $group]);

            foreach ($rules as $rule) {
                $this->createRule($reward, $rule, $user);
            }
        }

        foreach (self::PERIOD_EXAMPLES as [$brand, $type, $rule]) {
            $reward = Reward::where('brand', $brand)->where('type', $type)->first();

            // Idempotent: lewati kalau ketentuan dengan catatan yang sama sudah ada.
            if (! $reward || $reward->rules()->where('notes', $rule['notes'])->exists()) {
                continue;
            }

            $this->createRule($reward, $rule, $user);
        }
    }

    private function createRule(Reward $reward, array $rule, User $user): void
    {
        $from  = $rule['from']  ?? null;
        $until = $rule['until'] ?? null;
        unset($rule['from'], $rule['until']);

        $untilStockOut = (bool) ($rule['until_stock_out'] ?? false);

        $reward->rules()->create($rule + [
            'valid_from'              => $from  !== null ? today()->addDays($from)->toDateString()  : null,
            'valid_until'             => $until !== null ? today()->addDays($until)->toDateString() : null,
            'until_stock_out'         => $untilStockOut,
            'until_stock_out_by_name' => $untilStockOut ? $user->name : null,
            'until_stock_out_at'      => $untilStockOut ? now() : null,
            'created_by'              => $user->id,
            'updated_by'              => $user->id,
        ]);
    }
}