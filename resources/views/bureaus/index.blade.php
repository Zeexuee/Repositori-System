@extends('layouts.app')

@section('title', 'Kelola Biro & Akun Biro')

@section('content')
    <div x-data="bureauDirectory()" class="space-y-6">

        <!-- Header dengan Search Bar Terpusat (Serupa Surat Masuk / Surat Keluar) -->
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between pb-4 border-b border-slate-200/80 gap-4">
            <!-- Judul -->
            <div class="flex-shrink-0">
                <h1 class="text-2xl font-bold text-slate-900 tracking-tight whitespace-nowrap">
                    Master Unit Biro
                </h1>

            </div>

            <!-- Search Bar Terpusat Tanpa Tombol Cari (Live Search) -->
            <div class="flex-1 max-w-2xl mx-auto w-full">
                <div class="relative">
                    <input type="text"
                        x-model="searchQuery"
                        @input.debounce.400ms="performSearch()"
                        @keydown.escape="clearSearch()"
                        autocomplete="off"
                        aria-label="Cari unit biro atau akun biro"
                        :aria-busy="isSearching"
                        placeholder="Cari nama biro, kode biro, atau nama/email akun..."
                        class="w-full px-5 py-3 bg-white border-2 border-slate-300 rounded-xl text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-slate-900 shadow-sm transition-all">
                    <div x-show="isSearching" x-cloak class="absolute right-4 top-1/2 -translate-y-1/2 text-[11px] font-semibold text-slate-400">
                        Mencari...
                    </div>
                </div>
                <div x-show="searchQuery.trim().length > 0" x-cloak class="mt-1 text-xs text-slate-500 text-center">
                    <span x-text="totalResults"></span> unit biro ditemukan
                    <button type="button" @click="clearSearch()" class="ml-2 text-slate-700 hover:text-slate-900 font-semibold underline cursor-pointer">
                        Reset
                    </button>
                </div>
                <p x-show="searchError" x-cloak x-text="searchError" role="alert"
                    class="mt-1 text-xs text-slate-700 font-medium text-center"></p>
            </div>

            <!-- Tombol Aksi -->
            <div class="flex flex-wrap items-center gap-2.5 flex-shrink-0">
                <button type="button" @click="showCreateBureau = true"
                    class="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold rounded-xl shadow-xs transition-all cursor-pointer">
                    + Tambah Unit Biro
                </button>
            </div>
        </div>

        @if ($errors->any())
            <div class="p-4 rounded-2xl bg-slate-100 border-l-4 border-l-slate-900 text-xs text-slate-900 space-y-1">
                <p class="font-bold">Terjadi kesalahan input:</p>
                <ul class="list-disc list-inside space-y-0.5 text-slate-700">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Sub-bar Ringkasan -->
        <div class="flex items-center justify-between gap-3">
            <h2 class="text-sm font-bold text-slate-900">
                Daftar Unit Biro (<span x-text="totalResults">{{ $bureaus->count() }}</span>)
            </h2>
        </div>

        <!-- Grid Card Daftar Master Unit Biro -->
        <div x-ref="cardsContainer">
            @include('bureaus.partials.cards')
        </div>

        <!-- Modal Kelola Akun Login Khusus Satu Biro -->
        <template x-teleport="body">
            <div x-show="activeBureauAccounts !== null" x-cloak
                class="fixed inset-0 z-[100000] flex items-center justify-center p-4"
                @keydown.escape.window="activeBureauAccounts = null">
                <div class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm" @click="activeBureauAccounts = null"></div>
                <div class="relative bg-white rounded-2xl border border-slate-300 shadow-2xl w-full max-w-2xl max-h-[85vh] overflow-hidden flex flex-col"
                    x-show="activeBureauAccounts">
                    <div class="px-6 py-4 border-b border-slate-200 flex items-start justify-between gap-4">
                        <div class="min-w-0">
                            <h3 class="text-sm font-bold text-slate-900 truncate"
                                x-text="activeBureauAccounts ? 'Akun Login — ' + activeBureauAccounts.display_name : ''"></h3>
                            <p class="text-[11px] text-slate-500 mt-0.5">
                                Daftar akun login yang terhubung pada unit biro ini.
                            </p>
                        </div>
                        <button type="button" @click="activeBureauAccounts = null"
                            class="text-xs font-semibold text-slate-500 hover:text-slate-900 cursor-pointer flex-shrink-0">
                            Tutup
                        </button>
                    </div>

                    <div class="p-6 overflow-y-auto space-y-3 bg-slate-50/50">
                        <template x-if="activeBureauAccounts && activeBureauAccounts.accounts.length === 0">
                            <div class="p-6 bg-white border border-slate-200 rounded-xl text-center space-y-2">
                                <p class="text-xs font-semibold text-slate-700">
                                    Belum ada akun login untuk biro ini.
                                </p>
                                <p class="text-[11px] text-slate-500">
                                    Tambahkan akun agar perwakilan biro ini dapat mengakses Repositori SK.
                                </p>
                            </div>
                        </template>

                        <template x-if="activeBureauAccounts && activeBureauAccounts.accounts.length > 0">
                            <div class="space-y-2.5">
                                <template x-for="acc in activeBureauAccounts.accounts" :key="acc.id">
                                    <div class="p-4 bg-white border border-slate-200 rounded-xl flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                        <div class="min-w-0">
                                            <p class="text-xs font-bold text-slate-900 truncate" x-text="acc.name"></p>
                                            <p class="text-xs font-mono text-slate-600 truncate" x-text="acc.email"></p>
                                            <p class="text-[10px] font-mono text-slate-400 mt-0.5"
                                                x-text="'Dibuat: ' + acc.created_at"></p>
                                        </div>

                                        <div class="flex items-center gap-2 flex-shrink-0">
                                            <button type="button"
                                                @click="openEditAccountFromBureau(acc)"
                                                class="px-2.5 py-1.5 bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 text-xs font-bold rounded-lg cursor-pointer">
                                                Edit / Reset Sandi
                                            </button>
                                            <form :action="acc.destroyUrl" method="POST"
                                                @submit="if (!confirm('Hapus akun Biro ' + acc.name + '?')) $event.preventDefault()">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                    class="px-2.5 py-1.5 bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 text-xs font-bold rounded-lg cursor-pointer">
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </template>
                    </div>

                    <div class="px-6 py-4 bg-white border-t border-slate-200 flex items-center justify-end gap-2">
                        <button type="button" @click="activeBureauAccounts = null"
                            class="px-4 py-2 bg-white border border-slate-300 text-slate-700 text-xs font-bold rounded-xl cursor-pointer">
                            Tutup
                        </button>
                        <button type="button"
                            @click="openCreateAccount(activeBureauAccounts?.id)"
                            class="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold rounded-xl cursor-pointer">
                            + Tambah Akun Biro Ini
                        </button>
                    </div>
                </div>
            </div>
        </template>

        <!-- Modal Tambah Unit Biro -->
        <template x-teleport="body">
            <div x-show="showCreateBureau" x-cloak
                class="fixed inset-0 z-[100000] flex items-center justify-center p-4"
                @keydown.escape.window="showCreateBureau = false">
                <div class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm" @click="showCreateBureau = false"></div>
                <div class="relative bg-white rounded-2xl border border-slate-300 shadow-2xl w-full max-w-md overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                        <h3 class="text-sm font-bold text-slate-900">Tambah Unit Biro Baru</h3>
                        <button type="button" @click="showCreateBureau = false" class="text-xs font-semibold text-slate-500 hover:text-slate-900 cursor-pointer">Tutup</button>
                    </div>
                    <form action="{{ route('bureaus.store') }}" method="POST" class="p-6 space-y-4">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nama Biro *</label>
                            <input type="text" name="name" required placeholder="Contoh: Biro Administrasi Akademik"
                                class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Kode Singkat (Opsional)</label>
                            <input type="text" name="code" placeholder="Contoh: BAAK"
                                class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm font-mono uppercase text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Keterangan (Opsional)</label>
                            <textarea name="description" rows="2" placeholder="Deskripsi singkat unit/biro..."
                                class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900"></textarea>
                        </div>
                        <div class="flex items-center justify-end gap-2 pt-2">
                            <button type="button" @click="showCreateBureau = false" class="px-4 py-2 bg-white border border-slate-300 text-slate-700 text-xs font-bold rounded-xl cursor-pointer">Batal</button>
                            <button type="submit" class="px-5 py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold rounded-xl cursor-pointer">Simpan Biro</button>
                        </div>
                    </form>
                </div>
            </div>
        </template>

        <!-- Modal Edit Unit Biro -->
        <template x-teleport="body">
            <div x-show="editBureau !== null" x-cloak
                class="fixed inset-0 z-[100000] flex items-center justify-center p-4"
                @keydown.escape.window="editBureau = null">
                <div class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm" @click="editBureau = null"></div>
                <div class="relative bg-white rounded-2xl border border-slate-300 shadow-2xl w-full max-w-md overflow-hidden" x-show="editBureau">
                    <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                        <h3 class="text-sm font-bold text-slate-900">Edit Unit Biro</h3>
                        <button type="button" @click="editBureau = null" class="text-xs font-semibold text-slate-500 hover:text-slate-900 cursor-pointer">Tutup</button>
                    </div>
                    <form :action="editBureau?.actionUrl" method="POST" class="p-6 space-y-4">
                        @csrf
                        @method('PUT')
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nama Biro *</label>
                            <input type="text" name="name" x-model="editBureau.name" required
                                class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Kode Singkat</label>
                            <input type="text" name="code" x-model="editBureau.code"
                                class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm font-mono uppercase text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Keterangan</label>
                            <textarea name="description" rows="2" x-model="editBureau.description"
                                class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900"></textarea>
                        </div>
                        <label class="flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" x-model="editBureau.is_active"
                                class="w-4 h-4 rounded border-slate-300 text-slate-900 focus:ring-slate-900">
                            <span>Biro Aktif</span>
                        </label>
                        <div class="flex items-center justify-end gap-2 pt-2">
                            <button type="button" @click="editBureau = null" class="px-4 py-2 bg-white border border-slate-300 text-slate-700 text-xs font-bold rounded-xl cursor-pointer">Batal</button>
                            <button type="submit" class="px-5 py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold rounded-xl cursor-pointer">Simpan Perubahan</button>
                        </div>
                    </form>
                </div>
            </div>
        </template>

        <!-- Modal Buat Akun Login Biro (Khusus Biro Terpilih dari Card) -->
        <template x-teleport="body">
            <div x-show="createAccountBureau !== null" x-cloak
                class="fixed inset-0 z-[100000] flex items-center justify-center p-4"
                @keydown.escape.window="createAccountBureau = null">
                <div class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm" @click="createAccountBureau = null"></div>
                <div class="relative bg-white rounded-2xl border border-slate-300 shadow-2xl w-full max-w-md overflow-hidden" x-show="createAccountBureau">
                    <div class="px-6 py-4 border-b border-slate-200 flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h3 class="text-sm font-bold text-slate-900">Buat Akun Login Biro Baru</h3>
                            <p class="text-[11px] text-slate-500 mt-0.5 truncate"
                                x-text="createAccountBureau ? 'Unit Biro: ' + createAccountBureau.display_name : ''"></p>
                        </div>
                        <button type="button" @click="createAccountBureau = null" class="text-xs font-semibold text-slate-500 hover:text-slate-900 cursor-pointer flex-shrink-0">Tutup</button>
                    </div>
                    <form action="{{ route('bureaus.accounts.store') }}" method="POST" class="p-6 space-y-4">
                        @csrf
                        <input type="hidden" name="bureau_id" :value="createAccountBureau?.id">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nama Akun / PIC Biro *</label>
                            <input type="text" name="name" required placeholder="Contoh: Admin Biro Akademik"
                                class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Email Login *</label>
                            <input type="email" name="email" required placeholder="akademik@kampus.ac.id"
                                class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Kata Sandi (Min. 8 Karakter) *</label>
                            <input type="password" name="password" required minlength="8" placeholder="Masukkan kata sandi awal..."
                                class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900">
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-2">
                            <button type="button" @click="createAccountBureau = null" class="px-4 py-2 bg-white border border-slate-300 text-slate-700 text-xs font-bold rounded-xl cursor-pointer">Batal</button>
                            <button type="submit" class="px-5 py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold rounded-xl cursor-pointer">Buat Akun Biro</button>
                        </div>
                    </form>
                </div>
            </div>
        </template>

        <!-- Modal Edit Akun Biro -->
        <template x-teleport="body">
            <div x-show="editAccount !== null" x-cloak
                class="fixed inset-0 z-[100000] flex items-center justify-center p-4"
                @keydown.escape.window="editAccount = null">
                <div class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm" @click="editAccount = null"></div>
                <div class="relative bg-white rounded-2xl border border-slate-300 shadow-2xl w-full max-w-md overflow-hidden" x-show="editAccount">
                    <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                        <h3 class="text-sm font-bold text-slate-900">Edit Akun Login Biro</h3>
                        <button type="button" @click="editAccount = null" class="text-xs font-semibold text-slate-500 hover:text-slate-900 cursor-pointer">Tutup</button>
                    </div>
                    <form :action="editAccount?.actionUrl" method="POST" class="p-6 space-y-4">
                        @csrf
                        @method('PUT')
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nama Akun / PIC *</label>
                            <input type="text" name="name" x-model="editAccount.name" required
                                class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Email Login *</label>
                            <input type="email" name="email" x-model="editAccount.email" required
                                class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Unit Biro *</label>
                            <select name="bureau_id" x-model="editAccount.bureau_id" required
                                class="w-full px-3.5 py-2.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900">
                                @foreach ($allBureausList as $bureau)
                                    <option value="{{ $bureau->id }}">
                                        {{ $bureau->display_name }}{{ $bureau->is_active ? '' : ' [Nonaktif]' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Reset Kata Sandi (Opsional)</label>
                            <input type="password" name="password" minlength="8" placeholder="Kosongkan jika tidak ingin diubah"
                                class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900">
                        </div>
                        <div class="flex items-center justify-end gap-2 pt-2">
                            <button type="button" @click="editAccount = null" class="px-4 py-2 bg-white border border-slate-300 text-slate-700 text-xs font-bold rounded-xl cursor-pointer">Batal</button>
                            <button type="submit" class="px-5 py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold rounded-xl cursor-pointer">Simpan Perubahan</button>
                        </div>
                    </form>
                </div>
            </div>
        </template>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('bureauDirectory', () => ({
                searchQuery: @js($search),
                isSearching: false,
                searchError: '',
                searchController: null,
                totalResults: {{ $bureaus->count() }},
                bureausMap: @js($bureausPayload),

                showCreateBureau: false,
                createAccountBureau: null,
                editBureau: null,
                editAccount: null,
                activeBureauAccounts: null,

                openBureauAccounts(bureauId) {
                    const data = this.bureausMap[bureauId];
                    if (!data) return;
                    this.activeBureauAccounts = data;
                },

                openEditBureau(bureauId) {
                    const data = this.bureausMap[bureauId];
                    if (!data) return;
                    this.editBureau = {
                        id: data.id,
                        name: data.name,
                        code: data.code,
                        description: data.description,
                        is_active: Boolean(data.is_active),
                        actionUrl: data.actionUrl,
                    };
                },

                openCreateAccount(bureauId) {
                    const data = this.bureausMap[bureauId];
                    if (!data) return;
                    this.activeBureauAccounts = null;
                    this.createAccountBureau = data;
                },

                openEditAccountFromBureau(acc) {
                    this.activeBureauAccounts = null;
                    this.editAccount = {
                        id: acc.id,
                        name: acc.name,
                        email: acc.email,
                        bureau_id: acc.bureau_id || '',
                        actionUrl: acc.updateUrl,
                    };
                },

                async performSearch() {
                    this.searchController?.abort();

                    const controller = new AbortController();
                    const url = new URL(@js(route('bureaus.index')), window.location.origin);
                    const normalizedSearch = this.searchQuery.trim();

                    if (normalizedSearch !== '') {
                        url.searchParams.set('search', normalizedSearch);
                    }

                    this.searchController = controller;
                    this.isSearching = true;
                    this.searchError = '';

                    try {
                        const response = await fetch(url.toString(), {
                            signal: controller.signal,
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json',
                            },
                        });

                        if (!response.ok) {
                            throw new Error('Gagal memuat hasil pencarian.');
                        }

                        const data = await response.json();
                        if (typeof data.html !== 'string') {
                            throw new Error('Format respons pencarian tidak valid.');
                        }

                        this.bureausMap = { ...this.bureausMap, ...(data.bureausMap || {}) };
                        this.$refs.cardsContainer.innerHTML = data.html;
                        this.totalResults = Number(data.total) || 0;

                        window.history.replaceState({}, '', url.toString());
                    } catch (error) {
                        if (error.name !== 'AbortError') {
                            console.error('Bureau search error:', error);
                            this.searchError = 'Pencarian gagal dimuat. Silakan coba lagi.';
                        }
                    } finally {
                        if (this.searchController === controller) {
                            this.searchController = null;
                            this.isSearching = false;
                        }
                    }
                },

                clearSearch() {
                    this.searchQuery = '';
                    this.performSearch();
                },
            }));
        });
    </script>
@endpush
