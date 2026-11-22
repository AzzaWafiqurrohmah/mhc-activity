@php
    $tabs = [
        ['Layanan',  'staff.cs.service.index',    'staff.cs.service.index'],
        ['Analisis', 'staff.cs.service.analysis', 'staff.cs.service.analysis'],
    ];
@endphp

<div class="mb-4 flex flex-wrap gap-2">
    @foreach ($tabs as [$label, $route, $pattern])
        <a href="{{ route($route) }}" class="btn {{ request()->routeIs($pattern) ? 'btn-brand' : 'btn-outline' }}">{{ $label }}</a>
    @endforeach
</div>