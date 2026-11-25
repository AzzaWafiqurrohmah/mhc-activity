<?php

// app/Models/OnlineSale.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OnlineSale extends Model
{
    protected $fillable = [
        'sold_on', 'receipt_no', 'customer_name', 'customer_phone', 'delivery_type',
        'customer_address', 'kelurahan', 'kecamatan',
        'total', 'created_by', 'created_by_name', 'updated_by',
    ];

    protected function casts(): array
    {
        return ['sold_on' => 'date', 'total' => 'integer'];
    }

    protected static function booted(): void
    {
        static::saving(function (self $sale) {
            // versi HP yang dirapikan, dipakai untuk pencarian
            $sale->phone_search = Member::normalizePhone($sale->customer_phone);

            // Ambil di toko: alamat selalu diisi server, apa pun yang dikirim form
            if (self::isPickup($sale->delivery_type)) {
                $filled = config('online_sales.pickup_filled');

                $sale->customer_address = $filled;
                $sale->kelurahan        = $filled;
                $sale->kecamatan        = $filled;
            }
        });
    }

    /** Semua pilihan keterangan, urutannya sama dengan tombol di form. */
    public static function deliveryTypes(): array
    {
        return [config('online_sales.delivery'), ...config('online_sales.pickups')];
    }

    public static function isPickup(?string $type): bool
    {
        return in_array($type, config('online_sales.pickups'), true);
    }

    public function items()
    {
        return $this->hasMany(OnlineSaleItem::class);
    }
}