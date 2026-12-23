<?php

// app/Models/Reward.php
namespace App\Models;

use App\RewardSource;
use App\StockStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Reward extends Model
{
    /** Nama brand yang dipakai semua hadiah toko. Diisi otomatis, tidak diketik. */
    public const STORE_BRAND = 'Hadiah Toko';

    protected $fillable = [
        'brand', 'type', 'source', 'stock', 'min_stock', 'choice_group', 'created_by', 'updated_by',
    ];

    protected function casts(): array
    {
        return ['source' => RewardSource::class];
    }

    public function status(): StockStatus
    {
        return StockStatus::forStock($this->stock, $this->min_stock);
    }

    public function isStoreGift(): bool
    {
        return $this->source === RewardSource::Store;
    }

    public function scopeNeedsRestock(Builder $query): void
    {
        $query->whereColumn('stock', '<=', 'min_stock')->orWhere('stock', '<=', 0);
    }

    public function scopeBrandGifts(Builder $query): void
    {
        $query->where('source', RewardSource::Brand->value);
    }

    public function scopeStoreGifts(Builder $query): void
    {
        $query->where('source', RewardSource::Store->value);
    }

    public function stockIns(): HasMany  { return $this->hasMany(RewardStockIn::class); }
    public function stockOuts(): HasMany { return $this->hasMany(RewardStockOut::class); }
    public function rules(): HasMany     { return $this->hasMany(RewardRule::class)->orderBy('id'); }

    public function label(): string { return "{$this->brand} {$this->type}"; }

    /** Every word must match brand or type. */
    public function scopeSearch(Builder $query, string $search): void
    {
        foreach (preg_split('/\s+/', $search) as $word) {
            $like = '%' . addcslashes($word, '%_\\') . '%';
            $query->where(fn ($q) => $q->where('brand', 'like', $like)->orWhere('type', 'like', $like));
        }
    }


    public function scopeMatching(Builder $query, string $brand = '', string $type = ''): void
    {
        $query
            ->when($brand !== '', fn ($q) => $q->where('brand', $brand))
            ->when($type !== '', fn ($q) => $q->where('type', $type));
    }
}