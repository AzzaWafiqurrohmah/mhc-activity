@extends('layouts.app')

@section('title', 'Waktu Layanan')

@section('content')
@php
    $m  = old('_modal');
    $me = auth()->user()->name;

    // Kalau form catat gagal divalidasi, daftar barcode yang tadi diketik dikembalikan
    $oldItems = $m === 'create'
        ? collect(old('barcodes', []))->map(fn ($c) => ['code' => $c, 'name' => '', 'division' => '', 'state' => 'loading'])->values()
        : collect();

    $backParams = array_filter(
        ['from' => $filters['from'], 'to' => $filters['to'], 'division' => $filters['division']],
        fn ($v) => $v !== ''
    );
@endphp

<div
    x-data="{
        modal: @js($m),
        action: @js(old('_action', route('staff.cs.service.store'))),
        label: @js(old('_label', '')),
        siblings: {{ $m === 'finish' ? (int) old('_siblings', 0) : 0 }},
        lookupUrl: @js(route('staff.cs.service.products.lookup')),
        storeUrl: @js(route('staff.cs.service.store')),

        entry: '',
        items: @js($oldItems),
        editProduct: { name: '', division: '', state: null },
        f: {
            receipt_no:    @js(old('receipt_no', '')),
            member_no:     @js(old('member_no', '')),
            date:          @js(old('date', '')),
            time:          @js(old('time', '')),
            barcode:       @js(old('barcode', '')),
            finished_date: @js(old('finished_date', '')),
            finished_time: @js(old('finished_time', '')),
            with_batch:    {{ old('with_batch') ? 'true' : 'false' }},
        },

        now() {
            const d = new Date(), p = n => String(n).padStart(2, '0');
            return {
                date: d.getFullYear() + '-' + p(d.getMonth() + 1) + '-' + p(d.getDate()),
                time: p(d.getHours()) + ':' + p(d.getMinutes()),
            };
        },
        openCreate() {
            const n = this.now();
            this.action = this.storeUrl;
            this.f = { receipt_no: '', member_no: '', date: n.date, time: n.time, barcode: '', finished_date: '', finished_time: '', with_batch: false };
            this.items = [];
            this.entry = '';
            this.modal = 'create';
            this.$nextTick(() => this.$refs.receipt.focus());
        },
        openEdit(url, job) {
            this.action = url;
            this.f = { receipt_no: job.receipt_no ?? '', member_no: job.member_no ?? '', date: job.date, time: job.time, barcode: job.barcode,
                       finished_date: job.finished_date ?? '', finished_time: job.finished_time ?? '', with_batch: false };
            this.editProduct = { name: job.product, division: job.division ?? '', state: 'ok' };
            this.modal = 'edit';
            this.$nextTick(() => this.$refs.editBarcode.focus());
        },
        openFinish(url, label, siblings) {
            const n = this.now();
            this.action = url;
            this.label = label;
            this.siblings = siblings;
            this.f = { ...this.f, finished_date: n.date, finished_time: n.time, with_batch: false };
            this.modal = 'finish';
            this.$nextTick(() => this.$refs.finishTime.focus());
        },
        async fetchProduct(code) {
            const res = await fetch(this.lookupUrl + '?barcode=' + encodeURIComponent(code), {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            });
            return res.json();
        },
        async check(item) {
            try {
                const data = await this.fetchProduct(item.code);
                item.state = data.found ? 'ok' : 'missing';
                item.name = data.name ?? '';
                item.division = data.division ?? '';
            } catch (e) {
                console.error(e);
                item.state = 'missing';
            }
        },
        addItem() {
            const code = this.entry.trim();
            if (code === '') return;
            this.items.push({ code, name: '', division: '', state: 'loading' });
            this.entry = '';
            this.check(this.items[this.items.length - 1]);
        },
        async lookupEdit() {
            const code = this.f.barcode.trim();
            if (code === '') { this.editProduct = { name: '', division: '', state: null }; return; }

            this.editProduct.state = 'loading';
            try {
                const data = await this.fetchProduct(code);
                this.editProduct = { name: data.name ?? '', division: data.division ?? '', state: data.found ? 'ok' : 'missing' };
            } catch (e) {
                console.error(e);
                this.editProduct.state = 'missing';
            }
        },
        get canCreate() {
            return this.items.length > 0 && this.items.every(i => i.state === 'ok');
        },
    }"
    @keydown.escape.window="modal = null"
