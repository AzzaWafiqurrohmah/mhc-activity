@extends('layouts.app')

@section('title', 'Waktu Layanan')

@section('content')
@php
    $fmt       = fn ($v) => \App\Models\ServiceJob::formatDuration((int) $v);
    $paginated = $rows instanceof \Illuminate\Pagination\LengthAwarePaginator;
    $hints = [
        'hour'     => 'Jam berapa layanan paling lambat.',
        'day'      => 'Hari mana yang paling lambat.',
        'division' => 'Diurutkan dari yang paling lama. Bandingkan dengan target atau periode sebelumnya, bukan antar divisi.',
        'product'  => 'Diurutkan dari yang paling lama. Barang dengan jumlah 1 bisa menyesatkan.',
    ];
@endphp

<div class="mb-6">
    <h1 class="text-3xl font-bold tracking-tight text-[#3B2E1A]">Waktu Layanan</h1>
    <p class="mt-1 text-base font-medium text-[#6B4F2E]">Analisis kecepatan layanan. Hanya layanan yang sudah selesai yang dihitung.</p>
</div>

@include('staff.cs.service._tabs')

<div x-data="liveTable({
        url: @js(route('staff.cs.service.analysis')),
        search: @js($search),
        perPage: @js($perPage),
        filters: { view: @js($filters['view']), from: @js($filters['from']), to: @js($filters['to']), division: @js($filters['division']) },
        regions: ['analysis-area'],
     })">

    <div class="card mb-4 p-4">
        <div class="flex flex-wrap items-center gap-2">
            <span class="mr-1 text-sm font-semibold text-[#6B4F2E]">Periode:</span>

            <button type="button" class="btn btn-sm"
                    :class="filters.from === @js($today) && filters.to === @js($today) ? 'btn-brand' : 'btn-outline'"
                    @click="filters.from = @js($today); filters.to = @js($today); load()">Hari ini</button>

            <button type="button" class="btn btn-sm"
                    :class="filters.from === @js($weekAgo) && filters.to === @js($today) ? 'btn-brand' : 'btn-outline'"
                    @click="filters.from = @js($weekAgo); filters.to = @js($today); load()">7 hari</button>

            <button type="button" class="btn btn-sm"
                    :class="filters.from === @js($monthAgo) && filters.to === @js($today) ? 'btn-brand' : 'btn-outline'"
                    @click="filters.from = @js($monthAgo); filters.to = @js($today); load()">30 hari</button>
        </div>

        <div class="mt-3 flex flex-wrap items-center gap-2">
            <select x-model="filters.division" @change="load()" class="field">
                <option value="">Semua divisi</option>
                <option value="none">Tanpa divisi</option>
                @foreach ($divisions as $division)
                    <option value="{{ $division->id }}">{{ $division->name }}</option>
                @endforeach
            </select>

            <div class="flex items-center gap-2 text-sm text-slate-500">
                <input type="date" x-model="filters.from" @change="load()" class="field py-2">
                <span>s/d</span>
                <input type="date" x-model="filters.to" @change="load()" class="field py-2">
            </div>

            <button type="button" class="btn btn-outline"
                    @click="search = ''; Object.keys(filters).forEach(k => filters[k] = (k === 'view' ? 'hour' : '')); load()">Reset</button>
        </div>
    </div>

    <div class="mb-4 flex flex-wrap items-center gap-2">
        @foreach (['hour' => 'Per jam', 'day' => 'Per hari', 'division' => 'Per divisi', 'product' => 'Per barang'] as $key => $label)
            <button type="button" class="btn btn-sm"
                    :class="filters.view === '{{ $key }}' ? 'btn-brand' : 'btn-outline'"
                    @click="filters.view = '{{ $key }}'; search = ''; load()">{{ $label }}</button>
        @endforeach

        <div class="relative ml-2 min-w-[14rem] max-w-sm flex-1" x-show="filters.view === 'product'" x-cloak>
            <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
                 viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                <circle cx="9" cy="9" r="6"/><path d="M14 14l4 4"/>
            </svg>
            <input type="text" x-model="search" @input.debounce.300ms="load()" autocomplete="off"
                   placeholder="Cari nama atau barcode barang..." class="field w-full !pl-9">
        </div>
    </div>

    <div id="analysis-area" @click="onPageClick($event)" :class="loading ? 'opacity-60' : ''" class="transition-opacity">

        @include('staff.cs.service._stats', ['statsId' => 'analysis-stats'])

        <div class="card overflow-hidden">
            <div class="border-b border-[#E2C47F] bg-[#FBF3E0] px-5 py-3 text-sm text-[#6B4F2E]">
                {{ $hints[$view] }} Klik angka <b>Tercepat</b> atau <b>Terlama</b> untuk melihat layanannya.
            </div>

            <div class="hidden gap-4 border-b border-[#E2C47F] bg-[#F7ECD0] px-5 py-3 text-[13px] font-semibold
                        text-[#6B4F2E] lg:grid lg:grid-cols-[2fr_0.8fr_1fr_1fr_1fr_6rem]">
                <span>{{ $viewTitle }}</span><span>Jumlah</span><span>Rata-rata</span><span>Tercepat</span><span>Terlama</span><span></span>
            </div>

            <div class="divide-y divide-[#EFE2C2]">
                @forelse ($rows as $row)
                    <div class="grid items-center gap-x-4 gap-y-1 px-5 py-3 transition hover:bg-[#FFF8E6]
                                lg:grid-cols-[2fr_0.8fr_1fr_1fr_1fr_6rem]">
                        <div class="min-w-0">
                            <p class="truncate text-[15px] font-semibold text-[#3B2E1A]">{{ $row->label }}</p>
                            @if ($row->sub) <p class="font-mono text-[13px] text-slate-500">{{ $row->sub }}</p> @endif
                        </div>

                        <p class="text-[15px] text-slate-800">{{ number_format($row->jobs, 0, ',', '.') }}</p>

                        <p class="text-[15px] font-semibold text-[#3B2E1A]">{{ $fmt($row->avg_s) }}</p>

                        <a href="{{ route('staff.cs.service.index', $row->params + ['sort' => 'shortest']) }}"
                           class="text-[15px] font-medium text-emerald-700 underline decoration-dotted underline-offset-2 hover:text-emerald-900">
                            {{ $fmt($row->min_s) }}
                        </a>

                        <a href="{{ route('staff.cs.service.index', $row->params + ['sort' => 'longest']) }}"
                           class="text-[15px] font-medium text-red-700 underline decoration-dotted underline-offset-2 hover:text-red-900">
                            {{ $fmt($row->max_s) }}
                        </a>

                        <div class="lg:text-right">
                            <a href="{{ route('staff.cs.service.index', $row->params + ['sort' => 'longest']) }}"
                               class="btn btn-outline btn-sm">Detail</a>
                        </div>
                    </div>
                @empty
                    <div class="px-5 py-14 text-center text-base text-slate-500">
                        Belum ada layanan selesai yang cocok dengan periode atau filter ini.
                    </div>
                @endforelse
            </div>

            <div class="flex flex-col gap-3 border-t border-[#EFE2C2] bg-[#FBF3E0] px-5 py-3 text-sm text-[#6B4F2E]
                        sm:flex-row sm:items-center sm:justify-between">
                @if ($paginated)
                    <p class="font-medium">Menampilkan {{ $rows->count() }} dari {{ $rows->total() }} data</p>
                    <div class="flex flex-wrap items-center gap-4">
                        <label class="flex items-center gap-2 font-medium">
                            Tampilkan
                            <select x-model="perPage" @change="load()" class="field py-1.5">
                                @foreach ($perPageOptions as $n)
                                    <option value="{{ $n }}" @selected($perPage === $n)>{{ $n }}</option>
                                @endforeach
                            </select>
                        </label>
                        {{ $rows->links('pagination.compact') }}
                    </div>
                @else
                    <p class="font-medium">{{ $rows->count() }} baris</p>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection