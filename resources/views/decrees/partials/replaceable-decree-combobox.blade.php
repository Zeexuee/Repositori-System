@php
    $inputLabel = $label ?? 'Apakah SK ini Menggantikan / Mencabut SK Lama?';
    $showOptionalBadge = $optionalBadge ?? true;
    $helperText = $helperText ?? null;
@endphp

<div x-data="{
        open: false,
        search: '',
        loading: false,
        selected: @js($selectedReplaceable ?? null),
        initialItems: @js($initialReplaceableDecrees ?? []),
        items: @js($initialReplaceableDecrees ?? []),
        searchUrl: @js(route('decrees.replaceable-search')),
        excludeId: @js($excludeId ?? ''),
        abortCtrl: null,

        selectItem(item) {
            this.selected = item;
            this.search = '';
            this.open = false;
        },

        clearSelection() {
            this.selected = null;
            this.search = '';
            this.items = this.initialItems;
        },

        openDropdown() {
            this.open = true;
            if (this.search.trim() === '') {
                this.items = this.initialItems;
            }
        },

        async fetchResults() {
            const q = this.search.trim();
            if (q === '') {
                if (this.abortCtrl) this.abortCtrl.abort();
                this.loading = false;
                this.items = this.initialItems;
                return;
            }

            if (this.abortCtrl) this.abortCtrl.abort();
            this.abortCtrl = new AbortController();
            this.loading = true;
            this.open = true;

            try {
                const params = new URLSearchParams({ q });
                if (this.excludeId) {
                    params.set('exclude', this.excludeId);
                }

                const res = await fetch(`${this.searchUrl}?${params.toString()}`, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    signal: this.abortCtrl.signal,
                });

                if (!res.ok) return;
                const data = await res.json();
                this.items = Array.isArray(data.items) ? data.items : [];
            } catch (err) {
                if (err?.name !== 'AbortError') {
                    this.items = [];
                }
            } finally {
                this.loading = false;
            }
        },
    }"
    @click.away="open = false"
    @keydown.escape.window="if (open) open = false"
    class="relative">

    <label for="replaces_decree_search" class="block text-xs font-bold text-slate-700 mb-1.5">
        {{ $inputLabel }}
        @if ($showOptionalBadge)
            <span class="text-slate-400 font-normal">(Opsional)</span>
        @endif
    </label>

    <input type="hidden" name="replaces_decree_id" :value="selected ? selected.id : ''">

    <!-- Kartu SK Terpilih -->
    <div x-show="selected !== null" x-cloak
        class="mb-2 p-3 rounded-xl bg-slate-50 border border-slate-300 flex items-start justify-between gap-3">
        <div class="min-w-0 space-y-0.5">
            <div class="flex flex-wrap items-center gap-1.5">
                <span class="px-2 py-0.5 rounded-md bg-slate-900 text-white text-[11px] font-mono font-bold"
                    x-text="selected?.decree_number"></span>
                <span class="text-[11px] font-semibold text-slate-500"
                    x-text="[selected?.year, selected?.bureau].filter(Boolean).join(' • ')"></span>
                <span x-show="selected"
                    :class="selected?.is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-200 text-slate-700 border-slate-300'"
                    class="px-2 py-0.5 rounded-full border text-[10px] font-bold"
                    x-text="selected?.validity_label"></span>
            </div>
            <p class="text-xs font-semibold text-slate-800 leading-snug" x-text="selected?.title"></p>
        </div>
        <button type="button" @click="clearSelection()"
            class="shrink-0 px-2.5 py-1 rounded-lg bg-white hover:bg-slate-100 border border-slate-300 text-[11px] font-bold text-slate-700 transition-all cursor-pointer">
            Hapus
        </button>
    </div>

    <!-- Input Pencarian -->
    <div class="relative">
        <input id="replaces_decree_search" type="text" x-model="search"
            @focus="openDropdown()"
            @input.debounce.250ms="fetchResults()"
            autocomplete="off"
            :placeholder="selected ? 'Ketik untuk mengganti pilihan SK lama...' : 'Cari nomor SK, judul, kategori, atau biro...'"
            class="w-full pl-9 pr-9 py-2.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-slate-900 transition-all">

        <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M10.5 18a7.5 7.5 0 100-15 7.5 7.5 0 000 15z" />
        </svg>

        <button type="button" x-show="open" x-cloak @click="open = false"
            aria-label="Tutup daftar SK"
            class="absolute right-2.5 top-1/2 -translate-y-1/2 p-1 text-slate-400 hover:text-slate-700 cursor-pointer">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
            </svg>
        </button>
    </div>

    <!-- Dropdown Hasil Pencarian -->
    <div x-show="open" x-cloak x-transition:enter="transition ease-out duration-100"
        x-transition:enter-start="opacity-0 scale-98" x-transition:enter-end="opacity-100 scale-100"
        class="absolute left-0 right-0 mt-1.5 bg-white border border-slate-200 rounded-xl shadow-xl z-50 overflow-hidden">

        <div class="px-3 py-2 border-b border-slate-100 flex items-center justify-between gap-2 bg-slate-50/70">
            <button type="button" @click="clearSelection(); open = false;"
                class="text-xs font-semibold text-slate-600 hover:text-slate-900 cursor-pointer">
                Tidak menggantikan SK lama
            </button>
            <span x-show="loading" x-cloak class="text-[11px] font-semibold text-slate-500">
                Mencari SK...
            </span>
            <span x-show="!loading && search.trim() === ''" class="text-[11px] text-slate-400">
                Menampilkan SK terbaru (ketik untuk mencari semua)
            </span>
        </div>

        <div class="max-h-64 overflow-y-auto divide-y divide-slate-100">
            <template x-if="!loading && items.length === 0">
                <div class="px-4 py-4 text-xs text-slate-500 text-center">
                    Tidak ada SK terbit yang cocok dengan pencarian Anda.
                </div>
            </template>

            <template x-for="item in items" :key="item.id">
                <button type="button" @click="selectItem(item)"
                    :class="selected && selected.id === item.id ? 'bg-slate-100' : 'hover:bg-slate-50'"
                    class="w-full text-left px-3.5 py-2.5 transition-colors cursor-pointer space-y-1">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-1.5 min-w-0">
                            <span class="text-xs font-mono font-bold text-slate-900" x-text="item.decree_number"></span>
                            <span class="text-[11px] text-slate-500"
                                x-text="[item.year, item.bureau].filter(Boolean).join(' • ')"></span>
                        </div>
                        <span :class="item.is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-600 border-slate-200'"
                            class="px-2 py-0.5 rounded-full border text-[10px] font-bold shrink-0"
                            x-text="item.validity_label"></span>
                    </div>
                    <p class="text-xs font-medium text-slate-700 line-clamp-2" x-text="item.title"></p>
                </button>
            </template>
        </div>
    </div>

    @if ($helperText)
        <p class="text-[11px] text-slate-500 mt-1.5">{!! $helperText !!}</p>
    @endif
</div>
