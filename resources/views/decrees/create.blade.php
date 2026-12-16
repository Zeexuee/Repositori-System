@extends('layouts.app')

@section('title', 'Upload / Ajukan SK')

@section('content')
    @php
        $user = auth()->user();
        $isInternal = $user?->isInternalUser() ?? false;
        $activeMode = old('submission_type', $initialMode ?? \App\Support\DecreeStatus::SUBMISSION_SIGNED_UPLOAD);
        if (! in_array($activeMode, \App\Support\DecreeStatus::submissionTypes(), true)) {
            $activeMode = \App\Support\DecreeStatus::SUBMISSION_SIGNED_UPLOAD;
        }
        $hasAdvancedValues = filled(old('category'))
            || filled(old('signer_official'))
            || filled(old('effective_date'))
            || filled(old('expired_date'))
            || filled(old('summary'))
            || filled(old('replaces_decree_id'))
            || $errors->hasAny(['category', 'signer_official', 'effective_date', 'expired_date', 'summary', 'attachments', 'attachments.*', 'replaces_decree_id']);
    @endphp

    <div class="max-w-4xl mx-auto space-y-6">
        <!-- Header & Navigasi Kembali -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-200/80">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Upload &amp; Ajukan SK</h1>
                <p class="text-xs text-slate-500 mt-1">
                    Pilih antara mengunggah SK resmi yang sudah bertanda tangan atau mengajukan draf SK baru untuk ditinjau.
                </p>
            </div>
            <a href="{{ route('decrees.index') }}"
                class="inline-flex items-center justify-center px-4 py-2 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold rounded-xl border border-slate-300 shadow-2xs transition-all">
                ← Kembali ke Repositori SK
            </a>
        </div>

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
                mode: {{ \Illuminate\Support\Js::from($activeMode) }},
                showAdvanced: {{ $hasAdvancedValues ? 'true' : 'false' }},
                loading: false,
                isConfidential: {{ old('is_confidential') ? 'true' : 'false' }},
                bureauSearch: ''
            }"
            @submit="loading = true"
            class="space-y-6">
            @csrf
            <input type="hidden" name="submission_type" :value="mode">
            <input type="hidden" name="is_confidential" :value="isConfidential ? '1' : '0'">

            <!-- Pemilih Jalur Pengunggahan (2 Mode) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <button type="button" @click="mode = 'signed_upload'"
                    :class="mode === 'signed_upload' ? 'border-slate-900 bg-white ring-2 ring-slate-900 shadow-xs' : 'border-slate-200 bg-slate-50/70 hover:bg-white'"
                    class="p-4 rounded-2xl border text-left transition-all cursor-pointer space-y-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-sm font-bold text-slate-900">Upload SK Bertanda Tangan</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-900 text-white">Langsung Terbit</span>
                    </div>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Untuk SK resmi yang sudah ditandatangani. Formulir ringkas dan dokumen langsung terbit di Katalog SK.
                    </p>
                </button>

                <button type="button" @click="mode = 'new_proposal'"
                    :class="mode === 'new_proposal' ? 'border-slate-900 bg-white ring-2 ring-slate-900 shadow-xs' : 'border-slate-200 bg-slate-50/70 hover:bg-white'"
                    class="p-4 rounded-2xl border text-left transition-all cursor-pointer space-y-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-sm font-bold text-slate-900">Ajukan SK Baru</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-200 text-slate-800 border border-slate-300">Butuh Review</span>
                    </div>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Untuk pengajuan draf / usulan SK baru agar ditinjau dan disetujui Staf / Direksi. Nomor SK boleh menyusul.
                    </p>
                </button>
            </div>

            <!-- Banner Info Jalur Terpilih -->
            <div x-show="mode === 'signed_upload'"
                class="p-4 rounded-2xl bg-slate-100 border border-slate-300 text-xs text-slate-800 leading-relaxed">
                <strong class="text-slate-900">Alur Langsung Terbit:</strong>
                SK bertanda tangan yang Anda unggah akan langsung berstatus <strong>Terbit</strong> di Katalog SK tanpa menunggu antrean review.
                @if (! $isInternal)
                    Sebagai akun Biro, SK ini otomatis tercatat milik <strong>{{ $user?->bureau?->display_name ?? 'Biro Anda' }}</strong>.
                @endif
            </div>

            <div x-show="mode === 'new_proposal'" x-cloak
                class="p-4 rounded-2xl bg-slate-100 border border-slate-300 text-xs text-slate-800 leading-relaxed">
                <strong class="text-slate-900">Alur Pengajuan Review:</strong>
                Dokumen masuk ke antrean <strong>Menunggu Review</strong> agar ditinjau oleh Staf / Direksi sebelum diterbitkan. Jika nomor resmi SK belum tersedia saat ini, kosongkan kolom Nomor SK dan sistem akan membuatkan kode usulan sementara.
            </div>

            <!-- Kartu Utama (Ringkas & Inti) -->
            <div class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 shadow-2xs space-y-4">
                <div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-100">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700"
                        x-text="mode === 'signed_upload' ? 'Informasi Inti SK Bertanda Tangan' : '1. Identitas & Berkas Utama Usulan SK'">
                        Informasi Inti SK
                    </h2>
                    <span class="text-[11px] text-slate-400"
                        x-text="mode === 'signed_upload' ? 'Isian ringkas' : 'Nomor SK bersifat opsional'"></span>
                </div>

                <!-- Berkas PDF Utama -->
                <div>
                    <label for="file" class="block text-xs font-bold text-slate-700 mb-1.5">
                        <span x-text="mode === 'signed_upload' ? 'Berkas PDF Resmi SK (Sudah Bertanda Tangan)' : 'Berkas PDF Draf / Usulan SK'">Berkas PDF Utama SK</span>
                        <span class="text-slate-900">*</span>
                    </label>
                    <input type="file" id="file" name="file" accept="application/pdf,.pdf" required
                        class="block w-full text-xs text-slate-700 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-slate-900 file:text-white hover:file:bg-slate-800 border border-slate-300 rounded-xl p-1.5 bg-slate-50/60 cursor-pointer">
                    <p class="text-[11px] text-slate-500 mt-1"
                        x-text="mode === 'signed_upload'
                            ? 'Format wajib PDF (maksimal 20 MB). Dokumen ini akan langsung terbit di Katalog SK.'
                            : 'Format wajib PDF (maksimal 20 MB). Staf / Direksi dapat menggantinya dengan berkas final bertanda tangan saat menyetujui.'">
                    </p>
                </div>

                <!-- Nomor SK & Tanggal Ditetapkan -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="decree_number" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Nomor SK
                            <span x-show="mode === 'signed_upload'" class="text-slate-900">*</span>
                            <span x-show="mode === 'new_proposal'" x-cloak class="text-slate-400 font-normal">(Opsional)</span>
                        </label>
                        <input type="text" id="decree_number" name="decree_number" value="{{ old('decree_number') }}"
                            :required="mode === 'signed_upload'"
                            placeholder="Contoh: 045/SK-REK/XII/2026"
                            class="w-full px-4 py-2.5 bg-white border border-slate-300 rounded-xl text-sm font-mono text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-slate-900">
                        <p class="text-[11px] text-slate-500 mt-1"
                            x-text="mode === 'signed_upload'
                                ? 'Ketik persis sesuai nomor resmi yang tertera pada dokumen SK.'
                                : 'Boleh dikosongkan jika nomor resmi baru diterbitkan setelah disetujui (sistem membuat kode USULAN-YYYY-NNNN).'">
                        </p>
                    </div>

                    <div>
                        <label for="issued_date" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Tanggal Ditetapkan
                            <span x-show="mode === 'signed_upload'" class="text-slate-900">*</span>
                            <span x-show="mode === 'new_proposal'" x-cloak class="text-slate-400 font-normal">(Opsional)</span>
                        </label>
                        <input type="date" id="issued_date" name="issued_date"
                            value="{{ old('issued_date', now()->toDateString()) }}"
                            :required="mode === 'signed_upload'"
                            class="w-full px-4 py-2.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-slate-900">
                        <p class="text-[11px] text-slate-500 mt-1"
                            x-text="mode === 'signed_upload'
                                ? 'Tanggal penetapan yang tercantum pada SK resmi.'
                                : 'Secara default diisi tanggal pengajuan hari ini dan dapat disesuaikan saat persetujuan.'">
                        </p>
                    </div>
                </div>

                <!-- Judul / Tentang SK -->
                <div>
                    <label for="title" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Tentang / Judul SK <span class="text-slate-900">*</span>
                    </label>
                    <input type="text" id="title" name="title" value="{{ old('title') }}" required
                        placeholder="Contoh: Penetapan Kalender Akademik Tahun Ajaran 2026/2027"
                        class="w-full px-4 py-2.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-slate-900">
                </div>

                <!-- Biro Pemilik -->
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
                        <p class="text-[11px] text-slate-500 mt-1"
                            x-show="mode === 'signed_upload'">
                            Terkunci otomatis untuk biro Anda sendiri agar tidak menerbitkan SK atas nama biro lain.
                        </p>
                    @endif
                </div>

                <!-- Sifat Dokumen (Checkbox Ringkas + Pilihan Biro Jika Confidential) -->
                <div class="pt-2 border-t border-slate-100 space-y-3">
                    <label for="is_confidential_toggle"
                        :class="isConfidential ? 'border-slate-900 bg-slate-50' : 'border-slate-200 bg-white hover:bg-slate-50/70'"
                        class="flex items-start gap-3 p-3.5 rounded-xl border cursor-pointer transition-all">
                        <input type="checkbox" id="is_confidential_toggle" x-model="isConfidential"
                            class="mt-0.5 w-4 h-4 rounded border-slate-300 text-slate-900 focus:ring-slate-900">
                        <div>
                            <span class="block text-xs font-bold text-slate-900">
                                Dokumen Bersifat Rahasia (Confidential)
                            </span>
                            <span class="block text-[11px] text-slate-500 mt-0.5">
                                Biarkan tidak dicentang jika SK bersifat <strong>Open Public (Terbuka Seluruh Biro)</strong>. Jika dicentang, hanya Staf, Direksi, Biro pemilik, dan biro yang Anda pilih di bawah yang dapat melihat SK ini.
                            </span>
                        </div>
                    </label>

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
            </div>

            <!-- Toggle Opsi Tambahan pada Mode Upload Ringkas -->
            <div x-show="mode === 'signed_upload'">
                <button type="button" @click="showAdvanced = !showAdvanced"
                    class="w-full px-4 py-3 bg-white hover:bg-slate-50 border border-dashed border-slate-300 hover:border-slate-500 rounded-2xl text-xs font-bold text-slate-700 flex items-center justify-between gap-3 transition-all cursor-pointer">
                    <span>
                        <span x-show="!showAdvanced">+ Tampilkan Opsi Tambahan (Opsional)</span>
                        <span x-show="showAdvanced" x-cloak>− Sembunyikan Opsi Tambahan</span>
                    </span>
                    <span class="text-[11px] font-normal text-slate-500">
                        Kategori, Penandatangan, Masa Berlaku, Ringkasan, Lampiran, SK Digantikan
                    </span>
                </button>
            </div>

            <!-- Opsi Tambahan / Bagian Lengkap Pengajuan Baru -->
            <div x-show="mode === 'new_proposal' || showAdvanced" x-cloak class="space-y-6">
                <!-- Metadata Pelengkap & Periode -->
                <div class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 shadow-2xs space-y-4">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700 pb-2 border-b border-slate-100">
                        <span x-text="mode === 'new_proposal' ? '2. Kategori, Masa Berlaku & Ringkasan' : 'Metadata Tambahan (Opsional)'">
                            Metadata Tambahan (Opsional)
                        </span>
                    </h2>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="category" class="block text-xs font-bold text-slate-700 mb-1.5">
                                Kategori SK <span class="text-slate-400 font-normal">(Opsional)</span>
                            </label>
                            <input type="text" id="category" name="category" list="decree-categories-list"
                                value="{{ old('category') }}"
                                placeholder="Default: {{ \App\Support\DecreeStatus::DEFAULT_CATEGORY }}"
                                class="w-full px-4 py-2.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-slate-900">
                            <datalist id="decree-categories-list">
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat }}"></option>
                                @endforeach
                            </datalist>
                            <p class="text-[11px] text-slate-500 mt-1">Jika dikosongkan, sistem otomatis mengisi "{{ \App\Support\DecreeStatus::DEFAULT_CATEGORY }}".</p>
                        </div>

                        <div>
                            <label for="signer_official" class="block text-xs font-bold text-slate-700 mb-1.5">
                                Pejabat Penandatangan / Penerbit <span class="text-slate-400 font-normal">(Opsional)</span>
                            </label>
                            <input type="text" id="signer_official" name="signer_official" value="{{ old('signer_official') }}"
                                placeholder="Contoh: Rektor / Ketua Yayasan / Direktur"
                                class="w-full px-4 py-2.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-slate-900">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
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

                <!-- Lampiran & Relasi SK Lama -->
                <div class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 shadow-2xs space-y-5">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700 pb-2 border-b border-slate-100">
                        <span x-text="mode === 'new_proposal' ? '3. Lampiran Pendukung & Relasi SK Lama' : 'Lampiran Pendukung & Relasi SK Lama (Opsional)'">
                            Lampiran Pendukung &amp; Relasi SK Lama
                        </span>
                    </h2>

                    <div>
                        <label for="attachments" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Lampiran Pendukung Tambahan <span class="text-slate-400 font-normal">(Opsional, bisa pilih lebih dari 1 berkas)</span>
                        </label>
                        <input type="file" id="attachments" name="attachments[]" multiple
                            accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx"
                            class="block w-full text-xs text-slate-700 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border file:border-slate-300 file:text-xs file:font-semibold file:bg-white file:text-slate-800 hover:file:bg-slate-100 border border-slate-300 rounded-xl p-1.5 bg-slate-50/60 cursor-pointer">
                        <p class="text-[11px] text-slate-500 mt-1">Mendukung PDF, gambar, Word, atau Excel (maksimal 15 MB per berkas).</p>
                    </div>

                    <div class="pt-3 border-t border-slate-100">
                        @include('decrees.partials.replaceable-decree-combobox', [
                            'label' => 'Apakah SK ini Menggantikan / Mencabut SK Lama?',
                            'initialReplaceableDecrees' => $initialReplaceableDecrees,
                            'selectedReplaceable' => $selectedReplaceable,
                            'helperText' => 'Jika dipilih, begitu SK baru ini resmi terbit, SK lama tersebut otomatis ditandai <strong>Tidak Berlaku (Digantikan)</strong> dan saling terhubung.',
                        ])
                    </div>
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
                    <span x-show="!loading"
                        x-text="mode === 'signed_upload' ? 'Upload & Terbitkan SK' : 'Kirim Pengajuan SK Baru'">
                        Upload &amp; Terbitkan SK
                    </span>
                    <span x-show="loading" x-cloak>Menyimpan &amp; Mengunggah SK...</span>
                </button>
            </div>
        </form>
    </div>
@endsection
