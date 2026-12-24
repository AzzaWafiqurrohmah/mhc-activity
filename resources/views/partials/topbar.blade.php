{{-- Variabel $user dan $initials diambil dari layout. State "sidebar" juga dari layout. --}}
<header class="relative z-30">
    <div class="mx-auto flex max-w-6xl items-center gap-3 px-6 pt-6">

        {{-- Tombol menu, cuma di HP/tablet --}}
        <button type="button" @click="sidebar = true" aria-label="Buka menu"
                class="-ml-2 rounded-md p-2 text-slate-600 hover:bg-slate-50 lg:hidden">
            <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor"
                 stroke-width="2" stroke-linecap="round"><path d="M3 5h14M3 10h14M3 15h14"/></svg>
        </button>

        {{-- Kiri: judul halaman + tanggal --}}
        <div class="min-w-0 flex-1">
            <h1 class="truncate text-2xl font-bold leading-tight">@yield('title')</h1>
            <p class="truncate text-sm text-slate-500">{{ now()->locale('id')->translatedFormat('l, d F Y') }}</p>
        </div>

        {{-- Kanan: akun --}}
        <div class="relative shrink-0"
             x-data="{ menu: false }"
             @click.outside="menu = false"
             @keydown.escape.window="menu = false">

            <button type="button" @click="menu = !menu"
                    class="flex items-center gap-3 rounded-full bg-white py-1.5 pl-1.5 pr-3 shadow-sm transition-shadow hover:shadow-md sm:pl-4"
                    :aria-expanded="menu" aria-haspopup="true">
                <span class="hidden text-right leading-tight sm:block">
                    <span class="block text-sm font-medium">{{ $user->name }}</span>
                    <span class="block text-xs text-slate-500">
                        {{ $user->role->label() }}@if ($user->division) · {{ $user->division->name }}@endif
                    </span>
                </span>

                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full border border-[var(--brand)]
                             bg-[var(--brand-soft)] text-sm font-semibold text-[var(--brand)]">
                    {{ $initials }}
                </span>

                <svg class="h-4 w-4 text-slate-400 transition-transform" :class="menu ? 'rotate-180' : ''"
                     viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2"
                     stroke-linecap="round" stroke-linejoin="round"><path d="M5 8l5 5 5-5"/></svg>
            </button>

            <div x-show="menu" x-cloak x-transition.origin.top.right
                 class="card absolute right-0 top-full mt-2 w-44 overflow-hidden py-1 shadow-lg">
                <button type="button"
                        @click="menu = false; $dispatch('open-pin')"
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
        </div>
    </div>
</header>