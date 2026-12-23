{{-- Sel Jenis, Stok, Minimum, Status, dan Aksi satu hadiah. Dipakai di view Stok. --}}
<p class="text-base text-slate-800">{{ $reward->type }}</p>
<p class="text-xl font-extrabold text-[#3B2E1A]">{{ number_format($reward->stock, 0, ',', '.') }}</p>
<p class="text-base text-slate-500">{{ number_format($reward->min_stock, 0, ',', '.') }}</p>
<div><span class="badge {{ $reward->status()->badge() }}">{{ $reward->status()->label() }}</span></div>
<div class="flex gap-2 lg:justify-end">
    <button type="button" class="btn btn-gold btn-sm"
            @click="openRestock(@js($reward->id), @js($reward->label()))">Tambah Stok</button>
    <button type="button" class="btn btn-outline btn-sm"
            @click="openEdit(@js(route('staff.cs.reward.update', $reward)), @js(['brand' => $reward->brand, 'type' => $reward->type, 'min_stock' => $reward->min_stock, 'source' => $reward->source->value]))">Edit</button>
</div>