<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            DevisionSeeder::class,
            TaskSeeder::class,
            UserSeeder::class,
            DailyLogSeeder::class,
            MemberSeeder::class,
            RewardSeeder::class,
            ProductSeeder::class,
            ServiceJobSeeder::class,
            ProductReturnSeeder::class,
            OnlineSaleSeeder::class,
            RewardRuleSeeder::class,
            ComplaintSeeder::class,
        ]);
    }
}
