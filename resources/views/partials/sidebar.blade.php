{{-- Variabel $user, $initials, $menus, $modules diambil dari layout. State "sidebar" juga dari layout. --}}
@php
    $linkBase   = 'flex items-center gap-3 rounded-lg px-4 py-2.5 text-sm font-medium transition-colors';
    $linkActive = 'bg-[var(--brand-soft)] text-[var(--brand-dark)]';
    $linkIdle   = 'text-slate-600 hover:bg-slate-100';
    $groupTitle = 'px-4 pb-2 text-sm font-bold text-slate-800';

    // ikon per route; yang belum terdaftar pakai ikon default
    $icons = [
        'admin.users.index'     => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM4 21a8 8 0 0116 0',
        'admin.divisions.index' => 'M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z',
        'admin.tasks.index'     => 'M9 6h11M9 12h11M9 18h11M4 6h.01M4 12h.01M4 18h.01',
        'admin.products.index'  => 'M12 3l8 4.5v9L12 21l-8-4.5v-9zM4 7.5l8 4.5 8-4.5M12 12v9',
        'staff.dashboard'       => 'M9 11l3 3 8-8M20 12v7a1 1 0 01-1 1H5a1 1 0 01-1-1V5a1 1 0 011-1h9',
        'staff.history'         => 'M12 7v5l3 3M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        'sm.dashboard'          => 'M3 11l9-8 9 8M5 10v10h14V10',
        'sm.logs.index'         => 'M5 4h14v16H5zM9 9h6M9 13h6M9 17h3',
        'sm.recap.index'        => 'M4 20V10M10 20V4M16 20v-7M22 20H2',
    ];
    $defaultIcon = 'M7 3h7l5 5v13H7zM14 3v5h5M10 13h6M10 17h6';

    // ikon menu Report, dicocokkan dari kata di label
    $moduleIcons = [
        'dokumen'  => 'M2 6h11v10H2zM13 10h4l4 3v3h-8M5 18a2 2 0 104 0M15 18a2 2 0 104 0',
        'return'   => 'M9 14L4 9l5-5M4 9h11a5 5 0 010 10h-3',
        'analisa'  => 'M4 4v16h16M8 15l4-5 3 3 5-7',
        'hadiah'   => 'M4 11h16v10H4zM3 7h18v4H3zM12 7v14M12 7C10 2 5 4 8 7M12 7c2-5 7-3 4 0',
        'komplain' => 'M4 4h16v13H9l-5 4zM12 7v4M12 14h.01',
        'member'   => 'M3 5h18v14H3zM7 11a2 2 0 104 0 2 2 0 00-4 0zM6 16c1-2 5-2 6 0M14 10h4M14 14h4',
        'online'   => 'M3 4h2l2 11h11l2-8H6M9 20h.01M17 20h.01',
    ];

    // submenu, kuncinya kata di label modul: [label, route]
    $submenus = [
        'hadiah' => [
            ['Stok',           'hadiah.stok'],
            ['Riwayat Masuk',  'hadiah.masuk'],
            ['Riwayat Keluar', 'hadiah.keluar'],
            ['Ketentuan',      'hadiah.ketentuan'],
        ],
    ];
@endphp

{{-- Latar gelap saat sidebar terbuka di HP --}}
<div x-show="sidebar" x-cloak x-transition.opacity @click="sidebar = false"
     class="fixed inset-0 z-40 bg-slate-900/50 lg:hidden"></div>

<aside class="fixed inset-y-0 left-0 z-40 flex w-72 -translate-x-full flex-col bg-white shadow-[0_0_24px_rgba(90,60,20,0.07)] transition-transform lg:translate-x-0"
       :class="{ 'translate-x-0': sidebar, '-translate-x-full': !sidebar }">

    {{-- Atas: logo --}}
    <div class="flex h-20 shrink-0 items-center gap-3 px-6">
        <div class="bg-brand-gradient grid h-9 w-9 place-items-center rounded-md font-bold text-white">M</div>
        <div>
            <p class="text-sm font-semibold leading-tight">Millenium Home Center</p>
            <p class="text-xs text-slate-500">Activity Tracker</p>
        </div>
    </div>

    {{-- Tengah: menu (bisa di-scroll kalau makin banyak) --}}
    <nav class="flex-1 space-y-1 overflow-y-auto px-4 py-4 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
        @if (count($menus))
            <p class="{{ $groupTitle }}">Menu</p>
        @endif

        @foreach ($menus as [$label, $route, $pattern])
            @if (Route::has($route))
                <a href="{{ route($route) }}"
                   class="{{ $linkBase }} {{ request()->routeIs($pattern) ? $linkActive : $linkIdle }}">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                         stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="{{ $icons[$route] ?? $defaultIcon }}"/>
                    </svg>
                    <span>{{ $label }}</span>
                </a>
            @endif
        @endforeach

        @if (count($modules))
            <p class="{{ $groupTitle }} pt-5">Report</p>

            @foreach ($modules as $m)
                @php
                    $label    = \Illuminate\Support\Str::lower($m['label']);
                    $icon     = collect($moduleIcons)->first(fn ($v, $k) => str_contains($label, $k), $defaultIcon);
                    $children = collect($submenus)->first(fn ($v, $k) => str_contains($label, $k), []);
                    $active   = request()->routeIs($m['pattern'])
                                || collect($children)->contains(fn ($c) => request()->routeIs($c[1]));
                @endphp

                @if (count($children))
                    <div x-data="{ open: {{ $active ? 'true' : 'false' }} }">
                        <button type="button" @click="open = !open" :aria-expanded="open"
                                class="{{ $linkBase }} w-full text-left {{ $active ? $linkActive : $linkIdle }}">
                            <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                 stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="{{ $icon }}"/>
                            </svg>
                            <span class="flex-1">{{ $m['label'] }}</span>
                            <svg class="h-4 w-4 shrink-0 transition-transform" :class="open ? 'rotate-180' : ''"
                                 viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2"
                                 stroke-linecap="round" stroke-linejoin="round"><path d="M5 8l5 5 5-5"/></svg>
                        </button>

                        <div x-show="open" x-cloak x-transition class="ml-6 mt-1 space-y-1 border-l border-slate-200 pl-3">
                            @foreach ($children as [$childLabel, $childRoute])
                                @if (Route::has($childRoute))
                                    <a href="{{ route($childRoute) }}"
                                       class="block rounded-md px-3 py-2 text-sm
                                              {{ request()->routeIs($childRoute)
                                                    ? 'bg-[var(--brand-soft)] font-semibold text-[var(--brand-dark)]'
                                                    : 'text-slate-600 hover:bg-slate-100' }}">
                                        {{ $childLabel }}
                                    </a>
                                @else
                                    {{-- route belum dibuat: tampil abu-abu, belum bisa diklik --}}
                                    <span class="block px-3 py-2 text-sm text-slate-400">{{ $childLabel }}</span>
                                @endif
                            @endforeach
                        </div>
                    </div>
                @else
                    <a href="{{ route($m['route']) }}"
                       class="{{ $linkBase }} {{ $active ? $linkActive : $linkIdle }}">
                        <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                             stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="{{ $icon }}"/>
                        </svg>
                        <span>{{ $m['label'] }}</span>
                    </a>
                @endif
            @endforeach
        @endif
    </nav>

    {{-- Bawah: user, menunya terbuka ke atas --}}
    <div class="relative shrink-0 border-t border-slate-200 p-3"
         x-data="{ menu: false }"
         @click.outside="menu = false"
         @keydown.escape.window="menu = false">

        <div x-show="menu" x-cloak x-transition.origin.bottom
             class="card absolute bottom-full left-3 right-3 z-50 mb-2 overflow-hidden py-1 shadow-lg">
            <button type="button"
                    @click="menu = false; sidebar = false; $dispatch('open-pin')"
                    class="block w-full px-4 py-2 text-left text-sm text-slate-700 hover:bg-slate-50">
                Ubah PIN
            </button>

            <div class="my-1 border-t border-slate-100"></div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                        class="block w-full px-4 py-2 text-left text-sm text-slate-700 hover:bg-red-50 hover:text-red-600">
                    Keluar
                </button>
            </form>
        </div>

        <button type="button" @click="menu = !menu"
                class="flex w-full items-center gap-3 rounded-md p-2 text-left transition-colors hover:bg-slate-50"
                :aria-expanded="menu" aria-haspopup="true">
            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full border border-[var(--brand)]
                         bg-[var(--brand-soft)] text-sm font-semibold text-[var(--brand)]">
                {{ $initials }}
            </span>

            <span class="min-w-0 flex-1 leading-tight">
                <span class="block truncate text-sm font-medium">{{ $user->name }}</span>
                <span class="block truncate text-xs text-slate-500">
                    {{ $user->role->label() }}@if ($user->division) · {{ $user->division->name }}@endif
                </span>
            </span>

            <svg class="h-4 w-4 shrink-0 text-slate-400 transition-transform" :class="menu ? '' : 'rotate-180'"
                 viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2"
                 stroke-linecap="round" stroke-linejoin="round"><path d="M5 8l5 5 5-5"/></svg>
        </button>
    </div>
</aside>