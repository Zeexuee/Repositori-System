@extends('layouts.app')

@section('title', 'Upload SK Bertanda Tangan')

@section('content')
    @php
        $user = auth()->user();
        $isInternal = $user?->isInternalUser() ?? false;
        $hasAdvancedValues = filled(old('effective_date'))
            || filled(old('expired_date'))
            || filled(old('summary'))
            || filled(old('replaces_decree_id'))
            || $errors->hasAny(['effective_date', 'expired_date', 'summary', 'attachments', 'attachments.*', 'replaces_decree_id']);
    @endphp

    <div class="max-w-4xl mx-auto space-y-6">
        <!-- Header & Navigasi Kembali -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-200/80">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Upload SK Bertanda Tangan</h1>
                <p class="text-xs text-slate-500 mt-1">
                    Unggah Surat Keputusan resmi yang sudah ditandatangani agar langsung terbit di Katalog SK.
                </p>
            </div>
            <a href="{{ route('decrees.index') }}"
                class="inline-flex items-center justify-center px-4 py-2 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold rounded-xl border border-slate-300 shadow-2xs transition-all">
                ← Kembali ke Repositori SK
            </a>
        </div>

        <!-- Informasi Singkat Halaman Upload Langsung -->
        <div class="p-4 rounded-2xl bg-slate-100 border border-slate-300 text-xs text-slate-800 leading-relaxed">
            <strong class="text-slate-900">Khusus SK Sudah Sah &amp; Bertanda Tangan:</strong>
            Dokumen yang diunggah di halaman ini akan <strong>langsung terbit</strong> di Katalog SK tanpa menunggu proses review.
            @if (! $isInternal)
                SK ini otomatis tercatat atas nama <strong>{{ $user?->bureau?->display_name ?? 'Biro Anda' }}</strong>.
            @endif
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
                showAdvanced: {{ $hasAdvancedValues ? 'true' : 'false' }},
                loading: false,
                isConfidential: {{ old('is_confidential') ? 'true' : 'false' }},
                bureauSearch: ''
            }"
            @submit="loading = true"
            class="space-y-6">
            @csrf
            <input type="hidden" name="submission_type" value="{{ \App\Support\DecreeStatus::SUBMISSION_SIGNED_UPLOAD }}">

            <!-- Kartu Utama (Ringkas & Inti) -->
            <div class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 shadow-2xs space-y-4">
                <div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-100">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700">
                        Data Utama SK Bertanda Tangan
                    </h2>
                    <span class="text-[11px] text-slate-400">Formulir ringkas</span>
                </div>

                <!-- Berkas PDF Resmi -->
                <div>
                    <label for="file" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Berkas PDF Resmi SK (Sudah Bertanda Tangan) <span class="text-slate-900">*</span>
                    </label>
                    <input type="file" id="file" name="file" accept="application/pdf,.pdf" required
                        class="block w-full text-xs text-slate-700 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-slate-900 file:text-white hover:file:bg-slate-800 border border-slate-300 rounded-xl p-1.5 bg-slate-50/60 cursor-pointer">
                    <p class="text-[11px] text-slate-500 mt-1">
                        Format wajib PDF (maksimal 20 MB). Dokumen akan langsung tampil dan dapat dipratinjau di Katalog SK.
                    </p>
                </div>

                <!-- Nomor SK & Tanggal Ditetapkan -->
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
                        <label for="issued_date" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Tanggal Ditetapkan <span class="text-slate-900">*</span>
                        </label>
                        <input type="date" id="issued_date" name="issued_date"
                            value="{{ old('issued_date', now()->toDateString()) }}" required
                            class="w-full px-4 py-2.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-slate-900">
                        <p class="text-[11px] text-slate-500 mt-1">Tanggal penetapan yang tercantum pada SK resmi.</p>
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
                        Biro Pemilik SK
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
                        <p class="text-[11px] text-slate-500 mt-1">
                            Terkunci otomatis untuk biro Anda sendiri agar tidak menerbitkan SK atas nama biro lain.
                        </p>
                    @endif
                </div>

                @include('decrees.partials.confidentiality-selector', ['bureaus' => $bureaus])
            </div>

            <!-- Toggle Opsi Tambahan -->
            <div>
                <button type="button" @click="showAdvanced = !showAdvanced"
                    class="w-full px-4 py-3 bg-white hover:bg-slate-50 border border-dashed border-slate-300 hover:border-slate-500 rounded-2xl text-xs font-bold text-slate-700 flex items-center justify-between gap-3 transition-all cursor-pointer">
                    <span>
                        <span x-show="!showAdvanced">+ Tampilkan Opsi Tambahan (Opsional)</span>
                        <span x-show="showAdvanced" x-cloak>− Sembunyikan Opsi Tambahan</span>
                    </span>
                    <span class="text-[11px] font-normal text-slate-500">
                        Masa Berlaku, Ringkasan, Lampiran, SK Digantikan
                    </span>
                </button>
            </div>

            <div x-show="showAdvanced" x-cloak>
                @include('decrees.partials.extended-fields', [
                    'initialReplaceableDecrees' => $initialReplaceableDecrees,
                    'selectedReplaceable' => $selectedReplaceable,
                    'metaHeading' => 'Metadata Tambahan (Opsional)',
                    'filesHeading' => 'Lampiran Pendukung & Relasi SK Lama (Opsional)',
                ])
            </div>

            <!-- Footer Buttons -->
            <div class="flex flex-col-reverse sm:flex-row sm:items-center justify-between gap-3 pt-2">
                <a href="{{ route('decrees.index') }}"
                    class="px-5 py-2.5 bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 text-xs font-bold rounded-xl text-center transition-all">
                    Batal
                </a>
                <button type="submit" :disabled="loading"
                    class="px-6 py-2.5 bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold rounded-xl shadow-xs transition-all cursor-pointer disabled:opacity-50">
                    <span x-show="!loading">Upload &amp; Terbitkan SK</span>
                    <span x-show="loading" x-cloak>Mengunggah SK...</span>
                </button>
            </div>
        </form>
    </div>
@endsection
