<?php

// database/seeders/ComplaintSeeder.php
namespace Database\Seeders;

use App\Models\Complaint;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Data CONTOH untuk mencoba fitur Komplain dan halaman Analisis. Jangan dijalankan di produksi.
 *
 *   php artisan db:seed --class=ComplaintSeeder
 *
 * Isinya 48 komplain fiktif selama 60 hari terakhir: ada yang masih perlu tindak lanjut,
 * yang selesai (ganti baru, retur, kompensasi, ditolak), dan beberapa garansi kebijakan khusus.
 * Produk diambil dari tabel products yang sudah ada.
 */
class ComplaintSeeder extends Seeder
{
    public function run(): void
    {
        if (Complaint::query()->exists()) {
            $this->command?->warn('Tabel complaints sudah berisi data, seeder dilewati.');

            return;
        }

        mt_srand(20261210); // supaya isinya sama setiap kali dijalankan

        $products = Product::query()->where('is_active', true)->orderBy('id')->limit(15)->get()->values()->all();

        if ($products === []) {
            $this->command?->warn('Tidak ada produk aktif, komplain contoh dibuat tanpa produk.');
        }

        $user     = User::query()->orderBy('id')->first();
        $userId   = $user?->id;
        $userName = $user?->name ?? 'CS Contoh';

        // Indeks mengikuti urutan di Complaint::CAUSES dan Complaint::RESULTS
        $c = Complaint::CAUSES;
        $r = Complaint::RESULTS;

        $customers = [
            'Budi Santoso', 'Siti Aminah', 'Pak Hendra', 'Bu Ratna', 'Dewi Lestari', 'Agus Prasetyo',
            'CV Maju Jaya', 'Toko Bangunan Sinar', 'Rudi Hartono', 'Ani Wijaya', 'Pak Joko', 'Bu Sri',
            'Eko Setiawan', 'Lina Marlina', 'Pak Darmawan',
        ];

        $created = 0;

        for ($i = 0; $i < 48; $i++) {
            $isClaim = mt_rand(1, 100) <= 55;
            $daysAgo = mt_rand(0, 59);
            $date    = today()->subDays($daysAgo);
            $isOpen  = $daysAgo <= 8 && mt_rand(1, 100) <= 45; // hanya yang baru yang mungkin belum selesai

            $row = $isClaim ? $this->claim($c, $r, $isOpen) : $this->other($c, $r, $isOpen);

            $product = null;
            if ($row['wants_product'] && $products !== []) {
                $product = $products[mt_rand(0, count($products) - 1)];
            }

            $resolvedOn = null;
            if (! $isOpen) {
                $resolvedOn = $date->copy()->addDays(mt_rand(0, 3));
                if ($resolvedOn->gt(today())) {
                    $resolvedOn = today();
                }
            }

            $complaint = new Complaint([
                'complained_on'    => $date->toDateString(),
                'customer_name'    => $this->pick($customers),
                'customer_phone'   => mt_rand(1, 100) <= 70 ? '08' . mt_rand(1, 9) . str_pad((string) mt_rand(0, 99999999), 8, '0', STR_PAD_LEFT) : null,
                'reference_number' => $row['wants_reference'] ? 'DO-' . $date->format('ymd') . '-' . str_pad((string) mt_rand(1, 999), 3, '0', STR_PAD_LEFT) : null,
                'type'             => $row['type'],
                'product_id'       => $product?->id,
                'product_barcode'  => $product?->barcode,
                'product_name'     => $product?->name,
                'cause'            => $row['cause'],
                'cause_other'      => $row['cause_other'],
                'status'           => $isOpen ? Complaint::STATUS_OPEN : Complaint::STATUS_DONE,
                'result'           => $row['result'],
                'loss_amount'      => $row['loss_amount'],
                'in_warranty'      => $row['in_warranty'],
                'warranty_card'    => $row['warranty_card'],
                'is_exception'     => $row['is_exception'],
                'exception_reason' => $row['exception_reason'],
                'approved_by'      => $row['approved_by'],
                'note'             => $row['note'],
                'resolved_on'      => $resolvedOn?->toDateString(),
                'resolved_by'      => $isOpen ? null : $userId,
                'resolved_by_name' => $isOpen ? null : $userName,
                'created_by'       => $userId,
                'created_by_name'  => $userName,
            ]);

            $stamp = $date->copy()->setTime(mt_rand(8, 20), mt_rand(0, 59));
            $complaint->created_at = $stamp;
            $complaint->updated_at = $stamp;
            $complaint->save();

            $created++;
        }

        $this->command?->info("{$created} komplain contoh dibuat.");
    }

