<?php

// app/Http/Controllers/Staff/Cs/ServiceAnalysisController.php
namespace App\Http\Controllers\Staff\Cs;

use App\Http\Controllers\Controller;
use App\Models\Division;
use App\Models\ServiceJob;
use App\Support\ServiceJobFilters;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ServiceAnalysisController extends Controller
{
    private const PER_PAGE_OPTIONS = [10, 25, 50];

    private const VIEW_TITLES = [
        'hour'     => 'Jam mulai',
        'day'      => 'Tanggal',
        'division' => 'Divisi',
        'product'  => 'Barang',
    ];

    public function index(Request $request)
    {
        $f    = ServiceJobFilters::fromRequest($request);
        $view = $f['view'];

        // Analisis hanya memakai periode dan divisi.
        $f['status'] = $f['cs'] = $f['hour'] = $f['product'] = '';

        $statsFilter           = $f;
        $statsFilter['search'] = '';

        // Pencarian hanya berlaku di tampilan per barang.
        $tableFilter = $f;
        if ($view !== 'product') {
            $tableFilter['search'] = '';
        }

        $perPage = (int) $request->query('per_page');
        $perPage = in_array($perPage, self::PER_PAGE_OPTIONS, true) ? $perPage : 10;

        // [label, kelompok, kunci, keterangan kecil, urutan, pakai pagination]
        // Ekspresi di sini konstanta, bukan input pengguna.
        [$labelExpr, $groupExpr, $keyExpr, $subExpr, $order, $paginate] = match ($view) {
            'hour'     => ['MIN(HOUR(started_at))', 'HOUR(started_at)', 'MIN(HOUR(started_at))', 'NULL', 'group_key asc', false],
            'day'      => ['MIN(DATE(started_at))', 'DATE(started_at)', 'MIN(DATE(started_at))', 'NULL', 'group_key desc', true],
            'division' => ["COALESCE(MAX(division_name), 'Tanpa divisi')", 'division_id', 'division_id', 'NULL', 'avg_s desc', false],
            'product'  => ['MAX(product_name)', 'product_id', 'product_id', 'MAX(product_barcode)', 'avg_s desc', true],
        };

        $query = ServiceJob::filter($tableFilter)->whereNotNull('finished_at')
            ->selectRaw("{$labelExpr} as label, {$keyExpr} as group_key, {$subExpr} as sub, COUNT(*) as jobs, AVG(duration_seconds) as avg_s, MIN(duration_seconds) as min_s, MAX(duration_seconds) as max_s")
            ->groupByRaw($groupExpr)
            ->orderByRaw($order);

        $transform = fn ($r) => (object) [
            'label'  => $this->label($view, $r->label),
            'sub'    => $r->sub,
            'jobs'   => (int) $r->jobs,
            'avg_s'  => (int) round($r->avg_s),
            'min_s'  => (int) $r->min_s,
            'max_s'  => (int) $r->max_s,
            'params' => $this->detailParams($view, $r->group_key, $f),
        ];

        $rows = $paginate
            ? $query->paginate($perPage)->withQueryString()->through($transform)
            : $query->get()->map($transform);

        return view('staff.cs.service.analysis', [
            'rows'      => $rows,
            'view'      => $view,
            'viewTitle' => self::VIEW_TITLES[$view],

            'stats' => ServiceJob::stats(ServiceJob::filter($statsFilter)->whereNotNull('finished_at')),
            'open'  => ServiceJob::filter($statsFilter)->whereNull('finished_at')->count(),

            'search'         => $f['search'],
            'perPage'        => $perPage,
            'perPageOptions' => self::PER_PAGE_OPTIONS,
            'filters'        => ['view' => $view, 'from' => $f['from'], 'to' => $f['to'], 'division' => $f['division']],
            'divisions'      => Division::orderBy('name')->get(['id', 'name']),
            'today'          => today()->toDateString(),
            'weekAgo'        => today()->subDays(6)->toDateString(),
            'monthAgo'       => today()->subDays(29)->toDateString(),
        ]);
    }

    private function label(string $view, mixed $label): string
    {
        return match ($view) {
            'hour'  => sprintf('%02d:00 - %02d:59', $label, $label),
            'day'   => Carbon::parse($label)->format('d/m/Y'),
            default => (string) $label,
        };
    }

    /** Filter untuk membuka daftar layanan di balik satu baris. Hanya layanan selesai, sesuai yang dihitung di sini. */
    private function detailParams(string $view, mixed $key, array $f): array
    {
        $params = array_filter(
            ['from' => $f['from'], 'to' => $f['to'], 'division' => $f['division']],
            fn ($v) => $v !== ''
        );
        $params['status'] = 'done';

        return match ($view) {
            'hour'     => $params + ['hour' => $key],
            'day'      => ['from' => $key, 'to' => $key] + $params,
            'division' => ['division' => $key ?? 'none'] + $params,
            'product'  => $params + ['product' => $key],
        };
    }
}