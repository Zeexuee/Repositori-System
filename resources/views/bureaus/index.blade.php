@extends('layouts.app')

@section('title', 'Kelola Biro & Akun Biro')

@section('content')
    <div x-data="{
            showCreateBureau: false,
            showCreateAccount: false,
            editBureau: null,
            editAccount: null,
            createAccountBureauMode: 'existing',
        }"
        class="space-y-6">

        <!-- Header -->
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-5 border-b border-slate-200/80">
            <div>
                <div class="flex items-center gap-2.5">
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">
                        Master Biro & Akun Login Biro
                    </h1>
                </div>
                <p class="text-xs text-slate-500 mt-1">
                    Dikelola oleh Staf dan Direksi. Akun Biro hanya memiliki akses ke portal Repositori SK Kampus.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('decrees.index') }}"
                    class="px-4 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-xs font-bold rounded-xl shadow-2xs transition-all">
                    ← Kembali ke Repositori SK
                </a>
                <button type="button" @click="showCreateBureau = true"
                    class="px-4 py-2 bg-white hover:bg-slate-50 text-slate-800 border border-slate-300 text-xs font-bold rounded-xl shadow-2xs transition-all cursor-pointer">
                    + Tambah Unit Biro
                </button>
                <button type="button" @click="showCreateAccount = true"
                    class="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold rounded-xl shadow-xs transition-all cursor-pointer">
                    + Buat Akun Login Biro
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

        <!-- Pencarian Cepat -->
        <form method="GET" action="{{ route('bureaus.index') }}" class="flex flex-col sm:flex-row gap-2.5 max-w-xl">
            <input type="text" name="search" value="{{ $search }}"
                placeholder="Cari nama biro, kode biro, atau nama/email akun..."
                class="flex-1 px-4 py-2.5 bg-white border border-slate-300 rounded-xl text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900">
            <button type="submit"
                class="px-4 py-2.5 bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold rounded-xl transition-all cursor-pointer">
                Cari
            </button>
            @if ($search !== '')
                <a href="{{ route('bureaus.index') }}"
                    class="px-4 py-2.5 bg-white hover:bg-slate-50 text-slate-600 border border-slate-300 text-xs font-semibold rounded-xl text-center">
                    Reset
                </a>
            @endif
        </form>

        <!-- Bagian 1: Daftar Akun Login Biro -->
        <section class="bg-white border border-slate-200 rounded-2xl shadow-2xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 bg-slate-50/70 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Daftar Akun Login Biro ({{ $biroAccounts->count() }})</h2>
                    <p class="text-[11px] text-slate-500">Akun ini digunakan oleh staf/perwakilan biro kampus untuk mencari dan mengajukan SK.</p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-100/80 border-b border-slate-200 text-slate-700 font-bold uppercase text-[11px] tracking-wider">
                            <th class="py-3 px-4">Nama Akun / PIC</th>
                            <th class="py-3 px-4">Email Login</th>
                            <th class="py-3 px-4">Unit Biro</th>
                            <th class="py-3 px-4">Dibuat</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($biroAccounts as $acc)
                            <tr class="hover:bg-slate-50/60 transition-colors">
                                <td class="py-3 px-4 font-bold text-slate-900">{{ $acc->name }}</td>
                                <td class="py-3 px-4 font-mono text-slate-600">{{ $acc->email }}</td>
                                <td class="py-3 px-4">
                                    @if ($acc->bureau)
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-800 border border-slate-200">
                                            {{ $acc->bureau->display_name }}
                                        </span>
                                    @else
                                        <span class="text-slate-400 italic">Belum ditetapkan</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-slate-500 font-mono text-[11px]">
                                    {{ $acc->created_at?->format('d/m/Y') ?? '-' }}
                                </td>
                                <td class="py-3 px-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2">
                                        <button type="button"
                                            @click="editAccount = {
                                                id: {{ $acc->id }},
                                                name: @js($acc->name),
                                                email: @js($acc->email),
                                                bureau_id: @js($acc->bureau_id ?? ''),
                                                actionUrl: @js(route('bureaus.accounts.update', $acc))
                                            }"
                                            class="px-2.5 py-1 bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 font-bold rounded-lg cursor-pointer">
                                            Edit / Reset Sandi
                                        </button>
                                        <form action="{{ route('bureaus.accounts.destroy', $acc) }}" method="POST"
                                            onsubmit="return confirm('Hapus akun Biro {{ addslashes($acc->name) }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="px-2.5 py-1 bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 font-bold rounded-lg cursor-pointer">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-8 text-center text-slate-400 italic">
                                    Belum ada akun login Biro terdaftar. Klik "+ Buat Akun Login Biro" untuk menambahkan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Bagian 2: Master Unit Biro Kampus -->
        <section class="bg-white border border-slate-200 rounded-2xl shadow-2xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 bg-slate-50/70">
                <h2 class="text-sm font-bold text-slate-900">Daftar Master Unit Biro ({{ $bureaus->count() }})</h2>
                <p class="text-[11px] text-slate-500">Digunakan sebagai identitas pemilik SK dan pilihan izin akses dokumen Confidential.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-100/80 border-b border-slate-200 text-slate-700 font-bold uppercase text-[11px] tracking-wider">
                            <th class="py-3 px-4">Nama Biro</th>
                            <th class="py-3 px-4">Kode</th>
                            <th class="py-3 px-4 text-center">Akun</th>
                            <th class="py-3 px-4 text-center">Arsip SK</th>
                            <th class="py-3 px-4 text-center">Status</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($bureaus as $bureau)
                            <tr class="hover:bg-slate-50/60 transition-colors">
                                <td class="py-3 px-4">
                                    <span class="font-bold text-slate-900 block">{{ $bureau->name }}</span>
                                    @if ($bureau->description)
                                        <span class="text-[11px] text-slate-500">{{ $bureau->description }}</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 font-mono font-bold text-slate-700">{{ $bureau->code ?: '-' }}</td>
                                <td class="py-3 px-4 text-center font-mono font-bold text-slate-800">{{ $bureau->users_count }}</td>
                                <td class="py-3 px-4 text-center font-mono font-bold text-slate-800">{{ $bureau->owned_decrees_count }}</td>
                                <td class="py-3 px-4 text-center">
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $bureau->is_active ? 'bg-slate-900 text-white' : 'bg-slate-200 text-slate-600' }}">
                                        {{ $bureau->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2">
                                        <button type="button"
                                            @click="editBureau = {
                                                id: @js($bureau->id),
                                                name: @js($bureau->name),
                                                code: @js($bureau->code ?? ''),
                                                description: @js($bureau->description ?? ''),
                                                is_active: {{ $bureau->is_active ? 'true' : 'false' }},
                                                actionUrl: @js(route('bureaus.update', $bureau))
                                            }"
                                            class="px-2.5 py-1 bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 font-bold rounded-lg cursor-pointer">
                                            Edit
                                        </button>
                                        <form action="{{ route('bureaus.destroy', $bureau) }}" method="POST"
                                            onsubmit="return confirm('Hapus biro {{ addslashes($bureau->name) }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="px-2.5 py-1 bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 font-bold rounded-lg cursor-pointer">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center text-slate-400 italic">
                                    Belum ada Master Biro terdaftar.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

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

        <!-- Modal Buat Akun Login Biro -->
        <template x-teleport="body">
            <div x-show="showCreateAccount" x-cloak
                class="fixed inset-0 z-[100000] flex items-center justify-center p-4"
                @keydown.escape.window="showCreateAccount = false">
                <div class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm" @click="showCreateAccount = false"></div>
                <div class="relative bg-white rounded-2xl border border-slate-300 shadow-2xl w-full max-w-lg overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                        <h3 class="text-sm font-bold text-slate-900">Buat Akun Login Biro Baru</h3>
                        <button type="button" @click="showCreateAccount = false" class="text-xs font-semibold text-slate-500 hover:text-slate-900 cursor-pointer">Tutup</button>
                    </div>
                    <form action="{{ route('bureaus.accounts.store') }}" method="POST" class="p-6 space-y-4">
                        @csrf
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

                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
                            <div class="flex items-center gap-2">
                                <button type="button" @click="createAccountBureauMode = 'existing'"
                                    :class="createAccountBureauMode === 'existing' ? 'bg-slate-900 text-white' : 'bg-white text-slate-700 border border-slate-300'"
                                    class="px-3 py-1 rounded-lg text-[11px] font-bold cursor-pointer">
                                    Pilih Biro Terdaftar
                                </button>
                                <button type="button" @click="createAccountBureauMode = 'new'"
                                    :class="createAccountBureauMode === 'new' ? 'bg-slate-900 text-white' : 'bg-white text-slate-700 border border-slate-300'"
                                    class="px-3 py-1 rounded-lg text-[11px] font-bold cursor-pointer">
                                    + Sekaligus Buat Biro Baru
                                </button>
                            </div>

                            <div x-show="createAccountBureauMode === 'existing'">
                                <label class="block text-xs font-bold text-slate-700 mb-1">Unit Biro *</label>
                                <select name="bureau_id" :disabled="createAccountBureauMode !== 'existing'"
                                    class="w-full px-3.5 py-2.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900">
                                    <option value="">-- Pilih Unit Biro --</option>
                                    @foreach ($allBureaus as $bureau)
                                        <option value="{{ $bureau->id }}">{{ $bureau->display_name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div x-show="createAccountBureauMode === 'new'" x-cloak class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Nama Biro Baru *</label>
                                    <input type="text" name="new_bureau_name" :disabled="createAccountBureauMode !== 'new'"
                                        placeholder="Contoh: Biro Keuangan"
                                        class="w-full px-3 py-2 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Kode</label>
                                    <input type="text" name="new_bureau_code" :disabled="createAccountBureauMode !== 'new'"
                                        placeholder="KEU"
                                        class="w-full px-3 py-2 bg-white border border-slate-300 rounded-xl text-sm font-mono uppercase text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900">
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-2">
                            <button type="button" @click="showCreateAccount = false" class="px-4 py-2 bg-white border border-slate-300 text-slate-700 text-xs font-bold rounded-xl cursor-pointer">Batal</button>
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
                                @foreach ($allBureaus as $bureau)
                                    <option value="{{ $bureau->id }}">{{ $bureau->display_name }}</option>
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
