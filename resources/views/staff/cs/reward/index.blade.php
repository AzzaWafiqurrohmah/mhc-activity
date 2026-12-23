@extends('layouts.app')

@section('title', 'Hadiah')

@section('content')
@php
    $m    = old('_modal');
    $pick = fn (string $modal, string $key, $default = '') => $m === $modal ? old($key, $default) : $default;
    $storeBrand = \App\Models\Reward::STORE_BRAND;
@endphp

<div
    x-data="{
        modal: @js($m),
        editAction: @js($m === 'edit' ? old('_action', '') : ''),
        label: @js($m === 'restock' ? old('_label', '') : ''),
        openBrands: [],
        isOpen(brand, searching) { return searching || this.openBrands.includes(brand); },
        toggleBrand(brand) {
            this.openBrands = this.openBrands.includes(brand)
                ? this.openBrands.filter(b => b !== brand)
                : [...this.openBrands, brand];
        },
        createForm:  { source: @js($pick('create', 'source', 'brand')), brand: @js($pick('create', 'brand')), type: @js($pick('create', 'type')),
                    opening_stock: @js($pick('create', 'opening_stock')), min_stock: @js($pick('create', 'min_stock', '5')) },
        editForm:    { source: @js($pick('edit', '_source', 'brand')), brand: @js($pick('edit', 'brand')), type: @js($pick('edit', 'type')),
                    min_stock: @js($pick('edit', 'min_stock')) },
        restockForm: { reward_id: @js($pick('restock', 'reward_id')), received_on: @js($pick('restock', 'received_on', $today)),
                       quantity: @js($pick('restock', 'quantity')), notes: @js($pick('restock', 'notes')) },
        openCreate() {
            this.createForm = { source: 'brand', brand: '', type: '', opening_stock: '', min_stock: '5' };
            this.modal = 'create';
            this.$nextTick(() => this.$refs.createFirst.focus());
        },
        openEdit(action, data) {
            this.editAction = action;
            this.editForm = { ...data };
            this.modal = 'edit';
            this.$nextTick(() => this.$refs.editFirst.focus());
        },
        openRestock(id, label) {
            this.label = label;
            this.restockForm = { reward_id: id, received_on: @js($today), quantity: '', notes: '' };
            this.modal = 'restock';
            this.$nextTick(() => this.$refs.restockFirst.focus());
        },
    }"
    @keydown.escape.window="modal = null"
