<?php

// database/seeders/ServiceJobSeeder.php
namespace Database\Seeders;

use App\Models\Member;
use App\Models\Product;
use App\Models\ServiceJob;
use App\Models\User;
use App\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class ServiceJobSeeder extends Seeder
{
    public function run(): void
    {
        $products = Product::with('division')->where('is_active', true)->get();

        if ($products->isEmpty()) {
            $this->command->warn('Belum ada produk. Jalankan ProductSeeder dulu.');

            return;
        }

        $user      = User::where('role', Role::Staff->value)->first() ?? User::firstOrFail();
        $memberNos = Member::pluck('member_no');

        // 25 input di 7 hari terakhir
        for ($i = 0; $i < 25; $i++) {
            $batch    = (string) Str::uuid();
            $receipt  = sprintf('TR%06d', random_int(1, 999999));
            $memberNo = ($memberNos->isNotEmpty() && random_int(0, 1)) ? $memberNos->random() : null;
            $start    = now()->subDays(random_int(0, 6))->setTime(random_int(8, 16), random_int(0, 59), 0);

            if ($start->isFuture()) {
                $start = $start->subDay();
            }

            foreach ($products->random(random_int(1, min(4, $products->count()))) as $product) {
                $end = random_int(1, 100) <= 8 ? null : $start->copy()->addMinutes(random_int(0, 40));

                if ($end && $end->isFuture()) {
                    $end = null;
                }

                $this->make($product, $batch, $receipt, $memberNo, $start, $end, $user);
            }
        }

        // 1 input yang sedang berjalan sekarang (2 barang)
        $batch    = (string) Str::uuid();
        $receipt  = sprintf('TR%06d', random_int(1, 999999));
        $memberNo = $memberNos->isNotEmpty() ? $memberNos->random() : null;
        $start    = now()->subMinutes(6)->startOfMinute();

        foreach ($products->random(min(2, $products->count())) as $product) {
            $this->make($product, $batch, $receipt, $memberNo, $start, null, $user);
        }
    }

    private function make(Product $product, string $batch, string $receipt, ?string $memberNo, Carbon $start, ?Carbon $end, User $user): void
    {
        ServiceJob::create([
            'batch_id'         => $batch,
            'receipt_no'       => $receipt,
            'member_no'        => $memberNo,
            'product_id'       => $product->id,
            'product_barcode'  => $product->barcode,
            'product_name'     => $product->name,
            'division_id'      => $product->division_id,
            'division_name'    => $product->division?->name,
            'started_at'       => $start,
            'finished_at'      => $end,
            'duration_seconds' => $end ? ServiceJob::secondsBetween($start, $end) : null,
            'created_by'       => $user->id,
            'created_by_name'  => $user->name,
        ]);
    }
}