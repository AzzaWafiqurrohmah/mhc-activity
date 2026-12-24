@extends('layouts.app')

@section('title', 'Aktivitas Harian')

@section('content')
@php
    $shiftLabels = ['morning' => 'Pagi', 'afternoon' => 'Siang'];

    $oldStatus  = old('status', $log?->status->value ?? 'present');
    $oldShift   = old('shift', $log?->shift?->value ?? '');
    $checkedIds = array_map('intval', old('task_ids', $log ? $log->tasks->pluck('id')->all() : []));
    $oldNote    = old('other_note', $log?->other_note ?? '');

    $startEditing = $log === null || old('_editing');

    $seg    = 'cursor-pointer rounded-md border px-4 py-1.5 text-sm transition';
    $segOn  = 'border-transparent bg-[var(--brand)] font-medium text-white shadow-sm';
    $segOff = 'border-transparent text-stone-500 hover:text-stone-700';
    $baris  = 'flex cursor-pointer items-center gap-3 rounded-lg border px-3 py-2.5 text-sm transition';
@endphp

<div
     x-data="{
        status: @js($oldStatus),
        shift: @js($oldShift),
        taskIds: @js($checkedIds),
        editing: {{ $startEditing ? 'true' : 'false' }},
        saved: {{ session('saved') ? 'true' : 'false' }},
        remaining: {{ $canEdit ? $secondsLeft : 0 }},
        timer: null,
        init() {
            if (this.saved) setTimeout(() => this.saved = false, 2500);

            if (this.remaining > 0) {
                const deadline = Date.now() + this.remaining * 1000;
                this.timer = setInterval(() => {
                    this.remaining = Math.max(0, Math.round((deadline - Date.now()) / 1000));
                    if (this.remaining === 0) {
                        clearInterval(this.timer);
                        // waktu edit habis: muat ulang supaya server menampilkan versi read-only
                        setTimeout(() => window.location.reload(), 1200);
                    }
                }, 500);
            }
        },
        get countdown() {
            const m = Math.floor(this.remaining / 60), s = this.remaining % 60;
            return String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
        },
        has(id) { return this.taskIds.some(v => v == id); },
     }">

    {{-- Notif singkat "Berhasil disimpan" --}}
    <div x-show="saved" x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 -translate-y-2"
         x-transition:leave="transition ease-in duration-300"
         x-transition:leave-end="opacity-0"
         class="fixed right-6 top-4 z-50 flex items-center gap-2 rounded-md border border-emerald-200
                bg-emerald-50 px-4 py-2.5 text-sm font-medium text-emerald-800 shadow-lg">
        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2.5"
             stroke-linecap="round" stroke-linejoin="round"><path d="M4 10l4 4 8-8"/></svg>
        Berhasil disimpan
    </div>

    <div class="mb-5">
        <h1 class="text-2xl font-semibold text-stone-800">Aktivitas Harian</h1>
        <p class="text-sm text-stone-400">{{ $today->copy()->locale('id')->translatedFormat('l, d F Y') }}</p>
    </div>

    {{-- ============ FORM (belum isi, atau sedang edit dalam 15 menit) ============ --}}
    @if ($log === null || $canEdit)
        <form x-show="editing" x-cloak method="POST"
              action="{{ $log ? route('staff.logs.update') : route('staff.logs.store') }}"
              class="space-y-4">
            @csrf
            @if ($log)
                @method('PUT')
                <input type="hidden" name="_editing" value="1">
            @endif

            {{-- Status + shift --}}
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-white shadow-[0_2px_12px_rgba(120,90,50,0.06)] px-5 py-4">
                <div class="inline-flex rounded-lg bg-stone-100 p-1">
                    @foreach (['present' => 'Masuk', 'off' => 'Off'] as $value => $label)
                        <label class="{{ $seg }}" :class="status === '{{ $value }}' ? '{{ $segOn }}' : '{{ $segOff }}'">
                            <input type="radio" name="status" value="{{ $value }}" x-model="status" class="sr-only">
                            {{ $label }}
                        </label>
                    @endforeach
                </div>

                <div x-show="status === 'present'" x-cloak class="inline-flex rounded-lg bg-stone-100 p-1">
                    @foreach ($shiftLabels as $value => $label)
                        <label class="{{ $seg }}" :class="shift === '{{ $value }}' ? '{{ $segOn }}' : '{{ $segOff }}'">
                            <input type="radio" name="shift" value="{{ $value }}" x-model="shift"
                                   :disabled="status !== 'present'" class="sr-only">
                            {{ $label }}
                        </label>
                    @endforeach
                </div>
            </div>

            @if ($errors->hasAny(['status', 'shift', 'task_ids', 'task_ids.*', 'other_note']))
                <div class="bg-red-50 px-5 py-3 text-sm text-red-600">
                    @foreach (['status', 'shift', 'task_ids', 'task_ids.*', 'other_note'] as $field)
                        @error($field)
                            <p>{{ $message }}</p>
                        @enderror
                    @endforeach
                </div>
            @endif

            <p x-show="status === 'off'" x-cloak class="rounded-xl bg-white shadow-[0_2px_12px_rgba(120,90,50,0.06)] px-5 py-8 text-center text-sm text-stone-500">
                Hari ini kamu Off. Langsung simpan aja.
            </p>

            {{-- Tugas + catatan --}}
            <div x-show="status === 'present'" x-cloak class="overflow-hidden rounded-xl bg-white shadow-[0_2px_12px_rgba(120,90,50,0.06)]">
                <p class="border-b border-stone-100 px-5 py-4 font-semibold text-stone-800">Tugas yang dikerjakan</p>
                <div class="grid grid-cols-1 gap-2 p-4 sm:grid-cols-2 xl:grid-cols-3">
                    @forelse ($tasks as $task)
                        <label class="{{ $baris }}"
                               :class="has({{ $task->id }}) ? 'border-[var(--brand)] bg-[var(--brand-soft)]' : 'border-stone-200 hover:bg-stone-50'">
                            <input type="checkbox" name="task_ids[]" value="{{ $task->id }}"
                                   x-model="taskIds" :disabled="status !== 'present'" class="sr-only">
                            <span class="grid h-5 w-5 shrink-0 place-items-center rounded-md border text-xs"
                                  :class="has({{ $task->id }}) ? 'border-[var(--brand)] bg-[var(--brand)] text-white' : 'border-stone-300 text-transparent'">✓</span>
                            <span class="text-stone-700">{{ $task->name }}</span>
                        </label>
                    @empty
                        <p class="col-span-full text-sm text-stone-500">
                            Divisi kamu belum punya tugas aktif. Hubungi admin, atau isi catatan di bawah.
                        </p>
                    @endforelse
                </div>

                <div class="px-4 pb-4">
                    <label for="other-note" class="mb-1.5 block text-sm font-medium text-stone-700">
                        Kendala / catatan <span class="font-normal text-stone-400">(opsional)</span>
                    </label>
                    <textarea id="other-note" name="other_note" rows="3" maxlength="200"
                              :disabled="status !== 'present'"
                              class="block w-full resize-none rounded-lg border border-stone-200 bg-stone-50 px-3 py-2.5 text-sm text-stone-700 transition placeholder:text-stone-400 focus:border-[var(--brand)] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[var(--brand-soft)]"
                              placeholder="Contoh: komplain barang rusak, masih nunggu gudang">{{ $oldNote }}</textarea>
                </div>
            </div>

            {{-- Bawah --}}
            <div class="flex items-center justify-between gap-3 px-1">
                <p class="text-sm text-stone-400">
                    @if ($log)
                        Sisa waktu edit <span class="font-mono" x-text="countdown"></span>
                    @else
                        <span x-show="status === 'present'"><span x-text="taskIds.length"></span> tugas dipilih</span>
                    @endif
                </p>

                <div class="flex gap-2">
                    @if ($log)
                        <button type="button" @click="window.location.reload()"
                                class="rounded-lg px-4 py-2 text-sm text-stone-500 hover:bg-stone-100">Batal</button>
                    @endif
                    <button type="submit"
                            class="rounded-lg bg-[var(--brand)] px-6 py-2 text-sm font-medium text-white hover:bg-[var(--brand-dark)]">Simpan</button>
                </div>
            </div>
        </form>
    @endif

    {{-- ============ SUDAH TERSIMPAN ============ --}}
    @if ($log)
        <div x-show="!editing" x-cloak class="overflow-hidden rounded-xl bg-white shadow-[0_2px_12px_rgba(120,90,50,0.06)]">
            <div class="flex items-center justify-between gap-3 border-b border-stone-100 px-5 py-4">
                <p class="text-sm font-medium text-stone-700">
                    @if ($log->status === \App\LogStatus::Off)
                        Off
                    @else
                        Masuk · Shift {{ $shiftLabels[$log->shift?->value ?? ''] ?? '-' }}
                    @endif
                </p>

                @if ($canEdit)
                    <button type="button" @click="editing = true"
                            class="rounded-lg border border-stone-200 px-3 py-1.5 text-sm text-stone-600 hover:bg-stone-50">
                        Edit <span class="ml-1 font-mono text-stone-400" x-text="countdown"></span>
                    </button>
                @endif
            </div>

            @if ($log->status === \App\LogStatus::Off)
                <p class="px-5 py-8 text-center text-sm text-stone-500">Hari ini kamu Off. Selamat istirahat.</p>
            @else
                @foreach ($log->tasks->sortBy('sort_order') as $task)
                    <div class="flex items-center gap-3 border-b border-stone-100 px-5 py-3.5 text-sm text-stone-700">
                        <span class="grid h-5 w-5 shrink-0 place-items-center rounded-md border border-[#CDB58E] bg-[#F4EDE2] text-xs text-[#80603A]">✓</span>
                        {{ $task->name }}
                    </div>
                @endforeach

                @if ($log->other_note)
                    <p class="px-5 py-3.5 text-sm text-stone-500">{{ $log->other_note }}</p>
                @endif
            @endif
        </div>
    @endif
</div>
@endsection