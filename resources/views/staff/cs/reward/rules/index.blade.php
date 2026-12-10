@extends('layouts.app')

@section('title', 'Hadiah')

@section('content')
@php
    $m       = old('_modal');
    $reopen  = in_array($m, ['rule', 'settings'], true);
    $pick    = fn (string $modal, string $key, $default = '') => $m === $modal ? old($key, $default) : $default;
@endphp

<div
    x-data="{
        modal:  @js($reopen ? $m : null),
        label:  @js($reopen ? old('_label', '') : ''),
        action: @js($reopen ? old('_action', '') : ''),
        editing: @js($m === 'rule' && old('_method') === 'PUT'),
        ruleForm: {
            reward_id:    @js($pick('rule', 'reward_id')),
            type:         @js($pick('rule', 'type', 'min_purchase')),
            min_amount:   @js($pick('rule', 'min_amount')),
            is_multiple:  @js((bool) $pick('rule', 'is_multiple', false)),
            max_qty:      @js($pick('rule', 'max_qty')),
            product_note: @js($pick('rule', 'product_note')),
            min_qty:      @js($pick('rule', 'min_qty')),
            notes:        @js($pick('rule', 'notes')),
        },
        settingsForm: {
            is_active:    @js($m === 'settings' ? (bool) old('is_active') : true),
            choice_group: @js($pick('settings', 'choice_group')),
        },
        openCreateRule(rewardId = '') {
            this.label = '';
            this.action = @js(route('staff.cs.reward.rules.store'));
            this.editing = false;
            this.ruleForm = { reward_id: rewardId, type: 'min_purchase', min_amount: '', is_multiple: false,
                              max_qty: '', product_note: '', min_qty: '', notes: '' };
            this.modal = 'rule';
            this.$nextTick(() => this.$refs.ruleFirst.focus());
        },
        openEditRule(action, label, data) {
            this.label = label;
            this.action = action;
            this.editing = true;
            this.ruleForm = { reward_id: '', ...data };
            this.modal = 'rule';
            this.$nextTick(() => this.$refs.ruleFirst.focus());
        },
        openSettings(action, label, data) {
            this.label = label;
            this.action = action;
            this.settingsForm = { ...data };
            this.modal = 'settings';
        },
    }"
    @keydown.escape.window="modal = null"
>

    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold tracking-tight text-[#3B2E1A]">Hadiah</h1>
            <p class="mt-1 text-base font-medium text-[#6B4F2E]">Ketentuan tiap hadiah dan cek hadiah yang bisa didapat customer.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <button type="button" @click="openCreateRule()" class="btn btn-outline">+ Tambah Ketentuan</button>
            @include('staff.cs.reward.rules._check-modal')
        </div>
    </div>

    @include('staff.cs.reward._tabs')

    <div x-data="liveTable({
            url: @js(route('staff.cs.reward.rules.index')),
            search: @js($search),
            perPage: @js($perPage),
            filters: { brand: @js($filters['brand']) },
            regions: ['reward-list'],
         })">

        <div class="card mb-4 p-4">
            <div class="flex flex-wrap items-center gap-3">
                <div class="relative min-w-[16rem] flex-1">
                    <svg class="pointer-events-none absolute left-3.5 top-1/2 h-[18px] w-[18px] -translate-y-1/2 text-slate-400"
                         viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                        <circle cx="9" cy="9" r="6"/><path d="M14 14l4 4"/>
                    </svg>
                    <input type="text" x-model="search" @input.debounce.300ms="load()" autocomplete="off"
                           placeholder="Cari brand atau jenis hadiah..."
                           class="field w-full text-base" style="padding-left: 2.6rem">
                </div>

                <select x-model="filters.brand" @change="load()" class="field">
                    <option value="">Semua brand</option>
                    @foreach ($brands as $name)
                        <option value="{{ $name }}">{{ $name }}</option>
                    @endforeach
                </select>

                <button type="button" class="btn btn-outline" @click="search = ''; filters.brand = ''; load()">Reset</button>
            </div>
        </div>

        <div class="card overflow-hidden">
            <div id="reward-list" @click="onPageClick($event)" :class="loading ? 'opacity-60' : ''" class="transition-opacity">

                @forelse ($rewards->getCollection()->groupBy('brand') as $brandName => $items)
                    <div class="border-b border-[#E2C47F] bg-[#F7ECD0] px-5 py-2.5 text-sm font-bold uppercase tracking-wide text-[#6B4F2E]">
                        {{ $brandName }}
                    </div>

                    <div class="divide-y divide-[#EFE2C2] border-b border-[#EFE2C2]">
                        @foreach ($items as $reward)
                            <div class="px-5 py-4 {{ $reward->is_active ? '' : 'bg-slate-50' }}">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <p class="text-[15px] font-semibold {{ $reward->is_active ? 'text-[#3B2E1A]' : 'text-slate-500' }}">
                                            {{ $reward->type }}
                                        </p>
                                        <div class="mt-1 flex flex-wrap items-center gap-2 text-[13px] text-slate-500">
                                            <span>Stok {{ number_format($reward->stock, 0, ',', '.') }}</span>
                                            @unless ($reward->is_active)
                                                <span class="rounded bg-slate-200 px-2 py-0.5 text-xs font-semibold text-slate-700">Nonaktif</span>
                                            @endunless
                                            @if ($reward->choice_group)
                                                <span class="rounded bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800">
                                                    Grup pilihan: {{ $reward->choice_group }}
                                                </span>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="flex gap-2">
                                        <button type="button" class="btn btn-gold btn-sm"
                                                @click="openCreateRule(@js($reward->id))">+ Ketentuan</button>
                                        <button type="button" class="btn btn-outline btn-sm"
                                                @click="openSettings(@js(route('staff.cs.reward.rules.settings', $reward)), @js($reward->label()),
                                                    @js(['is_active' => $reward->is_active, 'choice_group' => $reward->choice_group ?? '']))">Grup & Status</button>
                                    </div>
                                </div>

                                <ul class="mt-3 space-y-2">
                                    @forelse ($reward->rules as $rule)
                                        <li class="flex flex-wrap items-center justify-between gap-2 rounded-md border border-[#EFE2C2] bg-[#FFFCF4] px-3 py-2">
                                            <div class="text-[14px]">
                                                @unless ($loop->first)
                                                    <span class="mr-1 text-xs font-bold text-[#946A32]">ATAU</span>
                                                @endunless
                                                <span class="font-semibold text-[#3B2E1A]">{{ $rule->type->label() }}:</span>
                                                <span class="text-slate-700">{{ $rule->summary() }}</span>
                                                @if ($rule->notes)
                                                    <p class="text-[13px] text-slate-500">{{ $rule->notes }}</p>
                                                @endif
                                            </div>
                                            <div class="flex gap-2">
                                                <button type="button" class="btn btn-outline btn-sm"
                                                        @click="openEditRule(@js(route('staff.cs.reward.rules.update', $rule)), @js($reward->label()), @js($rule->formData()))">Edit</button>
                                                <form method="POST" action="{{ route('staff.cs.reward.rules.destroy', $rule) }}"
                                                      onsubmit="return confirm('Hapus ketentuan ini?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-outline btn-sm text-red-700">Hapus</button>
                                                </form>
                                            </div>
                                        </li>
                                    @empty
                                        <li class="text-[13px] italic text-slate-500">Belum ada ketentuan.</li>
                                    @endforelse
                                </ul>
                            </div>
                        @endforeach
                    </div>
                @empty
                    <div class="px-5 py-14 text-center text-base text-slate-500">
                        Belum ada hadiah yang cocok. Hadiah dan brand baru ditambahkan lewat "+ Hadiah Baru" di tab Stok.
                    </div>
                @endforelse

                <div class="flex flex-col gap-3 border-t border-[#EFE2C2] bg-[#FBF3E0] px-5 py-3 text-sm text-[#6B4F2E]
                            sm:flex-row sm:items-center sm:justify-between">
                    <p data-total="{{ $rewards->total() }}" class="font-medium">Menampilkan {{ $rewards->count() }} dari {{ $rewards->total() }} hadiah</p>
                    <div class="flex flex-wrap items-center gap-4">
                        <label class="flex items-center gap-2 font-medium">
                            Tampilkan
                            <select x-model="perPage" @change="load()" class="field py-1.5">
                                @foreach ($perPageOptions as $n)
                                    <option value="{{ $n }}" @selected($perPage === $n)>{{ $n }}</option>
                                @endforeach
                            </select>
                        </label>
                        {{ $rewards->links('pagination.compact') }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <datalist id="reward-group-list">
        @foreach ($groups as $name) <option value="{{ $name }}"></option> @endforeach
    </datalist>

    {{-- Modal: tambah / edit ketentuan --}}
    <div x-show="modal === 'rule'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-slate-900/50" @click="modal = null"></div>
        <div class="card relative max-h-[92vh] w-full max-w-lg overflow-y-auto p-6 shadow-xl" x-transition>
            <h2 class="text-xl font-bold text-[#3B2E1A]" x-text="editing ? 'Edit Ketentuan' : 'Tambah Ketentuan'"></h2>
            <p class="mt-1 text-sm font-semibold text-[#946A32]" x-text="label"></p>

            <form method="POST" :action="action" class="mt-5 space-y-4">
                @csrf
                <template x-if="editing"><input type="hidden" name="_method" value="PUT"></template>
                <input type="hidden" name="_modal" value="rule">
                <input type="hidden" name="_label" :value="label">
                <input type="hidden" name="_action" :value="action">

                {{-- Tambah: pilih hadiahnya. Edit: hadiah tidak bisa dipindah, cukup ditampilkan di judul. --}}
                <div x-show="!editing">
                    <label class="mb-1.5 block text-sm font-semibold text-[#6B4F2E]">Hadiah</label>
                    <select name="reward_id" x-model="ruleForm.reward_id" class="field w-full">
                        <option value="">Pilih hadiah</option>
                        @foreach ($rewardOptions->groupBy('brand') as $brandName => $options)
                            <optgroup label="{{ $brandName }}">
                                @foreach ($options as $option)
                                    <option value="{{ $option->id }}">{{ $option->type }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-slate-500">Brand atau hadiah belum ada? Tambahkan dulu lewat "+ Hadiah Baru" di tab Stok.</p>
                    @if ($m === 'rule') <p class="mt-1 text-xs text-red-600">{{ $errors->first('reward_id') }}</p> @endif
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-[#6B4F2E]">Tipe ketentuan</label>
                    <select name="type" x-model="ruleForm.type" x-ref="ruleFirst" class="field w-full">
                        @foreach ($ruleTypes as $value => $text)
                            <option value="{{ $value }}">{{ $text }}</option>
                        @endforeach
                    </select>
                    @if ($m === 'rule') <p class="mt-1 text-xs text-red-600">{{ $errors->first('type') }}</p> @endif
                </div>

                {{-- Minimal belanja --}}
                <div x-show="ruleForm.type === 'min_purchase'" class="space-y-4">
                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-[#6B4F2E]">Minimal belanja (Rp)</label>
                        <input type="text" name="min_amount" x-model="ruleForm.min_amount" inputmode="numeric" class="field w-full"
                               @input="ruleForm.min_amount = ruleForm.min_amount.replace(/\D/g, '')" autocomplete="off">
                        <p class="mt-1 text-xs text-slate-500">Dihitung dari total belanja produk brand ini dalam satu struk.</p>
                        @if ($m === 'rule') <p class="mt-1 text-xs text-red-600">{{ $errors->first('min_amount') }}</p> @endif
                    </div>

                    <label class="flex items-start gap-3">
                        <input type="checkbox" name="is_multiple" value="1" x-model="ruleForm.is_multiple" class="mt-1">
                        <span>
                            <span class="block text-sm font-semibold text-[#6B4F2E]">Berlaku kelipatan</span>
                            <span class="block text-xs text-slate-500">Contoh: minimal 1 juta, belanja 2,3 juta dapat 2.</span>
                        </span>
                    </label>

                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-[#6B4F2E]">Maks per struk</label>
                        <input type="number" name="max_qty" x-model="ruleForm.max_qty" min="1" step="1" class="field w-full">
                        <p class="mt-1 text-xs text-slate-500">Opsional. Kosongkan kalau tidak dibatasi.</p>
                        @if ($m === 'rule') <p class="mt-1 text-xs text-red-600">{{ $errors->first('max_qty') }}</p> @endif
                    </div>
                </div>

                {{-- Beli produk tertentu --}}
                <div x-show="ruleForm.type === 'specific_product'" class="space-y-4">
                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-[#6B4F2E]">Produk yang harus dibeli</label>
                        <input type="text" name="product_note" x-model="ruleForm.product_note" class="field w-full" autocomplete="off">
                        @if ($m === 'rule') <p class="mt-1 text-xs text-red-600">{{ $errors->first('product_note') }}</p> @endif
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-[#6B4F2E]">Minimal jumlah beli</label>
                        <input type="number" name="min_qty" x-model="ruleForm.min_qty" min="1" step="1" class="field w-full">
                        <p class="mt-1 text-xs text-slate-500">Opsional. Kosongkan kalau berapa pun jumlahnya boleh.</p>
                        @if ($m === 'rule') <p class="mt-1 text-xs text-red-600">{{ $errors->first('min_qty') }}</p> @endif
                    </div>
                </div>

                {{-- Kebijakan sales --}}
                <p x-show="ruleForm.type === 'discretionary'" class="rounded-md bg-[#FBF3E0] p-3 text-xs text-[#6B4F2E]">
                    Hadiah ini diberikan sesuai keputusan sales, tanpa syarat belanja. Tulis catatan kalau perlu.
                </p>

                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-[#6B4F2E]">Catatan</label>
                    <input type="text" name="notes" x-model="ruleForm.notes" class="field w-full" autocomplete="off"
                           placeholder="Opsional">
                    @if ($m === 'rule') <p class="mt-1 text-xs text-red-600">{{ $errors->first('notes') }}</p> @endif
                </div>

                <p class="text-xs text-slate-500">
                    Kalau satu hadiah punya beberapa ketentuan, customer cukup memenuhi salah satunya.
                </p>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="modal = null" class="btn btn-outline">Batal</button>
                    <button type="submit" class="btn btn-brand">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal: atur hadiah (aktif + grup pilihan) --}}
    <div x-show="modal === 'settings'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-slate-900/50" @click="modal = null"></div>
        <div class="card relative w-full max-w-lg p-6 shadow-xl" x-transition>
            <h2 class="text-xl font-bold text-[#3B2E1A]">Grup & Status</h2>
            <p class="mt-1 text-sm font-semibold text-[#946A32]" x-text="label"></p>

            <form method="POST" :action="action" class="mt-5 space-y-4">
                @csrf
                @method('PUT')
                <input type="hidden" name="_modal" value="settings">
                <input type="hidden" name="_label" :value="label">
                <input type="hidden" name="_action" :value="action">

                <label class="flex items-start gap-3">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" x-model="settingsForm.is_active" class="mt-1">
                    <span>
                        <span class="block text-sm font-semibold text-[#6B4F2E]">Aktif</span>
                        <span class="block text-xs text-slate-500">
                            Hadiah nonaktif tidak muncul di Cek Hadiah. Ketentuannya tetap tersimpan.
                        </span>
                    </span>
                </label>

                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-[#6B4F2E]">Grup pilihan</label>
                    <input type="text" name="choice_group" x-model="settingsForm.choice_group" list="reward-group-list"
                           class="field w-full" autocomplete="off">
                    <p class="mt-1 text-xs text-slate-500">
                        Opsional. Isi nama yang sama untuk hadiah dari brand yang sama kalau customer hanya boleh pilih salah satu.
                    </p>
                    @if ($m === 'settings') <p class="mt-1 text-xs text-red-600">{{ $errors->first('choice_group') ?: $errors->first('is_active') }}</p> @endif
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="modal = null" class="btn btn-outline">Batal</button>
                    <button type="submit" class="btn btn-brand">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection