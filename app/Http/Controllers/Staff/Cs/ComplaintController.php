<?php

namespace App\Http\Controllers\Staff\Cs;

use App\Http\Controllers\Concerns\CleansFilters;
use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Models\Product;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ComplaintController extends Controller
{
    use CleansFilters;

    public function index(Request $request)
    {
        $f       = $this->filters($request);
        $perPage = $this->resolvePerPage($request);

        return view('staff.cs.complaint.index', [
            'complaints'     => $this->query($f)->paginate($perPage)->withQueryString(),
            'search'         => $f['search'],
            'perPage'        => $perPage,
            'perPageOptions' => $this->perPageOptions(),
            'sort'           => $f['sort'],
            'today'          => today()->toDateString(),
            'filters'        => Arr::only($f, ['from', 'to', 'type', 'status', 'cause']),
            'openCount'      => Complaint::open()->count(),
            'types'          => Complaint::TYPES,
            'statuses'       => Complaint::STATUSES,
            'causes'         => Complaint::causeChoices(),
            'results'        => Complaint::RESULTS,
            'warrantyCards'  => Complaint::WARRANTY_CARDS,
            'js'             => [
                'claimType'        => Complaint::TYPE_CLAIM,
                'doneStatus'       => Complaint::STATUS_DONE,
                'otherCause'       => Complaint::CAUSE_OTHER,
                'replaced'         => Complaint::RESULT_REPLACED,
                'amountResults'    => Complaint::RESULTS_WITH_AMOUNT,
                'claimOnlyResults' => Complaint::CLAIM_ONLY_RESULTS,
                'cardNotBrought'   => Complaint::CARD_NOT_BROUGHT,
            ],
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules($request), $this->messages(), $this->labels());

        Complaint::create(
            $this->payload($data)
            + $this->resolution(null, $data['status'], $request)
            + ['created_by' => $request->user()->id, 'created_by_name' => $request->user()->name]
        );

        return back()->with('success', 'Komplain berhasil dicatat.');
    }

    public function update(Request $request, Complaint $complaint)
    {
        $data = $request->validate($this->rules($request, $complaint), $this->messages(), $this->labels());

        $complaint->update(
            $this->payload($data, $complaint)
            + $this->resolution($complaint, $data['status'], $request)
            + ['updated_by' => $request->user()->id]
        );

        return back()->with('success', 'Data komplain berhasil diperbarui.');
    }

    public function productLookup(Request $request)
    {
        $product = Product::with('division')
            ->where('barcode', trim((string) $request->query('barcode')))
            ->where('is_active', true)
            ->first();

        return response()->json($product
            ? ['found' => true, 'name' => $product->name, 'division' => $product->division?->name]
            : ['found' => false]);
    }

    public function analysis(Request $request)
    {
        $to   = $this->cleanDate($request->query('to')) ?: today()->toDateString();
        $from = $this->cleanDate($request->query('from')) ?: today()->startOfMonth()->toDateString();

        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        $days     = (int) Carbon::parse($from)->diffInDays(Carbon::parse($to), true) + 1;
        $prevTo   = Carbon::parse($from)->subDay()->toDateString();
        $prevFrom = Carbon::parse($from)->subDays($days)->toDateString();

        $period = fn () => DB::table('complaints')->whereBetween('complained_on', [$from, $to]);

        $total     = $period()->count();
        $prevTotal = DB::table('complaints')->whereBetween('complained_on', [$prevFrom, $prevTo])->count();
        $change    = $prevTotal > 0 ? (int) round(($total - $prevTotal) / $prevTotal * 100) : null;

        $byType    = $period()->selectRaw('type, count(*) as c')->groupBy('type')->pluck('c', 'type');
        $byStatus  = $period()->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');
        $byCause   = $period()->selectRaw('cause, count(*) as c')->groupBy('cause')->orderByDesc('c')->pluck('c', 'cause');
        $byResult  = $period()->whereNotNull('result')->selectRaw('result, count(*) as c')->groupBy('result')->orderByDesc('c')->pluck('c', 'result');
        $byProduct = $period()->whereNotNull('product_name')->selectRaw('product_name, count(*) as c')
            ->groupBy('product_name')->orderByDesc('c')->limit(10)->pluck('c', 'product_name');

        $claimCount     = (int) ($byType[Complaint::TYPE_CLAIM] ?? 0);
        $otherCount     = (int) ($byType[Complaint::TYPE_OTHER] ?? 0);
        $doneCount      = (int) ($byStatus[Complaint::STATUS_DONE] ?? 0);
        $exceptionCount = $period()->where('is_exception', true)->count();
        $exceptions     = Complaint::query()
            ->whereBetween('complained_on', [$from, $to])
            ->where('is_exception', true)
            ->orderByDesc('complained_on')->orderByDesc('id')
            ->limit(20)->get();

        $openNow    = DB::table('complaints')->where('status', Complaint::STATUS_OPEN)->count();
        $oldestOpen = DB::table('complaints')->where('status', Complaint::STATUS_OPEN)->min('complained_on');
        $trend      = $this->trend($period, $from, $to, $days);

        $rows = fn ($collection) => $collection->map(fn ($c, $label) => ['label' => (string) $label, 'count' => (int) $c])->values();

        return view('staff.cs.complaint.analysis', [
            'from'           => $from,
            'to'             => $to,
            'fromLabel'      => Carbon::parse($from)->format('d/m/Y'),
            'toLabel'        => Carbon::parse($to)->format('d/m/Y'),
            'days'           => $days,
            'presets'        => $this->presets(),
            'insights'       => $this->insights(
                $total, $claimCount, $otherCount, $prevTotal, $change, $byCause, $byResult, $byProduct,
                $exceptionCount, $openNow, $oldestOpen, $doneCount,
            ),
            'total'          => $total,
            'prevTotal'      => $prevTotal,
            'change'         => $change,
            'claimCount'     => $claimCount,
            'otherCount'     => $otherCount,
            'doneCount'      => $doneCount,
            'openNow'        => $openNow,
            'oldestOpen'     => $oldestOpen ? Carbon::parse($oldestOpen)->format('d/m/Y') : null,
            'exceptionCount' => $exceptionCount,
            'exceptions'     => $exceptions,
            'causeRows'      => $rows($byCause),
            'resultRows'     => $rows($byResult),
            'productRows'    => $rows($byProduct),
            'trend'          => $trend['points'],
            'trendUnit'      => $trend['unit'],
        ]);
    }

    private function trend(\Closure $period, string $from, string $to, int $days): array
    {
        $perDay = $period()->selectRaw('complained_on as d, count(*) as c')->groupBy('complained_on')->pluck('c', 'd');
        $start  = Carbon::parse($from);
        $end    = Carbon::parse($to);
        $months = ($end->year - $start->year) * 12 + $end->month - $start->month + 1;

        $point = function ($a, $b, string $label) use ($perDay) {
            [$x, $y] = [$a->toDateString(), $b->toDateString()];

            return [
                'label' => $label,
                'title' => $a->format('d/m/Y') . ($x === $y ? '' : ' - ' . $b->format('d/m/Y')),
                'count' => (int) $perDay->filter(fn ($c, $d) => substr($d, 0, 10) >= $x && substr($d, 0, 10) <= $y)->sum(),
            ];
        };

        $points    = collect();
        $fullMonth = $start->day === 1 && $start->isSameMonth($end)
            && ($end->isToday() || $to === $end->copy()->endOfMonth()->toDateString());

        if ($fullMonth) {
            // Bulan ini / bulan lalu: 4 minggu. Minggu yang belum jalan bernilai 0.
            foreach ([[1, 7], [8, 14], [15, 21], [22, $start->daysInMonth]] as [$a, $b]) {
                $points->push($point($start->copy()->day($a), $start->copy()->day($b), "{$a}-{$b}"));
            }
            $unit = 'minggu';
        } elseif ($days <= 14) {
            foreach (CarbonPeriod::create($from, $to) as $day) {
                $points->push($point($day, $day, $day->format('d/m')));
            }
            $unit = 'hari';
        } elseif ($days > 62 || ($start->day === 1 && $months >= 3)) {
            for ($m = $start->copy()->startOfMonth(); $m <= $end; $m->addMonth()) {
                $points->push($point(
                    $m->copy()->max($start),
                    $m->copy()->endOfMonth()->min($end),
                    $m->translatedFormat($start->year === $end->year ? 'M' : 'M y'),
                ));
            }
            $unit = 'bulan';
        } else {
            // Dihitung mundur dari tanggal akhir supaya titik terakhir selalu 7 hari penuh
            for ($b = $end->copy(); $b >= $start; $b = $a->copy()->subDay()) {
                $a = $b->copy()->subDays(6);
                if ($a < $start->copy()->addDays(4)) {
                    $a = $start->copy();
                }
                $points->prepend($point($a, $b, $a->format('d/m')));
            }
            $unit = 'minggu';
        }

        return ['unit' => $unit, 'points' => $points];
    }

    private function presets(): array
    {
        $now = today()->toDateString();

        return [
            '7 hari terakhir'   => [today()->subDays(6)->toDateString(), $now],
            'Bulan ini'         => [today()->startOfMonth()->toDateString(), $now],
            'Bulan lalu'        => [today()->subMonthNoOverflow()->startOfMonth()->toDateString(), today()->subMonthNoOverflow()->endOfMonth()->toDateString()],
            '30 hari terakhir'  => [today()->subDays(29)->toDateString(), $now],
            '3 bulan terakhir'  => [today()->subMonthsNoOverflow(2)->startOfMonth()->toDateString(), $now],
            '12 bulan terakhir' => [today()->subMonthsNoOverflow(11)->startOfMonth()->toDateString(), $now],
        ];
    }

    private function insights(
        int $total, int $claim, int $other, int $prevTotal, ?int $change,
        $byCause, $byResult, $byProduct,
        int $exceptionCount, int $openNow, ?string $oldestOpen, int $doneCount,
    ): array {
        $out = [];

        if ($total === 0) {
            $out[] = 'Belum ada komplain tercatat pada periode ini.';
        } else {
            $line = "Ada {$total} komplain ({$claim} klaim barang / garansi, {$other} komplain lain)";
            $line .= match (true) {
                $change === null => '. Belum ada data periode sebelumnya sebagai pembanding.',
                $change > 0      => ", naik {$change}% dari periode sebelumnya ({$prevTotal} komplain).",
                $change < 0      => ', turun ' . abs($change) . "% dari periode sebelumnya ({$prevTotal} komplain).",
                default          => ", sama dengan periode sebelumnya ({$prevTotal} komplain).",
            };
            $out[] = $line;

            if ($byCause->isNotEmpty()) {
                $n     = (int) $byCause->first();
                $pct   = (int) round($n / $total * 100);
                $out[] = "Penyebab terbanyak: {$byCause->keys()->first()} ({$n} kasus, {$pct}% dari seluruh komplain).";
            }

            if ($doneCount > 0) {
                $detail = $byResult->map(fn ($c, $label) => "{$c} {$label}")->implode(', ');
                $out[]  = "Dari {$doneCount} komplain yang sudah selesai: {$detail}.";
            }

            if ($exceptionCount > 0) {
                $out[] = "{$exceptionCount} kasus garansi kebijakan khusus (diganti baru tanpa hak garansi atau tanpa kartu garansi).";
            }

            if ($byProduct->isNotEmpty()) {
                $out[] = 'Produk yang paling sering dikomplain: ' . $byProduct->keys()->first() . ' (' . (int) $byProduct->first() . ' kasus).';
            }
        }

        if ($openNow > 0) {
            $since = $oldestOpen ? ', yang tertua sejak ' . Carbon::parse($oldestOpen)->format('d/m/Y') : '';
            $out[] = "Saat ini ada {$openNow} komplain yang masih perlu tindak lanjut{$since}.";
        }

        return $out;
    }

    private function filters(Request $request): array
    {
        $type   = trim((string) $request->query('type'));
        $status = trim((string) $request->query('status'));
        $cause  = trim((string) $request->query('cause'));

        return [
            'search' => trim((string) $request->query('q')),
            'from'   => $this->cleanDate($request->query('from')),
            'to'     => $this->cleanDate($request->query('to')),
            'type'   => in_array($type, Complaint::TYPES, true) ? $type : '',
            'status' => array_key_exists($status, Complaint::STATUSES) ? $status : '',
            'cause'  => in_array($cause, Complaint::causeChoices(), true) ? $cause : '',
            'sort'   => $request->query('sort') === 'oldest' ? 'oldest' : 'newest',
        ];
    }

    private function query(array $f): Builder
    {
        $direction = $f['sort'] === 'oldest' ? 'asc' : 'desc';

        return Complaint::query()
            ->when($f['search'] !== '', fn ($q) => $this->applySearch($q, $f['search']))
            ->when($f['type'] !== '', fn ($q) => $q->where('type', $f['type']))
            ->when($f['status'] !== '', fn ($q) => $q->where('status', $f['status']))
            ->when($f['cause'] !== '', fn ($q) => $q->where('cause', $f['cause']))
            ->when($f['from'] !== '', fn ($q) => $q->whereDate('complained_on', '>=', $f['from']))
            ->when($f['to'] !== '', fn ($q) => $q->whereDate('complained_on', '<=', $f['to']))
            ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [Complaint::STATUS_OPEN])
            ->orderBy('complained_on', $direction)
            ->orderBy('id', $direction);
    }

    private function applySearch(Builder $query, string $search): void
    {
        $columns = [
            'customer_name', 'customer_phone', 'reference_number', 'product_barcode', 'product_name',
            'cause', 'cause_other', 'result', 'note', 'created_by_name',
        ];

        foreach (preg_split('/\s+/', $search) as $word) {
            $like = '%' . addcslashes($word, '%_\\') . '%';

            $query->where(function ($q) use ($columns, $like) {
                foreach ($columns as $column) {
                    $q->orWhere($column, 'like', $like);
                }
            });
        }
    }

    private function rules(Request $request, ?Complaint $current = null): array
    {
        $isClaim = fn () => $request->input('type') === Complaint::TYPE_CLAIM;
        $isDone  = fn () => $request->input('status') === Complaint::STATUS_DONE;

        $within  = fn () => $isClaim() && $request->boolean('within_7_days');
        
        $isException = fn () => ! $within() && Complaint::qualifiesAsException(
            $request->input('type'), $request->input('status'), $request->input('result'),
            $request->input('in_warranty'), $request->input('warranty_card'),
        );

        return [
            'complained_on'    => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'customer_name'    => ['required', 'string', 'max:150'],
            'customer_phone'   => ['nullable', 'string', 'max:30'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'type'             => ['required', Rule::in(Complaint::TYPES)],
            'barcode'          => ['nullable', 'string', 'max:50',
                                   Rule::requiredIf($isClaim),
                                   Rule::exists('products', 'barcode')->where(function ($q) use ($current) {
                                       $q->where('is_active', true);

                                       if ($current && $current->product_id) {
                                           $q->orWhere('id', $current->product_id);
                                       }
                                   })],
            'cause'            => ['required', Rule::in(Complaint::causeChoices())],
            'cause_other'      => ['nullable', 'string', 'max:255',
                                   Rule::requiredIf(fn () => $request->input('cause') === Complaint::CAUSE_OTHER)],
            'status'           => ['required', Rule::in(array_keys(Complaint::STATUSES))],
            'result'           => ['nullable', Rule::in(Complaint::RESULTS), Rule::requiredIf($isDone),
                                   function ($attribute, $value, $fail) use ($isClaim) {
                                       if (in_array($value, Complaint::CLAIM_ONLY_RESULTS, true) && ! $isClaim()) {
                                           $fail('Hasil "' . $value . '" hanya untuk klaim barang / garansi.');
                                       }
                                   }],
            'in_warranty'      => ['nullable', 'boolean', Rule::requiredIf(fn () => $isClaim() && $isDone() && ! $within())],
            'warranty_card'    => ['nullable', Rule::in(Complaint::WARRANTY_CARDS),
                                   Rule::requiredIf(fn () => $isClaim() && $isDone() && ! $within() && $request->input('in_warranty') !== '0')],
            'within_7_days'    => ['nullable', 'boolean'],
            'exception_reason' => ['nullable', 'string', 'max:255', Rule::requiredIf($isException)],
            'approved_by'      => ['nullable', 'string', 'max:150', Rule::requiredIf(fn () => $isException() || $within())],
            'note'             => ['nullable', 'string', 'max:1000'],
        ];
    }

    private function payload(array $data, ?Complaint $current = null): array
    {
        $isClaim = $data['type'] === Complaint::TYPE_CLAIM;
        $isDone  = $data['status'] === Complaint::STATUS_DONE;
        $result  = $isDone ? $data['result'] : null;

        $within     = $isClaim && ! empty($data['within_7_days']);
        $inWarranty = $isClaim && ! $within && isset($data['in_warranty']) ? (bool) (int) $data['in_warranty'] : null;
        $card       = $isClaim && ! $within && $inWarranty !== false ? ($data['warranty_card'] ?? null) : null;

        $exception = ! $within && Complaint::qualifiesAsException($data['type'], $data['status'], $result, $inWarranty === null ? null : (int) $inWarranty, $card);

        return [
            'complained_on'    => $data['complained_on'],
            'customer_name'    => $data['customer_name'],
            'customer_phone'   => $data['customer_phone'] ?? null,
            'reference_number' => $data['reference_number'] ?? null,
            'type'             => $data['type'],
            'cause'            => $data['cause'],
            'cause_other'      => $data['cause'] === Complaint::CAUSE_OTHER ? ($data['cause_other'] ?? null) : null,
            'status'           => $data['status'],
            'result'           => $result,
            'in_warranty'      => $inWarranty,
            'warranty_card'    => $card,
            'within_7_days'    => $within,
            'is_exception'     => $exception,
            'exception_reason' => $exception ? $data['exception_reason'] : null,
            'approved_by'      => $exception || $within ? $data['approved_by'] : null,
            'note'             => $data['note'] ?? null,
        ] + $this->productPayload($data['barcode'] ?? null, $current);
    }

    private function productPayload(?string $barcode, ?Complaint $current): array
    {
        if ($barcode === null || $barcode === '') {
            return ['product_id' => null, 'product_barcode' => null, 'product_name' => null];
        }

        if ($current && Str::lower($barcode) === Str::lower((string) $current->product_barcode)) {
            return [];
        }

        $product = Product::where('barcode', $barcode)->firstOrFail();

        return ['product_id' => $product->id, 'product_barcode' => $product->barcode, 'product_name' => $product->name];
    }

    private function resolution(?Complaint $current, string $newStatus, Request $request): array
    {
        if ($newStatus !== Complaint::STATUS_DONE) {
            return ['resolved_on' => null, 'resolved_by' => null, 'resolved_by_name' => null];
        }

        if ($current && $current->status === Complaint::STATUS_DONE) {
            return [];
        }

        return [
            'resolved_on'      => today()->toDateString(),
            'resolved_by'      => $request->user()->id,
            'resolved_by_name' => $request->user()->name,
        ];
    }

    private function messages(): array
    {
        return [
            'barcode.exists'            => 'Barcode belum terdaftar atau produknya nonaktif. Hubungi admin untuk menambahkannya.',
            'barcode.required'          => 'Klaim barang / garansi wajib mengisi barcode produk.',
            'cause.required'            => 'Pilih penyebab komplain.',
            'cause_other.required'      => 'Tulis penyebabnya kalau memilih Lainnya.',
            'result.required'           => 'Pilih hasil penanganan kalau komplain sudah selesai.',
            'in_warranty.required'      => 'Pilih apakah barang masih garansi.',
            'warranty_card.required'    => 'Pilih status kartu garansi.',
            'exception_reason.required' => 'Kebijakan khusus wajib disertai alasan.',
            'approved_by.required'      => 'Isi nama yang menyetujui.',
        ];
    }

    private function labels(): array
    {
        return [
            'complained_on' => 'Tanggal', 'customer_name' => 'Nama pelanggan', 'customer_phone' => 'No. HP',
            'reference_number' => 'No. DO / nota', 'type' => 'Jenis komplain', 'barcode' => 'Barcode',
            'cause' => 'Penyebab', 'cause_other' => 'Penyebab lainnya', 'status' => 'Status', 'result' => 'Hasil',
            'in_warranty' => 'Masih garansi', 'warranty_card' => 'Kartu garansi',
            'exception_reason' => 'Alasan kebijakan khusus', 'approved_by' => 'Disetujui oleh', 'note' => 'Catatan',
        ];
    }
}