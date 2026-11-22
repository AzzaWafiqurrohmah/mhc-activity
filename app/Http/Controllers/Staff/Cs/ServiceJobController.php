<?php

// app/Http/Controllers/Staff/Cs/ServiceJobController.php
namespace App\Http\Controllers\Staff\Cs;

use App\Exports\ServiceJobsExport;
use App\Http\Controllers\Controller;
use App\Models\Division;
use App\Models\Product;
use App\Models\ServiceJob;
use App\Support\ServiceJobFilters;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;

class ServiceJobController extends Controller
{
    private const PER_PAGE_OPTIONS = [10, 25, 50];

    public function index(Request $request)
    {
        $f = ServiceJobFilters::fromRequest($request);

        $perPage = (int) $request->query('per_page');
        $perPage = in_array($perPage, self::PER_PAGE_OPTIONS, true) ? $perPage : 10;

        $jobs = ServiceJob::filter($f)->sortedBy($f['sort'])->paginate($perPage)->withQueryString();

        // Berapa barang yang masih belum selesai di tiap kelompok input (untuk kotak "selesaikan juga")
        $batchIds    = $jobs->getCollection()->whereNull('finished_at')->pluck('batch_id')->unique()->values();
        $openInBatch = ServiceJob::whereIn('batch_id', $batchIds)->whereNull('finished_at')
            ->selectRaw('batch_id, COUNT(*) as total')->groupBy('batch_id')->pluck('total', 'batch_id');

        return view('staff.cs.service.index', [
            'jobs'        => $jobs,
            'openInBatch' => $openInBatch,
            'stats'       => ServiceJob::stats(ServiceJob::filter($f)->whereNotNull('finished_at')),
            'open'        => ServiceJob::filter($f)->whereNull('finished_at')->count(),

            'search'         => $f['search'],
            'perPage'        => $perPage,
            'perPageOptions' => self::PER_PAGE_OPTIONS,
            'sort'           => $f['sort'],
            'today'          => today()->toDateString(),
            'filters'        => [
                'from' => $f['from'], 'to' => $f['to'], 'division' => $f['division'],
                'status' => $f['status'], 'cs' => $f['cs'], 'hour' => $f['hour'], 'product' => $f['product'],
            ],
            'productName' => $f['product'] !== '' ? Product::whereKey($f['product'])->value('name') : null,
            'divisions'   => Division::orderBy('name')->get(['id', 'name']),
            'csNames'     => ServiceJob::distinct()->orderBy('created_by_name')->pluck('created_by_name'),
        ]);
    }

    /** Satu barcode menjadi satu baris. Semua baris dari satu input berbagi no struk, tanggal, jam mulai, dan batch_id. */
    public function store(Request $request)
    {
        $data = $request->validate([
            'receipt_no' => ['nullable', 'string', 'max:50'],
            'member_no'  => ['nullable', 'string', 'max:50'],
            'date'       => ['required', 'date_format:Y-m-d'],
            'time'       => ['required', 'date_format:H:i'],
            'barcodes'   => ['required', 'array', 'min:1', 'max:30'],
            'barcodes.*' => ['required', 'string', 'max:50', Rule::exists('products', 'barcode')->where('is_active', true)],
        ], $this->messages(), $this->labels());

        $startedAt = $this->combine($data['date'], $data['time'], 'time');

        $products = Product::with('division')
            ->whereIn('barcode', $data['barcodes'])->get()
            ->keyBy(fn (Product $p) => Str::lower($p->barcode));

        $batchId = (string) Str::uuid();

        DB::transaction(function () use ($data, $products, $batchId, $startedAt, $request) {
            foreach ($data['barcodes'] as $code) {
                $product = $products->get(Str::lower($code));

                ServiceJob::create([
                    'batch_id'        => $batchId,
                    'receipt_no'      => $data['receipt_no'] ?? null,
                    'member_no'       => $data['member_no'] ?? null,
                    'product_id'      => $product->id,
                    'product_barcode' => $product->barcode,
                    'product_name'    => $product->name,
                    'division_id'     => $product->division_id,
                    'division_name'   => $product->division?->name,
                    'started_at'      => $startedAt,
                    'created_by'      => $request->user()->id,
                    'created_by_name' => $request->user()->name,
                ]);
            }
        });

        $count = count($data['barcodes']);

        return back()->with('success', $count === 1 ? 'Layanan berhasil dicatat.' : "{$count} barang berhasil dicatat.");
    }

