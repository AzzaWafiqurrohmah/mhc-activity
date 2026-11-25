@extends('layouts.app')

@section('title', $sale ? 'Edit Transaksi' : 'Catat Transaksi')

@section('content')
@php
    $isEdit = $sale !== null;

    // Isi awal barang: dari input lama kalau validasi gagal, dari transaksi kalau edit, kosong kalau baru
    if (old('items') !== null) {
        $initialItems = collect(old('items'))->map(fn ($i) => [
            'code' => $i['barcode'] ?? '', 'name' => '', 'state' => 'loading',
            'quantity' => (string) ($i['quantity'] ?? '1'), 'price' => (string) ($i['price'] ?? ''),
        ]);
    } elseif ($isEdit) {
        $initialItems = $sale->items->map(fn ($i) => [
            'code' => $i->product_barcode, 'name' => $i->product_name, 'state' => 'ok',
            'quantity' => (string) $i->quantity, 'price' => (string) $i->price,
        ]);
    } else {
        $initialItems = collect();
    }
    $initialItems = $initialItems->values();

    $initialSum   = $initialItems->sum(fn ($i) => (int) $i['price']);
    $initialTotal = (string) old('total', $isEdit ? $sale->total : '');
    $touched      = $initialTotal !== '' && (int) $initialTotal !== $initialSum;
    $backUrl      = old('_return', $returnUrl);
@endphp

<div
    x-data="{
        productUrl: @js(route('staff.cs.wa.products.lookup')),
        memberUrl: @js(route('staff.cs.wa.members.lookup')),
        deliveryTypes: @js($deliveryTypes),
        pickupTypes: @js($pickupTypes),
        memberNo: '',
        memberState: null,
        entry: '',
        items: @js($initialItems),
        totalTouched: {{ $touched ? 'true' : 'false' }},
        f: {
            sold_on:          @js(old('sold_on', $isEdit ? $sale->sold_on->format('Y-m-d') : '')),
            receipt_no:       @js(old('receipt_no', $isEdit ? $sale->receipt_no : '')),
            customer_name:    @js(old('customer_name', $isEdit ? $sale->customer_name : '')),
            customer_phone:   @js(old('customer_phone', $isEdit ? $sale->customer_phone : '')),
            delivery_type:    @js(old('delivery_type', $isEdit ? ($sale->delivery_type ?? '') : '')),
            customer_address: @js(old('customer_address', $isEdit ? ($sale->customer_address ?? '') : '')),
            kelurahan:        @js(old('kelurahan', $isEdit ? ($sale->kelurahan ?? '') : '')),
            kecamatan:        @js(old('kecamatan', $isEdit ? ($sale->kecamatan ?? '') : '')),
            total:            @js($initialTotal),
        },

        init() {
            if (this.f.sold_on === '') this.f.sold_on = this.todayLocal();
            this.items.forEach(i => { if (i.state === 'loading') this.checkItem(i); });
            this.$nextTick(() => this.$refs.first.focus());
        },
        todayLocal() {
            const d = new Date(), p = n => String(n).padStart(2, '0');
            return d.getFullYear() + '-' + p(d.getMonth() + 1) + '-' + p(d.getDate());
        },
        money(v) { return 'Rp ' + Number(v).toLocaleString('id-ID'); },
        get sum() { return this.items.reduce((t, i) => t + (parseInt(i.price) || 0), 0); },
        get qtyTotal() { return this.items.reduce((t, i) => t + (parseInt(i.quantity) || 0), 0); },
        get locked() { return this.memberState === 'found'; },
        get isPickup() { return this.pickupTypes.includes(this.f.delivery_type); },
        get canSave() { return this.items.length > 0 && this.items.every(i => i.state === 'ok'); },

        pick(type) {
            const wasPickup = this.isPickup;
            this.f.delivery_type = type;

            // Amsen diisi server saat menyimpan. Kalau kembali ke Antar, kosongkan supaya diisi ulang.
            if (wasPickup && !this.isPickup) {
                this.f.customer_address = '';
                this.f.kelurahan = '';
                this.f.kecamatan = '';
            }
        },
        recalcTotal() {
            this.totalTouched = false;
            this.f.total = this.sum > 0 ? String(this.sum) : '';
        },

        async lookupMember() {
            const no = this.memberNo.trim();
            const wasFound = this.memberState === 'found';

            if (no === '') {
                this.memberState = null;
                if (wasFound) { this.f.customer_name = ''; this.f.customer_phone = ''; }
                return;
            }

            this.memberState = 'loading';
            try {
                const res = await fetch(this.memberUrl + '?no=' + encodeURIComponent(no), {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                });
                const data = await res.json();

                if (data.found) {
                    this.f.customer_name = data.name;
                    this.f.customer_phone = data.phone ?? '';
                    this.memberState = 'found';
                } else {
                    this.memberState = 'missing';
                    if (wasFound) { this.f.customer_name = ''; this.f.customer_phone = ''; }
                }
            } catch (e) {
                console.error(e);
                this.memberState = null;
            }
        },
        async checkItem(item) {
            try {
                const res = await fetch(this.productUrl + '?barcode=' + encodeURIComponent(item.code), {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                });
                const data = await res.json();
                item.state = data.found ? 'ok' : 'missing';
                item.name = data.name ?? '';
            } catch (e) {
                console.error(e);
                item.state = 'missing';
            }
        },
        addItem() {
            const code = this.entry.trim();
            if (code === '') return;

            this.items.push({ code, name: '', state: 'loading', quantity: '1', price: '' });
            this.entry = '';
            this.checkItem(this.items[this.items.length - 1]);

            this.$nextTick(() => {
                const qty = this.$root.querySelectorAll('[data-qty]');
                const last = qty[qty.length - 1];
                if (last) { last.focus(); last.select(); }
            });
        },
    }"
>

    {{-- Judul --}}
    <div class="mb-6">
        <a href="{{ $backUrl }}" class="text-sm font-semibold text-[#946A32] hover:underline">&larr; Kembali ke daftar</a>
        <h1 class="mt-1 text-3xl font-bold tracking-tight text-[#3B2E1A]">{{ $isEdit ? 'Edit Transaksi' : 'Catat Transaksi' }}</h1>
        <p class="mt-1 text-base font-medium text-[#6B4F2E]">
            @if ($isEdit)
                No struk {{ $sale->receipt_no }}.
            @else
                Isi dari atas ke bawah. Nama CS terisi otomatis dari akun yang sedang login.
            @endif
        </p>
    </div>

    {{-- Enter tidak boleh mengirim form sebelum waktunya --}}
    <form method="POST" action="{{ $isEdit ? route('staff.cs.wa.update', $sale) : route('staff.cs.wa.store') }}"
          @keydown.enter="if ($event.target.tagName === 'INPUT') $event.preventDefault()">
        @csrf
        @if ($isEdit) @method('PUT') @endif
        <input type="hidden" name="_return" value="{{ $backUrl }}">

        <div class="flex flex-col gap-6 lg:flex-row lg:items-start">

            {{-- Kolom isian --}}
            <div class="min-w-0 flex-1 space-y-5">

                {{-- 1. Transaksi dan customer --}}
                <section class="card space-y-5 p-6">
                    <div class="flex items-center gap-3">
                        <span aria-hidden="true" class="flex h-[30px] w-[30px] items-center justify-center rounded-full bg-[#946A32] text-[15px] font-bold text-white">1</span>
                        <div>
                            <h2 class="text-[17px] font-bold text-[#3B2E1A]">Transaksi dan customer</h2>
                            <p class="mt-0.5 text-[13px] text-slate-500">Punya no member? Isi dulu, nama dan no HP terisi otomatis.</p>
                        </div>
                    </div>

                    <div class="grid gap-x-5 gap-y-4 sm:grid-cols-3">
                        <div>
                            <label class="mb-1.5 block text-[13px] font-semibold text-[#6B4F2E]">Tanggal</label>
                            <input type="date" name="sold_on" x-model="f.sold_on" class="field h-[42px] w-full">
                            <p class="mt-1 text-xs text-red-600">{{ $errors->first('sold_on') }}</p>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-[13px] font-semibold text-[#6B4F2E]">No struk</label>
                            <input type="text" name="receipt_no" x-model="f.receipt_no" x-ref="first"
                                   class="field h-[42px] w-full font-mono" autocomplete="off">
                            <p class="mt-1 text-xs text-red-600">{{ $errors->first('receipt_no') }}</p>
                        </div>

                        {{-- No member hanya alat bantu: tidak punya atribut name, jadi tidak pernah dikirim atau disimpan --}}
                        <div class="min-w-0">
                            <div class="mb-1.5 flex min-w-0 items-center justify-between gap-2">
                                <label class="whitespace-nowrap text-[13px] font-semibold text-[#6B4F2E]">
                                    No member <span class="font-normal text-slate-500">(opsional)</span>
                                </label>
                                <span x-show="memberState === 'loading'" x-cloak class="text-xs text-slate-500">Mencari...</span>
                                <span x-show="memberState === 'found'" x-cloak
                                      class="min-w-0 truncate rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-800">
                                    &#10003; <span x-text="f.customer_name"></span>
                                </span>
                                <span x-show="memberState === 'missing'" x-cloak
                                      class="rounded-full bg-red-100 px-2 py-0.5 text-xs font-semibold text-red-700">Tidak ditemukan</span>
                            </div>
                            <input type="text" x-model="memberNo" @input.debounce.400ms="lookupMember()"
                                   @keydown.enter="lookupMember(); $refs.name.focus()"
                                   class="field h-[42px] w-full font-mono" autocomplete="off">
                        </div>
                    </div>

                    <div class="grid gap-x-5 gap-y-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-[13px] font-semibold text-[#6B4F2E]">Nama customer</label>
                            <input type="text" name="customer_name" x-model="f.customer_name" x-ref="name"
                                   :readonly="locked" :style="locked ? 'background: #F5F1E6; color: #6F6455' : ''"
                                   class="field h-[42px] w-full" autocomplete="off">
                            <p class="mt-1 text-xs text-red-600">{{ $errors->first('customer_name') }}</p>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-[13px] font-semibold text-[#6B4F2E]">No HP</label>
                            <input type="text" name="customer_phone" x-model="f.customer_phone" inputmode="tel"
                                   :readonly="locked" :style="locked ? 'background: #F5F1E6; color: #6F6455' : ''"
                                   class="field h-[42px] w-full" autocomplete="off">
                            <p class="mt-1 text-xs text-red-600">{{ $errors->first('customer_phone') }}</p>
                        </div>
                    </div>

                    <p x-show="locked" x-cloak class="-mt-2 text-xs text-slate-500">
                        Terkunci dari data member. Untuk mengetik manual, kosongkan no member.
                    </p>
                </section>

                {{-- 2. Pengiriman --}}
                <section class="card space-y-5 p-6">
                    <div class="flex items-center gap-3">
                        <span aria-hidden="true" class="flex h-[30px] w-[30px] items-center justify-center rounded-full bg-[#946A32] text-[15px] font-bold text-white">2</span>
                        <div>
                            <h2 class="text-[17px] font-bold text-[#3B2E1A]">Pengiriman</h2>
                            <p class="mt-0.5 text-[13px] text-slate-500">Pilih salah satu. Amsen tidak perlu alamat.</p>
                        </div>
                    </div>

                    <div>
                        <div class="grid gap-3 sm:grid-cols-3">
                            <template x-for="t in deliveryTypes" :key="t">
                                <button type="button" @click="pick(t)" :aria-pressed="f.delivery_type === t"
                                        class="flex cursor-pointer items-center gap-3 rounded-md border-2 px-4 py-3.5 text-left"
                                        :class="f.delivery_type === t
                                                ? 'border-[#946A32] bg-[#FBF3E0]'
                                                : 'border-[#E5DCC4] bg-white hover:bg-[#FFFBF0]'">
                                    <span aria-hidden="true"
                                          class="flex h-[38px] w-[38px] shrink-0 items-center justify-center rounded-full"
                                          :class="f.delivery_type === t ? 'bg-[#946A32] text-white' : 'bg-[#F3E7C9] text-[#6B4F2E]'">
                                        {{-- Ikon toko untuk Amsen, ikon truk untuk Antar --}}
                                        <svg x-show="pickupTypes.includes(t)" x-cloak class="h-5 w-5" viewBox="0 0 24 24" fill="none"
                                             stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M4 9l1.5-5h13L20 9M4 9v11h16V9M4 9h16M10 20v-6h4v6"/>
                                        </svg>
                                        <svg x-show="!pickupTypes.includes(t)" class="h-5 w-5" viewBox="0 0 24 24" fill="none"
                                             stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M2 6h11v10H2zM13 9h4l3 3v4h-7M6 19a1.5 1.5 0 100-3 1.5 1.5 0 000 3zM17 19a1.5 1.5 0 100-3 1.5 1.5 0 000 3z"/>
                                        </svg>
                                    </span>
                                    <span class="block min-w-0">
                                        <span class="block text-[15px] font-bold text-[#3B2E1A]" x-text="t"></span>
                                        <span class="mt-0.5 block text-xs text-[#6B4F2E]"
                                              x-text="pickupTypes.includes(t) ? 'Ambil di toko' : 'Kirim ke alamat customer'"></span>
                                    </span>
                                </button>
                            </template>
                        </div>
                        <input type="hidden" name="delivery_type" :value="f.delivery_type">
                        <p class="mt-1 text-xs text-red-600">{{ $errors->first('delivery_type') }}</p>
                    </div>

                    {{-- Amsen: alamat menciut, diisi server saat menyimpan --}}
                    <div x-show="isPickup" x-cloak
                         class="flex items-center gap-2.5 rounded-md border border-dashed border-[#E2C47F] bg-[#FBF3E0] px-4 py-3 text-sm text-[#6B4F2E]">
                        <svg class="h-[18px] w-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                             stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M4 9l1.5-5h13L20 9M4 9v11h16V9M4 9h16M10 20v-6h4v6"/>
                        </svg>
                        Ambil di toko, alamat terisi otomatis
                    </div>

                    <div x-show="!isPickup" class="space-y-5">
                        <div>
                            <label class="mb-1.5 block text-[13px] font-semibold text-[#6B4F2E]">Alamat</label>
                            <textarea name="customer_address" x-model="f.customer_address" rows="2"
                                      class="field w-full resize-y leading-normal"></textarea>
                            <p class="mt-1 text-xs text-red-600">{{ $errors->first('customer_address') }}</p>
                        </div>

                        <div class="grid gap-x-5 gap-y-4 sm:grid-cols-2">
                            <div>
                                <label class="mb-1.5 block text-[13px] font-semibold text-[#6B4F2E]">Kelurahan</label>
                                <input type="text" name="kelurahan" x-model="f.kelurahan" list="kelurahan-list"
                                       class="field h-[42px] w-full" autocomplete="off">
                                <p class="mt-1 text-xs text-red-600">{{ $errors->first('kelurahan') }}</p>
                            </div>
                            <div>
                                <label class="mb-1.5 block text-[13px] font-semibold text-[#6B4F2E]">Kecamatan</label>
                                <input type="text" name="kecamatan" x-model="f.kecamatan" list="kecamatan-list"
                                       class="field h-[42px] w-full" autocomplete="off">
                                <p class="mt-1 text-xs text-red-600">{{ $errors->first('kecamatan') }}</p>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- 3. Barang --}}
                <section class="card space-y-5 p-6">
                    <div class="flex items-center gap-3">
                        <span aria-hidden="true" class="flex h-[30px] w-[30px] items-center justify-center rounded-full bg-[#946A32] text-[15px] font-bold text-white">3</span>
                        <div>
                            <h2 class="text-[17px] font-bold text-[#3B2E1A]">Barang</h2>
                            <p class="mt-0.5 text-[13px] text-slate-500">Masukkan barcode satu per satu. Harga diisi untuk seluruh item barang itu (sudah dikali item).</p>
                        </div>
                    </div>

                    <div class="flex gap-2.5">
                        <div class="relative min-w-0 flex-1">
                            <svg class="pointer-events-none absolute left-3.5 top-1/2 h-[22px] w-[22px] -translate-y-1/2 text-[#6B4F2E]"
                                 viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                                <path d="M4 6v12M7 6v12M11 6v12M14 6v12M18 6v12M20 6v12"/>
                            </svg>
                            <input type="text" x-model="entry" x-ref="entry" @keydown.enter.prevent="addItem()"
                                   placeholder="ketik barcode, lalu Enter" autocomplete="off"
                                   class="field h-[50px] w-full font-mono"
                                   style="padding-left: 3rem; border: 2px solid #D9B45F; background: #FFFBF0; font-size: 1rem">
                        </div>
                        <button type="button" @click="addItem()" class="btn btn-gold h-[50px] shrink-0"
                                style="padding-left: 1.5rem; padding-right: 1.5rem">Tambah</button>
                    </div>

                    <div>
                        <template x-for="(item, i) in items" :key="i">
                            <div class="flex flex-wrap items-center gap-x-3.5 gap-y-2 border-t border-[#F0E6CC] py-3.5 sm:flex-nowrap"
                                 :class="item.state === 'missing' ? 'bg-red-50' : ''">

                                <span class="flex h-[26px] w-[26px] shrink-0 items-center justify-center rounded-full bg-[#F3E7C9] text-[13px] font-bold text-[#6B4F2E]"
                                      aria-hidden="true" x-text="i + 1"></span>

                                <div class="min-w-0 flex-1 basis-48">
                                    <p x-show="item.state === 'loading'" class="text-[15px] text-slate-500">Mencari...</p>
                                    <p x-show="item.state === 'ok'" class="text-[15px] font-semibold text-[#3B2E1A]" x-text="item.name"></p>
                                    <p x-show="item.state === 'missing'" class="text-sm font-semibold text-red-700">
                                        Barcode belum terdaftar. Hubungi admin untuk menambahkannya.
                                    </p>
                                    <p class="mt-0.5 break-all font-mono text-xs text-slate-500" x-text="item.code"></p>
                                </div>

                                <div class="w-[84px] shrink-0">
                                    <label class="mb-1 block text-xs font-semibold text-[#6B4F2E]">Qty</label>
                                    <input type="number" min="1" step="1" data-qty
                                           :name="'items[' + i + '][quantity]'" x-model="item.quantity"
                                           @keydown.enter="$event.target.closest('.flex-wrap').querySelector('[data-price]').focus()"
                                           class="field h-[38px] w-full text-right">
                                </div>

                                <div class="w-[170px] shrink-0">
                                    <label class="mb-1 block text-xs font-semibold text-[#6B4F2E]">Harga (Rp)</label>
                                    <input type="text" inputmode="numeric" data-price
                                           :name="'items[' + i + '][price]'" x-model="item.price"
                                           @input="item.price = item.price.replace(/\D/g, '')"
                                           @keydown.enter="$refs.entry.focus()"
                                           class="field h-[38px] w-full text-right font-semibold" autocomplete="off">
                                </div>

                                <button type="button" @click="items.splice(i, 1)" aria-label="Hapus barang"
                                        class="mt-[18px] flex h-9 w-9 shrink-0 cursor-pointer items-center justify-center rounded-md text-slate-500 hover:bg-red-50 hover:text-red-600">
                                    <svg class="h-4 w-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8"
                                         stroke-linecap="round" aria-hidden="true"><path d="M3 3l10 10M13 3L3 13"/></svg>
                                </button>

                                <input type="hidden" :name="'items[' + i + '][barcode]'" :value="item.code">
                            </div>
                        </template>

                        <div x-show="items.length === 0"
                             class="rounded-md border border-dashed border-[#E2C47F] px-5 py-10 text-center text-sm text-slate-400">
                            Belum ada barang. Scan atau ketik barcode di atas, lalu Enter.
                        </div>
                    </div>

                    @foreach ($errors->keys() as $key)
                        @if (str_starts_with($key, 'items'))
                            <p class="text-xs text-red-600">{{ $errors->first($key) }}</p>
                        @endif
                    @endforeach
                </section>
            </div>

            {{-- Ringkasan: menempel saat halaman digulir --}}
            <aside class="card w-full space-y-5 p-6 lg:sticky lg:top-4 lg:w-[360px] lg:shrink-0"
                   style="box-shadow: 0 4px 18px rgba(120, 90, 40, .14)">
                <h2 class="text-[17px] font-bold text-[#3B2E1A]">Ringkasan</h2>

                <dl class="space-y-2.5 text-sm">
                    <div class="flex justify-between gap-3">
                        <dt class="text-slate-500">Pengiriman</dt>
                        <dd class="font-semibold text-[#3B2E1A]" x-text="f.delivery_type || 'Belum dipilih'"></dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-slate-500">Barang</dt>
                        <dd class="font-semibold text-[#3B2E1A]"><span x-text="items.length"></span> jenis, <span x-text="qtyTotal"></span> qty</dd>
                    </div>
                    <div class="flex justify-between gap-3 border-t border-dashed border-[#D8C79F] pt-2.5">
                        <dt class="text-slate-500">Jumlah harga barang</dt>
                        <dd class="font-semibold text-[#3B2E1A]" x-text="money(sum)"></dd>
                    </div>
                </dl>

                {{-- Total akhir: otomatis dari jumlah harga barang, tetap bisa diubah (misalnya karena diskon) --}}
                <div>
                    <div class="mb-1.5 flex items-baseline justify-between gap-2">
                        <label class="text-[13px] font-semibold text-[#6B4F2E]">Total akhir (Rp)</label>
                        <button type="button" x-show="totalTouched" x-cloak @click="recalcTotal()"
                                class="cursor-pointer text-xs font-semibold text-[#946A32] underline">Hitung ulang dari barang</button>
                    </div>
                    <input type="text" name="total" x-model="f.total" inputmode="numeric"
                           x-effect="if (!totalTouched) f.total = sum > 0 ? String(sum) : ''"
                           @input="totalTouched = true; f.total = f.total.replace(/\D/g, '')"
                           class="field h-14 w-full text-right font-bold"
                           style="border: 2px solid #946A32; background: #FFFBF0; font-size: 1.625rem; padding-left: .875rem; padding-right: .875rem"
                           autocomplete="off">
                    <p class="mt-1.5 text-xs text-slate-500">Otomatis dari jumlah harga barang. Ubah kalau ada diskon di luar hitungan.</p>
                    <p class="mt-1 text-xs text-red-600">{{ $errors->first('total') }}</p>
                </div>

                <div class="space-y-2.5">
                    <button type="submit" class="btn btn-brand h-[52px] w-full disabled:pointer-events-none disabled:opacity-50"
                            style="font-size: 1rem" :disabled="!canSave">Simpan</button>
                    @unless ($isEdit)
                        <button type="submit" name="_again" value="1" class="btn btn-gold h-12 w-full disabled:pointer-events-none disabled:opacity-50" :disabled="!canSave">
                            Simpan &amp; catat lagi
                        </button>
                    @endunless
                    <a href="{{ $backUrl }}" class="block py-2 text-center text-sm font-semibold text-slate-600 hover:text-[#3B2E1A]">Batal</a>
                </div>
            </aside>
        </div>
    </form>

    {{-- Saran otomatis untuk kelurahan dan kecamatan --}}
    <datalist id="kecamatan-list">
        @foreach ($kecamatans as $name) <option value="{{ $name }}"></option> @endforeach
    </datalist>
    <datalist id="kelurahan-list">
        @foreach ($kelurahans as $name) <option value="{{ $name }}"></option> @endforeach
    </datalist>
</div>
@endsection