<?php

// database/seeders/OnlineSaleSeeder.php
namespace Database\Seeders;

use App\Models\OnlineSale;
use App\Models\Product;
use App\Models\User;
use App\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class OnlineSaleSeeder extends Seeder
{
    /**
     * [nama, no HP, keterangan, alamat, kelurahan, kecamatan]. Nomor HP hanya contoh.
     * Untuk Amsen, alamat, kelurahan, dan kecamatan dikosongkan di sini dan diisi di run()
     * dengan nilai dari config('online_sales.pickup_filled'), jadi tidak ada baris yang kosong.
     */
    private const CUSTOMERS = [
        ['Budi Santoso',   '081234500001', 'Antar',        'Jl. Kalimantan No. 21',          'Tegalgede',   'Sumbersari'],
        ['Siti Rahmawati', '081234500002', 'Antar',        'Perum Tegal Besar Blok C-7',     'Tegal Besar', 'Kaliwates'],
        ['Agus Prasetyo',  '081234500003', 'Amsen PND',    null,                             null,          null],
        ['Dewi Lestari',   '081234500004', 'Antar',        'Jl. Sultan Agung No. 8',         'Kepatihan',   'Kaliwates'],
        ['Rudi Hartono',   '081234500005', 'Antar',        'Dusun Krajan RT 02 RW 03',       'Ajung',       'Ajung'],
        ['Ani Wulandari',  '081234500006', 'Amsen Gudang', null,                             null,          null],
        ['Hendra Wijaya',  '081234500007', 'Antar',        'Jl. PB Sudirman No. 90',         'Jemberlor',   'Patrang'],
        ['Lina Marlina',   '081234500008', 'Amsen PND',    null,                             null,          null],
        ['Yoga Pratama',   '081234500009', 'Antar',        'Jl. Trunojoyo No. 33',           'Kaliwates',   'Kaliwates'],
        ['Maya Anggraini', '081234500010', 'Amsen Gudang', null,                             null,          null],
    ];

    public function run(): void
    {
        $products = Product::where('is_active', true)->get();

        if ($products->isEmpty()) {
            $this->command->warn('Belum ada produk. Jalankan ProductSeeder dulu.');

            return;
        }

        $csUsers = User::where('role', Role::Staff->value)
            ->whereHas('division', fn ($q) => $q->where('code', 'cs'))
            ->get();

        if ($csUsers->isEmpty()) {
            $csUsers = collect([User::firstOrFail()]);
        }

        // Buang data contoh lama (item ikut terhapus lewat cascade), lalu buat ulang.
        // Transaksi yang diinput sungguhan tidak disentuh, karena no struk-nya bukan WA-SEED-*.
        OnlineSale::where('receipt_no', 'like', 'WA-SEED-%')->delete();

        $thisMonth = today()->startOfMonth();
        $lastMonth = $thisMonth->copy()->subMonthNoOverflow();

        // Tanggal bulan ini tidak boleh melewati hari ini
        $notFuture = fn (Carbon $date) => $date->isFuture() ? today() : $date;

        $dates = [
            // 6 transaksi di bulan lalu
            $lastMonth->copy()->addDays(2),
            $lastMonth->copy()->addDays(6),
            $lastMonth->copy()->addDays(10),
            $lastMonth->copy()->addDays(15),
            $lastMonth->copy()->addDays(21),
            $lastMonth->copy()->addDays(26),

            // 4 transaksi di bulan ini
            $notFuture($thisMonth->copy()->addDays(1)),
            $notFuture($thisMonth->copy()->addDays(4)),
            $notFuture($thisMonth->copy()->addDays(8)),
            today(),
        ];

        foreach ($dates as $i => $date) {
            $n = $i + 1;
            [$name, $phone, $type, $address, $kelurahan, $kecamatan] = self::CUSTOMERS[$i];
            $user = $csUsers->random();

            // Amsen: isi eksplisit dengan "Sumbersari", sama seperti yang dilakukan server saat form disimpan
            if (OnlineSale::isPickup($type)) {
                $address = $kelurahan = $kecamatan = config('online_sales.pickup_filled');
            }

            $sale = OnlineSale::create([
                'receipt_no'       => sprintf('WA-SEED-%02d', $n),
                'sold_on'          => $date->toDateString(),
                'customer_name'    => $name,
                'customer_phone'   => $phone,
                'delivery_type'    => $type,
                'customer_address' => $address,
                'kelurahan'        => $kelurahan,
                'kecamatan'        => $kecamatan,
                'total'            => 0,
                'created_by'       => $user->id,
                'created_by_name'  => $user->name,
            ]);

            $sum = 0;

            foreach ($products->random(min(random_int(1, 3), $products->count())) as $product) {
                $qty   = random_int(1, 5);
                $price = $qty * random_int(2, 60) * 5000;   // harga seluruh qty, kelipatan Rp5.000

                $sale->items()->create([
                    'product_id'      => $product->id,
                    'product_barcode' => $product->barcode,
                    'product_name'    => $product->name,
                    'quantity'        => $qty,
                    'price'           => $price,
                ]);

                $sum += $price;
            }

            // Transaksi ke-4: ada diskon di luar hitungan, jadi total lebih kecil dari jumlah harga barang
            $sale->update(['total' => $n === 4 ? max(0, $sum - 50000) : $sum]);
        }
    }
}