    /** Koreksi data, termasuk mengisi jam selesai yang terlupa. Hanya mengubah baris ini, bukan seluruh kelompok. */
    public function update(Request $request, ServiceJob $serviceJob)
    {
        $data = $request->validate([
            'receipt_no'    => ['nullable', 'string', 'max:50'],
            'date'          => ['required', 'date_format:Y-m-d'],
            'time'          => ['required', 'date_format:H:i'],
            'barcode'       => ['required', 'string', 'max:50',
                                // produk yang sudah nonaktif tetap boleh dipertahankan di baris ini
                                Rule::exists('products', 'barcode')->where(
                                    fn ($q) => $q->where('is_active', true)->orWhere('id', $serviceJob->product_id)
                                )],
            'finished_date' => ['nullable', 'date_format:Y-m-d', 'required_with:finished_time'],
            'finished_time' => ['nullable', 'date_format:H:i', 'required_with:finished_date'],
        ], $this->messages(), $this->labels());

        $startedAt  = $this->combine($data['date'], $data['time'], 'time');
        $finishedAt = filled($data['finished_date'] ?? null)
            ? $this->combine($data['finished_date'], $data['finished_time'], 'finished_time')
            : null;

        if ($finishedAt && $finishedAt->lt($startedAt)) {
            throw ValidationException::withMessages(['finished_time' => 'Jam selesai tidak boleh lebih awal dari jam mulai.']);
        }

        $changes = [
            'receipt_no'       => $data['receipt_no'] ?? null,
            'started_at'       => $startedAt,
            'finished_at'      => $finishedAt,
            'duration_seconds' => $finishedAt ? ServiceJob::secondsBetween($startedAt, $finishedAt) : null,
            'updated_by'       => $request->user()->id,
        ];

        // Barcode diganti: ambil ulang nama dan divisinya
        if (Str::lower($data['barcode']) !== Str::lower($serviceJob->product_barcode)) {
            $product = Product::with('division')->where('barcode', $data['barcode'])->firstOrFail();

            $changes += [
                'product_id'      => $product->id,
                'product_barcode' => $product->barcode,
                'product_name'    => $product->name,
                'division_id'     => $product->division_id,
                'division_name'   => $product->division?->name,
            ];
        }

        $serviceJob->update($changes);

        return back()->with('success', 'Data layanan berhasil diperbarui.');
    }

    /** Tombol "Selesai": jam selesai diisi dari form (default menit saat ini), bukan otomatis oleh sistem. */
    public function finish(Request $request, ServiceJob $serviceJob)
    {
        $data = $request->validate([
            'finished_date' => ['required', 'date_format:Y-m-d'],
            'finished_time' => ['required', 'date_format:H:i'],
            'with_batch'    => ['nullable', 'boolean'],
        ], $this->messages(), $this->labels());

        $finishedAt = $this->combine($data['finished_date'], $data['finished_time'], 'finished_time');

        if ($finishedAt->lt($serviceJob->started_at)) {
            throw ValidationException::withMessages([
                'finished_time' => 'Jam selesai tidak boleh lebih awal dari jam mulai (' . $serviceJob->started_at->format('d/m/Y H:i') . ').',
            ]);
        }

        $done = DB::transaction(function () use ($serviceJob, $finishedAt, $request) {
            $targets = ServiceJob::whereNull('finished_at')
                ->where('started_at', '<=', $finishedAt)
                ->where(function ($q) use ($serviceJob, $request) {
                    $q->whereKey($serviceJob->id);

                    if ($request->boolean('with_batch')) {
                        $q->orWhere('batch_id', $serviceJob->batch_id);
                    }
                })
                ->lockForUpdate()
                ->get();

            foreach ($targets as $job) {
                $job->update([
                    'finished_at'      => $finishedAt,
                    'duration_seconds' => ServiceJob::secondsBetween($job->started_at, $finishedAt),
                    'updated_by'       => $request->user()->id,
                ]);
            }

            return $targets->count();
        });

        if ($done === 0) {
            return back()->withErrors(['alert' => 'Layanan ini sudah ditandai selesai.']);
        }

        return back()->with('success', $done === 1
            ? "{$serviceJob->product_name} ditandai selesai."
            : "{$done} barang ditandai selesai.");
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

    public function export(Request $request)
    {
        $f = ServiceJobFilters::fromRequest($request);

        $query = ServiceJob::filter($f)->sortedBy($f['sort']);
        $count = (clone $query)->count();

        $response = Excel::download(new ServiceJobsExport($query), 'waktu-layanan-' . today()->format('Y-m-d') . '.xlsx');
        $response->headers->set('X-Export-Count', (string) $count);

        return $response;
    }

    /** Gabungkan tanggal dan jam, dan tolak waktu di masa depan (toleransi 5 menit untuk selisih jam). */
    private function combine(string $date, string $time, string $errorKey): Carbon
    {
        $at = Carbon::createFromFormat('Y-m-d H:i', "{$date} {$time}");

        if ($at->gt(now()->addMinutes(5))) {
            throw ValidationException::withMessages([$errorKey => 'Waktu tidak boleh di masa depan.']);
        }

        return $at;
    }

    private function messages(): array
    {
        return [
            'barcodes.required' => 'Masukkan minimal satu barcode.',
            'barcodes.max'      => 'Maksimal 30 barcode sekali input.',
            'barcodes.*.exists' => 'Barcode :input belum terdaftar atau produknya nonaktif. Hubungi admin untuk menambahkannya.',
            'barcode.exists'    => 'Barcode belum terdaftar atau produknya nonaktif. Hubungi admin untuk menambahkannya.',
        ];
    }

    private function labels(): array
    {
        return [
            'receipt_no' => 'No struk', 'member_no' => 'No member', 'date' => 'Tanggal', 'time' => 'Jam mulai',
            'barcode' => 'Barcode', 'barcodes' => 'Barcode',
            'finished_date' => 'Tanggal selesai', 'finished_time' => 'Jam selesai',
        ];
    }
}