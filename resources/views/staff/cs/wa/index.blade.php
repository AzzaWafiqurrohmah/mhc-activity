@extends('layouts.app')

@section('title', 'Sales Online')

@section('content')
@php
    $me = auth()->user()->name;
    $rp = fn ($v) => 'Rp ' . number_format($v, 0, ',', '.');
    $n  = fn ($v) => number_format($v, 0, ',', '.');

    $todayTotal = $omsetToday['total'];
    $monthTotal = $omsetMonth['total'];

    // Target = omset bulan lalu. Persen tercapai = omset bulan ini dibanding target.
    $percent = $target > 0 ? (int) floor($monthTotal / $target * 100) : null;
    $over    = $target > 0 && $monthTotal > $target;
    $same    = $target > 0 && $monthTotal === $target;

@endphp

{{-- Satu-satunya tempat lebar kolom daftar diatur: class .wa-cols. Dipakai header dan baris supaya selalu sejajar.
     Urutan: Tanggal | Customer | Alamat | Pengiriman | Barang | Total | Aksi.
     Pengiriman dan Aksi berukuran tetap. Sisanya berbagi lebar sesuai bobot (fr): Barang dan Alamat paling banyak. --}}
<style>
    @media (min-width: 1024px) {
        .wa-cols {
            grid-template-columns: minmax(6.5rem, .7fr) minmax(9rem, 1fr) minmax(10rem, 1.3fr) 7rem
                                   minmax(11rem, 1.6fr) minmax(6.5rem, .8fr) 5rem;
        }
    }
</style>

