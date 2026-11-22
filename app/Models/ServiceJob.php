<?php

// app/Models/ServiceJob.php
namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ServiceJob extends Model
{
    protected $fillable = [
        'batch_id', 'receipt_no', 'member_no', 'product_id', 'product_barcode', 'product_name', 'division_id', 'division_name',
        'started_at', 'finished_at', 'duration_seconds', 'created_by', 'created_by_name', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'started_at'       => 'datetime',
            'finished_at'      => 'datetime',
            'duration_seconds' => 'integer',
        ];
    }

    public function product()  { return $this->belongsTo(Product::class); }
    public function division() { return $this->belongsTo(Division::class); }

    public function isOpen(): bool
    {
        return $this->finished_at === null;
    }

    /** Belum selesai dan sudah lewat hari: kemungkinan besar lupa diisi. */
    public function isForgotten(): bool
    {
        return $this->isOpen() && $this->started_at->lt(today());
    }

    public function openSeconds(): int
    {
        return max(0, now()->getTimestamp() - $this->started_at->getTimestamp());
    }

    /** Stopwatch seperti di browser: 5:07 atau 1:05:07. */
    public function openClock(): string
    {
        $total = $this->openSeconds();
        $h = intdiv($total, 3600);
        $m = intdiv($total % 3600, 60);
        $s = $total % 60;

        return $h > 0 ? sprintf('%d:%02d:%02d', $h, $m, $s) : sprintf('%d:%02d', $m, $s);
    }

    public static function secondsBetween(CarbonInterface $from, CarbonInterface $to): int
    {
        return max(0, $to->getTimestamp() - $from->getTimestamp());
    }

    /** 0 mnt, 12 mnt, 12 mnt 30 dtk, 1 j 5 mnt */
    public static function formatDuration(?int $seconds): string
    {
        if ($seconds === null) {
            return '-';
        }

        $h = intdiv($seconds, 3600);
        $m = intdiv($seconds % 3600, 60);
        $s = $seconds % 60;

        $parts = [];

        if ($h > 0) {
            $parts[] = "{$h} j";
        }

        if ($m > 0 || ($h === 0 && $s === 0)) {
            $parts[] = "{$m} mnt";
        }

        if ($s > 0 && $h === 0) {
            $parts[] = "{$s} dtk";
        }

        return implode(' ', $parts);
    }

    /** Ringkasan untuk layanan yang sudah selesai. Pakai query TANPA orderBy. */
    public static function stats(Builder $finished): ?object
    {
        return $finished
            ->selectRaw('COUNT(*) as jobs, AVG(duration_seconds) as avg_s, MIN(duration_seconds) as min_s, MAX(duration_seconds) as max_s')
            ->first();
    }

    /** Setiap kata harus cocok di no struk, barcode, nama barang, divisi, atau penginput. */
    public function scopeSearch(Builder $query, string $search): void
    {
        $columns = ['receipt_no', 'member_no', 'product_barcode', 'product_name', 'division_name', 'created_by_name'];
        foreach (preg_split('/\s+/', $search) as $word) {
            $like = '%' . addcslashes($word, '%_\\') . '%';

            $query->where(function ($q) use ($columns, $like) {
                foreach ($columns as $column) {
                    $q->orWhere($column, 'like', $like);
                }
            });
        }
    }

    /** Filter bersama untuk daftar, ekspor, dan analisis. Tidak mengurutkan. */
    public function scopeFilter(Builder $query, array $f): void
    {
        $query
            ->when(($f['search'] ?? '') !== '', fn ($q) => $q->search($f['search']))
            ->when(($f['from'] ?? '') !== '', fn ($q) => $q->whereDate('started_at', '>=', $f['from']))
            ->when(($f['to'] ?? '') !== '', fn ($q) => $q->whereDate('started_at', '<=', $f['to']))
            ->when(($f['division'] ?? '') === 'none', fn ($q) => $q->whereNull('division_id'))
            ->when(ctype_digit((string) ($f['division'] ?? '')), fn ($q) => $q->where('division_id', $f['division']))
            ->when(($f['hour'] ?? '') !== '', fn ($q) => $q->whereRaw('HOUR(started_at) = ?', [(int) $f['hour']]))
            ->when(($f['product'] ?? '') !== '', fn ($q) => $q->where('product_id', $f['product']))
            ->when(($f['status'] ?? '') === 'open', fn ($q) => $q->whereNull('finished_at'))
            ->when(($f['status'] ?? '') === 'done', fn ($q) => $q->whereNotNull('finished_at'))
            ->when(($f['cs'] ?? '') !== '', fn ($q) => $q->where('created_by_name', $f['cs']));
    }

    /** Urutan daftar. Untuk urutan durasi, yang belum selesai selalu di paling bawah. */
    public function scopeSortedBy(Builder $query, string $sort): void
    {
        match ($sort) {
            'oldest'   => $query->orderBy('started_at')->orderBy('id'),
            'longest'  => $query->orderByRaw('duration_seconds IS NULL')->orderByDesc('duration_seconds')->orderByDesc('started_at'),
            'shortest' => $query->orderByRaw('duration_seconds IS NULL')->orderBy('duration_seconds')->orderByDesc('started_at'),
            default    => $query->orderByDesc('started_at')->orderByDesc('id'),
        };
    }
}