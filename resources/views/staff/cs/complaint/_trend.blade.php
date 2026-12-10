{{-- Grafik garis. $trend: [['label','title','count'], ...], $unit: hari | minggu | bulan --}}
@php
    $n   = $trend->count();
    $max = max(1, (int) $trend->max('count'));
    $pts = $trend->values()->map(fn ($p, $i) => $p + [
        'x' => $n > 1 ? 30 + $i * (940 / ($n - 1)) : 500,
        'y' => 180 - ($p['count'] / $max) * 150,
    ]);
    $line = $pts->map(fn ($p) => round($p['x'], 1) . ',' . round($p['y'], 1))->implode(' ');
@endphp

<div class="card mb-6 p-5">
    <h3 class="text-base font-bold text-[#3B2E1A]">Jumlah komplain per {{ $unit }}</h3>
    <div class="mt-3 overflow-x-auto">
        <svg viewBox="0 0 1000 215" class="w-full min-w-[36rem]" role="img" aria-label="Grafik jumlah komplain per {{ $unit }}">
            <line x1="20" y1="180" x2="980" y2="180" stroke="#E2C47F"/>
            <polygon points="{{ $pts->first()['x'] }},180 {{ $line }} {{ $pts->last()['x'] }},180" fill="#B8860B" opacity="0.12"/>
            <polyline points="{{ $line }}" fill="none" stroke="#B8860B" stroke-width="3" stroke-linejoin="round" stroke-linecap="round"/>
            @foreach ($pts as $p)
                <g>
                    <title>{{ $p['title'] }}: {{ $p['count'] }} komplain</title>
                    <circle cx="{{ $p['x'] }}" cy="{{ $p['y'] }}" r="5" fill="#B8860B"/>
                    <text x="{{ $p['x'] }}" y="{{ $p['y'] - 11 }}" text-anchor="middle" font-size="13" font-weight="600" fill="#3B2E1A">{{ $p['count'] }}</text>
                    <text x="{{ $p['x'] }}" y="202" text-anchor="middle" font-size="12" fill="#64748b">{{ $p['label'] }}</text>
                </g>
            @endforeach
        </svg>
    </div>
</div>