<div>

    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold tracking-tight text-[#3B2E1A]">Sales Online (WA)</h1>
            <p class="mt-1 text-base font-medium text-[#6B4F2E]">Transaksi online lewat WhatsApp dan omset bulanan seluruh CS.</p>
        </div>
        <a href="{{ route('staff.cs.wa.create') }}" class="btn btn-brand">+ Catat Transaksi</a>
    </div>

    <div x-data="liveTable({
            url: @js(route('staff.cs.wa.index')),
            search: @js($search),
            perPage: @js($perPage),
            filters: { from: @js($filters['from']), to: @js($filters['to']), cs: @js($filters['cs']), type: @js($filters['type']), sort: @js($sort) },
            regions: ['sales-stats', 'sales-list'],
         })">

        {{-- Kartu omset seluruh CS. Tidak ikut filter. --}}
        <div id="sales-stats" :class="loading ? 'opacity-60' : ''"
             class="mb-4 grid gap-3 transition-opacity lg:grid-cols-[1.4fr_1fr_1fr]">

            {{-- Target: kartu utama dengan lingkaran progres --}}
            <div class="card flex items-center gap-5 p-5">
                @if ($target > 0)
                    <div class="relative h-28 w-28 shrink-0">
                        <svg viewBox="0 0 120 120" class="h-full w-full -rotate-90">
                            <circle cx="60" cy="60" r="50" fill="none" stroke="#F3E7C9" stroke-width="12"/>
                            <circle cx="60" cy="60" r="50" fill="none" stroke="currentColor" stroke-width="12"
                                    pathLength="100" stroke-dasharray="{{ min(100, $percent) }} 100"
                                    class="{{ $over ? 'text-emerald-600' : 'text-[var(--brand)]' }}"/>
                        </svg>
                        <div class="absolute inset-0 flex items-center justify-center">
                            <span class="text-2xl font-bold {{ $over ? 'text-emerald-700' : 'text-[#3B2E1A]' }}">{{ $percent }}%</span>
                        </div>
                    </div>

                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-[#6B4F2E]">Target bulan ini</p>
                        <p class="mt-1 text-lg font-bold {{ $over ? 'text-emerald-700' : 'text-[#3B2E1A]' }}">
                            @if ($over)
                                Lebih {{ $rp($monthTotal - $target) }}
                            @elseif ($same)
                                Sama dengan bulan lalu
                            @else
                                Kurang {{ $rp($target - $monthTotal) }}
                            @endif
                        </p>
                        <p class="mt-1 text-xs text-slate-500">Target = omset {{ $lastLabel }}</p>
                        <p class="text-xs font-semibold text-slate-600">{{ $rp($target) }}</p>
                    </div>
                @else
                    <div class="flex h-28 w-28 shrink-0 items-center justify-center rounded-full border-[12px] border-[#F3E7C9]">
                        <span class="text-2xl font-bold text-slate-300">&ndash;</span>
                    </div>

                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-[#6B4F2E]">Target bulan ini</p>
                        <p class="mt-1 text-lg font-bold text-slate-400">Belum ada pembanding</p>
                        <p class="mt-1 text-xs text-slate-500">Belum ada transaksi di {{ $lastLabel }}, jadi target belum bisa dihitung.</p>
                    </div>
                @endif
            </div>

            {{-- Omset hari ini --}}
            <div class="card flex items-center gap-4 p-5">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-[#F7ECD0] text-[#946A32]">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                         stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="4"/>
                        <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-[#6B4F2E]">Omset hari ini</p>
                    <p class="mt-0.5 text-2xl font-bold text-[#3B2E1A]">{{ $rp($todayTotal) }}</p>
                    <p class="text-xs text-slate-500">{{ $n($omsetToday['count']) }} transaksi, seluruh CS</p>
                </div>
            </div>

            {{-- Omset bulan ini --}}
            <div class="card flex items-center gap-4 p-5">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-[#F7ECD0] text-[#946A32]">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                         stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="5" width="18" height="16" rx="2"/>
                        <path d="M3 10h18M8 3v4M16 3v4"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-[#6B4F2E]">Omset bulan ini</p>
                    <p class="mt-0.5 text-2xl font-bold text-[#3B2E1A]">{{ $rp($monthTotal) }}</p>
                    <p class="text-xs text-slate-500">{{ $n($omsetMonth['count']) }} transaksi, {{ $monthLabel }}</p>
                </div>
            </div>
        </div>

        <div class="card mb-4 p-4">
            <div class="flex flex-wrap items-center gap-3">
                <div class="relative min-w-[16rem] flex-1">
                    <svg class="pointer-events-none absolute left-3.5 top-1/2 h-[18px] w-[18px] -translate-y-1/2 text-slate-400"
                         viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                        <circle cx="9" cy="9" r="6"/><path d="M14 14l4 4"/>
                    </svg>
                    <input type="text" x-model="search" @input.debounce.300ms="load()" autocomplete="off"
                           placeholder="Cari no struk, nama, no HP, alamat, kelurahan, kecamatan, keterangan, barang, atau penginput..."
                           class="field w-full text-base" style="padding-left: 2.6rem">
                </div>

                <a :href="exportUrl(@js(route('staff.cs.wa.export')))"
                   @click.prevent="exportFile(@js(route('staff.cs.wa.export')))"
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
                            :class="filters.from === @js($monthStart) && filters.to === @js($monthEnd) ? 'btn-brand' : 'btn-outline'"
                            @click="if (filters.from === @js($monthStart) && filters.to === @js($monthEnd)) { filters.from = ''; filters.to = ''; } else { filters.from = @js($monthStart); filters.to = @js($monthEnd); } load()">
                        Bulan ini
                    </button>

                    <button type="button" class="btn btn-sm"
                            :class="filters.cs === @js($me) ? 'btn-brand' : 'btn-outline'"
                            @click="filters.cs = filters.cs === @js($me) ? '' : @js($me); load()">
                        Input saya
                    </button>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <select x-model="filters.cs" @change="load()" class="field">
                        <option value="">Semua CS</option>
                        @foreach ($csNames as $name)
                            <option value="{{ $name }}">{{ $name }}</option>
                        @endforeach
                    </select>

                    <select x-model="filters.type" @change="load()" class="field">
                        <option value="">Semua keterangan</option>
                        @foreach ($deliveryTypes as $type)
                            <option value="{{ $type }}">{{ $type }}</option>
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
            {{-- Pembungkus ini yang diganti liveTable saat cari, filter, atau halaman berubah. Harus melingkupi ringkasan, header, baris, dan footer. --}}
            <div id="sales-list" @click="onPageClick($event)" :class="loading ? 'opacity-60' : ''" class="transition-opacity">

                {{-- Ringkasan mengikuti cari dan filter, sama dengan isi ekspor --}}
                <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-1 border-b border-[#EFE2C2] bg-white px-5 py-3">
                    <p class="text-sm font-semibold text-[#6B4F2E]">Total Transaksi</p>
                    <p class="text-sm text-slate-600">
                        <span class="text-lg font-bold text-[#3B2E1A]">{{ $rp($filteredTotal) }}</span>
                        <span class="mx-1.5 text-slate-300">|</span>
                        {{ $n($filteredCount) }} transaksi
                    </p>
                </div>

                <div class="hidden items-center gap-x-4 border-b border-[#E2C47F] bg-[#F7ECD0] px-5 py-3 text-[13px] font-semibold
                            text-[#6B4F2E] lg:grid wa-cols">
                    <button type="button" class="flex items-center gap-1 whitespace-nowrap text-left font-semibold hover:text-[#3B2E1A]"
                            title="Klik untuk membalik urutan"
                            @click="filters.sort = filters.sort === 'newest' ? 'oldest' : 'newest'; load()">
                        Tanggal
                        <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2.2"
                             stroke-linecap="round" stroke-linejoin="round">
                            @if ($sort === 'newest') <path d="M5 8l5 5 5-5"/> @else <path d="M5 12l5-5 5 5"/> @endif
                        </svg>
                    </button>

                    <span>Customer</span>
                    <span>Alamat</span>
                    <span>Pengiriman</span>
                    <span>Barang</span>
                    <span class="text-center">Total</span>
                    <span class="text-center">Aksi</span>
                </div>

                <div class="divide-y divide-[#EFE2C2]">
                    @forelse ($sales as $sale)
                        <div class="grid items-start gap-x-4 gap-y-2 px-5 py-4 transition hover:bg-[#FFF8E6] wa-cols">

                            <div class="min-w-0 text-[15px]">
                                <p class="font-semibold text-slate-800">{{ $sale->sold_on->format('d/m/Y') }}</p>
                            </div>

                            <div class="min-w-0 text-[15px]">
                                <p class="font-semibold leading-snug text-[#3B2E1A]">{{ $sale->customer_name }}</p>
                                <p class="mt-0.5 text-[13px] text-slate-600">{{ $sale->customer_phone }}</p>
                            </div>

                            {{-- Alamat: kolom sendiri, jadi tinggi baris tidak bergantung pada ada atau tidaknya alamat --}}
                            <div class="min-w-0">
                                @if ($sale->customer_address)
                                    <p class="line-clamp-2 break-words text-[14px] text-slate-700">{{ $sale->customer_address }}</p>
                                @else
                                    <p class="text-[14px] text-slate-400">-</p>
                                @endif
                                @if ($sale->kelurahan || $sale->kecamatan)
                                    <p class="mt-0.5 break-words text-[12px] text-slate-500">
                                        Kel. {{ $sale->kelurahan ?: '-' }} &middot; Kec. {{ $sale->kecamatan ?: '-' }}
                                    </p>
                                @endif
                            </div>

                            {{-- Pengiriman: hanya jenisnya. Lebar label sama untuk semua jenis. --}}
                            <div class="min-w-0">
                                @if ($sale->delivery_type)
                                    <span class="badge {{ $sale->delivery_type === config('online_sales.delivery') ? 'badge-amber' : 'badge-green' }}"
                                          style="width: 7rem; text-align: center">{{ $sale->delivery_type }}</span>
                                @endif
                            </div>

                            {{-- Barang: paling banyak DUA baris. Tiap barang satu baris (nama panjang dipotong "...", nama lengkap muncul saat kursor diarahkan).
                                 Kalau lebih dari 2 barang, tombol "+N lagi" ada di ujung baris kedua dan membuka sisanya di tempat. --}}
                            <div class="min-w-0 text-[14px] text-slate-700" x-data="{ more: false }">
                                @foreach ($sale->items as $item)
                                    <p class="flex items-baseline gap-1.5 leading-snug" @if ($loop->index >= 2) x-show="more" x-cloak @endif>
                                        <span class="shrink-0 font-semibold text-[#3B2E1A]">{{ $item->quantity }}&times;</span>
                                        <span class="min-w-0 truncate" title="{{ $item->product_name }}">{{ $item->product_name }}</span>
                                        @if ($loop->index === 1 && $sale->items->count() > 2)
                                            <button type="button" @click="more = !more" title="Tampilkan atau sembunyikan barang lainnya"
                                                    class="badge badge-gray shrink-0 cursor-pointer"
                                                    style="padding: .05rem .45rem; font-size: .75rem"
                                                    x-text="more ? 'tutup' : '+{{ $sale->items->count() - 2 }} lagi'"></button>
                                        @endif
                                    </p>
                                @endforeach
                            </div>

                            <p class="whitespace-nowrap text-[15px] font-bold text-[#3B2E1A] lg:text-center">{{ $rp($sale->total) }}</p>

                            <div class="w-24 lg:w-full">
                                <a href="{{ route('staff.cs.wa.edit', $sale) }}" class="btn btn-outline btn-sm w-full text-center">Edit</a>
                            </div>
                        </div>
                    @empty
                        <div class="px-5 py-14 text-center text-base text-slate-500">
                            Tidak ada transaksi yang cocok dengan pencarian atau filter ini.
                        </div>
                    @endforelse
                </div>

                <div class="flex flex-col gap-3 border-t border-[#EFE2C2] bg-[#FBF3E0] px-5 py-3 text-sm text-[#6B4F2E]
                            sm:flex-row sm:items-center sm:justify-between">
                    <p data-total="{{ $sales->total() }}" class="font-medium">Menampilkan {{ $sales->count() }} dari {{ $sales->total() }} data</p>
                    <div class="flex flex-wrap items-center gap-4">
                        <label class="flex items-center gap-2 font-medium">
                            Tampilkan
                            <select x-model="perPage" @change="load()" class="field py-1.5">
                                @foreach ($perPageOptions as $option)
                                    <option value="{{ $option }}" @selected($perPage === $option)>{{ $option }}</option>
                                @endforeach
                            </select>
                        </label>
                        {{ $sales->links('pagination.compact') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection