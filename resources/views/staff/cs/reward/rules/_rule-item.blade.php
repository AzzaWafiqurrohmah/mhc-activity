{{-- Satu baris ketentuan. Dipakai di rules/index. Butuh $rule, $reward, $showOr. --}}
@php
    $state      = $rule->state($reward->stock);
    $period     = $rule->periodText();
    $pastPeriod = $rule->isPastPeriod();
@endphp

<li class="flex flex-wrap items-center justify-between gap-2 rounded-md border border-[#EFE2C2] bg-[#FFFCF4] px-3 py-2
           {{ $state === 'expired' ? 'opacity-70' : '' }}">
    <div class="text-[14px]">
        @if ($showOr)
            <span class="mr-1 text-xs font-bold text-[#946A32]">ATAU</span>
        @endif
        <span class="font-semibold text-[#3B2E1A]">{{ $rule->type->label() }}:</span>
        <span class="text-slate-700">{{ $rule->summary() }}</span>
        @if ($rule->notes)
            <p class="text-[13px] text-slate-500">{{ $rule->notes }}</p>
        @endif

        @if ($period || $state !== 'running' || $rule->until_stock_out || $rule->endsSoon())
            <div class="mt-1 flex flex-wrap items-center gap-1.5 text-xs">
                @if ($period)
                    <span class="text-slate-500">Periode {{ $period }}</span>
                @endif

                @if ($state === 'upcoming')
                    <span class="rounded bg-sky-100 px-2 py-0.5 font-semibold text-sky-800">Belum mulai</span>
                @elseif ($state === 'extended')
                    <span class="rounded bg-amber-100 px-2 py-0.5 font-semibold text-amber-800">Lewat periode, lanjut sampai stok habis</span>
                @elseif ($state === 'expired')
                    <span class="rounded bg-slate-200 px-2 py-0.5 font-semibold text-slate-700">Berakhir</span>
                @elseif ($rule->endsSoon())
                    <span class="rounded bg-amber-100 px-2 py-0.5 font-semibold text-amber-800">Berakhir {{ $rule->valid_until->format('d/m') }}</span>
                @endif

                @if ($rule->until_stock_out && $state !== 'extended')
                    <span class="text-slate-500">Kalau lewat periode, lanjut sampai stok habis</span>
                @endif

                @if ($rule->until_stock_out && $rule->until_stock_out_by_name)
                    <span class="text-slate-400">
                        (diatur oleh {{ $rule->until_stock_out_by_name }}, {{ $rule->until_stock_out_at?->format('d/m/Y') }})
                    </span>
                @endif
            </div>
        @endif
    </div>

    <div class="flex gap-2">
        @if (! $pastPeriod)
            <button type="button" class="btn btn-outline btn-sm"
                    @click="openEditRule(@js(route('staff.cs.reward.rules.update', $rule)), @js($reward->label()), @js($rule->formData()))">Edit</button>
        @elseif ($reward->stock > 0)
            <button type="button" class="btn btn-gold btn-sm"
                    @click="openContinue(
                        @js(route('staff.cs.reward.rules.continuation', $rule)),
                        @js($reward->label()),
                        @js([
                            'until_stock_out' => $rule->until_stock_out ? '1' : '0',
                            'summary'         => $rule->type->label() . ': ' . $rule->summary(),
                            'ended'           => $rule->valid_until->format('d/m/Y'),
                            'stock'           => $reward->stock,
                        ])
                    )">Lanjutkan</button>
        @endif

        <form method="POST" action="{{ route('staff.cs.reward.rules.destroy', $rule) }}"
              onsubmit="return confirm('Hapus ketentuan ini?')">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-outline btn-sm text-red-700">Hapus</button>
        </form>
    </div>
</li>