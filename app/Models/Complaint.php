<?php

// app/Models/Complaint.php
namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Complaint extends Model
{
    public const TYPE_CLAIM = 'Klaim barang / garansi';
    public const TYPE_OTHER = 'Komplain lain';
    public const TYPES = [self::TYPE_CLAIM, self::TYPE_OTHER];

    public const STATUS_OPEN = 'tindak_lanjut';
    public const STATUS_DONE = 'selesai';
    public const STATUSES = [
        self::STATUS_OPEN => 'Perlu tindak lanjut',
        self::STATUS_DONE => 'Selesai',
    ];

    // Daftar awal. Belum ada data lama, jadi tinjau isi "Lainnya" setelah 3-4 minggu lalu sesuaikan.
    public const CAUSE_OTHER = 'Lainnya';
    public const CAUSES = [
        'Barang cacat dari pabrik',
        'Barang rusak / tidak berfungsi',
        'Rusak saat pengiriman',
        'Salah pakai / pemasangan',
        'Salah barang (ukuran / warna / jenis / tipe)',
        'Hasil potong / mixing tidak sesuai',
        'Pengiriman telat',
        'Barang kurang / salah kirim',
        'Harga / promo / hadiah tidak sesuai',
        'Pelayanan (sales / kasir / antrean)',
    ];

    public const RESULT_REPLACED     = 'Ganti baru';
    public const RESULT_COMPENSATION = 'Kompensasi (diskon / ongkir)';
    public const RESULTS = [
        self::RESULT_REPLACED,
        'Retur (tukar barang lain)',
        'Ditolak',
        self::RESULT_COMPENSATION,
        'Penjelasan / minta maaf',
    ];
    /** Hasil yang wajib diisi nilainya (Rp). */
    public const RESULTS_WITH_AMOUNT = [self::RESULT_REPLACED, self::RESULT_COMPENSATION];
    /** Hasil yang hanya masuk akal untuk klaim barang. */
    public const CLAIM_ONLY_RESULTS = [self::RESULT_REPLACED];

    public const CARD_BROUGHT      = 'Dibawa';
    public const CARD_NOT_BROUGHT  = 'Tidak dibawa';
    public const CARD_NOT_REQUIRED = 'Tidak diperlukan';
    public const WARRANTY_CARDS = [self::CARD_BROUGHT, self::CARD_NOT_BROUGHT, self::CARD_NOT_REQUIRED];

    protected $fillable = [
        'complained_on', 'customer_name', 'customer_phone', 'reference_number', 'type',
        'product_id', 'product_barcode', 'product_name','within_7_days',
        'cause', 'cause_other', 'status', 'result', 'loss_amount',
        'in_warranty', 'warranty_card', 'is_exception', 'exception_reason', 'approved_by',
        'note', 'resolved_on', 'resolved_by', 'resolved_by_name',
        'created_by', 'created_by_name', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'complained_on' => 'date',
            'resolved_on'   => 'date',
            'loss_amount'   => 'integer',
            'in_warranty'   => 'boolean',
            'is_exception'  => 'boolean',
            'within_7_days' => 'boolean',
        ];
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function scopeOpen(Builder $query): void
    {
        $query->where('status', self::STATUS_OPEN);
    }

    /** Semua pilihan penyebab di form, dengan "Lainnya" di paling bawah. */
    public static function causeChoices(): array
    {
        return [...self::CAUSES, self::CAUSE_OTHER];
    }

    /**
     * Kasus "kebijakan khusus": klaim barang selesai dengan hasil Ganti baru,
     * padahal tidak ada hak garansi, atau kartu garansi wajib tapi tidak dibawa.
     * Parameter sengaja tanpa tipe supaya input aneh dari request tidak membuat error.
     */
    public static function qualifiesAsException($type, $status, $result, $inWarranty, $card): bool
    {
        return $type === self::TYPE_CLAIM
            && $status === self::STATUS_DONE
            && $result === self::RESULT_REPLACED
            && (in_array($inWarranty, ['0', 0, false], true) || $card === self::CARD_NOT_BROUGHT);
    }
}