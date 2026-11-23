<?php

// app/Models/ProductReturn.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductReturn extends Model
{
    public const REASON_OTHER = 'Lainnya';
    public const REASONS = [
        'Cust salah ukuran / warna / jenis / tipe',
        'Sales salah barcode',
        'Sales salah kuantitas',
        'Kasir salah input barcode',
        'Kasir salah input kuantitas',
        'Kasir lupa centang kirim',
        'Cust ubah jenis pengiriman',
    ];

    protected $fillable = [
        'returned_on', 'serial_number', 'product_id', 'product_barcode', 'product_name',
        'total_price', 'reason', 'reason_other', 'created_by', 'created_by_name', 'updated_by',
    ];

    protected function casts(): array
    {
        return ['returned_on' => 'date', 'total_price' => 'integer'];
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    /** Semua pilihan di form, dengan "Lainnya" di paling bawah. */
    public static function reasonChoices(): array
    {
        return [...self::REASONS, self::REASON_OTHER];
    }
}