    /** Klaim barang / garansi: ujungnya ganti baru, retur, atau ditolak. */
    private function claim(array $c, array $r, bool $open): array
    {
        $row = $this->blank(Complaint::TYPE_CLAIM);
        $row['cause']         = $this->pick([$c[0], $c[1], $c[1], $c[2], $c[3]]);
        $row['wants_product'] = true;

        if ($open) {
            $row['note'] = $this->pick([
                'Menunggu cek barang dari gudang.',
                'Pelanggan akan membawa kartu garansi besok.',
                'Menunggu keputusan supervisor.',
                'Barang dikirim ke supplier, tunggu kabar.',
            ]);

            return $row;
        }

        $roll = mt_rand(1, 100);

        if ($roll <= 55) {
            $row['result']      = $r[0]; // Ganti baru
            $row['loss_amount'] = mt_rand(10, 300) * 5000;

            if (mt_rand(1, 100) <= 25) {
                // Kebijakan khusus: diganti baru tanpa hak garansi, atau kartu wajib tapi tidak dibawa
                $row['is_exception'] = true;
                $row['approved_by']  = 'Supervisor toko';

                if (mt_rand(0, 1) === 1) {
                    $row['in_warranty']      = false;
                    $row['warranty_card']    = Complaint::CARD_NOT_REQUIRED;
                    $row['exception_reason'] = 'Garansi baru lewat beberapa hari, pelanggan lama.';
                } else {
                    $row['in_warranty']      = true;
                    $row['warranty_card']    = Complaint::CARD_NOT_BROUGHT;
                    $row['exception_reason'] = 'Brand wajib kartu, pelanggan lupa membawa tapi nota masih ada.';
                }
            } else {
                $row['in_warranty']   = true;
                $row['warranty_card'] = $this->pick([Complaint::CARD_BROUGHT, Complaint::CARD_BROUGHT, Complaint::CARD_NOT_REQUIRED]);
            }
        } elseif ($roll <= 80) {
            $row['result']        = $r[1]; // Retur
            $row['in_warranty']   = true;
            $row['warranty_card'] = $this->pick([Complaint::CARD_BROUGHT, Complaint::CARD_NOT_REQUIRED]);
        } else {
            $row['result']        = $r[2]; // Ditolak
            $row['cause']         = $c[3];
            $row['in_warranty']   = false;
            $row['warranty_card'] = $this->pick([Complaint::CARD_NOT_REQUIRED, Complaint::CARD_NOT_BROUGHT]);
            $row['note']          = $this->pick([
                'Kerusakan karena pemakaian, tidak termasuk garansi.',
                'Di luar masa garansi.',
                'Tidak ada bukti pembelian dan kartu garansi.',
            ]);
        }

        return $row;
    }

    /** Komplain lain: pengiriman, salah barang, potong/mixing, harga, pelayanan. */
    private function other(array $c, array $r, bool $open): array
    {
        $row = $this->blank(Complaint::TYPE_OTHER);

        // Sebagian kecil memakai "Lainnya" dengan penyebab yang diketik sendiri
        if (mt_rand(1, 100) <= 6) {
            $row['cause']       = Complaint::CAUSE_OTHER;
            $row['cause_other'] = $this->pick(['Pelanggan minta barang dikirim ke dua alamat', 'Kantong belanja robek di parkiran']);
            $cause              = Complaint::CAUSE_OTHER;
        } else {
            $cause = $this->pick([$c[6], $c[6], $c[6], $c[4], $c[4], $c[5], $c[5], $c[7], $c[8], $c[8], $c[9], $c[9]]);
            $row['cause'] = $cause;
        }

        $row['wants_reference'] = in_array($cause, [$c[6], $c[7]], true);
        $row['wants_product']   = in_array($cause, [$c[4], $c[5], $c[7]], true) ? mt_rand(1, 100) <= 80 : mt_rand(1, 100) <= 20;

        if ($open) {
            $row['note'] = $this->pick([
                'Dicek ke tim pengiriman.',
                'Menunggu stok pengganti datang.',
                'Pelanggan akan dihubungi lagi besok.',
                'Menunggu hasil cek mixing ulang dari gudang.',
            ]);

            return $row;
        }

        $result = match ($cause) {
            $c[6], $c[8]  => $this->pick([$r[4], $r[3]]),   // telat, harga: penjelasan atau kompensasi
            $c[4]         => $r[1],                          // salah barang: retur
            $c[5], $c[7]  => $this->pick([$r[1], $r[3]]),   // mixing, barang kurang: retur atau kompensasi
            default       => $r[4],                          // pelayanan dan lainnya: penjelasan
        };

        $row['result'] = $result;

        if ($result === Complaint::RESULT_COMPENSATION) {
            $row['loss_amount'] = mt_rand(1, 20) * 10000;
        }

        return $row;
    }

    private function blank(string $type): array
    {
        return [
            'type' => $type, 'cause' => '', 'cause_other' => null, 'result' => null, 'loss_amount' => null,
            'in_warranty' => null, 'warranty_card' => null, 'is_exception' => false,
            'exception_reason' => null, 'approved_by' => null, 'note' => null,
            'wants_product' => false, 'wants_reference' => false,
        ];
    }

    private function pick(array $items)
    {
        return $items[mt_rand(0, count($items) - 1)];
    }
}