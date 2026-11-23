@extends('layouts.app')

@section('title', 'Retur')

@section('content')
@php
    // Satu-satunya tempat lebar kolom diatur. Dipakai header dan baris supaya selalu sejajar.
    $cols = 'lg:grid-cols-[minmax(6.5rem,0.9fr)_minmax(7rem,1.1fr)_minmax(9rem,2fr)_minmax(7rem,1fr)_minmax(10rem,2fr)_minmax(5.5rem,0.9fr)_6rem]';
@endphp

<div
    x-data="{
        open: {{ old('_mode') ? 'true' : 'false' }},
        mode: @js(old('_mode', 'create')),
        action: @js(old('_action', route('staff.cs.claim.store'))),
        lookupUrl: @js(route('staff.cs.claim.products.lookup')),
        other: @js($otherReason),
        product: { name: '', division: '', state: null },
        f: {
            returned_on:   @js(old('returned_on', '')),
            serial_number: @js(old('serial_number', '')),
            barcode:       @js(old('barcode', '')),
            total_price:   @js(old('total_price', '')),
            reason:        @js(old('reason', '')),
            reason_other:  @js(old('reason_other', '')),
        },
        todayLocal() {
            const d = new Date(), p = n => String(n).padStart(2, '0');
            return d.getFullYear() + '-' + p(d.getMonth() + 1) + '-' + p(d.getDate());
        },
        blank() {
            return { returned_on: this.todayLocal(), serial_number: '', barcode: '', total_price: '', reason: '', reason_other: '' };
        },
        create() {
            this.mode = 'create';
            this.action = @js(route('staff.cs.claim.store'));
            this.f = this.blank();
            this.product = { name: '', division: '', state: null };
            this.open = true;
            this.$nextTick(() => this.$refs.first.focus());
        },
        edit(url, data) {
            const { product_name, ...rest } = data;
            this.mode = 'edit';
            this.action = url;
            this.f = { ...this.blank(), ...rest };
            this.product = { name: product_name, division: '', state: 'ok' };
            this.open = true;
            this.$nextTick(() => this.$refs.first.focus());
        },
        async lookup() {
            const code = this.f.barcode.trim();
            if (code === '') { this.product = { name: '', division: '', state: null }; return; }

            this.product.state = 'loading';
            try {
                const res = await fetch(this.lookupUrl + '?barcode=' + encodeURIComponent(code), {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                });
                const data = await res.json();
                this.product = { name: data.name ?? '', division: data.division ?? '', state: data.found ? 'ok' : 'missing' };
            } catch (e) {
                console.error(e);
                this.product.state = 'missing';
            }
        },
    }"
    @keydown.escape.window="open = false"
>

    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold tracking-tight text-[#3B2E1A]">Retur</h1>
            <p class="mt-1 text-base font-medium text-[#6B4F2E]">Catatan barang yang diretur beserta alasannya.</p>
        </div>
        <button type="button" @click="create()" class="btn btn-brand">+ Tambah Retur</button>
    </div>

    <div x-data="liveTable({
            url: @js(route('staff.cs.claim.index')),
            search: @js($search),
            perPage: @js($perPage),
            filters: { from: @js($filters['from']), to: @js($filters['to']), reason: @js($filters['reason']), sort: @js($sort) },
            regions: ['return-list'],
         })">

        <div class="card mb-4 p-4">
            <div class="flex flex-wrap items-center gap-3">
                <div class="relative min-w-[16rem] flex-1">
                    <svg class="pointer-events-none absolute left-3.5 top-1/2 h-[18px] w-[18px] -translate-y-1/2 text-slate-400"
                         viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                        <circle cx="9" cy="9" r="6"/><path d="M14 14l4 4"/>
                    </svg>
                    <input type="text" x-model="search" @input.debounce.300ms="load()" autocomplete="off"
                           placeholder="Cari serial number, barcode, nama barang, keterangan, atau penginput..."
                           class="field w-full text-base" style="padding-left: 2.6rem">
                </div>

                <a :href="exportUrl(@js(route('staff.cs.claim.export')))"
                   @click.prevent="exportFile(@js(route('staff.cs.claim.export')))"
                   :class="exporting ? 'pointer-events-none opacity-70' : ''" class="btn btn-green">
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2"
                         stroke-linecap="round" stroke-linejoin="round">
                        <path d="M10 3v10M6 9l4 4 4-4M3 13v3a1 1 0 001 1h12a1 1 0 001-1v-3"/>
                    </svg>
                    <span x-text="exporting ? 'Menyiapkan...' : 'Ekspor Excel'">Ekspor Excel</span>
                </a>
            </div>

            <div class="mt-3 flex flex-wrap items-center gap-2">
                <button type="button" class="btn btn-sm"
                        :class="filters.from === @js($today) && filters.to === @js($today) ? 'btn-brand' : 'btn-outline'"
                        @click="filters.from = (filters.from === @js($today) && filters.to === @js($today)) ? '' : @js($today); filters.to = filters.from; load()">
                    Hari ini
                </button>

                <select x-model="filters.reason" @change="load()" class="field max-w-xs">
                    <option value="">Semua keterangan</option>
                    @foreach ($reasons as $reason)
                        <option value="{{ $reason }}">{{ $reason }}</option>
                    @endforeach
                </select>

                <div class="flex items-center gap-2 text-sm text-slate-500">
                    <input type="date" x-model="filters.from" @change="load()" class="field py-2">
                    <span>s/d</span>
                    <input type="date" x-model="filters.to" @change="load()" class="field py-2">
                </div>

                <button type="button" class="btn btn-outline"
                        @click="search = ''; Object.keys(filters).forEach(k => filters[k] = (k === 'sort' ? 'newest' : '')); load()">
                    Reset
                </button>
            </div>
        </div>

        <div class="card overflow-hidden">
            {{-- Pembungkus ini yang diganti liveTable saat cari, filter, atau halaman berubah. Harus melingkupi header, baris, dan footer. --}}
            <div id="return-list" @click="onPageClick($event)" :class="loading ? 'opacity-60' : ''" class="transition-opacity">

                <div class="hidden items-center gap-x-4 border-b border-[#E2C47F] bg-[#F7ECD0] px-5 py-3 text-[13px] font-semibold
                            text-[#6B4F2E] lg:grid {{ $cols }}">
                    <button type="button" class="flex items-center gap-1 whitespace-nowrap text-left font-semibold hover:text-[#3B2E1A]"
                            title="Klik untuk membalik urutan"
                            @click="filters.sort = filters.sort === 'newest' ? 'oldest' : 'newest'; load()">
                        Tanggal
                        <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2.2"
                             stroke-linecap="round" stroke-linejoin="round">
                            @if ($sort === 'newest') <path d="M5 8l5 5 5-5"/> @else <path d="M5 12l5-5 5 5"/> @endif
                        </svg>
                    </button>

                    <span>Serial Number</span>
                    <span>Barang</span>
                    <span>Total Harga</span>
                    <span>Keterangan</span>
                    <span class="whitespace-nowrap">Diinput oleh</span>
                    <span class="text-center">Aksi</span>
                </div>

                <div class="divide-y divide-[#EFE2C2]">
                    @forelse ($returns as $return)
                        <div class="grid items-center gap-x-4 gap-y-2 px-5 py-4 transition hover:bg-[#FFF8E6] {{ $cols }}">
                            <p class="text-[15px] font-semibold text-slate-800">{{ $return->returned_on->format('d/m/Y') }}</p>

                            <p class="break-all font-mono text-[14px] text-slate-700">{{ $return->serial_number }}</p>

                            <div class="min-w-0 text-[15px]">
                                <p class="font-semibold leading-snug text-[#3B2E1A]">{{ $return->product_name }}</p>
                                <p class="font-mono text-[13px] text-slate-500">{{ $return->product_barcode }}</p>
                            </div>

                            <p class="whitespace-nowrap text-[15px] font-semibold text-[#3B2E1A]">Rp {{ number_format($return->total_price, 0, ',', '.') }}</p>

                            <div class="min-w-0 text-[15px]">
                                <p class="font-medium leading-snug text-slate-800">{{ $return->reason }}</p>
                                @if ($return->reason_other)
                                    <p class="mt-0.5 break-words text-[13px] text-slate-600">{{ $return->reason_other }}</p>
                                @endif
                            </div>

                            <p class="break-words text-[15px] text-slate-700">{{ $return->created_by_name }}</p>

                            <div class="w-24 lg:w-full">
                                <button type="button" class="btn btn-outline btn-sm w-full"
                                        @click="edit(@js(route('staff.cs.claim.update', $return)), @js([
                                            'returned_on'   => $return->returned_on->format('Y-m-d'),
                                            'serial_number' => $return->serial_number,
                                            'barcode'       => $return->product_barcode,
                                            'product_name'  => $return->product_name,
                                            'total_price'   => (string) $return->total_price,
                                            'reason'        => $return->reason,
                                            'reason_other'  => $return->reason_other ?? '',
                                        ]))">
                                    Edit
                                </button>
                            </div>
                        </div>
                    @empty
                        <div class="px-5 py-14 text-center text-base text-slate-500">
                            Tidak ada retur yang cocok dengan pencarian atau filter ini.
                        </div>
                    @endforelse
                </div>

                <div class="flex flex-col gap-3 border-t border-[#EFE2C2] bg-[#FBF3E0] px-5 py-3 text-sm text-[#6B4F2E]
                            sm:flex-row sm:items-center sm:justify-between">
                    <p data-total="{{ $returns->total() }}" class="font-medium">Menampilkan {{ $returns->count() }} dari {{ $returns->total() }} data</p>
                    <div class="flex flex-wrap items-center gap-4">
                        <label class="flex items-center gap-2 font-medium">
                            Tampilkan
                            <select x-model="perPage" @change="load()" class="field py-1.5">
                                @foreach ($perPageOptions as $n)
                                    <option value="{{ $n }}" @selected($perPage === $n)>{{ $n }}</option>
                                @endforeach
                            </select>
                        </label>
                        {{ $returns->links('pagination.compact') }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal tambah / edit --}}
    <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4"
         x-init="if (f.barcode) lookup()">
        <div class="absolute inset-0 bg-slate-900/50" @click="open = false"></div>

        <div class="card relative max-h-[92vh] w-full max-w-xl overflow-y-auto p-6 shadow-xl" x-transition>
            <h2 class="text-xl font-bold text-[#3B2E1A]"
                x-text="mode === 'edit' ? 'Edit Retur' : 'Tambah Retur'"></h2>

            <form method="POST" :action="action" class="mt-5 space-y-4"
                  @keydown.enter="if ($event.target.tagName === 'INPUT') $event.preventDefault()">
                @csrf
                <input type="hidden" name="_method" value="PUT" :disabled="mode !== 'edit'">
                <input type="hidden" name="_mode" :value="mode">
                <input type="hidden" name="_action" :value="action">

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-[#6B4F2E]">Tanggal</label>
                        <input type="date" name="returned_on" x-model="f.returned_on" class="field w-full">
                        <p class="mt-1 text-xs text-red-600">{{ $errors->first('returned_on') }}</p>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-[#6B4F2E]">Serial number</label>
                        <input type="text" name="serial_number" x-model="f.serial_number" x-ref="first"
                               class="field w-full font-mono" autocomplete="off">
                        <p class="mt-1 text-xs text-red-600">{{ $errors->first('serial_number') }}</p>
                    </div>
                </div>

                <div class="rounded-md border border-[#E2C47F] bg-[#FBF3E0] p-4">
                    <label class="mb-1.5 block text-sm font-semibold text-[#6B4F2E]">Barcode produk</label>
                    <input type="text" name="barcode" x-model="f.barcode"
                           @input.debounce.400ms="lookup()" @keydown.enter="lookup()"
                           class="field w-full font-mono" autocomplete="off">
                    <p class="mt-2 text-sm"
                       :class="product.state === 'missing' ? 'font-medium text-red-700' : 'text-[#3B2E1A]'">
                        <span x-show="product.state === 'loading'" class="text-slate-500">Mencari...</span>
                        <span x-show="product.state === 'ok'">
                            <span class="font-semibold" x-text="product.name"></span>
                            <span class="text-slate-500" x-show="product.division" x-text="'· ' + product.division"></span>
                        </span>
                        <span x-show="product.state === 'missing'">Barcode belum terdaftar. Hubungi admin untuk menambahkannya.</span>
                        <span x-show="product.state === null" class="text-slate-400">Ketik barcode, nama barang muncul di sini.</span>
                    </p>
                    <p class="mt-1 text-xs text-red-600">{{ $errors->first('barcode') }}</p>
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-[#6B4F2E]">Total harga (Rp)</label>
                    <input type="text" name="total_price" x-model="f.total_price" inputmode="numeric"
                           @input="f.total_price = f.total_price.replace(/\D/g, '')"
                           class="field w-full" autocomplete="off">
                    <p class="mt-1 text-xs text-red-600">{{ $errors->first('total_price') }}</p>
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-[#6B4F2E]">Keterangan</label>
                    <select name="reason" x-model="f.reason" class="field w-full">
                        <option value="">Pilih keterangan</option>
                        @foreach ($reasons as $reason)
                            <option value="{{ $reason }}">{{ $reason }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-red-600">{{ $errors->first('reason') }}</p>

                    <div class="mt-2" x-show="f.reason === other" x-cloak>
                        <input type="text" name="reason_other" x-model="f.reason_other" :disabled="f.reason !== other"
                               class="field w-full" placeholder="Tulis alasannya" autocomplete="off">
                        <p class="mt-1 text-xs text-red-600">{{ $errors->first('reason_other') }}</p>
                    </div>
                </div>

                <p class="text-xs text-slate-500" x-show="mode === 'create'">
                    Nama CS terisi otomatis dari akun yang sedang login.
                </p>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="open = false" class="btn btn-outline">Batal</button>
                    <button type="submit" class="btn btn-brand" :disabled="product.state !== 'ok'">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection