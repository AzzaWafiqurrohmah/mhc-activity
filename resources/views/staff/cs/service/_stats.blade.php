@php
    $jobs = (int) ($stats->jobs ?? 0);
    $fmt  = fn ($v) => $jobs > 0 ? \App\Models\ServiceJob::formatDuration((int) round($v)) : '-';
@endphp

<div id="{{ $statsId ?? 'service-stats' }}" :class="loading ? 'opacity-60' : ''"
     class="mb-4 grid gap-3 transition-opacity sm:grid-cols-2 lg:grid-cols-4">
    <div class="card p-5">
        <p class="text-sm font-semibold text-[#6B4F2E]">Layanan selesai</p>
        <p class="mt-1 text-3xl font-bold text-[#3B2E1A]">{{ number_format($jobs, 0, ',', '.') }}</p>
        <p class="text-xs text-slate-500">{{ number_format($open, 0, ',', '.') }} belum selesai</p>
    </div>
    <div class="card p-5">
        <p class="text-sm font-semibold text-[#6B4F2E]">Rata-rata durasi</p>
        <p class="mt-1 text-3xl font-bold text-[#3B2E1A]">{{ $fmt($stats->avg_s ?? 0) }}</p>
    </div>
    <div class="card p-5">
        <p class="text-sm font-semibold text-[#6B4F2E]">Tercepat</p>
        <p class="mt-1 text-3xl font-bold text-emerald-700">{{ $fmt($stats->min_s ?? 0) }}</p>
    </div>
    <div class="card p-5">
        <p class="text-sm font-semibold text-[#6B4F2E]">Terlama</p>
        <p class="mt-1 text-3xl font-bold text-red-700">{{ $fmt($stats->max_s ?? 0) }}</p>
    </div>
</div>