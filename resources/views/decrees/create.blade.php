@extends('layouts.app')

@section('title', 'Unggah SK Baru')

@section('content')
    @php
        $user = auth()->user();
        $isInternal = $user?->isInternalUser() ?? false;
    @endphp

    <div class="max-w-4xl mx-auto space-y-6">
        <!-- Header & Navigasi Kembali -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-200/80">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Unggah SK Baru</h1>
                <p class="text-xs text-slate-500 mt-1">
                    Tambahkan Surat Keputusan resmi ke dalam Repositori SK Kampus.
                </p>
            </div>
            <a href="{{ route('decrees.index') }}"
                class="inline-flex items-center justify-center px-4 py-2 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold rounded-xl border border-slate-300 shadow-2xs transition-all">
                ← Kembali ke Repositori SK
            </a>
        </div>

        <!-- Informasi Alur Persetujuan untuk Biro -->
        @if (! $isInternal)
            <div class="p-4 rounded-2xl bg-slate-100 border border-slate-300 text-xs text-slate-800 leading-relaxed">
                <strong class="text-slate-900">Informasi Alur Review:</strong>
                SK yang Anda unggah sebagai akun Biro akan masuk ke status <strong>Menunggu Review</strong> terlebih dahulu untuk diperiksa dan disetujui oleh Staf atau Direksi sebelum diterbitkan ke biro-biro lainnya.
            </div>
        @endif

        @if ($errors->any())
            <div class="p-4 rounded-2xl bg-slate-100 border-l-4 border-l-slate-900 text-xs text-slate-900 space-y-1">
                <p class="font-bold">Periksa kembali isian formulir:</p>
                <ul class="list-disc list-inside space-y-0.5 text-slate-700">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('decrees.store') }}" method="POST" enctype="multipart/form-data"
            x-data="{
                loading: false,
                isConfidential: {{ old('is_confidential') ? 'true' : 'false' }},
                bureauSearch: ''
            }"
            @submit="loading = true"
            class="space-y-6">
            @csrf

            <!-- Bagian 1: Identitas SK -->
            <div class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 shadow-2xs space-y-4">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700 pb-2 border-b border-slate-100">
                    1. Identitas & Metadata SK
                </h2>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="decree_number" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Nomor SK <span class="text-slate-900">*</span>
                        </label>
                        <input type="text" id="decree_number" name="decree_number" value="{{ old('decree_number') }}" required
                            placeholder="Contoh: 045/SK-REK/XII/2026"
                            class="w-full px-4 py-2.5 bg-white border border-slate-300 rounded-xl text-sm font-mono text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-slate-900">
                        <p class="text-[11px] text-slate-500 mt-1">Ketik persis sesuai nomor resmi yang tertera pada dokumen SK.</p>
                    </div>

                    <div>
                        <label for="category" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Kategori SK <span class="text-slate-900">*</span>
                        </label>
                        <input type="text" id="category" name="category" list="decree-categories-list"
                            value="{{ old('category') }}" required
                            placeholder="Pilih atau ketik kategori SK..."
                            class="w-full px-4 py-2.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-slate-900">
                        <datalist id="decree-categories-list">
                            @foreach ($categories as $cat)
                                <option value="{{ $cat }}"></option>
                            @endforeach
                        </datalist>
                    </div>
                </div>

                <div>
                    <label for="title" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Tentang / Judul SK <span class="text-slate-900">*</span>
                    </label>
                    <input type="text" id="title" name="title" value="{{ old('title') }}" required
                        placeholder="Contoh: Penetapan Kalender Akademik Tahun Ajaran 2026/2027"
                        class="w-full px-4 py-2.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-slate-900">
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="signer_official" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Pejabat Penandatangan / Penerbit
                        </label>
                        <input type="text" id="signer_official" name="signer_official" value="{{ old('signer_official') }}"
                            placeholder="Contoh: Rektor / Ketua Yayasan / Direktur"
                            class="w-full px-4 py-2.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-slate-900">
                    </div>

                    <div>
                        <label for="owner_bureau_id" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Biro Pemilik / Pengusul SK
                        </label>
                        @if ($isInternal)
                            <select id="owner_bureau_id" name="owner_bureau_id"
                                class="w-full px-4 py-2.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-slate-900">
                                <option value="">Pusat / Sekretariat (Tanpa Biro Khusus)</option>
                                @foreach ($bureaus as $bureau)
                                    <option value="{{ $bureau->id }}" {{ old('owner_bureau_id') === $bureau->id ? 'selected' : '' }}>
                                        {{ $bureau->display_name }}
                                    </option>
                                @endforeach
                            </select>
                        @else
                            <input type="text" readonly
                                value="{{ $user?->bureau?->display_name ?? 'Biro Anda' }}"
                                class="w-full px-4 py-2.5 bg-slate-100 border border-slate-200 rounded-xl text-sm font-semibold text-slate-700 cursor-not-allowed">
                        @endif
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="issued_date" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Tanggal Ditetapkan <span class="text-slate-900">*</span>
                        </label>
                        <input type="date" id="issued_date" name="issued_date"
                            value="{{ old('issued_date', now()->toDateString()) }}" required
                            class="w-full px-4 py-2.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-slate-900">
                    </div>
                    <div>
                        <label for="effective_date" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Tanggal Mulai Berlaku <span class="text-slate-400 font-normal">(Opsional)</span>
                        </label>
                        <input type="date" id="effective_date" name="effective_date" value="{{ old('effective_date') }}"
                            class="w-full px-4 py-2.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-slate-900">
                    </div>
                    <div>
                        <label for="expired_date" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Tanggal Berakhir <span class="text-slate-400 font-normal">(Opsional)</span>
                        </label>
                        <input type="date" id="expired_date" name="expired_date" value="{{ old('expired_date') }}"
                            class="w-full px-4 py-2.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-slate-900">
                    </div>
                </div>

                <div>
                    <label for="summary" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Ringkasan Isi / Kata Kunci Pencarian <span class="text-slate-400 font-normal">(Opsional)</span>
                    </label>
                    <textarea id="summary" name="summary" rows="3"
                        placeholder="Tuliskan ringkasan singkat isi SK atau kata kunci tambahan agar biro lain lebih mudah menemukan SK ini..."
                        class="w-full px-4 py-2.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-slate-900">{{ old('summary') }}</textarea>
                </div>
            </div>

            <!-- Bagian 2: Berkas PDF Utama & Lampiran -->
            <div class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 shadow-2xs space-y-4">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700 pb-2 border-b border-slate-100">
                    2. Berkas Dokumen SK
                </h2>

                <div>
                    <label for="file" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Berkas PDF Utama SK <span class="text-slate-900">*</span>
                    </label>
                    <input type="file" id="file" name="file" accept="application/pdf,.pdf" required
                        class="block w-full text-xs text-slate-700 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-slate-900 file:text-white hover:file:bg-slate-800 border border-slate-300 rounded-xl p-1.5 bg-slate-50/60 cursor-pointer">
                    <p class="text-[11px] text-slate-500 mt-1">Format wajib PDF (maksimal 20 MB) agar dapat langsung dipratinjau di browser oleh seluruh biro.</p>
                </div>

                <div>
                    <label for="attachments" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Lampiran Pendukung Tambahan <span class="text-slate-400 font-normal">(Opsional, bisa pilih lebih dari 1 berkas)</span>
                    </label>
                    <input type="file" id="attachments" name="attachments[]" multiple
                        accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx"
                        class="block w-full text-xs text-slate-700 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border file:border-slate-300 file:text-xs file:font-semibold file:bg-white file:text-slate-800 hover:file:bg-slate-100 border border-slate-300 rounded-xl p-1.5 bg-slate-50/60 cursor-pointer">
                    <p class="text-[11px] text-slate-500 mt-1">Mendukung PDF, gambar, Word, atau Excel (maksimal 15 MB per berkas).</p>
                </div>
            </div>

            <!-- Bagian 3: Visibilitas (Open Public vs Confidential) & SK Pengganti -->
            <div class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 shadow-2xs space-y-5">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700 pb-2 border-b border-slate-100">
                    3. Akses Visibilitas & Relasi SK Lama
                </h2>

                <!-- Sifat Dokumen -->
                <div class="space-y-3">
                    <span class="block text-xs font-bold text-slate-700">Sifat Dokumen SK</span>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <label @click="isConfidential = false"
                            :class="!isConfidential ? 'border-slate-900 bg-slate-50 ring-1 ring-slate-900' : 'border-slate-200 bg-white hover:bg-slate-50'"
                            class="p-4 rounded-xl border cursor-pointer transition-all flex items-start gap-3">
                            <input type="radio" name="is_confidential" value="0" :checked="!isConfidential"
                                class="mt-0.5 text-slate-900 focus:ring-slate-900">
                            <div>
                                <span class="block text-xs font-bold text-slate-900">Open Public (Terbuka Seluruh Biro)</span>
                                <span class="block text-[11px] text-slate-500 mt-0.5">
                                    Dapat dicari dan diakses oleh seluruh akun Biro kampus setelah diterbitkan.
                                </span>
                            </div>
                        </label>

                        <label @click="isConfidential = true"
                            :class="isConfidential ? 'border-slate-900 bg-slate-50 ring-1 ring-slate-900' : 'border-slate-200 bg-white hover:bg-slate-50'"
                            class="p-4 rounded-xl border cursor-pointer transition-all flex items-start gap-3">
                            <input type="radio" name="is_confidential" value="1" :checked="isConfidential"
                                class="mt-0.5 text-slate-900 focus:ring-slate-900">
                            <div>
                                <span class="block text-xs font-bold text-slate-900">Confidential (Rahasia)</span>
                                <span class="block text-[11px] text-slate-500 mt-0.5">
                                    Hanya dapat diakses oleh Staf, Direksi, Biro pemilik, dan Biro yang Anda izinkan di bawah ini.
                                </span>
                            </div>
                        </label>
                    </div>

                    <!-- Checklist Biro yang Diizinkan -->
                    <div x-show="isConfidential" x-cloak
                        class="p-4 rounded-xl bg-slate-50 border border-slate-300 space-y-3">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div>
                                <span class="block text-xs font-bold text-slate-900">Pilih Biro yang Diizinkan Mengakses SK Ini</span>
                                <span class="block text-[11px] text-slate-500">Biro pemilik, Staf, dan Direksi otomatis selalu memiliki akses.</span>
                            </div>
                            <input type="text" x-model="bureauSearch" placeholder="Filter nama biro..."
                                class="px-3 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                        </div>

                        @if ($bureaus->isEmpty())
                            <p class="text-xs text-slate-500 italic">Belum ada data Master Biro terdaftar.</p>
                        @else
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-56 overflow-y-auto pr-1">
                                @foreach ($bureaus as $bureau)
                                    @php
                                        $checked = in_array($bureau->id, (array) old('allowed_bureau_ids', []), true);
                                    @endphp
                                    <label x-show="bureauSearch === '' || {{ \Illuminate\Support\Js::from(strtolower($bureau->display_name)) }}.includes(bureauSearch.toLowerCase())"
                                        class="flex items-center gap-2.5 p-2.5 rounded-lg bg-white border border-slate-200 hover:border-slate-400 cursor-pointer text-xs">
                                        <input type="checkbox" name="allowed_bureau_ids[]" value="{{ $bureau->id }}"
                                            {{ $checked ? 'checked' : '' }}
                                            class="w-4 h-4 rounded border-slate-300 text-slate-900 focus:ring-slate-900">
                                        <span class="font-semibold text-slate-800 truncate">{{ $bureau->display_name }}</span>
                                    </label>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                <!-- SK Lama yang Digantikan -->
                <div class="pt-3 border-t border-slate-100">
                    <label for="replaces_decree_id" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Apakah SK ini Menggantikan / Mencabut SK Lama? <span class="text-slate-400 font-normal">(Opsional)</span>
                    </label>
                    <select id="replaces_decree_id" name="replaces_decree_id"
                        class="w-full px-4 py-2.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-slate-900">
                        <option value="">Tidak menggantikan SK lama</option>
                        @foreach ($replaceableDecrees as $oldSk)
                            <option value="{{ $oldSk->id }}" {{ old('replaces_decree_id') === $oldSk->id ? 'selected' : '' }}>
                                [{{ $oldSk->decree_number }}] {{ \Illuminate\Support\Str::limit($oldSk->title, 80) }} ({{ $oldSk->issued_date?->format('Y') }})
                            </option>
                        @endforeach
                    </select>
                    <p class="text-[11px] text-slate-500 mt-1">
                        Jika dipilih, begitu SK baru ini resmi terbit, SK lama tersebut otomatis ditandai <strong>Tidak Berlaku (Digantikan)</strong> dan saling terhubung.
                    </p>
                </div>
            </div>

            <!-- Footer Buttons -->
            <div class="flex flex-col-reverse sm:flex-row sm:items-center justify-between gap-3 pt-2">
                <a href="{{ route('decrees.index') }}"
                    class="px-5 py-2.5 bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 text-xs font-bold rounded-xl text-center transition-all">
                    Batal
                </a>
                <button type="submit" :disabled="loading"
                    class="px-6 py-2.5 bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold rounded-xl shadow-xs transition-all cursor-pointer disabled:opacity-50">
                    <span x-show="!loading">{{ $isInternal ? 'Simpan & Terbitkan SK' : 'Unggah & Ajukan Review' }}</span>
                    <span x-show="loading" x-cloak>Mengunggah SK...</span>
                </button>
            </div>
        </form>
    </div>
@endsection
