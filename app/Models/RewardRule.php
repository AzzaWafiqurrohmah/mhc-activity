<?php

// app/Models/RewardRule.php
namespace App\Models;

use App\RewardRuleType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RewardRule extends Model
{
    protected $fillable = [
        'reward_id', 'type', 'min_amount', 'is_multiple', 'max_qty',
        'product_note', 'min_qty', 'notes', 'created_by', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'type'        => RewardRuleType::class,
            'min_amount'  => 'integer',
            'is_multiple' => 'boolean',
            'max_qty'     => 'integer',
            'min_qty'     => 'integer',
        ];
    }

    public function reward(): BelongsTo { return $this->belongsTo(Reward::class); }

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
            'type'         => $this->type->value,
            'min_amount'   => (string) ($this->min_amount ?? ''),
            'is_multiple'  => $this->is_multiple,
            'max_qty'      => (string) ($this->max_qty ?? ''),
            'product_note' => $this->product_note ?? '',
            'min_qty'      => (string) ($this->min_qty ?? ''),
            'notes'        => $this->notes ?? '',
        ];
    }
}