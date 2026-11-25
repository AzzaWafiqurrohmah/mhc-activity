<?php

// app/Http/Controllers/Staff/Cs/OnlineSaleController.php
namespace App\Http\Controllers\Staff\Cs;

use App\Exports\OnlineSalesExport;
use App\Http\Controllers\Concerns\CleansFilters;
use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\OnlineSale;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

class OnlineSaleController extends Controller
{
    use CleansFilters;

    public function index(Request $request)
    {
        $f       = $this->filters($request);
        $perPage = $this->resolvePerPage($request);

        $monthStart = today()->startOfMonth();
        $monthEnd   = $monthStart->copy()->endOfMonth();
        $lastStart  = $monthStart->copy()->subMonthNoOverflow();
        $lastEnd    = $lastStart->copy()->endOfMonth();

        $filtered = $this->query($f);   // tanpa urutan, aman untuk dijumlahkan

        return view('staff.cs.wa.index', [
            'sales'          => $this->listQuery($f)->with('items')->paginate($perPage)->withQueryString(),
            'search'         => $f['search'],
            'perPage'        => $perPage,
            'perPageOptions' => $this->perPageOptions(),
            'sort'           => $f['sort'],
            'filters'        => ['from' => $f['from'], 'to' => $f['to'], 'cs' => $f['cs'], 'type' => $f['type']],
            'csNames'        => OnlineSale::distinct()->orderBy('created_by_name')->pluck('created_by_name'),
            'deliveryTypes'  => OnlineSale::deliveryTypes(),

            'today'      => today()->toDateString(),
            'monthStart' => $monthStart->toDateString(),
            'monthEnd'   => $monthEnd->toDateString(),
            'monthLabel' => $monthStart->copy()->locale('id')->translatedFormat('F Y'),
            'lastLabel'  => $lastStart->copy()->locale('id')->translatedFormat('F Y'),

            // Omset seluruh CS (jumlah rupiah dan jumlah transaksi). Tidak ikut filter.
            'omsetToday' => $this->omset(today(), today()),
            'omsetMonth' => $this->omset($monthStart, $monthEnd),
            'target'     => $this->omset($lastStart, $lastEnd)['total'],   // target = omset bulan lalu

            // Mengikuti filter, sama dengan isi ekspor
            'filteredTotal' => (int) (clone $filtered)->sum('total'),
            'filteredCount' => (clone $filtered)->count(),
        ]);
    }

    public function create(Request $request)
    {
        return $this->form($request, null);
    }

    public function edit(Request $request, OnlineSale $onlineSale)
    {
        return $this->form($request, $onlineSale->load('items'));
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules(), $this->messages(), $this->labels());

        DB::transaction(function () use ($data, $request) {
            $sale = OnlineSale::create($this->header($data) + [
                'created_by'      => $request->user()->id,
                'created_by_name' => $request->user()->name,
            ]);

            $this->syncItems($sale, $data['items']);
        });

        $return = $this->returnUrl($request);

        // "Simpan & catat lagi": langsung ke form kosong, tujuan kembali ke daftar tetap sama
        if ($request->boolean('_again')) {
            return redirect()->route('staff.cs.wa.create', ['return' => $return])
                ->with('success', 'Transaksi berhasil dicatat. Silakan catat transaksi berikutnya.');
        }

        return redirect()->to($return)->with('success', 'Transaksi berhasil dicatat.');
    }

    public function update(Request $request, OnlineSale $onlineSale)
    {
        $data = $request->validate($this->rules($onlineSale), $this->messages(), $this->labels());

        DB::transaction(function () use ($data, $request, $onlineSale) {
            $onlineSale->update($this->header($data) + ['updated_by' => $request->user()->id]);

            $onlineSale->items()->delete();
            $this->syncItems($onlineSale, $data['items']);
        });

        return redirect()->to($this->returnUrl($request))->with('success', 'Transaksi berhasil diperbarui.');
    }

    /** Mengisi nama dan no HP dari no member. No member sendiri tidak disimpan. */
    public function memberLookup(Request $request)
    {
        $member = Member::where('member_no', trim((string) $request->query('no')))->first(['name', 'phone']);

        return response()->json($member
            ? ['found' => true, 'name' => $member->name, 'phone' => $member->phone]
            : ['found' => false]);
    }

    public function productLookup(Request $request)
    {
        $product = Product::where('barcode', trim((string) $request->query('barcode')))
            ->where('is_active', true)
            ->first();

        return response()->json($product
            ? ['found' => true, 'name' => $product->name]
            : ['found' => false]);
    }

    /** Ekspor mengikuti cari, filter, dan urutan yang sedang aktif (semua baris, bukan hanya satu halaman). */
    public function export(Request $request)
    {
        $query = $this->listQuery($this->filters($request))->with('items');
        $count = (clone $query)->count();

        $response = Excel::download(new OnlineSalesExport($query), 'sales-online-' . today()->format('Y-m-d') . '.xlsx');
        $response->headers->set('X-Export-Count', (string) $count);

        return $response;
    }

    /** Halaman catat dan edit memakai satu view yang sama. */
    private function form(Request $request, ?OnlineSale $sale)
    {
        return view('staff.cs.wa.form', [
            'sale'          => $sale,
            'returnUrl'     => $this->returnUrl($request),
            'deliveryTypes' => OnlineSale::deliveryTypes(),
            'pickupTypes'   => config('online_sales.pickups'),

            // Saran otomatis kelurahan dan kecamatan, dari data yang sudah pernah diisi
            'kecamatans' => $this->suggestions('kecamatan'),
            'kelurahans' => $this->suggestions('kelurahan'),
        ]);
    }

    /**
     * Tujuan setelah simpan: halaman daftar beserta filternya waktu form dibuka.
     * Hanya alamat daftar Sales Online yang diterima, selain itu kembali ke daftar polos.
     */
    private function returnUrl(Request $request): string
    {
        $index = route('staff.cs.wa.index');
        $url   = (string) ($request->input('_return') ?: $request->input('return') ?: url()->previous());

        return ($url === $index || str_starts_with($url, $index . '?')) ? $url : $index;
    }

    /** @return array{total: int, count: int} */
    private function omset(Carbon $from, Carbon $to): array
    {
        $row = OnlineSale::whereBetween('sold_on', [$from->toDateString(), $to->toDateString()])
            ->selectRaw('COALESCE(SUM(total), 0) as total, COUNT(*) as count')
            ->first();

        return ['total' => (int) $row->total, 'count' => (int) $row->count];
    }

    /**
     * Nilai yang pernah diisi di halaman Member dan di transaksi Antar.
     * Transaksi Amsen tidak ikut, karena isinya otomatis dari server.
     */
    private function suggestions(string $column): Collection
    {
        $fromMembers = Member::whereNotNull($column)->where($column, '!=', '-')->distinct()->pluck($column);

        $fromSales = OnlineSale::where('delivery_type', config('online_sales.delivery'))
            ->whereNotNull($column)->distinct()->pluck($column);

        return $fromMembers->merge($fromSales)
            ->map(fn ($v) => trim((string) $v))
            ->filter()
            ->unique()
            ->sort()
            ->values();
    }

    private function filters(Request $request): array
    {
        $type = trim((string) $request->query('type'));

        return [
            'search' => trim((string) $request->query('q')),
            'from'   => $this->cleanDate($request->query('from')),
            'to'     => $this->cleanDate($request->query('to')),
            'cs'     => trim((string) $request->query('cs')),
            'type'   => in_array($type, OnlineSale::deliveryTypes(), true) ? $type : '',
            'sort'   => $request->query('sort') === 'oldest' ? 'oldest' : 'newest',
        ];
    }

    /** Filter saja, tanpa urutan. */
    private function query(array $f): Builder
    {
        return OnlineSale::query()
            ->when($f['search'] !== '', fn ($q) => $this->applySearch($q, $f['search']))
            ->when($f['from'] !== '', fn ($q) => $q->whereDate('sold_on', '>=', $f['from']))
            ->when($f['to'] !== '', fn ($q) => $q->whereDate('sold_on', '<=', $f['to']))
            ->when($f['cs'] !== '', fn ($q) => $q->where('created_by_name', $f['cs']))
            ->when($f['type'] !== '', fn ($q) => $q->where('delivery_type', $f['type']));
    }

    private function listQuery(array $f): Builder
    {
        $direction = $f['sort'] === 'oldest' ? 'asc' : 'desc';

        return $this->query($f)->orderBy('sold_on', $direction)->orderBy('id', $direction);
    }

    /** Setiap kata harus cocok di salah satu kolom (selain tanggal), nama atau barcode barang, atau no HP yang dirapikan. */
    private function applySearch(Builder $query, string $search): void
    {
        $columns = [
            'receipt_no', 'customer_name', 'customer_phone', 'delivery_type',
            'customer_address', 'kelurahan', 'kecamatan', 'created_by_name',
        ];

        foreach (preg_split('/\s+/', $search) as $word) {
            $like = '%' . addcslashes($word, '%_\\') . '%';

            $phoneLike = null;
            if (preg_match('/^[0-9+\-]+$/', $word)) {
                $normalized = Member::normalizePhone($word);
                $phoneLike  = $normalized !== null ? '%' . addcslashes($normalized, '%_\\') . '%' : null;
            }

            $query->where(function ($q) use ($columns, $like, $phoneLike) {
                foreach ($columns as $column) {
                    $q->orWhere($column, 'like', $like);
                }

                if ($phoneLike) {
                    $q->orWhere('phone_search', 'like', $phoneLike);
                }

                $q->orWhereHas('items', fn ($i) => $i->where('product_name', 'like', $like)->orWhere('product_barcode', 'like', $like));
            });
        }
    }

    private function rules(?OnlineSale $sale = null): array
    {
        // Saat edit, barang yang sudah nonaktif tetap boleh dipertahankan di transaksi ini.
        $keptProductIds = $sale ? $sale->items()->pluck('product_id')->all() : [];

        // Alamat, kelurahan, dan kecamatan hanya wajib untuk Antar. Untuk Amsen server yang mengisinya.
        $antar = 'required_if:delivery_type,' . config('online_sales.delivery');

        return [
            'sold_on'          => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'receipt_no'       => ['required', 'string', 'max:50', Rule::unique('online_sales', 'receipt_no')->ignore($sale?->id)],
            'customer_name'    => ['required', 'string', 'max:150'],
            'customer_phone'   => ['required', 'string', 'max:30'],
            'delivery_type'    => ['required', 'string', Rule::in(OnlineSale::deliveryTypes())],
            'customer_address' => ['nullable', $antar, 'string', 'max:500'],
            'kelurahan'        => ['nullable', $antar, 'string', 'max:100'],
            'kecamatan'        => ['nullable', $antar, 'string', 'max:100'],
            'total'            => ['required', 'integer', 'min:0', 'max:99999999999'],

            'items'            => ['required', 'array', 'min:1', 'max:50'],
            'items.*.barcode'  => ['required', 'string', 'max:50', 'distinct:ignore_case',
                                   Rule::exists('products', 'barcode')->where(
                                       fn ($q) => $q->where('is_active', true)->orWhereIn('id', $keptProductIds)
                                   )],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'items.*.price'    => ['required', 'integer', 'min:0', 'max:99999999999'],
        ];
    }

    private function header(array $data): array
    {
        // Untuk Amsen, model mengisi alamat, kelurahan, dan kecamatan saat menyimpan.
        $pickup = OnlineSale::isPickup($data['delivery_type']);

        return [
            'sold_on'          => $data['sold_on'],
            'receipt_no'       => $data['receipt_no'],
            'customer_name'    => $data['customer_name'],
            'customer_phone'   => $data['customer_phone'],
            'delivery_type'    => $data['delivery_type'],
            'customer_address' => $pickup ? null : ($data['customer_address'] ?? null),
            'kelurahan'        => $pickup ? null : ($data['kelurahan'] ?? null),
            'kecamatan'        => $pickup ? null : ($data['kecamatan'] ?? null),
            'total'            => $data['total'],
        ];
    }

    private function syncItems(OnlineSale $sale, array $items): void
    {
        $products = Product::whereIn('barcode', array_column($items, 'barcode'))->get()
            ->keyBy(fn (Product $p) => Str::lower($p->barcode));

        foreach ($items as $item) {
            $product = $products->get(Str::lower($item['barcode']));

            $sale->items()->create([
                'product_id'      => $product->id,
                'product_barcode' => $product->barcode,
                'product_name'    => $product->name,
                'quantity'        => (int) $item['quantity'],
                'price'           => (int) $item['price'],
            ]);
        }
    }

    private function messages(): array
    {
        return [
            'receipt_no.unique'            => 'No struk ini sudah pernah dicatat.',
            'delivery_type.required'       => 'Pilih keterangan: Antar, Amsen PND, atau Amsen Gudang.',
            'delivery_type.in'             => 'Keterangan tidak dikenal.',
            'customer_address.required_if' => 'Alamat wajib diisi untuk pengiriman Antar.',
            'kelurahan.required_if'        => 'Kelurahan wajib diisi untuk pengiriman Antar.',
            'kecamatan.required_if'        => 'Kecamatan wajib diisi untuk pengiriman Antar.',
            'items.required'               => 'Tambahkan minimal satu barang.',
            'items.*.barcode.exists'       => 'Barcode :input belum terdaftar atau produknya nonaktif.',
            'items.*.barcode.distinct'     => 'Barcode :input muncul lebih dari sekali. Gabungkan lewat qty.',
            'items.*.quantity.required'    => 'Qty wajib diisi.',
            'items.*.quantity.min'         => 'Qty minimal 1.',
            'items.*.price.required'       => 'Harga barang wajib diisi.',
        ];
    }

    private function labels(): array
    {
        return [
            'sold_on' => 'Tanggal', 'receipt_no' => 'No struk', 'customer_name' => 'Nama customer',
            'customer_phone' => 'No HP', 'delivery_type' => 'Keterangan', 'customer_address' => 'Alamat',
            'kelurahan' => 'Kelurahan', 'kecamatan' => 'Kecamatan', 'total' => 'Total akhir',
        ];
    }
}