@php
    $max = (float) $rows->max(fn ($r) => (float) $r->avg_s);
    $fmt = fn ($v) => \App\Models\ServiceJob::formatDuration((int) round($v));
@endphp

<div class="card p-5">
    <h3 class="text-base font-bold text-[#3B2E1A]">{{ $title }}</h3>
    @if (! empty($hint)) <p class="text-xs text-slate-500">{{ $hint }}</p> @endif

    @forelse ($rows as $r)
        <div class="mt-3">
            <div class="flex items-baseline justify-between gap-3 text-sm">
                <span class="min-w-0 truncate font-medium text-slate-800">{{ $r->label }}</span>
                <span class="shrink-0 text-slate-600">
                    <b class="text-[#3B2E1A]">{{ $fmt($r->avg_s) }}</b> &middot; {{ number_format($r->jobs, 0, ',', '.') }} layanan
                </span>
            </div>
            <div class="mt-1 h-2 rounded bg-[#F3E7C9]">
                <div class="h-2 rounded bg-[var(--brand)]" style="width: {{ $max > 0 ? max(2, round($r->avg_s / $max * 100)) : 0 }}%"></div>
            </div>
            <p class="mt-0.5 text-xs text-slate-500">Tercepat {{ $fmt($r->min_s) }} &middot; Terlama {{ $fmt($r->max_s) }}</p>
        </div>
    @empty
        <p class="mt-3 text-sm text-slate-500">Belum ada data.</p>
    @endforelse
</div>