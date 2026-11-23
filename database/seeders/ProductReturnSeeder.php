<?php

// database/seeders/ProductReturnSeeder.php
namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductReturn;
use App\Models\User;
use App\Role;
use Illuminate\Database\Seeder;

class ProductReturnSeeder extends Seeder
{
    public function run(): void
    {
        $products = Product::where('is_active', true)->get();

        if ($products->isEmpty()) {
            $this->command->warn('Belum ada produk. Jalankan ProductSeeder dulu.');

            return;
        }

        $user = User::where('role', Role::Staff->value)->first() ?? User::firstOrFail();

        $r = ProductReturn::REASONS;
        $other = ProductReturn::REASON_OTHER;

        // [keterangan, alasan yang diketik sendiri (hanya untuk "Lainnya")]
        $rows = [
            [$r[0], null],   // Cust salah ukuran / warna / jenis / tipe
            [$r[0], null],
            [$r[1], null],   // Sales salah barcode
            [$r[2], null],   // Sales salah kuantitas
            [$r[3], null],   // Kasir salah input barcode
            [$r[4], null],   // Kasir salah input kuantitas
            [$r[5], null],   // Kasir lupa centang kirim
            [$r[6], null],   // Cust ubah jenis pengiriman
            [$other, 'Barang cacat, ada retak di sisi kiri'],
            [$other, 'Barang rusak saat pengiriman'],
        ];

        foreach ($rows as [$reason, $reasonOther]) {
            $product = $products->random();

            ProductReturn::create([
                'returned_on'     => now()->subDays(random_int(0, 20))->toDateString(),
                'serial_number'   => 'SN' . random_int(10000000, 99999999),
                'product_id'      => $product->id,
                'product_barcode' => $product->barcode,
                'product_name'    => $product->name,
                'total_price'     => random_int(2, 400) * 5000,   // Rp 10.000 sampai Rp 2.000.000
                'reason'          => $reason,
                'reason_other'    => $reasonOther,
                'created_by'      => $user->id,
                'created_by_name' => $user->name,
            ]);
        }
    }
}