>

    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold tracking-tight text-[#3B2E1A]">Hadiah</h1>
            <p class="mt-1 text-base font-medium text-[#6B4F2E]">Stok hadiah untuk member, barang masuk, dan barang keluar.</p>
        </div>
        <button type="button" @click="openCreate()" class="btn btn-brand">+ Hadiah Baru</button>
    </div>

    @include('staff.cs.reward._tabs')

    {{-- Ringkasan --}}
    <div class="mb-4 grid gap-3 sm:grid-cols-3">
        <div class="card p-5">
            <p class="text-sm font-semibold text-[#6B4F2E]">Total jenis hadiah</p>
            <p class="mt-1 text-3xl font-bold text-[#3B2E1A]">{{ number_format($summary['kinds'], 0, ',', '.') }}</p>
        </div>
        <div class="card p-5">
            <p class="text-sm font-semibold text-[#6B4F2E]">Total stok</p>
            <p class="mt-1 text-3xl font-bold text-[#3B2E1A]">{{ number_format($summary['stock'], 0, ',', '.') }}</p>
        </div>
        <div class="rounded-md border p-5 {{ $summary['restock'] ? 'border-red-300 bg-red-100' : 'border-[#E6D3AC] bg-white' }}">
            <p class="text-sm font-semibold {{ $summary['restock'] ? 'text-red-800' : 'text-[#6B4F2E]' }}">Perlu restok</p>
            <p class="mt-1 text-3xl font-bold {{ $summary['restock'] ? 'text-red-800' : 'text-[#3B2E1A]' }}">{{ number_format($summary['restock'], 0, ',', '.') }}</p>
            <p class="text-xs {{ $summary['restock'] ? 'text-red-700' : 'text-slate-500' }}">stok menipis atau habis</p>
        </div>
    </div>

    <div x-data="liveTable({
            url: @js(route('staff.cs.reward.index')),
            search: @js($search),
            perPage: @js($perPage),
            filters: { source: @js(request('source', '')) },
            regions: ['reward-list'],
         })">

    <div class="card mb-4 p-4">
        <div class="flex flex-wrap items-center gap-3">
            <div class="relative min-w-[16rem] flex-1">
                <svg class="pointer-events-none absolute left-3.5 top-1/2 h-[18px] w-[18px] -translate-y-1/2 text-slate-400"
                    viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                    <circle cx="9" cy="9" r="6"/><path d="M14 14l4 4"/>
                </svg>
                <input type="text" x-model="search" @input.debounce.300ms="load()" autocomplete="off"
                    placeholder="Cari brand atau jenis hadiah..."
                    class="field w-full text-base" style="padding-left: 2.6rem">
            </div>

            <a :href="exportUrl(@js(route('staff.cs.reward.export')))"
            @click.prevent="exportFile(@js(route('staff.cs.reward.export')))"
            :class="exporting ? 'pointer-events-none opacity-70' : ''" class="btn btn-green">
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2"
                    stroke-linecap="round" stroke-linejoin="round">
                    <path d="M10 3v10M6 9l4 4 4-4M3 13v3a1 1 0 001 1h12a1 1 0 001-1v-3"/>
                </svg>
                <span x-text="exporting ? 'Menyiapkan...' : 'Ekspor Excel'">Ekspor Excel</span>
            </a>
        </div>

        <div class="mt-3 flex flex-wrap items-center gap-2">
            <span class="mr-1 text-sm font-semibold text-[#6B4F2E]">Tampilkan:</span>
            @foreach (['' => 'Semua', 'brand' => 'Hadiah Brand', 'store' => 'Hadiah Toko'] as $value => $text)
                <button type="button" class="btn btn-sm"
                        :class="filters.source === @js($value) ? 'btn-brand' : 'btn-outline'"
                        @click="filters.source = @js($value); load()">{{ $text }}</button>
            @endforeach
        </div>
    </div>

        <div class="card overflow-hidden">
            <div id="reward-list" @click="onPageClick($event)" :class="loading ? 'opacity-60' : ''" class="transition-opacity">

                @php $cols = 'lg:grid-cols-[1.5fr_1.4fr_0.7fr_0.8fr_1fr_14rem]'; @endphp

                <div class="hidden gap-4 border-b border-[#E2C47F] bg-[#F7ECD0] px-5 py-3 text-sm font-semibold
                            text-[#6B4F2E] lg:grid {{ $cols }}">
                    <span>Brand</span><span>Jenis</span><span>Stok</span><span>Minimum</span><span>Status</span><span></span>
                </div>

                @forelse ($rewards->getCollection()->groupBy('brand') as $brandName => $items)
                    @php
                        $first        = $items->first();
                        $rest         = $items->slice(1);
                        $restAlert    = $rest->contains(fn ($r) => $r->stock <= $r->min_stock);
                        $isOpenExpr   = 'isOpen(' . \Illuminate\Support\Js::from($brandName) . ', search.trim() !== \'\')';
                    @endphp

                    <div class="border-b-2 border-[#E2C47F] last:border-b-0 {{ $first->isStoreGift() ? 'bg-[#FFFBEF]' : '' }}">

                        {{-- Baris pertama: selalu tampil, lengkap dengan brand --}}
                        <div class="grid items-center gap-x-4 gap-y-2 px-5 py-3.5 transition hover:bg-[#FFF8E6] {{ $cols }}">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="text-base font-semibold text-[#3B2E1A]">{{ $first->brand }}</p>
                                @if ($first->isStoreGift())
                                    <span class="rounded bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800">Perlu acc</span>
                                @endif

                                @if ($rest->isNotEmpty())
                                    <button type="button"
                                            @click="toggleBrand(@js($brandName))"
                                            :aria-expanded="{{ $isOpenExpr }}"
                                            title="Tampilkan atau sembunyikan {{ $rest->count() }} jenis lainnya"
                                            class="inline-flex items-center gap-1 rounded-full border border-[#E2C47F] bg-[#FBF3E0] px-2 py-0.5
                                                   text-xs font-semibold text-[#946A32] transition hover:bg-[#F7ECD0]">
                                        <span>+{{ $rest->count() }}</span>
                                        @if ($restAlert)
                                            <span x-show="!{{ $isOpenExpr }}" class="h-1.5 w-1.5 rounded-full bg-red-500" title="Ada yang menipis atau habis"></span>
                                        @endif
                                        <svg class="h-3.5 w-3.5 transition-transform" :class="{{ $isOpenExpr }} ? 'rotate-180' : ''"
                                             viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2.4"
                                             stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M5 8l5 5 5-5"/>
                                        </svg>
                                    </button>
                                @endif
                            </div>
                            @include('staff.cs.reward._row-cells', ['reward' => $first])
                        </div>

                        {{-- Jenis lainnya: muncul di bawah kalau brand dibuka --}}
                        @if ($rest->isNotEmpty())
                            <div x-show="{{ $isOpenExpr }}" x-cloak class="divide-y divide-[#F3E9CF] border-t border-[#F3E9CF]">
                                @foreach ($rest as $reward)
                                    <div class="grid items-center gap-x-4 gap-y-2 px-5 py-3.5 transition hover:bg-[#FFF8E6] {{ $cols }}">
                                        <p class="text-base font-semibold text-[#3B2E1A] lg:invisible">{{ $reward->brand }}</p>
                                        @include('staff.cs.reward._row-cells', ['reward' => $reward])
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="px-5 py-14 text-center text-base text-slate-500">
                        Belum ada hadiah yang cocok. Klik "+ Hadiah Baru" untuk menambahkan.
                    </div>
                @endforelse

                <div class="flex flex-col gap-3 border-t border-[#EFE2C2] bg-[#FBF3E0] px-5 py-3 text-sm text-[#6B4F2E]
                            sm:flex-row sm:items-center sm:justify-between">
                    <p data-total="{{ $rewards->total() }}" class="font-medium">Menampilkan {{ $rewards->count() }} dari {{ $rewards->total() }} data</p>
                    <div class="flex flex-wrap items-center gap-4">
                        <label class="flex items-center gap-2 font-medium">
                            Tampilkan
                            <select x-model="perPage" @change="load()" class="field py-1.5">
                                @foreach ($perPageOptions as $n)
                                    <option value="{{ $n }}" @selected($perPage === $n)>{{ $n }}</option>
                                @endforeach
                            </select>
                        </label>
                        {{ $rewards->links('pagination.compact') }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <datalist id="reward-brand-list">
        @foreach ($brands as $name) <option value="{{ $name }}"></option> @endforeach
    </datalist>

    {{-- Modal: hadiah baru --}}
    <div x-show="modal === 'create'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-slate-900/50" @click="modal = null"></div>
        <div class="card relative w-full max-w-lg p-6 shadow-xl" x-transition>
            <h2 class="text-xl font-bold text-[#3B2E1A]">Hadiah Baru</h2>

            <form method="POST" action="{{ route('staff.cs.reward.store') }}" class="mt-5 space-y-4">
                @csrf
                <input type="hidden" name="_modal" value="create">

                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-[#6B4F2E]">Hadiah dari</label>
                    <div class="flex flex-wrap gap-5">
                        <label class="flex items-center gap-2 text-[15px] text-slate-800">
                            <input type="radio" name="source" value="brand" x-model="createForm.source" x-ref="createFirst"
                                   @change="createForm.brand = ''">
                            Brand
                        </label>
                        <label class="flex items-center gap-2 text-[15px] text-slate-800">
                            <input type="radio" name="source" value="store" x-model="createForm.source"
                                   @change="createForm.brand = @js($storeBrand)">
                            Toko (hadiah Pak Grek)
                        </label>
                    </div>
                    <p x-show="createForm.source === 'store'" x-cloak class="mt-1 text-xs text-slate-500">
                        Hadiah toko tidak punya ketentuan. Setiap pengeluarannya wajib disetujui MOD, SM, atau RM.
                    </p>
                    @if ($m === 'create') <p class="mt-1 text-xs text-red-600">{{ $errors->first('source') }}</p> @endif
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-[#6B4F2E]">Brand</label>
                        <input type="text" name="brand" x-model="createForm.brand"
                               :readonly="createForm.source === 'store'"
                               :class="createForm.source === 'store' ? 'bg-slate-100 text-slate-500' : ''"
                               list="reward-brand-list" class="field w-full" autocomplete="off">
                        @if ($m === 'create') <p class="mt-1 text-xs text-red-600">{{ $errors->first('brand') }}</p> @endif
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-[#6B4F2E]">Jenis</label>
                        <input type="text" name="type" x-model="createForm.type" class="field w-full" autocomplete="off">
                        @if ($m === 'create') <p class="mt-1 text-xs text-red-600">{{ $errors->first('type') }}</p> @endif
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-[#6B4F2E]">Stok awal</label>
                        <input type="number" name="opening_stock" x-model="createForm.opening_stock" min="0" step="1"
                            class="field w-full" placeholder="0">
                        <p class="mt-1 text-xs text-slate-500">Opsional. Dicatat sebagai stok masuk pertama.</p>
                        @if ($m === 'create') <p class="mt-1 text-xs text-red-600">{{ $errors->first('opening_stock') }}</p> @endif
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-[#6B4F2E]">Stok minimum</label>
                        <input type="number" name="min_stock" x-model="createForm.min_stock" min="0" step="1" class="field w-full">
                        <p class="mt-1 text-xs text-slate-500">Menipis kalau stok sama dengan atau di bawah angka ini.</p>
                        @if ($m === 'create') <p class="mt-1 text-xs text-red-600">{{ $errors->first('min_stock') }}</p> @endif
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="modal = null" class="btn btn-outline">Batal</button>
                    <button type="submit" class="btn btn-brand">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal: edit --}}
    <div x-show="modal === 'edit'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-slate-900/50" @click="modal = null"></div>
        <div class="card relative w-full max-w-lg p-6 shadow-xl" x-transition>
            <h2 class="text-xl font-bold text-[#3B2E1A]">Edit Hadiah</h2>

            <form method="POST" :action="editAction" class="mt-5 space-y-4">
                @csrf
                <input type="hidden" name="_method" value="PUT">
                <input type="hidden" name="_modal" value="edit">
                <input type="hidden" name="_action" :value="editAction">
                <input type="hidden" name="_source" :value="editForm.source">

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-[#6B4F2E]">Brand</label>
                        <input type="text" name="brand" x-model="editForm.brand" x-ref="editFirst"
                               :readonly="editForm.source === 'store'"
                               :class="editForm.source === 'store' ? 'bg-slate-100 text-slate-500' : ''"
                               list="reward-brand-list" class="field w-full" autocomplete="off">
                        @if ($m === 'edit') <p class="mt-1 text-xs text-red-600">{{ $errors->first('brand') }}</p> @endif
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-[#6B4F2E]">Jenis</label>
                        <input type="text" name="type" x-model="editForm.type" class="field w-full" autocomplete="off">
                        @if ($m === 'edit') <p class="mt-1 text-xs text-red-600">{{ $errors->first('type') }}</p> @endif
                    </div>
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-[#6B4F2E]">Stok minimum</label>
                    <input type="number" name="min_stock" x-model="editForm.min_stock" min="0" step="1" class="field w-full">
                    <p class="mt-1 text-xs text-slate-500">
                        Status "Menipis" muncul kalau stok sama dengan atau di bawah angka ini. Status "Habis" kalau stok 0.
                    </p>
                    @if ($m === 'edit') <p class="mt-1 text-xs text-red-600">{{ $errors->first('min_stock') }}</p> @endif
                </div>

                <p class="text-xs text-slate-500">
                    Stok tidak diubah di sini. Pakai "Tambah Stok" atau catat di tab Pengeluaran supaya riwayatnya tetap cocok.
                </p>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="modal = null" class="btn btn-outline">Batal</button>
                    <button type="submit" class="btn btn-brand">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal: tambah stok --}}
    <div x-show="modal === 'restock'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-slate-900/50" @click="modal = null"></div>
        <div class="card relative w-full max-w-lg p-6 shadow-xl" x-transition>
            <h2 class="text-xl font-bold text-[#3B2E1A]">Tambah Stok</h2>
            <p class="mt-1 text-sm font-semibold text-[#946A32]" x-text="label"></p>

            <form method="POST" action="{{ route('staff.cs.reward.stock-ins.store') }}" class="mt-5 space-y-4">
                @csrf
                <input type="hidden" name="_modal" value="restock">
                <input type="hidden" name="_label" :value="label">
                <input type="hidden" name="reward_id" :value="restockForm.reward_id">

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-[#6B4F2E]">Tanggal masuk</label>
                        <input type="date" name="received_on" x-model="restockForm.received_on" max="{{ $today }}" class="field w-full">
                        @if ($m === 'restock') <p class="mt-1 text-xs text-red-600">{{ $errors->first('received_on') }}</p> @endif
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-[#6B4F2E]">Jumlah</label>
                        <input type="number" name="quantity" x-model="restockForm.quantity" step="1"
                               x-ref="restockFirst" class="field w-full" placeholder="0">
                        @if ($m === 'restock') <p class="mt-1 text-xs text-red-600">{{ $errors->first('quantity') }}</p> @endif
                    </div>
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-[#6B4F2E]">Keterangan</label>
                    <input type="text" name="notes" x-model="restockForm.notes" class="field w-full" autocomplete="off">
                    <p class="mt-1 text-xs text-slate-500">
                        Salah input sebelumnya? Isi jumlah dengan tanda minus (misalnya -3) dan tulis alasannya di sini.
                    </p>
                    @if ($m === 'restock') <p class="mt-1 text-xs text-red-600">{{ $errors->first('notes') ?: $errors->first('reward_id') }}</p> @endif
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="modal = null" class="btn btn-outline">Batal</button>
                    <button type="submit" class="btn btn-brand">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection