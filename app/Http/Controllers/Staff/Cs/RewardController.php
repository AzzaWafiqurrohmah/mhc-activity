<?php

// app/Http/Controllers/Staff/Cs/RewardController.php
namespace App\Http\Controllers\Staff\Cs;
use App\Http\Controllers\Concerns\CleansFilters;

use App\Http\Controllers\Controller;
use App\Models\Reward;
use App\RewardSource;
use App\Services\RewardStockService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Database\Eloquent\Builder;
use App\Exports\RewardsExport;
use Maatwebsite\Excel\Facades\Excel;

class RewardController extends Controller
{
    use CleansFilters;
    public function __construct(private RewardStockService $stock) {}

    public function index(Request $request)
    {
        $search  = trim((string) $request->query('q'));
        $perPage = $this->resolvePerPage($request);

        return view('staff.cs.reward.index', [
            'rewards'        => $this->query($search, $this->source($request))->paginate($perPage)->withQueryString(),
            'search'         => $search,
            'perPage'        => $perPage,
            'perPageOptions' => $this->perPageOptions(),
            'today'          => today()->toDateString(),
            'brands'         => Reward::brandGifts()->distinct()->orderBy('brand')->pluck('brand'),   // tanpa "Hadiah Toko"
            'summary'        => [
                'kinds'   => Reward::count(),
                'stock'   => (int) Reward::sum('stock'),
                'restock' => Reward::needsRestock()->count(),
            ],
        ]);
    }

    /** Ekspor mengikuti pencarian dan filter jenis hadiah yang sedang aktif. */
    public function export(Request $request)
    {
        $query = $this->query(trim((string) $request->query('q')), $this->source($request));
        $count = (clone $query)->count();

        $response = Excel::download(new RewardsExport($query), 'stok-hadiah-' . today()->format('Y-m-d') . '.xlsx');
        $response->headers->set('X-Export-Count', (string) $count);

        return $response;
    }

    /** '' (semua), 'brand', atau 'store'. Nilai lain diabaikan. */
    private function source(Request $request): string
    {
        return RewardSource::tryFrom((string) $request->query('source'))?->value ?? '';
    }

    private function query(string $search, string $source = ''): Builder
    {
        return Reward::query()
            ->when($search !== '', fn ($q) => $q->search($search))
            ->when($source !== '', fn ($q) => $q->where('source', $source))
            ->orderByDesc('source')     // 'store' lebih besar dari 'brand', jadi hadiah toko tampil paling atas
            ->orderBy('brand')
            ->orderBy('type');
    }

    public function store(Request $request)
    {
        // Brand hadiah toko selalu diisi dari server, isian browser tidak dipercaya.
        if ($request->input('source') === RewardSource::Store->value) {
            $request->merge(['brand' => Reward::STORE_BRAND]);
        }

        $data = $request->validate([
            'source'        => ['required', Rule::enum(RewardSource::class)],
            'brand'         => ['required', 'string', 'max:100', $this->reservedBrand($request->input('source'))],
            'type'          => ['required', 'string', 'max:100',
                                Rule::unique('rewards', 'type')->where('brand', $request->input('brand'))],
            'opening_stock' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'min_stock'     => ['required', 'integer', 'min:0', 'max:1000000'],
        ], ['type.unique' => 'Hadiah dengan brand dan jenis ini sudah ada.'], $this->labels());

        $this->stock->create(
            $data['brand'], $data['type'], (int) ($data['opening_stock'] ?? 0),
            $request->user(), (int) $data['min_stock'], RewardSource::from($data['source']),
        );
        return back()->with('success', 'Hadiah baru berhasil ditambahkan.');
    }

    /** Only brand and type are editable. Stock changes go through stock-ins and stock-outs. */
    public function update(Request $request, Reward $reward)
    {
        // Brand hadiah toko tidak bisa diganti.
        if ($reward->isStoreGift()) {
            $request->merge(['brand' => Reward::STORE_BRAND]);
        }

        $data = $request->validate([
            'brand' => ['required', 'string', 'max:100', $this->reservedBrand($reward->source->value)],
            'min_stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'type'  => ['required', 'string', 'max:100',
                        Rule::unique('rewards', 'type')->where('brand', $request->input('brand'))->ignore($reward->id)],
        ], ['type.unique' => 'Hadiah dengan brand dan jenis ini sudah ada.'], $this->labels());

        $reward->update($data + ['updated_by' => $request->user()->id]);

        return back()->with('success', 'Data hadiah berhasil diperbarui.');
    }

    /** Hadiah brand tidak boleh memakai nama "Hadiah Toko" (huruf besar/kecil tidak dibedakan). */
    private function reservedBrand(?string $source): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) use ($source) {
            if ($source !== RewardSource::Store->value && strcasecmp(trim((string) $value), Reward::STORE_BRAND) === 0) {
                $fail('Nama brand ini dipakai untuk hadiah toko.');
            }
        };
    }

    private function labels(): array
    {
        return ['brand' => 'Brand', 'type' => 'Jenis', 'opening_stock' => 'Stok awal', 'min_stock' => 'Stok minimum', 'source' => 'Hadiah dari'];
    }
}