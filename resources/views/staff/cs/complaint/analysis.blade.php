@extends('layouts.app')

@section('title', 'Analisis Komplain')

@section('content')
@php
    $changeText = match (true) {
        $change === null => 'Belum ada pembanding',
        $change > 0      => 'Naik ' . $change . '% dari periode sebelumnya (' . $prevTotal . ')',
        $change < 0      => 'Turun ' . abs($change) . '% dari periode sebelumnya (' . $prevTotal . ')',
        default          => 'Sama dengan periode sebelumnya (' . $prevTotal . ')',
    };

    $kpis = [
        ['label' => 'Total komplain',           'value' => $total,          'sub' => $changeText, 'color' => 'text-[#3B2E1A]'],
        ['label' => 'Klaim barang / garansi',   'value' => $claimCount,     'sub' => null, 'color' => 'text-[#3B2E1A]'],
        ['label' => 'Komplain lain',            'value' => $otherCount,     'sub' => null, 'color' => 'text-[#3B2E1A]'],
        ['label' => 'Belum selesai (saat ini)', 'value' => $openNow,        'sub' => $oldestOpen ? 'Tertua sejak ' . $oldestOpen : null, 'color' => $openNow > 0 ? 'text-amber-800' : 'text-[#3B2E1A]'],
        ['label' => 'Garansi kebijakan khusus', 'value' => $exceptionCount, 'sub' => null, 'color' => $exceptionCount > 0 ? 'text-red-800' : 'text-[#3B2E1A]'],
    ];
@endphp

<style>
    @media print {
        .no-print { display: none !important; }
        .card { box-shadow: none !important; break-inside: avoid; }
        * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    }
</style>

<div class="mb-6 flex flex-wrap items-start justify-between gap-4">
    <div>
        <h1 class="text-3xl font-bold tracking-tight text-[#3B2E1A]">Analisis Komplain</h1>
        <p class="mt-1 text-base font-medium text-[#6B4F2E]">Periode {{ $fromLabel }} sampai {{ $toLabel }} ({{ $days }} hari)</p>
    </div>
    <div class="no-print flex flex-wrap gap-2">
        <a href="{{ route('staff.cs.complaint.index') }}" class="btn btn-outline">Kembali ke daftar</a>
        <button type="button" onclick="window.print()" class="btn btn-brand">Cetak / simpan PDF</button>
    </div>
</div>

@php
    $selected = request()->hasAny(['from', 'to'])
        ? collect($presets)->search(fn ($p) => $p[0] === $from && $p[1] === $to)
        : false;
    $custom = request()->hasAny(['from', 'to']) && $selected === false;
@endphp
<div class="card no-print mb-6 p-4">
    <form method="GET" action="{{ route('staff.cs.complaint.analysis') }}" class="flex flex-wrap items-center gap-2"
          x-data="{ preset: '', from: @js($custom ? $from : ''), to: @js($custom ? $to : '') }">
        <select x-ref="preset" class="field min-w-[12rem] flex-1" aria-label="Pilih periode"
                @change="from = ''; to = ''; if ($event.target.value) window.location = $event.target.value">
            <option value="">Pilih tanggal</option>
            @foreach ($presets as $label => [$presetFrom, $presetTo])
                <option value="{{ route('staff.cs.complaint.analysis', ['from' => $presetFrom, 'to' => $presetTo]) }}"
                        @selected($selected === $label)>{{ $label }}</option>
            @endforeach
        </select>
        <input type="date" name="from" x-model="from" @input="$refs.preset.value = ''" required class="field min-w-[10rem] flex-1 py-2" aria-label="Dari tanggal">
        <span class="text-sm text-slate-500">s/d</span>
        <input type="date" name="to" x-model="to" @input="$refs.preset.value = ''" required class="field min-w-[10rem] flex-1 py-2" aria-label="Sampai tanggal">
        <button type="submit" class="btn btn-brand">Terapkan</button>
        <a href="{{ route('staff.cs.complaint.analysis') }}" class="btn btn-outline">Reset</a>
    </form>
</div>

@php
    $highlights = [
        ['Penyebab terbanyak', $causeRows->first()['label'] ?? '-', isset($causeRows[0]) ? $causeRows[0]['count'] . ' kasus' : null],
        ['Produk paling sering', $productRows->first()['label'] ?? '-', isset($productRows[0]) ? $productRows[0]['count'] . ' kasus' : null],
        ['Penanganan terbanyak', $resultRows->first()['label'] ?? '-', isset($resultRows[0]) ? $resultRows[0]['count'] . ' kasus' : null],
        ['Sudah diselesaikan', $total > 0 ? round($doneCount / $total * 100) . '%' : '-', $doneCount . ' dari ' . $total . ' komplain'],
    ];
@endphp
<details id="ringkasan" class="card mb-6 p-4">
    <summary class="cursor-pointer text-lg font-bold text-[#3B2E1A]">Ringkasan</summary>
    <div class="mt-3 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($highlights as [$title, $value, $sub])
            <div class="rounded-md border-l-4 border-[#B8860B] bg-[#FBF3E0] px-4 py-3">
                <p class="text-sm text-[#6B4F2E]">{{ $title }}</p>
                <p class="mt-1 text-lg font-bold leading-snug text-[#3B2E1A]">{{ $value }}</p>
                <p class="text-sm text-slate-500">{{ $sub }}</p>
            </div>
        @endforeach
    </div>
</details>
<script>addEventListener('beforeprint', () => document.getElementById('ringkasan').open = true);</script>

<div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
    @foreach ($kpis as $kpi)
        <div class="card p-5">
            <p class="text-sm font-semibold text-[#6B4F2E]">{{ $kpi['label'] }}</p>
            <p class="mt-1 text-3xl font-bold tracking-tight {{ $kpi['color'] }}">{{ $kpi['value'] }}</p>
            @if ($kpi['sub'])
                <p class="mt-1 text-sm text-slate-500">{{ $kpi['sub'] }}</p>
            @endif
        </div>
    @endforeach
</div>

@include('staff.cs.complaint._trend', ['trend' => $trend, 'unit' => $trendUnit])

<div class="mb-6 grid gap-4 lg:grid-cols-2">
    @include('staff.cs.complaint._bars', [
        'title' => 'Penyebab komplain',
        'hint'  => 'Dari seluruh komplain pada periode ini',
        'rows'  => $causeRows,
        'total' => $total,
    ])

    @include('staff.cs.complaint._bars', [
        'title' => 'Hasil penanganan',
        'hint'  => 'Dari komplain yang sudah selesai (' . $doneCount . ')',
        'rows'  => $resultRows,
        'total' => $doneCount,
    ])
</div>

<div class="mb-6">
    @include('staff.cs.complaint._bars', [
        'title' => 'Produk yang paling sering dikomplain',
        'hint'  => '10 teratas, hanya komplain yang mencatat produk',
        'rows'  => $productRows,
        'total' => $total,
    ])
</div>

<div class="card mb-6 overflow-hidden">
    <div class="border-b border-[#EFE2C2] p-5">
        <h3 class="text-base font-bold text-[#3B2E1A]">Garansi kebijakan khusus</h3>
        <p class="mt-0.5 text-sm text-slate-500">
            Barang diganti baru padahal tidak ada hak garansi, atau kartu garansi wajib tapi tidak dibawa.
            @if ($exceptionCount > 20) Menampilkan 20 terbaru dari {{ $exceptionCount }} kasus. @endif
        </p>
    </div>

    @if ($exceptions->isEmpty())
        <p class="p-5 text-sm text-slate-500">Tidak ada kasus pada periode ini.</p>
    @else
        <div class="overflow-x-auto">
            <table class="w-full min-w-[36rem] text-left text-[14px]">
                <thead class="bg-[#F7ECD0] text-[13px] font-semibold text-[#6B4F2E]">
                    <tr>
                        <th class="px-5 py-2.5">Tanggal</th>
                        <th class="px-5 py-2.5">Pelanggan</th>
                        <th class="px-5 py-2.5">Barang</th>
                        <th class="px-5 py-2.5">Alasan</th>
                        <th class="px-5 py-2.5">Disetujui oleh</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#EFE2C2]">
                    @foreach ($exceptions as $case)
                        <tr class="align-top">
                            <td class="whitespace-nowrap px-5 py-3 font-medium text-slate-800">{{ $case->complained_on->format('d/m/Y') }}</td>
                            <td class="px-5 py-3 text-slate-800">{{ $case->customer_name }}</td>
                            <td class="px-5 py-3 text-slate-800">{{ $case->product_name ?? '-' }}</td>
                            <td class="px-5 py-3 text-slate-700">{{ $case->exception_reason }}</td>
                            <td class="px-5 py-3 text-slate-700">{{ $case->approved_by }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection