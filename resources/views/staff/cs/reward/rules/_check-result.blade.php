{{-- Isi hasil Cek Hadiah. Diambil lewat fetch dari _check-modal. --}}
@php
    $rp      = fn (int $n) => 'Rp ' . number_format($n, 0, ',', '.');
    $isEmpty = $result['singles']->isEmpty() && $result['choices']->isEmpty()
            && $result['check']->isEmpty() && $result['none']->isEmpty() && $result['short']->isEmpty();
@endphp

<div class="space-y-5">
    <p class="text-sm text-slate-600">
        <b class="text-[#3B2E1A]">{{ $brand }}</b>, belanja <b class="text-[#3B2E1A]">{{ $rp($amount) }}</b>
    </p>

    @if ($isEmpty)
        <p class="rounded-md bg-slate-50 p-4 text-center text-sm text-slate-500">
            Tidak ada hadiah aktif yang masih ada stoknya untuk brand ini.
        </p>
    @endif

    {{-- 1. Bisa didapat --}}
    @if ($result['singles']->isNotEmpty() || $result['choices']->isNotEmpty())
        <section>
            <h3 class="mb-2 text-sm font-bold text-emerald-800">Bisa didapat</h3>
            <div class="space-y-2">
                @foreach ($result['singles'] as $item)
                    <div class="flex items-center justify-between gap-3 rounded-md border border-emerald-200 bg-emerald-50 px-3 py-2">
                        <p class="text-[15px] font-semibold text-[#3B2E1A]">✓ {{ $item['reward']->type }}</p>
                        <div class="text-right">
                            <p class="text-[15px] font-bold text-emerald-800">{{ $item['qty'] }} pcs</p>
                            <p class="text-xs {{ $item['qty'] > $item['reward']->stock ? 'font-semibold text-red-700' : 'text-slate-500' }}">
                                stok {{ $item['reward']->stock }}{{ $item['qty'] > $item['reward']->stock ? ', tidak cukup' : '' }}
                            </p>
                        </div>
                    </div>
                @endforeach

                @foreach ($result['choices'] as $group => $items)
                    <div class="rounded-md border border-emerald-200 bg-emerald-50 p-3">
                        <p class="mb-2 text-xs font-bold uppercase tracking-wide text-emerald-800">Pilih salah satu ({{ $group }})</p>
                        <div class="space-y-1.5">
                            @foreach ($items as $item)
                                <div class="flex items-center justify-between gap-3 rounded bg-white px-3 py-1.5">
                                    <p class="text-[15px] font-semibold text-[#3B2E1A]">{{ $item['reward']->type }}</p>
                                    <div class="text-right">
                                        <p class="text-[15px] font-bold text-emerald-800">{{ $item['qty'] }} pcs</p>
                                        <p class="text-xs {{ $item['qty'] > $item['reward']->stock ? 'font-semibold text-red-700' : 'text-slate-500' }}">
                                            stok {{ $item['reward']->stock }}{{ $item['qty'] > $item['reward']->stock ? ', tidak cukup' : '' }}
                                        </p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- 2. Perlu dicek CS --}}
    @if ($result['check']->isNotEmpty())
        <section>
            <h3 class="mb-2 text-sm font-bold text-amber-800">Perlu dicek CS</h3>
            <div class="space-y-2">
                @foreach ($result['check'] as $item)
                    <div class="rounded-md border border-amber-200 bg-amber-50 px-3 py-2">
                        <p class="text-[15px] font-semibold text-[#3B2E1A]">? {{ $item['reward']->type }}</p>
                        @foreach ($item['rules'] as $rule)
                            <p class="text-[13px] text-slate-700">{{ $rule->type->label() }}: {{ $rule->summary() }}</p>
                        @endforeach
                        @if ($item['short_by'])
                            <p class="text-[13px] text-slate-500">atau tambah belanja {{ $rp($item['short_by']) }} lagi</p>
                        @endif
                        <p class="text-xs text-slate-500">stok {{ $item['reward']->stock }}</p>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- 3. Belum ada ketentuan --}}
    @if ($result['none']->isNotEmpty())
        <section>
            <h3 class="mb-2 text-sm font-bold text-slate-600">Belum ada ketentuan</h3>
            <p class="text-[13px] text-slate-500">
                {{ $result['none']->map(fn ($item) => $item['reward']->type)->implode(', ') }}
            </p>
        </section>
    @endif

    {{-- 4. Belum memenuhi syarat: sengaja abu-abu dan tanpa jumlah, supaya tidak terbaca sebagai hak customer --}}
    @if ($result['short']->isNotEmpty())
        <section class="rounded-md border border-dashed border-slate-300 p-3">
            <h3 class="text-sm font-bold text-slate-500">Belum memenuhi syarat</h3>
            <p class="mb-2 text-xs text-slate-400">Customer belum dapat hadiah ini. Hanya info kalau mau menambah belanja.</p>
            @foreach ($result['short'] as $item)
                <p class="text-[13px] text-slate-500">
                    {{ $item['reward']->type }}, kurang {{ $rp($item['short_by']) }}
                </p>
            @endforeach
        </section>
    @endif
</div>