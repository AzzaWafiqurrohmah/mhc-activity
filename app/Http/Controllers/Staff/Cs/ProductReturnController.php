<?php

// app/Http/Controllers/Staff/Cs/ProductReturnController.php
namespace App\Http\Controllers\Staff\Cs;

use App\Exports\ProductReturnsExport;
use App\Http\Controllers\Concerns\CleansFilters;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductReturn;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

class ProductReturnController extends Controller
{
    use CleansFilters;

    public function index(Request $request)
    {
        $f       = $this->filters($request);
        $perPage = $this->resolvePerPage($request);

        return view('staff.cs.claim.index', [
            'returns'        => $this->query($f)->paginate($perPage)->withQueryString(),
            'search'         => $f['search'],
            'perPage'        => $perPage,
            'perPageOptions' => $this->perPageOptions(),
            'sort'           => $f['sort'],
            'today'          => today()->toDateString(),
            'filters'        => ['from' => $f['from'], 'to' => $f['to'], 'reason' => $f['reason']],
            'reasons'        => ProductReturn::reasonChoices(),
            'otherReason'    => ProductReturn::REASON_OTHER,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules($request), $this->messages(), $this->labels());

        $product = Product::where('barcode', $data['barcode'])->firstOrFail();

        ProductReturn::create($this->payload($data, $product) + [
            'created_by'      => $request->user()->id,
            'created_by_name' => $request->user()->name,
        ]);

        return back()->with('success', 'Retur berhasil dicatat.');
    }

    public function update(Request $request, ProductReturn $productReturn)
    {
        $data = $request->validate($this->rules($request, $productReturn), $this->messages(), $this->labels());

        $payload = $this->payload($data) + ['updated_by' => $request->user()->id];

        // Barcode diganti: ambil ulang produk dan salinan namanya
        if (Str::lower($data['barcode']) !== Str::lower($productReturn->product_barcode)) {
            $product = Product::where('barcode', $data['barcode'])->firstOrFail();

            $payload += [
                'product_id'      => $product->id,
                'product_barcode' => $product->barcode,
                'product_name'    => $product->name,
            ];
        }

        $productReturn->update($payload);

        return back()->with('success', 'Data retur berhasil diperbarui.');
    }

    /** Dipakai form untuk menampilkan nama produk dari barcode yang diketik. */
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

    /** Ekspor mengikuti cari, filter, dan urutan yang sedang aktif (semua baris, bukan hanya satu halaman). */
    public function export(Request $request)
    {
        $query = $this->query($this->filters($request));
        $count = (clone $query)->count();

        $response = Excel::download(new ProductReturnsExport($query), 'retur-' . today()->format('Y-m-d') . '.xlsx');
        $response->headers->set('X-Export-Count', (string) $count);

        return $response;
    }

    private function filters(Request $request): array
    {
        $reason = trim((string) $request->query('reason'));

        return [
            'search' => trim((string) $request->query('q')),
            'from'   => $this->cleanDate($request->query('from')),
            'to'     => $this->cleanDate($request->query('to')),
            'reason' => in_array($reason, ProductReturn::reasonChoices(), true) ? $reason : '',
            'sort'   => $request->query('sort') === 'oldest' ? 'oldest' : 'newest',
        ];
    }

    private function query(array $f): Builder
    {
        $direction = $f['sort'] === 'oldest' ? 'asc' : 'desc';

        return ProductReturn::query()
            ->when($f['search'] !== '', fn ($q) => $this->applySearch($q, $f['search']))
            ->when($f['reason'] !== '', fn ($q) => $q->where('reason', $f['reason']))
            ->when($f['from'] !== '', fn ($q) => $q->whereDate('returned_on', '>=', $f['from']))
            ->when($f['to'] !== '', fn ($q) => $q->whereDate('returned_on', '<=', $f['to']))
            ->orderBy('returned_on', $direction)
            ->orderBy('id', $direction);
    }

    /** Setiap kata harus cocok di salah satu kolom. */
    private function applySearch(Builder $query, string $search): void
    {
        $columns = ['serial_number', 'product_barcode', 'product_name', 'reason', 'reason_other', 'created_by_name'];

        foreach (preg_split('/\s+/', $search) as $word) {
            $like = '%' . addcslashes($word, '%_\\') . '%';

            $query->where(function ($q) use ($columns, $like) {
                foreach ($columns as $column) {
                    $q->orWhere($column, 'like', $like);
                }
            });
        }
    }

    private function rules(Request $request, ?ProductReturn $current = null): array
    {
        return [
            'returned_on'   => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'serial_number' => ['required', 'string', 'max:100'],
            'barcode'       => ['required', 'string', 'max:50',
                                // saat edit, produk yang sudah nonaktif tetap boleh dipertahankan di baris ini
                                Rule::exists('products', 'barcode')->where(function ($q) use ($current) {
                                    $q->where('is_active', true);

                                    if ($current) {
                                        $q->orWhere('id', $current->product_id);
                                    }
                                })],
            'total_price'   => ['required', 'integer', 'min:0', 'max:9999999999'],
            'reason'        => ['required', Rule::in(ProductReturn::reasonChoices())],
            'reason_other'  => ['nullable', 'string', 'max:255',
                                Rule::requiredIf(fn () => $request->input('reason') === ProductReturn::REASON_OTHER)],
        ];
    }

    /** Alasan yang diketik sendiri hanya disimpan kalau pilihannya "Lainnya". */
    private function payload(array $data, ?Product $product = null): array
    {
        $payload = [
            'returned_on'   => $data['returned_on'],
            'serial_number' => $data['serial_number'],
            'total_price'   => $data['total_price'],
            'reason'        => $data['reason'],
            'reason_other'  => $data['reason'] === ProductReturn::REASON_OTHER ? ($data['reason_other'] ?? null) : null,
        ];

        if ($product) {
            $payload += [
                'product_id'      => $product->id,
                'product_barcode' => $product->barcode,
                'product_name'    => $product->name,
            ];
        }

        return $payload;
    }

    private function messages(): array
    {
        return [
            'barcode.exists'        => 'Barcode belum terdaftar atau produknya nonaktif. Hubungi admin untuk menambahkannya.',
            'reason.required'       => 'Pilih keterangan retur.',
            'reason_other.required' => 'Tulis alasannya kalau memilih Lainnya.',
        ];
    }

    private function labels(): array
    {
        return [
            'returned_on' => 'Tanggal', 'serial_number' => 'Serial number', 'barcode' => 'Barcode',
            'total_price' => 'Total harga', 'reason' => 'Keterangan', 'reason_other' => 'Alasan',
        ];
    }
}