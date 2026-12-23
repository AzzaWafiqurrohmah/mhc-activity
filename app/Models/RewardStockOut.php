<?php

// app/Models/RewardStockOut.php
namespace App\Models;

use App\Approver;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RewardStockOut extends Model
{
    protected $fillable = [
        'given_on', 'receipt_no', 'member_id', 'member_no', 'member_name', 'phone',
        'purchase_total', 'reward_id', 'quantity', 'notes', 'approved_by', 'created_by', 'created_by_name',
    ];

    protected function casts(): array
    {
        return [
            'given_on'       => 'date',
            'purchase_total' => 'integer',
            'quantity'       => 'integer',
            'approved_by'    => Approver::class,
        ];
    }

    protected static function booted(): void
    {
        static::saving(fn (self $out) => $out->phone_search = Member::normalizePhone($out->phone));
    }

    public function reward(): BelongsTo { return $this->belongsTo(Reward::class); }
    public function member(): BelongsTo { return $this->belongsTo(Member::class); }

    /** Pengeluaran di luar ketentuan = ada yang menyetujui. */
    public function isOutsideRule(): bool
    {
        return $this->approved_by !== null;
    }

    /**
     * Filter "acc" di Riwayat Keluar.
     * '' = semua, 'none' = sesuai ketentuan, 'any' = semua yang pakai acc, atau mod / sm / rm.
     */
    public function scopeApproval(Builder $query, string $acc): void
    {
        match (true) {
            $acc === 'none' => $query->whereNull('approved_by'),
            $acc === 'any'  => $query->whereNotNull('approved_by'),
            Approver::tryFrom($acc) !== null => $query->where('approved_by', $acc),
            default         => null,
        };
    }
}