>

    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold tracking-tight text-[#3B2E1A]">Waktu Layanan</h1>
            <p class="mt-1 text-base font-medium text-[#6B4F2E]">Lama barang diproses, dari setelah transaksi sampai ke tangan customer.</p>
        </div>
        <button type="button" @click="openCreate()" class="btn btn-brand">+ Catat Layanan</button>
    </div>

    @include('staff.cs.service._tabs')

    {{-- DIPERBAIKI: atribut x-data-extra di akhir tag ini dihapus --}}
    <div x-data="liveTable({
            url: @js(route('staff.cs.service.index')),
            search: @js($search),
            perPage: @js($perPage),
            filters: {
                from: @js($filters['from']), to: @js($filters['to']),
                division: @js($filters['division']), status: @js($filters['status']), cs: @js($filters['cs']),
                hour: @js($filters['hour']), product: @js($filters['product']),
                sort: @js($sort),
            },
            regions: ['service-stats', 'service-list'],
            refresh: 30000,
         })">

        {{-- Muncul saat dibuka dari tab Analisis --}}
        <div class="mb-4 flex flex-wrap items-center gap-2" x-show="filters.hour !== '' || filters.product !== ''" x-cloak>
            <a href="{{ route('staff.cs.service.analysis', $backParams) }}"
               class="text-sm font-semibold text-[#946A32] underline">&larr; Kembali ke analisis</a>

            <span class="badge badge-blue" x-show="filters.hour !== ''">
                Jam mulai
                <span x-text="String(filters.hour).padStart(2, '0') + ':00 - ' + String(filters.hour).padStart(2, '0') + ':59'"></span>
                <button type="button" class="ml-1" @click="filters.hour = ''; load()" aria-label="Hapus filter jam">&times;</button>
            </span>

            <span class="badge badge-blue" x-show="filters.product !== ''">
                Barang: <span x-text="@js($productName) || 'dipilih'"></span>
                <button type="button" class="ml-1" @click="filters.product = ''; load()" aria-label="Hapus filter barang">&times;</button>
            </span>
        </div>

        @include('staff.cs.service._stats')

        <div class="card mb-4 p-4">
            <div class="flex flex-wrap items-center gap-3">
                <div class="relative min-w-[16rem] flex-1">
                    <svg class="pointer-events-none absolute left-3.5 top-1/2 h-[18px] w-[18px] -translate-y-1/2 text-slate-400"
                         viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                        <circle cx="9" cy="9" r="6"/><path d="M14 14l4 4"/>
                    </svg>
                    <input type="text" x-model="search" @input.debounce.300ms="load()" autocomplete="off"
                           placeholder="Cari no struk, barcode, nama barang, divisi, atau penginput..."
                           class="field w-full text-base" style="padding-left: 2.6rem">
                </div>

                <a :href="exportUrl(@js(route('staff.cs.service.export')))"
                   @click.prevent="exportFile(@js(route('staff.cs.service.export')))"
                   :class="exporting ? 'pointer-events-none opacity-70' : ''" class="btn btn-green">
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2"
                         stroke-linecap="round" stroke-linejoin="round">
                        <path d="M10 3v10M6 9l4 4 4-4M3 13v3a1 1 0 001 1h12a1 1 0 001-1v-3"/>
                    </svg>
                    <span x-text="exporting ? 'Menyiapkan...' : 'Ekspor Excel'">Ekspor Excel</span>
                </a>
            </div>

            <div class="mt-3 space-y-3">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="mr-1 text-sm font-semibold text-[#6B4F2E]">Cepat:</span>

                    <button type="button" class="btn btn-sm"
                            :class="filters.from === @js($today) && filters.to === @js($today) ? 'btn-brand' : 'btn-outline'"
                            @click="filters.from = (filters.from === @js($today) && filters.to === @js($today)) ? '' : @js($today); filters.to = filters.from; load()">
                        Hari ini
                    </button>

                    <button type="button" class="btn btn-sm"
                            :class="filters.status === 'open' ? 'btn-brand' : 'btn-outline'"
                            @click="filters.status = filters.status === 'open' ? '' : 'open'; load()">
                        Belum selesai
                    </button>

                    <button type="button" class="btn btn-sm"
                            :class="filters.cs === @js($me) ? 'btn-brand' : 'btn-outline'"
                            @click="filters.cs = filters.cs === @js($me) ? '' : @js($me); load()">
                        Input saya
                    </button>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <select x-model="filters.division" @change="load()" class="field">
                        <option value="">Semua divisi</option>
                        <option value="none">Tanpa divisi</option>
                        @foreach ($divisions as $division)
                            <option value="{{ $division->id }}">{{ $division->name }}</option>
                        @endforeach
                    </select>

                    <select x-model="filters.status" @change="load()" class="field">
                        <option value="">Semua status</option>
                        <option value="open">Belum selesai</option>
                        <option value="done">Selesai</option>
                    </select>

                    <select x-model="filters.cs" @change="load()" class="field">
                        <option value="">Semua CS</option>
                        @foreach ($csNames as $name)
                            <option value="{{ $name }}">{{ $name }}</option>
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
        </div>

        <div class="card overflow-hidden">
            @php
                // Satu-satunya tempat lebar kolom diatur. Dipakai header dan baris supaya selalu sejajar.
                $cols = 'lg:grid-cols-[minmax(6.5rem,0.9fr)_minmax(9rem,2.1fr)_minmax(5.5rem,1fr)_minmax(7.5rem,1.1fr)_minmax(8.5rem,1.2fr)_minmax(5rem,0.9fr)_9.5rem]';
            @endphp

            {{-- DIPERBAIKI 1: pembungkus ini hilang. Id ini yang diganti liveTable saat filter berubah. --}}
            <div id="service-list" @click="onPageClick($event)" :class="loading ? 'opacity-60' : ''" class="transition-opacity">

                <div class="hidden items-center gap-x-4 border-b border-[#E2C47F] bg-[#F7ECD0] px-5 py-3 text-[13px] font-semibold
                            text-[#6B4F2E] lg:grid {{ $cols }}">
                    <button type="button" class="flex items-center gap-1 whitespace-nowrap text-left font-semibold hover:text-[#3B2E1A]"
                            title="Klik untuk membalik urutan"
                            @click="filters.sort = filters.sort === 'newest' ? 'oldest' : 'newest'; load()">
                        Tanggal
                        @if (in_array($sort, ['newest', 'oldest'], true))
                            <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2.2"
                                 stroke-linecap="round" stroke-linejoin="round">
                                @if ($sort === 'newest') <path d="M5 8l5 5 5-5"/> @else <path d="M5 12l5-5 5 5"/> @endif
                            </svg>
                        @endif
                    </button>

                    <span>Barang</span>
                    <span>Divisi</span>
                    <span class="whitespace-nowrap">Mulai &rarr; Selesai</span>

                    <button type="button" class="flex items-center gap-1 whitespace-nowrap text-left font-semibold hover:text-[#3B2E1A]"
                            title="Klik untuk mengurutkan dari yang terlama atau tercepat"
                            @click="filters.sort = filters.sort === 'longest' ? 'shortest' : 'longest'; load()">
                        Durasi
                        @if (in_array($sort, ['longest', 'shortest'], true))
                            <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2.2"
                                 stroke-linecap="round" stroke-linejoin="round">
                                @if ($sort === 'longest') <path d="M5 8l5 5 5-5"/> @else <path d="M5 12l5-5 5 5"/> @endif
                            </svg>
                        @endif
                    </button>

                    <span class="whitespace-nowrap">Diinput oleh</span>
                    <span class="text-center">Aksi</span>
                </div>

                <div class="divide-y divide-[#EFE2C2]">
                    @forelse ($jobs as $job)
                        <div class="grid items-center gap-x-4 gap-y-2 px-5 py-4 transition hover:bg-[#FFF8E6] {{ $cols }}">

                            {{-- Tanggal, no struk, no member --}}
                            <div class="min-w-0 text-[15px]">
                                <p class="font-semibold text-slate-800">{{ $job->started_at->format('d/m/Y') }}</p>
                                @if ($job->receipt_no)
                                    <p class="break-all font-mono text-[13px] text-slate-500">{{ $job->receipt_no }}</p>
                                @endif
                                @if ($job->member_no)
                                    <p class="break-all text-[12px] text-slate-400">Member {{ $job->member_no }}</p>
                                @endif
                            </div>

                            {{-- Barang --}}
                            <div class="min-w-0 text-[15px]">
                                <p class="font-semibold leading-snug text-[#3B2E1A]">{{ $job->product_name }}</p>
                                <p class="font-mono text-[13px] text-slate-500">{{ $job->product_barcode }}</p>
                            </div>

                            {{-- Divisi --}}
                            <p class="break-words text-[15px] text-slate-800">{{ $job->division_name ?? '-' }}</p>

                            {{-- Mulai -> Selesai --}}
                            <div class="whitespace-nowrap text-[15px] text-slate-800">
                                <p>
                                    {{ $job->started_at->format('H:i') }}
                                    <span class="text-slate-400">&rarr;</span>
                                    {{ $job->finished_at?->format('H:i') ?? '-' }}
                                </p>
                                @if ($job->finished_at && ! $job->finished_at->isSameDay($job->started_at))
                                    <p class="text-xs text-slate-400">selesai {{ $job->finished_at->format('d/m') }}</p>
                                @endif
                            </div>

                            {{-- Durasi: satu baris utama, satu baris keterangan --}}
                            <div class="min-w-0">
                                @if (! $job->isOpen())
                                    <p class="text-[15px] font-bold leading-tight text-[#3B2E1A]">{{ \App\Models\ServiceJob::formatDuration($job->duration_seconds) }}</p>
                                    <p class="mt-0.5 text-[12px] font-medium text-emerald-700">Selesai</p>
                                @elseif ($job->isForgotten())
                                    <p class="text-[15px] font-bold leading-tight text-red-700">Belum diisi</p>
                                    <p class="mt-0.5 text-[12px] text-slate-500">sejak {{ $job->started_at->format('d/m') }}</p>
                                @else
                                    <p class="text-[15px] font-bold leading-tight tabular-nums text-amber-700"
                                       x-data="{ start: {{ $job->started_at->getTimestamp() * 1000 }} }"
                                       x-text="$store.clock.since(start)">{{ $job->openClock() }}</p>
                                    <p class="mt-0.5 flex items-center gap-1.5 text-[12px] font-medium text-amber-700">
                                        <span class="relative flex h-2 w-2">
                                            <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-amber-400 opacity-75"></span>
                                            <span class="relative inline-flex h-2 w-2 rounded-full bg-amber-500"></span>
                                        </span>
                                        Berjalan
                                    </p>
                                @endif
                            </div>

                            {{-- Diinput oleh --}}
                            <p class="break-words text-[15px] text-slate-700">{{ $job->created_by_name }}</p>

                            {{-- Aksi: dua kolom sama lebar. Kalau sudah selesai, Edit selebar dua tombol. --}}
                            <div class="grid w-40 grid-cols-2 gap-2 lg:w-full">
                                @if ($job->isOpen())
                                    <button type="button" class="btn btn-green btn-sm w-full"
                                            @click="openFinish(@js(route('staff.cs.service.finish', $job)), @js($job->product_name), {{ max(0, ($openInBatch[$job->batch_id] ?? 1) - 1) }})">
                                        Selesai
                                    </button>
                                @endif

                                <button type="button" class="btn btn-outline btn-sm w-full {{ $job->isOpen() ? '' : 'col-span-2' }}"
                                        @click="openEdit(@js(route('staff.cs.service.update', $job)), @js([
                                            'receipt_no'    => $job->receipt_no,
                                            'member_no'     => $job->member_no,
                                            'date'          => $job->started_at->format('Y-m-d'),
                                            'time'          => $job->started_at->format('H:i'),
                                            'barcode'       => $job->product_barcode,
                                            'finished_date' => $job->finished_at?->format('Y-m-d'),
                                            'finished_time' => $job->finished_at?->format('H:i'),
                                            'product'       => $job->product_name,
                                            'division'      => $job->division_name,
                                        ]))">
                                    Edit
                                </button>
                            </div>
                        </div>
                    @empty
                        <div class="px-5 py-14 text-center text-base text-slate-500">
                            Tidak ada layanan yang cocok dengan pencarian atau filter ini.
                        </div>
                    @endforelse
                </div>

                {{-- DIPERBAIKI 2: footer ini hilang. Isinya pagination, pilihan "Tampilkan", dan data-total untuk tombol Ekspor. --}}
                <div class="flex flex-col gap-3 border-t border-[#EFE2C2] bg-[#FBF3E0] px-5 py-3 text-sm text-[#6B4F2E]
                            sm:flex-row sm:items-center sm:justify-between">
                    <p data-total="{{ $jobs->total() }}" class="font-medium">Menampilkan {{ $jobs->count() }} dari {{ $jobs->total() }} data</p>
                    <div class="flex flex-wrap items-center gap-4">
                        <label class="flex items-center gap-2 font-medium">
                            Tampilkan
                            <select x-model="perPage" @change="load()" class="field py-1.5">
                                @foreach ($perPageOptions as $n)
                                    <option value="{{ $n }}" @selected($perPage === $n)>{{ $n }}</option>
                                @endforeach
                            </select>
                        </label>
                        {{ $jobs->links('pagination.compact') }}
                    </div>
                </div>

            {{-- DIPERBAIKI 3: penutup pembungkus #service-list --}}
            </div>
        </div>
    </div>

    {{-- Modal: catat layanan (bisa banyak barcode) --}}
    <div x-show="modal === 'create'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4"
         x-init="items.forEach(i => check(i)); if (modal === 'edit' && f.barcode) lookupEdit()">
        <div class="absolute inset-0 bg-slate-900/50" @click="modal = null"></div>

        <div class="card relative max-h-[92vh] w-full max-w-2xl overflow-y-auto p-6 shadow-xl" x-transition>
            <h2 class="text-xl font-bold text-[#3B2E1A]">Catat Layanan</h2>

            <form method="POST" action="{{ route('staff.cs.service.store') }}" class="mt-5 space-y-4"
                  @keydown.enter="if ($event.target.tagName === 'INPUT') $event.preventDefault()">
                @csrf
                <input type="hidden" name="_modal" value="create">

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-[#6B4F2E]">No struk <span class="font-normal text-slate-400">(opsional)</span></label>
                        <input type="text" name="receipt_no" x-model="f.receipt_no" x-ref="receipt"
                               @keydown.enter="$refs.member.focus()"
                               class="field w-full font-mono" autocomplete="off">
                        @if ($m === 'create') <p class="mt-1 text-xs text-red-600">{{ $errors->first('receipt_no') }}</p> @endif
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-[#6B4F2E]">No member <span class="font-normal text-slate-400">(opsional)</span></label>
                        <input type="text" name="member_no" x-model="f.member_no" x-ref="member"
                               @keydown.enter="$refs.entry.focus()"
                               class="field w-full font-mono" autocomplete="off">
                        @if ($m === 'create') <p class="mt-1 text-xs text-red-600">{{ $errors->first('member_no') }}</p> @endif
                    </div>
                </div>
                <p class="-mt-2 text-xs text-slate-500">No struk dan no member berlaku untuk semua barang di input ini.</p>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-[#6B4F2E]">Tanggal</label>
                        <input type="date" name="date" x-model="f.date" class="field w-full">
                        @if ($m === 'create') <p class="mt-1 text-xs text-red-600">{{ $errors->first('date') }}</p> @endif
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-[#6B4F2E]">Jam mulai</label>
                        <input type="time" name="time" x-model="f.time" class="field w-full">
                        <p class="mt-1 text-xs text-slate-500">Terisi menit saat ini, yaitu setelah transaksi. Bisa diubah.</p>
                        @if ($m === 'create') <p class="mt-1 text-xs text-red-600">{{ $errors->first('time') }}</p> @endif
                    </div>
                </div>

                <div class="rounded-md border border-[#E2C47F] bg-[#FBF3E0] p-4">
                    <label class="mb-1.5 block text-sm font-semibold text-[#6B4F2E]">Barcode barang</label>
                    <div class="flex gap-2">
                        <input type="text" x-model="entry" x-ref="entry" @keydown.enter.prevent="addItem()"
                               class="field w-full font-mono" placeholder="Ketik barcode lalu Enter" autocomplete="off">
                        <button type="button" @click="addItem()" class="btn btn-gold shrink-0">Tambah</button>
                    </div>
                    <p class="mt-1 text-xs text-slate-500">Bisa lebih dari satu barang. Divisi terisi otomatis dari barcode.</p>

                    <ul class="mt-3 space-y-2">
                        <template x-for="(item, i) in items" :key="i">
                            <li class="flex items-start justify-between gap-3 rounded-md border px-3 py-2"
                                :class="item.state === 'missing' ? 'border-red-300 bg-red-50' : 'border-[#E2C47F] bg-white'">
                                <div class="min-w-0 text-sm">
                                    <p class="font-mono text-[13px] text-slate-500" x-text="item.code"></p>
                                    <p x-show="item.state === 'loading'" class="text-slate-500">Mencari...</p>
                                    <p x-show="item.state === 'ok'">
                                        <span class="font-semibold text-[#3B2E1A]" x-text="item.name"></span>
                                        <span class="text-slate-500" x-text="'· ' + (item.division || 'Tanpa divisi')"></span>
                                    </p>
                                    <p x-show="item.state === 'missing'" class="font-medium text-red-700">
                                        Barcode belum terdaftar. Hubungi admin untuk menambahkannya.
                                    </p>
                                </div>
                                <button type="button" @click="items.splice(i, 1)" aria-label="Hapus"
                                        class="text-xl leading-none text-slate-400 hover:text-red-600">&times;</button>
                                <input type="hidden" name="barcodes[]" :value="item.code">
                            </li>
                        </template>
                    </ul>

                    @if ($m === 'create')
                        @foreach ($errors->get('barcodes.*') as $messages)
                            @foreach ($messages as $message)
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @endforeach
                        @endforeach
                        <p class="mt-1 text-xs text-red-600">{{ $errors->first('barcodes') }}</p>
                    @endif
                </div>

                <p class="text-xs text-slate-500">Nama CS terisi otomatis dari akun yang sedang login.</p>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="modal = null" class="btn btn-outline">Batal</button>
                    <button type="submit" class="btn btn-brand" :disabled="!canCreate">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal: edit --}}
    <div x-show="modal === 'edit'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-slate-900/50" @click="modal = null"></div>

        <div class="card relative max-h-[92vh] w-full max-w-2xl overflow-y-auto p-6 shadow-xl" x-transition>
            <h2 class="text-xl font-bold text-[#3B2E1A]">Edit Layanan</h2>

            <form method="POST" :action="action" class="mt-5 space-y-4"
                  @keydown.enter="if ($event.target.tagName === 'INPUT') $event.preventDefault()">
                @csrf
                <input type="hidden" name="_method" value="PUT">
                <input type="hidden" name="_modal" value="edit">
                <input type="hidden" name="_action" :value="action">

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-[#6B4F2E]">No struk <span class="font-normal text-slate-400">(opsional)</span></label>
                        <input type="text" name="receipt_no" x-model="f.receipt_no" class="field w-full font-mono" autocomplete="off">
                        @if ($m === 'edit') <p class="mt-1 text-xs text-red-600">{{ $errors->first('receipt_no') }}</p> @endif
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-[#6B4F2E]">No member <span class="font-normal text-slate-400">(opsional)</span></label>
                        <input type="text" name="member_no" x-model="f.member_no" class="field w-full font-mono" autocomplete="off">
                        @if ($m === 'edit') <p class="mt-1 text-xs text-red-600">{{ $errors->first('member_no') }}</p> @endif
                    </div>
                </div>
                <p class="-mt-2 text-xs text-slate-500">Hanya mengubah baris ini, tidak barang lain dari input yang sama.</p>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-[#6B4F2E]">Tanggal</label>
                        <input type="date" name="date" x-model="f.date" class="field w-full">
                        @if ($m === 'edit') <p class="mt-1 text-xs text-red-600">{{ $errors->first('date') }}</p> @endif
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-[#6B4F2E]">Jam mulai</label>
                        <input type="time" name="time" x-model="f.time" class="field w-full">
                        @if ($m === 'edit') <p class="mt-1 text-xs text-red-600">{{ $errors->first('time') }}</p> @endif
                    </div>
                </div>

                <div class="rounded-md border border-[#E2C47F] bg-[#FBF3E0] p-4">
                    <label class="mb-1.5 block text-sm font-semibold text-[#6B4F2E]">Barcode barang</label>
                    <input type="text" name="barcode" x-model="f.barcode" x-ref="editBarcode"
                           @input.debounce.400ms="lookupEdit()"
                           class="field w-full font-mono" autocomplete="off">
                    <p class="mt-2 text-sm"
                       :class="editProduct.state === 'missing' ? 'font-medium text-red-700' : 'text-[#3B2E1A]'">
                        <span x-show="editProduct.state === 'loading'" class="text-slate-500">Mencari...</span>
                        <span x-show="editProduct.state === 'ok'">
                            <span class="font-semibold" x-text="editProduct.name"></span>
                            <span class="text-slate-500" x-text="'· ' + (editProduct.division || 'Tanpa divisi')"></span>
                        </span>
                        <span x-show="editProduct.state === 'missing'">Barcode belum terdaftar. Hubungi admin untuk menambahkannya.</span>
                    </p>
                    @if ($m === 'edit') <p class="mt-1 text-xs text-red-600">{{ $errors->first('barcode') }}</p> @endif
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-[#6B4F2E]">Tanggal selesai</label>
                        <input type="date" name="finished_date" x-model="f.finished_date" class="field w-full">
                        @if ($m === 'edit') <p class="mt-1 text-xs text-red-600">{{ $errors->first('finished_date') }}</p> @endif
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-[#6B4F2E]">Jam selesai</label>
                        <input type="time" name="finished_time" x-model="f.finished_time" class="field w-full">
                        @if ($m === 'edit') <p class="mt-1 text-xs text-red-600">{{ $errors->first('finished_time') }}</p> @endif
                    </div>
                </div>
                <p class="-mt-2 text-xs text-slate-500">Kosongkan tanggal dan jam selesai kalau barang belum sampai ke customer.</p>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="modal = null" class="btn btn-outline">Batal</button>
                    <button type="submit" class="btn btn-brand" :disabled="editProduct.state !== 'ok'">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal: tandai selesai --}}
    <div x-show="modal === 'finish'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-slate-900/50" @click="modal = null"></div>

        <div class="card relative w-full max-w-md p-6 shadow-xl" x-transition>
            <h2 class="text-xl font-bold text-[#3B2E1A]">Tandai Selesai</h2>
            <p class="mt-1 text-sm font-semibold text-[#946A32]" x-text="label"></p>

            <form method="POST" :action="action" class="mt-5 space-y-4"
                  @keydown.enter="if ($event.target.tagName === 'INPUT') $event.preventDefault()">
                @csrf
                <input type="hidden" name="_method" value="PATCH">
                <input type="hidden" name="_modal" value="finish">
                <input type="hidden" name="_action" :value="action">
                <input type="hidden" name="_label" :value="label">
                <input type="hidden" name="_siblings" :value="siblings">

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-[#6B4F2E]">Tanggal selesai</label>
                        <input type="date" name="finished_date" x-model="f.finished_date" class="field w-full">
                        @if ($m === 'finish') <p class="mt-1 text-xs text-red-600">{{ $errors->first('finished_date') }}</p> @endif
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-[#6B4F2E]">Jam selesai</label>
                        <input type="time" name="finished_time" x-model="f.finished_time" x-ref="finishTime" class="field w-full">
                        @if ($m === 'finish') <p class="mt-1 text-xs text-red-600">{{ $errors->first('finished_time') }}</p> @endif
                    </div>
                </div>
                <p class="-mt-2 text-xs text-slate-500">
                    Terisi menit saat ini. Ubah kalau barang sudah sampai ke customer di jam lain.
                </p>

                <label class="flex items-start gap-2 text-sm text-slate-700" x-show="siblings > 0" x-cloak>
                    <input type="checkbox" name="with_batch" value="1" x-model="f.with_batch" class="mt-0.5 accent-[#946A32]">
                    <span>Selesaikan juga <b x-text="siblings"></b> barang lain dari input yang sama yang belum selesai.</span>
                </label>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="modal = null" class="btn btn-outline">Batal</button>
                    <button type="submit" class="btn btn-green">Tandai Selesai</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection