{{--
    Cek Hadiah: tombol + modal. Hanya melihat, tidak menyimpan apa pun.
    Butuh variabel $brands (daftar brand). Bisa di-@include di halaman mana saja yang punya $brands.
--}}
<div
    x-data="{
        open: false,
        brand: '',
        amount: '',
        html: '',
        loading: false,
        timer: null,
        seq: 0,
        url: @js(route('staff.cs.reward.rules.check')),
        close() {
            this.open = false;
            clearTimeout(this.timer);
            this.seq++;          // a request still on its way won't fill the next check
            this.brand = '';
            this.amount = '';
            this.html = '';
            this.loading = false;
        },
        show() {
            this.open = true;
            this.$nextTick(() => this.$refs.checkBrand.focus());
        },
        get amountText() {
            return this.amount ? 'Rp ' + Number(this.amount).toLocaleString('id-ID') : '';
        },
        queue() {
            clearTimeout(this.timer);
            this.timer = setTimeout(() => this.run(), 400);
        },
        async run() {
            if (this.brand === '' || this.amount === '') { this.html = ''; return; }

            const id = ++this.seq;   // ignore answers from older, slower requests
            this.loading = true;
            try {
                const params = new URLSearchParams({ brand: this.brand, amount: this.amount });
                const res = await fetch(this.url + '?' + params, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                const text = res.ok ? await res.text() : '';
                if (id === this.seq) this.html = text;
            } catch (e) {
                console.error(e);
                if (id === this.seq) this.html = '';
            } finally {
                if (id === this.seq) this.loading = false;
            }
        },
    }"
    @keydown.escape.window="open && close()"
>
    <button type="button" @click="show()" class="btn btn-brand">Cek Hadiah</button>

    <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-slate-900/50" @click="close()"></div>

        <div class="card relative max-h-[92vh] w-full max-w-xl overflow-y-auto p-6 shadow-xl" x-transition>
            <button type="button" @click="close()" title="Tutup" aria-label="Tutup"
                    class="absolute right-4 top-4 rounded-md p-1.5 text-slate-400 transition hover:bg-[#FBF3E0] hover:text-[#3B2E1A]">
                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                    <path d="M5 5l10 10M15 5L5 15"/>
                </svg>
            </button>

            <h2 class="pr-8 text-xl font-bold text-[#3B2E1A]">Cek Hadiah</h2>
            <p class="mt-1 text-sm text-slate-500">Lihat hadiah apa saja yang bisa didapat customer. Tidak ada yang disimpan.</p>

            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-[#6B4F2E]">Brand</label>
                    <select x-model="brand" x-ref="checkBrand" @change="run()" class="field w-full">
                        <option value="">Pilih brand</option>
                        @foreach ($brands as $name)
                            <option value="{{ $name }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-[#6B4F2E]">Belanja produk brand ini (Rp)</label>
                    <input type="text" x-model="amount" inputmode="numeric" class="field w-full" autocomplete="off"
                           @input="amount = amount.replace(/\D/g, ''); queue()">
                    <p class="mt-1 text-xs text-slate-500" x-text="amountText"></p>
                </div>
            </div>

            <div class="mt-5 border-t border-[#EFE2C2] pt-4" :class="loading ? 'opacity-60' : ''">
                <p x-show="html === ''" class="py-6 text-center text-sm text-slate-500">
                    Pilih brand dan isi total belanja produk brand itu dalam satu struk.
                </p>
                <div x-html="html"></div>
            </div>

            <div class="mt-5 flex flex-wrap items-center justify-between gap-3">
                <p class="text-xs text-slate-500">Kalau hadiah jadi diberikan, catat di tab Riwayat Keluar.</p>
                <button type="button" @click="close()" class="btn btn-outline">Tutup</button>
            </div>
        </div>
    </div>
</div>