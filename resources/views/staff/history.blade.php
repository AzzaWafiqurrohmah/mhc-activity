@extends('layouts.app')

@section('title', 'Riwayat')

@section('content')
@php
    $shiftLabels = ['morning' => 'Pagi', 'afternoon' => 'Siang'];
    $missedDays  = max(0, $totalDays - $filledDays);

    // data ringkas untuk hitung & filter di browser (tanpa reload)
    $rowsMeta = collect($history)->map(fn ($r, $i) => [
        'i' => $i + 1,
        's' => $r['log'] === null
            ? 'empty'
            : ($r['log']->status === \App\LogStatus::Off ? 'off' : 'present'),
    ])->values()->all();

    $filters = ['all' => 'Semua', 'present' => 'Masuk', 'off' => 'Off', 'empty' => 'Kosong'];
    $dots    = ['all' => 'bg-[var(--brand)]', 'present' => 'bg-emerald-500', 'off' => 'bg-slate-400', 'empty' => 'bg-red-500'];
    $shiftColors = ['morning' => 'bg-amber-100 text-amber-800', 'afternoon' => 'bg-sky-100 text-sky-800'];
    $rowColors   = ['present' => 'border-l-transparent', 'off' => 'border-l-slate-300 bg-slate-50 text-slate-400', 'empty' => 'border-l-red-500 bg-red-50'];
@endphp

<div class="mx-auto max-w-4xl"
     x-data="{
        range: 7,
        status: 'all',
        rows: @js($rowsMeta),
        page: 1,
        perPage: 7,
        init() {
            // ganti filter atau rentang: balik ke halaman 1
            this.$watch('range', () => this.page = 1);
            this.$watch('status', () => this.page = 1);
        },
        get filtered() { return this.rows.filter(r => r.i <= this.range && (this.status === 'all' || r.s === this.status)).map(r => r.i); },
        get pages() { return Math.max(1, Math.ceil(this.filtered.length / this.perPage)); },
        count(s) { return this.rows.filter(r => r.i <= this.range && (s === 'all' || r.s === s)).length; },
        show(i) { return this.filtered.slice((this.page - 1) * this.perPage, this.page * this.perPage).includes(i); },
     }">

    {{-- Judul + ringkasan bulan ini --}}
    <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold">Riwayat</h1>
            <p class="text-sm text-slate-500">Isian harian kamu sampai kemarin.</p>
        </div>

        <p class="text-sm text-slate-500">
            Bulan ini:
            <span class="font-semibold text-slate-800">{{ $filledDays }} hari terisi</span>
            &middot;
            <span class="font-semibold {{ $missedDays > 0 ? 'text-red-600' : 'text-slate-800' }}">{{ $missedDays }} terlewat</span>
        </p>
    </div>

    <div class="card overflow-hidden">

        {{-- Filter status (kiri) + rentang hari (kanan) --}}
        <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-3">
            <div class="flex flex-wrap gap-1.5 text-sm">
                @foreach ($filters as $key => $label)
                    <button type="button" @click="status = '{{ $key }}'"
                            :class="status === '{{ $key }}' ? 'border-[var(--brand)] bg-[var(--brand-soft)] font-medium text-slate-800' : 'border-slate-200 text-slate-500 hover:bg-slate-50'"
                            class="rounded-full border px-3 py-1">
                        <span class="mr-1 inline-block h-2 w-2 rounded-full {{ $dots[$key] }}"></span>
                        {{ $label }} <span x-text="count('{{ $key }}')"></span>
                    </button>
                @endforeach
            </div>

            <div class="inline-flex rounded-md border border-slate-300 p-0.5 text-sm">
                @foreach ([7, 14, 30] as $n)
                    <button type="button" @click="range = {{ $n }}"
                            :class="range === {{ $n }} ? 'bg-[var(--brand-soft)] font-medium text-slate-800' : 'text-slate-500'"
                            class="rounded px-3 py-1">{{ $n }} hari</button>
                @endforeach
            </div>
        </div>

        {{-- Tabel --}}
        <div class="overflow-x-auto border-t border-slate-200">
            <table class="w-full text-left text-sm">
                <thead class="bg-[var(--brand-soft)] text-xs uppercase tracking-wide text-slate-700">
                    <tr>
                        <th class="w-32 px-5 py-2.5">Tanggal</th>
                        <th class="w-24 px-5 py-2.5">Shift</th>
                        <th class="px-5 py-2.5">Tugas</th>
                        <th class="px-5 py-2.5">Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($history as $row)
                        @php
                            $h = $row['log'];
                            $key = $h === null ? 'empty' : ($h->status === \App\LogStatus::Off ? 'off' : 'present');
                        @endphp

                        <tr x-show="show({{ $loop->iteration }})" x-cloak
                            class="border-l-4 border-t border-slate-100 align-top {{ $rowColors[$key] }}">

                            <td class="whitespace-nowrap px-5 py-3 font-medium">
                                {{ $row['date']->copy()->locale('id')->translatedFormat('D, d M') }}
                            </td>

                            @if ($key === 'present')
                                @php
                                    $names  = $h->tasks->sortBy('sort_order')->pluck('name')->values();
                                    $hidden = $names->slice(2);
                                @endphp

                                <td class="px-5 py-3">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $shiftColors[$h->shift?->value ?? ''] ?? 'bg-slate-100 text-slate-600' }}">{{ $shiftLabels[$h->shift?->value ?? ''] ?? '-' }}</span>
                                </td>

                                <td class="px-5 py-3" x-data="{ open: false }">
                                    @forelse ($names as $name)
                                        <span @if ($loop->index >= 2) x-show="open" x-cloak @endif
                                              class="mb-1 mr-1 inline-block rounded bg-emerald-100 px-2 py-0.5 text-xs text-emerald-800">{{ $name }}</span>
                                    @empty
                                        -
                                    @endforelse

                                    @if ($hidden->isNotEmpty())
                                        <button type="button" @click="open = !open"
                                                class="ml-1 text-xs font-medium text-slate-500 underline"
                                                x-text="open ? 'tutup' : '+{{ $hidden->count() }}'"></button>
                                    @endif
                                </td>

                                <td class="px-5 py-3 text-slate-600">{{ $h->other_note ?: '-' }}</td>
                            @elseif ($key === 'off')
                                <td colspan="3" class="px-5 py-3 italic">Off</td>
                            @else
                                <td colspan="3" class="px-5 py-3 font-medium text-red-600">Belum diisi</td>
                            @endif
                        </tr>
                    @endforeach

                    {{-- Belum ada riwayat / filter tidak menemukan apa-apa --}}
                    <tr x-show="count(status) === 0" x-cloak class="border-t border-slate-100">
                        <td colspan="4" class="px-5 py-10 text-center text-slate-500"
                            x-text="status === 'all' ? 'Belum ada riwayat.' : 'Tidak ada hari dengan status ini.'"></td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- Paginasi --}}
        <div x-show="pages > 1" x-cloak
             class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 px-5 py-3 text-sm">
            <p class="text-slate-500">
                <span x-text="(page - 1) * perPage + 1"></span>&ndash;<span x-text="Math.min(page * perPage, filtered.length)"></span>
                dari <span x-text="filtered.length"></span> hari
            </p>

            <div class="flex gap-1">
                <button type="button" @click="page--" :disabled="page === 1"
                        class="rounded-md border border-slate-300 px-3 py-1 disabled:opacity-40">&lsaquo;</button>

                <template x-for="n in pages" :key="n">
                    <button type="button" @click="page = n" x-text="n"
                            :class="page === n ? 'border-[var(--brand)] bg-[var(--brand-soft)] font-medium' : 'border-slate-300 text-slate-500'"
                            class="rounded-md border px-3 py-1"></button>
                </template>

                <button type="button" @click="page++" :disabled="page === pages"
                        class="rounded-md border border-slate-300 px-3 py-1 disabled:opacity-40">&rsaquo;</button>
            </div>
        </div>
    </div>
</div>
@endsection