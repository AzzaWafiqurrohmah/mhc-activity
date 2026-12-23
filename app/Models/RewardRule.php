<?php

// app/Models/RewardRule.php
namespace App\Models;

use App\RewardRuleType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RewardRule extends Model
{
    /** Berapa hari sebelum berakhir badge peringatan mulai muncul. */
    public const ENDING_SOON_DAYS = 7;

    protected $fillable = [
        'reward_id', 'type', 'min_amount', 'is_multiple', 'max_qty',
        'product_note', 'min_qty', 'notes',
        'valid_from', 'valid_until', 'until_stock_out', 'until_stock_out_by_name', 'until_stock_out_at',
        'created_by', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'type'               => RewardRuleType::class,
            'min_amount'         => 'integer',
            'is_multiple'        => 'boolean',
            'max_qty'            => 'integer',
            'min_qty'            => 'integer',
            'valid_from'         => 'date',
            'valid_until'        => 'date',
            'until_stock_out'    => 'boolean',
            'until_stock_out_at' => 'datetime',
        ];
    }

    public function reward(): BelongsTo { return $this->belongsTo(Reward::class); }

    public function isUpcoming(): bool
    {
        return $this->valid_from !== null && $this->valid_from->gt(today());
    }

    public function isPastPeriod(): bool
    {
        return $this->valid_until !== null && $this->valid_until->lt(today());
    }

    /**
     * upcoming = belum mulai
     * running  = sedang berlaku (termasuk yang tanpa batas waktu)
     * extended = periode sudah lewat, tapi lanjut sampai stok habis dan stok masih ada
     * expired  = sudah berakhir
     */
    public function state(int $stock): string
    {
        if ($this->isUpcoming()) {
            return 'upcoming';
        }

        if (! $this->isPastPeriod()) {
            return 'running';
        }

        return $this->until_stock_out && $stock > 0 ? 'extended' : 'expired';
    }

    /** Dipakai Cek Hadiah: hanya ketentuan yang berlaku hari ini. */
    public function isInEffect(int $stock): bool
    {
        return in_array($this->state($stock), ['running', 'extended'], true);
    }

    /** Segera berakhir dan belum diputuskan lanjut sampai stok habis. */
    public function endsSoon(): bool
    {
        return $this->valid_until !== null
            && ! $this->isPastPeriod()
            && ! $this->until_stock_out
            && $this->valid_until->lte(today()->addDays(self::ENDING_SOON_DAYS));
    }

    public function periodText(): ?string
    {
        $from  = $this->valid_from?->format('d/m/Y');
        $until = $this->valid_until?->format('d/m/Y');

        return match (true) {
            $from && $until => "{$from} s/d {$until}",
            (bool) $from    => "mulai {$from}",
            (bool) $until   => "sampai {$until}",
            default         => null,
        };
    }

    /**
     * How many of this gift a brand purchase amount earns.
     * Null = the system can't tell (specific product / sales policy), CS decides.
     */
    public function qtyFor(int $amount): ?int
    {
        if (! $this->type->isAutomatic()) {
            return null;
        }

        if ($amount < $this->min_amount) {
            return 0;
        }

        $qty = $this->is_multiple ? intdiv($amount, $this->min_amount) : 1;

        return $this->max_qty ? min($qty, $this->max_qty) : $qty;
    }

    /** Short readable rule, e.g. "Rp 1.000.000, berlaku kelipatan, maks 3 per struk". */
    public function summary(): string
    {
        return match ($this->type) {
            RewardRuleType::MinPurchase => collect([
                'Rp ' . number_format($this->min_amount, 0, ',', '.'),
                $this->is_multiple ? 'berlaku kelipatan' : null,
                $this->max_qty ? "maks {$this->max_qty} per struk" : null,
            ])->filter()->implode(', '),

            RewardRuleType::SpecificProduct => $this->product_note
                . ($this->min_qty ? ", min {$this->min_qty} pcs" : ''),

            RewardRuleType::Discretionary => 'sesuai keputusan sales',
        };
    }

    /** Values for the edit modal. */
    public function formData(): array
    {
        return [
            'type'            => $this->type->value,
            'min_amount'      => (string) ($this->min_amount ?? ''),
            'is_multiple'     => $this->is_multiple,
            'max_qty'         => (string) ($this->max_qty ?? ''),
            'product_note'    => $this->product_note ?? '',
            'min_qty'         => (string) ($this->min_qty ?? ''),
            'notes'           => $this->notes ?? '',
            'valid_from'      => $this->valid_from?->format('Y-m-d') ?? '',
            'valid_until'     => $this->valid_until?->format('Y-m-d') ?? '',
            'until_stock_out' => $this->until_stock_out,
        ];
    }
}