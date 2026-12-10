@extends('layouts.app')

@section('title', 'Komplain')

@section('content')
@php
    use App\Models\Complaint;

    $cols  = 'lg:grid-cols-[minmax(6rem,0.8fr)_minmax(8rem,1.3fr)_minmax(9rem,1.7fr)_minmax(9rem,1.6fr)_minmax(10rem,1.6fr)_6.5rem]';
    $label = 'mb-1.5 block text-sm font-semibold text-[#6B4F2E]';
    $err   = 'mt-1 text-xs text-red-600';
@endphp

<div x-data="{
        open: {{ old('_mode') ? 'true' : 'false' }},
        mode: @js(old('_mode', 'create')),
        action: @js(old('_action', route('staff.cs.complaint.store'))),
        lookupUrl: @js(route('staff.cs.complaint.products.lookup')),
        c: @js($js),
        product: { name: '', division: '', state: null },
        f: {
            complained_on: @js(old('complained_on', '')),
            customer_name: @js(old('customer_name', '')),
            customer_phone: @js(old('customer_phone', '')),
            reference_number: @js(old('reference_number', '')),
            type: @js(old('type', '')),
            barcode: @js(old('barcode', '')),
            cause: @js(old('cause', '')),
            cause_other: @js(old('cause_other', '')),
            status: @js(old('status', 'selesai')),
            result: @js(old('result', '')),
            in_warranty: @js(old('in_warranty', '')),
            warranty_card: @js(old('warranty_card', '')),
            within_7_days: @js((bool) old('within_7_days')),
            exception_reason: @js(old('exception_reason', '')),
            approved_by: @js(old('approved_by', '')),
            note: @js(old('note', '')),
        },
        get isClaim() { return this.f.type === this.c.claimType; },
        get isDone() { return this.f.status === this.c.doneStatus; },
        get isException() {
            return !this.f.within_7_days && this.isClaim && this.isDone && this.f.result === this.c.replaced
                && (this.f.in_warranty === '0' || this.f.warranty_card === this.c.cardNotBrought);
        },
        get isSwap7() { return this.isClaim && this.f.within_7_days; },
        get canSave() {
            return !((this.isClaim || this.f.barcode.trim() !== '') && this.product.state !== 'ok');
        },
        blank() {
            const d = new Date(), p = n => String(n).padStart(2, '0');
            return {
                complained_on: d.getFullYear() + '-' + p(d.getMonth() + 1) + '-' + p(d.getDate()),
                customer_name: '', customer_phone: '', reference_number: '', type: '', barcode: '',
                cause: '', cause_other: '', status: this.c.doneStatus, result: '',
                in_warranty: '', warranty_card: '', within_7_days: false, exception_reason: '', approved_by: '', note: '',
            };
        },
        show() {
            this.open = true;
            this.$nextTick(() => this.$refs.first.focus());
        },
        create() {
            this.mode = 'create';
            this.action = @js(route('staff.cs.complaint.store'));
            this.f = this.blank();
            this.product = { name: '', division: '', state: null };
            this.show();
        },
        edit(url, data, finish = false) {
            const { product_name, ...rest } = data;
            this.mode = 'edit';
            this.action = url;
            this.f = { ...this.blank(), ...rest };
            if (finish) { this.f.status = this.c.doneStatus; }
            this.product = { name: product_name, division: '', state: product_name ? 'ok' : null };
            this.show();
        },
        typeChanged() {
            if (this.isClaim) { return; }
            this.f.in_warranty = '';
            this.f.warranty_card = '';
            this.f.within_7_days = false;
            if (this.c.claimOnlyResults.includes(this.f.result)) { this.f.result = ''; }
        },
        async lookup() {
            const code = this.f.barcode.trim();
            if (code === '') { this.product = { name: '', division: '', state: null }; return; }
            this.product.state = 'loading';
            try {
                const res = await fetch(this.lookupUrl + '?barcode=' + encodeURIComponent(code), {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                });
                const data = await res.json();
                this.product = { name: data.name ?? '', division: data.division ?? '', state: data.found ? 'ok' : 'missing' };
            } catch (e) {
                console.error(e);
                this.product.state = 'missing';
            }
        },
    }"
    @keydown.escape.window="open = false">

    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold tracking-tight text-[#3B2E1A]">Komplain</h1>
            <p class="mt-1 text-base font-medium text-[#6B4F2E]">Catatan komplain pelanggan, termasuk klaim garansi, dan tindak lanjutnya antar shift.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('staff.cs.complaint.analysis') }}" class="btn btn-outline">Analisis</a>
            <button type="button" @click="create()" class="btn btn-brand">+ Catat Komplain</button>
        </div>
    </div>

    <div x-data="liveTable({
            url: @js(route('staff.cs.complaint.index')),
            search: @js($search),
            perPage: @js($perPage),
            filters: {
                from: @js($filters['from']), to: @js($filters['to']), type: @js($filters['type']),
                status: @js($filters['status']), cause: @js($filters['cause']), sort: @js($sort),
            },
            regions: ['complaint-list'],
         })">

        @if ($openCount > 0)
            <div class="mb-4 rounded-md border border-amber-300 bg-amber-50 px-4 py-3 text-[15px] font-semibold text-amber-900">
                {{ $openCount }} komplain masih perlu tindak lanjut.
            </div>
        @endif

        <div class="card mb-4 space-y-2 p-3 text-sm">
            <div class="flex items-center gap-2">
            <input type="text" x-model="search" @input.debounce.300ms="load()" autocomplete="off"
                   placeholder="Cari komplain..." class="field min-w-0 flex-1">
            <button type="button" class="btn btn-outline shrink-0"
                    @click="search = ''; Object.keys(filters).forEach(k => filters[k] = (k === 'sort' ? 'newest' : '')); load()">
                Reset
            </button>
            </div>
            <div class="flex flex-wrap items-center gap-2">
            <button type="button" class="btn btn-sm shrink-0 whitespace-nowrap"
                    :class="filters.from === @js($today) && filters.to === @js($today) ? 'btn-brand' : 'btn-outline'"
                    @click="filters.from = (filters.from === @js($today) && filters.to === @js($today)) ? '' : @js($today); filters.to = filters.from; load()">
                Hari ini
            </button>
            <select x-model="filters.status" @change="load()" class="field min-w-[9rem] flex-1">
                <option value="">Semua status</option>
                @foreach ($statuses as $value => $text)
                    <option value="{{ $value }}">{{ $text }}</option>
                @endforeach
            </select>
            <select x-model="filters.type" @change="load()" class="field min-w-[9rem] flex-1">
                <option value="">Semua jenis</option>
                @foreach ($types as $type)
                    <option value="{{ $type }}">{{ $type }}</option>
                @endforeach
            </select>
            <select x-model="filters.cause" @change="load()" class="field min-w-[12rem] flex-[2]">
                <option value="">Semua penyebab</option>
                @foreach ($causes as $cause)
                    <option value="{{ $cause }}">{{ $cause }}</option>
                @endforeach
            </select>
            <input type="date" x-model="filters.from" @change="load()" class="field min-w-[9rem] flex-1">
            <span class="text-slate-500">s/d</span>
            <input type="date" x-model="filters.to" @change="load()" class="field min-w-[9rem] flex-1">
            </div>
        </div>

        <div class="card overflow-hidden">
            <div id="complaint-list" @click="onPageClick($event)" :class="loading ? 'opacity-60' : ''" class="transition-opacity">
                <div class="hidden items-center gap-x-4 border-b border-[#E2C47F] bg-[#F7ECD0] px-5 py-3 text-[13px] font-semibold text-[#6B4F2E] lg:grid {{ $cols }}">
                    <button type="button" class="text-left font-semibold"
                            @click="filters.sort = filters.sort === 'newest' ? 'oldest' : 'newest'; load()">
                        Tanggal {{ $sort === 'newest' ? '↓' : '↑' }}
                    </button>
                    <span>Pelanggan</span>
                    <span>Barang</span>
                    <span>Jenis dan penyebab</span>
                    <span>Status dan hasil</span>
                    <span class="text-center">Aksi</span>
                </div>

                <div class="divide-y divide-[#EFE2C2]">
                    @forelse ($complaints as $complaint)
                        @php
                            $isOpen = $complaint->status === Complaint::STATUS_OPEN;
                            $age    = (int) $complaint->complained_on->diffInDays(today(), true);
                        @endphp

                        <div class="grid items-start gap-x-4 gap-y-2 px-5 py-4 text-[15px] hover:bg-[#FFF8E6] {{ $cols }} {{ $isOpen ? 'bg-amber-50/60' : '' }}">
                            <div>
                                <p class="font-semibold text-slate-800">{{ $complaint->complained_on->format('d/m/Y') }}</p>
                                @if ($isOpen)
                                    <p class="text-[13px] font-medium text-amber-800">{{ $age === 0 ? 'Hari ini' : $age . ' hari lalu' }}</p>
                                @endif
                            </div>
                            <div class="min-w-0">
                                <p class="font-semibold text-[#3B2E1A]">{{ $complaint->customer_name }}</p>
                                <p class="text-[13px] text-slate-600">{{ $complaint->customer_phone }}</p>
                                <p class="font-mono text-[13px] text-slate-500">{{ $complaint->reference_number }}</p>
                            </div>
                            <div class="min-w-0">
                                <p class="font-semibold text-[#3B2E1A]">{{ $complaint->product_name ?? '-' }}</p>
                                <p class="font-mono text-[13px] text-slate-500">{{ $complaint->product_barcode }}</p>
                            </div>
                            <div class="min-w-0 break-words">
                                <p class="text-[13px] text-slate-500">{{ $complaint->type }}</p>
                                <p class="font-medium text-slate-800">{{ $complaint->cause }}</p>
                                <p class="text-[13px] text-slate-600">{{ $complaint->cause_other }}</p>
                                @if (! $isOpen && $complaint->note)
                                    <p class="mt-1 text-[13px] italic text-slate-500">{{ $complaint->note }}</p>
                                @endif
                            </div>
                            <div class="min-w-0 break-words">
                                <span class="inline-block rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $isOpen ? 'bg-amber-100 text-amber-800' : 'bg-green-100 text-green-800' }}">
                                    {{ $isOpen ? 'Perlu tindak lanjut' : 'Selesai' }}
                                </span>
                                <p class="mt-1 font-medium text-slate-800">{{ $isOpen ? ($complaint->note ?: 'Belum ada catatan.') : $complaint->result }}</p>
                                @if ($complaint->within_7_days && $complaint->approved_by)
                                    <p class="text-[13px] text-slate-600">Tukar 7 hari, disetujui {{ $complaint->approved_by }}</p>
                                @endif
                                @if ($complaint->is_exception)
                                    <span class="inline-block rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-semibold text-red-800"
                                          title="{{ $complaint->exception_reason }} (disetujui {{ $complaint->approved_by }})">Kebijakan khusus</span>
                                @endif
                                <p class="text-[12px] text-slate-500">
                                    {{ $isOpen ? 'Dicatat ' . $complaint->created_by_name : 'Oleh ' . ($complaint->resolved_by_name ?? $complaint->created_by_name) }}
                                </p>
                            </div>
                            <div class="w-28 lg:w-full">
                                <button type="button" class="btn btn-sm w-full {{ $isOpen ? 'btn-brand' : 'btn-outline' }}"
                                        @click="edit(@js(route('staff.cs.complaint.update', $complaint)), @js([
                                            'complained_on'    => $complaint->complained_on->format('Y-m-d'),
                                            'customer_name'    => $complaint->customer_name,
                                            'customer_phone'   => $complaint->customer_phone ?? '',
                                            'reference_number' => $complaint->reference_number ?? '',
                                            'type'             => $complaint->type,
                                            'barcode'          => $complaint->product_barcode ?? '',
                                            'product_name'     => $complaint->product_name ?? '',
                                            'cause'            => $complaint->cause,
                                            'cause_other'      => $complaint->cause_other ?? '',
                                            'status'           => $complaint->status,
                                            'result'           => $complaint->result ?? '',
                                            'in_warranty'      => $complaint->in_warranty === null ? '' : ($complaint->in_warranty ? '1' : '0'),
                                            'warranty_card'    => $complaint->warranty_card ?? '',
                                            'within_7_days'    => (bool) $complaint->within_7_days,
                                            'exception_reason' => $complaint->exception_reason ?? '',
                                            'approved_by'      => $complaint->approved_by ?? '',
                                            'note'             => $complaint->note ?? '',
                                        ]), {{ $isOpen ? 'true' : 'false' }})">
                                    {{ $isOpen ? 'Selesaikan' : 'Edit' }}
                                </button>
                            </div>
                        </div>
                    @empty
                        <p class="px-5 py-14 text-center text-slate-500">Tidak ada komplain yang cocok dengan pencarian atau filter ini.</p>
                    @endforelse
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-[#EFE2C2] bg-[#FBF3E0] px-5 py-3 text-sm text-[#6B4F2E]">
                    <p data-total="{{ $complaints->total() }}" class="font-medium">Menampilkan {{ $complaints->count() }} dari {{ $complaints->total() }} data</p>
                    <div class="flex flex-wrap items-center gap-4">
                        <label class="flex items-center gap-2 font-medium">
                            Tampilkan
                            <select x-model="perPage" @change="load()" class="field py-1.5">
                                @foreach ($perPageOptions as $n)
                                    <option value="{{ $n }}" @selected($perPage === $n)>{{ $n }}</option>
                                @endforeach
                            </select>
                        </label>
                        {{ $complaints->links('pagination.compact') }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal catat / edit --}}
    <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" x-init="if (f.barcode) lookup()">
        <div class="absolute inset-0 bg-slate-900/50" @click="open = false"></div>
        <div class="card relative max-h-[92vh] w-full max-w-2xl overflow-y-auto p-6 shadow-xl" x-transition>
            <h2 class="text-xl font-bold text-[#3B2E1A]" x-text="mode === 'edit' ? 'Edit Komplain' : 'Catat Komplain'"></h2>

            <form method="POST" :action="action" class="mt-5 space-y-4"
                  @keydown.enter="if ($event.target.tagName === 'INPUT') $event.preventDefault()">
                @csrf
                <input type="hidden" name="_method" value="PUT" :disabled="mode !== 'edit'">
                <input type="hidden" name="_mode" :value="mode">
                <input type="hidden" name="_action" :value="action">

                <div>
                    <label class="{{ $label }}">Status komplain</label>
                    <div class="grid gap-2 sm:grid-cols-2">
                        @foreach ($statuses as $value => $text)
                            <label class="flex cursor-pointer items-center gap-2 rounded-md border px-3 py-2.5 font-semibold"
                                   :class="f.status === @js($value) ? 'border-[#6B4F2E] bg-[#FBF3E0] text-[#3B2E1A]' : 'border-slate-300 text-slate-600'">
                                <input type="radio" name="status" value="{{ $value }}" x-model="f.status"> {{ $text }}
                            </label>
                        @endforeach
                    </div>
                    <p class="{{ $err }}">{{ $errors->first('status') }}</p>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="{{ $label }}">Tanggal komplain</label>
                        <input type="date" name="complained_on" x-model="f.complained_on" class="field w-full">
                        <p class="{{ $err }}">{{ $errors->first('complained_on') }}</p>
                    </div>
                    <div>
                        <label class="{{ $label }}">Jenis komplain</label>
                        <select name="type" x-model="f.type" @change="typeChanged()" x-ref="first" class="field w-full">
                            <option value="">Pilih jenis</option>
                            @foreach ($types as $type)
                                <option value="{{ $type }}">{{ $type }}</option>
                            @endforeach
                        </select>
                        <p class="{{ $err }}">{{ $errors->first('type') }}</p>
                    </div>
                    <div>
                        <label class="{{ $label }}">Nama pelanggan</label>
                        <input type="text" name="customer_name" x-model="f.customer_name" class="field w-full" autocomplete="off">
                        <p class="{{ $err }}">{{ $errors->first('customer_name') }}</p>
                    </div>
                    <div>
                        <label class="{{ $label }}">No. HP (opsional)</label>
                        <input type="text" name="customer_phone" x-model="f.customer_phone" inputmode="tel" class="field w-full" autocomplete="off">
                        <p class="{{ $err }}">{{ $errors->first('customer_phone') }}</p>
                    </div>
                    <div>
                        <label class="{{ $label }}" x-text="isClaim ? 'Barcode produk (wajib)' : 'Barcode produk (opsional)'"></label>
                        <input type="text" name="barcode" x-model="f.barcode" @input.debounce.400ms="lookup()" @keydown.enter="lookup()"
                               class="field w-full font-mono" autocomplete="off">
                        <p class="{{ $err }}">{{ $errors->first('barcode') }}</p>
                        <p class="text-sm text-slate-500" x-show="product.state === 'loading'">Mencari...</p>
                        <p class="text-sm font-semibold text-[#3B2E1A]" x-show="product.state === 'ok'"
                           x-text="product.name + (product.division ? ' (' + product.division + ')' : '')"></p>
                        <p class="text-sm font-medium text-red-700" x-show="product.state === 'missing'">Barcode belum terdaftar. Hubungi admin.</p>
                    </div>
                    <div>
                        <label class="{{ $label }}">No. DO / nota (opsional)</label>
                        <input type="text" name="reference_number" x-model="f.reference_number" class="field w-full font-mono" autocomplete="off">
                        <p class="{{ $err }}">{{ $errors->first('reference_number') }}</p>
                    </div>
                </div>

                <div>
                    <label class="{{ $label }}">Penyebab komplain</label>
                    <select name="cause" x-model="f.cause" class="field w-full">
                        <option value="">Pilih penyebab</option>
                        @foreach ($causes as $cause)
                            <option value="{{ $cause }}">{{ $cause }}</option>
                        @endforeach
                    </select>
                    <p class="{{ $err }}">{{ $errors->first('cause') }}</p>
                    <div x-show="f.cause === c.otherCause" x-cloak>
                        <input type="text" name="cause_other" x-model="f.cause_other" :disabled="f.cause !== c.otherCause"
                               class="field w-full" placeholder="Tulis penyebabnya" autocomplete="off">
                        <p class="{{ $err }}">{{ $errors->first('cause_other') }}</p>
                    </div>
                </div>

                <label class="flex items-center gap-2 font-semibold text-[#3B2E1A]" x-show="isClaim" x-cloak>
                    <input type="checkbox" name="within_7_days" value="1" x-model="f.within_7_days" :disabled="!isClaim">
                    Masih dalam 7 hari (aturan tukar barang)
                </label>

                <div class="grid gap-4 sm:grid-cols-2" x-show="isClaim && !f.within_7_days" x-cloak>
                    <div>
                        <label class="{{ $label }}">Masih garansi?</label>
                        <select name="in_warranty" x-model="f.in_warranty" :disabled="!isClaim || f.within_7_days" class="field w-full">
                            <option value="">Pilih</option>
                            <option value="1">Ya</option>
                            <option value="0">Tidak</option>
                        </select>
                        <p class="{{ $err }}">{{ $errors->first('in_warranty') }}</p>
                    </div>
                    <div x-show="f.in_warranty !== '0'">
                        <label class="{{ $label }}">Kartu garansi</label>
                        <select name="warranty_card" x-model="f.warranty_card" :disabled="!isClaim || f.within_7_days || f.in_warranty === '0'" class="field w-full">
                            <option value="">Pilih</option>
                            @foreach ($warrantyCards as $card)
                                <option value="{{ $card }}">{{ $card }}</option>
                            @endforeach
                        </select>
                        <p class="{{ $err }}">{{ $errors->first('warranty_card') }}</p>
                    </div>
                </div>

                <div x-show="isDone" x-cloak>
                    <label class="{{ $label }}">Hasil penanganan</label>
                    <select name="result" x-model="f.result" :disabled="!isDone" class="field w-full">
                        <option value="">Pilih hasil</option>
                        @foreach ($results as $result)
                            <option value="{{ $result }}" :disabled="c.claimOnlyResults.includes(@js($result)) && !isClaim">{{ $result }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-slate-500">"Retur" di sini hanya label hasil. Catat barangnya di menu Retur.</p>
                    <p class="{{ $err }}">{{ $errors->first('result') }}</p>
                </div>

                <div class="space-y-3 rounded-md border border-red-200 bg-red-50 p-4" x-show="isException || isSwap7" x-cloak
                     :class="isSwap7 && '!border-[#E2C47F] !bg-[#FBF3E0]'">
                    <p class="text-sm font-semibold text-red-800" x-show="isException">Kebijakan khusus: isi alasan dan siapa yang menyetujui.</p>
                    <div x-show="isException">
                        <label class="{{ $label }}">Alasan</label>
                        <input type="text" name="exception_reason" x-model="f.exception_reason" :disabled="!isException" class="field w-full" autocomplete="off">
                        <p class="{{ $err }}">{{ $errors->first('exception_reason') }}</p>
                    </div>
                    <div>
                        <label class="{{ $label }}">Disetujui oleh (MOD)</label>
                        <input type="text" name="approved_by" x-model="f.approved_by" :disabled="!isException && !isSwap7" class="field w-full" autocomplete="off">
                        <p class="{{ $err }}">{{ $errors->first('approved_by') }}</p>
                    </div>
                </div>

                <div>
                    <label class="{{ $label }}" x-text="isDone ? 'Catatan (opsional)' : 'Catatan serah terima: apa yang ditunggu / harus dilakukan?'"></label>
                    <textarea name="note" x-model="f.note" rows="3" class="field w-full"></textarea>
                    <p class="{{ $err }}">{{ $errors->first('note') }}</p>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="open = false" class="btn btn-outline">Batal</button>
                    <button type="submit" class="btn btn-brand" :disabled="!canSave">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection