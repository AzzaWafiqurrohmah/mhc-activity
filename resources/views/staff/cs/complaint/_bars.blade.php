{{--
    Daftar batang horizontal.
    $title : judul kartu
    $rows  : [['label' => 'Nama', 'count' => 3], ...] sudah terurut dari terbanyak
    $total : pembagi untuk persentase
    $hint  : (opsional) keterangan kecil di bawah judul
--}}
@php
    $rows = collect($rows);
    $max  = max(1, (int) $rows->max('count'));
@endphp

<div class="card p-5">
    <h3 class="text-base font-bold text-[#3B2E1A]">{{ $title }}</h3>
    @isset($hint)
        <p class="mt-0.5 text-sm text-slate-500">{{ $hint }}</p>
    @endisset

    @if ($rows->isEmpty())
        <p class="mt-4 text-sm text-slate-500">Belum ada data pada periode ini.</p>
    @else
        <div class="mt-4 space-y-3">
            @foreach ($rows as $row)
                @php $pct = $total > 0 ? (int) round($row['count'] / $total * 100) : 0; @endphp
                <div>
                    <div class="flex items-baseline justify-between gap-3 text-sm">
                        <span class="min-w-0 break-words font-medium text-slate-800">{{ $row['label'] }}</span>
                        <span class="whitespace-nowrap font-semibold text-[#3B2E1A]">
                            {{ $row['count'] }}
                            <span class="font-normal text-slate-500">({{ $pct }}%)</span>
                        </span>
                    </div>
                    <div class="mt-1 h-2.5 w-full rounded-full bg-[#F1E6C8]">
                        <div class="h-2.5 rounded-full bg-[#B8860B]" style="width: {{ (int) round($row['count'] / $max * 100) }}%"></div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>