@extends('layouts.app')

@section('title', 'Edit SK — ' . $decree->decree_number)

@section('content')
    @php
        $user = auth()->user();
        $isInternal = $user?->isInternalUser() ?? false;
        $selectedAllowedIds = old('allowed_bureau_ids', $decree->allowedBureaus->pluck('id')->all());
    @endphp

    <div class="max-w-4xl mx-auto space-y-6">
        <!-- Header & Navigasi Kembali -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-200/80">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Edit Dokumen SK</h1>
                <p class="text-xs text-slate-500 font-mono mt-1">{{ $decree->decree_number }} — {{ $decree->title }}</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('decrees.show', $decree) }}"
                    class="px-4 py-2 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold rounded-xl border border-slate-300 shadow-2xs transition-all">
                    ← Kembali ke Detail SK
                </a>
            </div>
        </div>

        <!-- Peringatan Riwayat Perubahan & Re-Approval -->
        @if (! $isInternal && $decree->isNewProposal())
            <div class="p-4 rounded-2xl bg-slate-100 border-l-4 border-l-slate-900 text-xs text-slate-800 leading-relaxed">
                <strong class="text-slate-900">Perhatian Sebelum Mengedit:</strong>
                Setiap perubahan pada pengajuan SK baru ini akan <strong>tercatat lengkap di Riwayat Perubahan</strong>, dan status pengajuan akan otomatis kembali menjadi <strong>Menunggu Review</strong> agar ditinjau ulang oleh Staf / Direksi.
            </div>
        @elseif (! $isInternal)
            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 text-xs text-slate-700 leading-relaxed">
                <strong class="text-slate-900">Riwayat Perubahan Tercatat Otomatis:</strong>
                Karena dokumen ini merupakan SK bertanda tangan langsung, perubahan yang Anda simpan tetap berstatus <strong>Terbit</strong> di Katalog SK dan tercatat lengkap pada <strong>Riwayat Perubahan SK</strong> (beserta arsip PDF versi sebelumnya jika berkas utama diganti).
            </div>
        @else
            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 text-xs text-slate-700">
                Setiap perubahan yang Anda simpan akan tercatat otomatis di <strong>Riwayat Perubahan SK</strong> (beserta arsip PDF versi sebelumnya jika berkas utama diganti).
            </div>
        @endif

        @if ($decree->needsRevision() && filled($decree->review_note))
            <div class="p-4 rounded-2xl bg-white border-2 border-slate-900 text-xs text-slate-800 space-y-1">
                <p class="font-bold text-slate-900 uppercase tracking-wider text-[11px]">Catatan Revisi dari Reviewer:</p>
                <p class="leading-relaxed">{{ $decree->review_note }}</p>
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

        <form action="{{ route('decrees.update', $decree) }}" method="POST" enctype="multipart/form-data"
            x-data="{
                loading: false,
                isConfidential: {{ old('is_confidential', $decree->is_confidential) ? 'true' : 'false' }},
                bureauSearch: ''
            }"
            @submit="loading = true"
            class="space-y-6">
            @csrf
            @method('PUT')

            <!-- Bagian 1: Identitas SK -->
            <div class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 shadow-2xs space-y-4">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700 pb-2 border-b border-slate-100">
                    1. Identitas & Metadata SK
                </h2>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="decree_number" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Nomor SK
                            @if ($decree->isNewProposal() && ! $decree->isApproved())
                                <span class="text-slate-400 font-normal">(Opsional)</span>
                            @else
                                <span class="text-slate-900">*</span>
                            @endif
                        </label>
                        <input type="text" id="decree_number" name="decree_number"
                            value="{{ old('decree_number', $decree->decree_number) }}"
                            {{ ($decree->isNewProposal() && ! $decree->isApproved()) ? '' : 'required' }}
                            class="w-full px-4 py-2.5 bg-white border border-slate-300 rounded-xl text-sm font-mono text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-slate-900">
                    </div>

                    <div>
                        <label for="category" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Kategori SK <span class="text-slate-400 font-normal">(Opsional)</span>
                        </label>
                        <input type="text" id="category" name="category" list="decree-categories-list"
                            value="{{ old('category', $decree->category) }}"
                            placeholder="Default: {{ \App\Support\DecreeStatus::DEFAULT_CATEGORY }}"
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
                    <input type="text" id="title" name="title"
                        value="{{ old('title', $decree->title) }}" required
                        class="w-full px-4 py-2.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-slate-900">
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="signer_official" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Pejabat Penandatangan / Penerbit
                        </label>
                        <input type="text" id="signer_official" name="signer_official"
                            value="{{ old('signer_official', $decree->signer_official) }}"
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
                                    <option value="{{ $bureau->id }}" {{ old('owner_bureau_id', $decree->owner_bureau_id) === $bureau->id ? 'selected' : '' }}>
                                        {{ $bureau->display_name }}
                                    </option>
                                @endforeach
                            </select>
                        @else
                            <input type="text" readonly
                                value="{{ $decree->ownerBureau?->display_name ?? $user?->bureau?->display_name ?? 'Biro Anda' }}"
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
                            value="{{ old('issued_date', $decree->issued_date?->format('Y-m-d')) }}" required
                            class="w-full px-4 py-2.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-slate-900">
                    </div>
                    <div>
                        <label for="effective_date" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Tanggal Mulai Berlaku
                        </label>
                        <input type="date" id="effective_date" name="effective_date"
                            value="{{ old('effective_date', $decree->effective_date?->format('Y-m-d')) }}"
                            class="w-full px-4 py-2.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-slate-900">
                    </div>
                    <div>
                        <label for="expired_date" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Tanggal Berakhir
                        </label>
                        <input type="date" id="expired_date" name="expired_date"
                            value="{{ old('expired_date', $decree->expired_date?->format('Y-m-d')) }}"
                            class="w-full px-4 py-2.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-slate-900">
                    </div>
                </div>

                <div>
                    <label for="summary" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Ringkasan Isi / Kata Kunci Pencarian
                    </label>
                    <textarea id="summary" name="summary" rows="3"
                        class="w-full px-4 py-2.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-slate-900">{{ old('summary', $decree->summary) }}</textarea>
                </div>
            </div>

            <!-- Bagian 2: Berkas PDF Utama & Lampiran -->
            <div class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 shadow-2xs space-y-4">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700 pb-2 border-b border-slate-100">
                    2. Berkas Dokumen SK
                </h2>

                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                    <div class="min-w-0">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">Berkas PDF Utama Saat Ini</span>
                        <span class="font-bold text-slate-900 truncate block">{{ $decree->file_name }}</span>
                    </div>
                    <a href="{{ route('document.download', ['path' => $decree->file_path, 'inline' => 1]) }}" target="_blank"
                        class="px-3 py-1.5 bg-white hover:bg-slate-100 text-slate-800 border border-slate-300 rounded-lg font-semibold whitespace-nowrap text-center">
                        Buka PDF Saat Ini
                    </a>
                </div>

                <div>
                    <label for="file" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Ganti Berkas PDF Utama <span class="text-slate-400 font-normal">(Kosongkan jika tidak diganti)</span>
                    </label>
                    <input type="file" id="file" name="file" accept="application/pdf,.pdf"
                        class="block w-full text-xs text-slate-700 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-slate-900 file:text-white hover:file:bg-slate-800 border border-slate-300 rounded-xl p-1.5 bg-slate-50/60 cursor-pointer">
                    <p class="text-[11px] text-slate-500 mt-1">Jika berkas PDF diganti, versi PDF sebelumnya tetap tersimpan di Riwayat Perubahan.</p>
                </div>

                <div>
                    <label for="attachments" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Tambah Lampiran Pendukung Baru <span class="text-slate-400 font-normal">(Opsional)</span>
                    </label>
                    <input type="file" id="attachments" name="attachments[]" multiple
                        accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx"
                        class="block w-full text-xs text-slate-700 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border file:border-slate-300 file:text-xs file:font-semibold file:bg-white file:text-slate-800 hover:file:bg-slate-100 border border-slate-300 rounded-xl p-1.5 bg-slate-50/60 cursor-pointer">
                </div>
            </div>

            <!-- Bagian 3: Visibilitas, Status Berlaku & SK Pengganti -->
            <div class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 shadow-2xs space-y-5">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700 pb-2 border-b border-slate-100">
                    3. Akses Visibilitas, Status Berlaku & Catatan Perubahan
                </h2>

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
                                <span class="block text-[11px] text-slate-500 mt-0.5">Dapat dicari seluruh akun Biro setelah terbit.</span>
                            </div>
                        </label>

                        <label @click="isConfidential = true"
                            :class="isConfidential ? 'border-slate-900 bg-slate-50 ring-1 ring-slate-900' : 'border-slate-200 bg-white hover:bg-slate-50'"
                            class="p-4 rounded-xl border cursor-pointer transition-all flex items-start gap-3">
                            <input type="radio" name="is_confidential" value="1" :checked="isConfidential"
                                class="mt-0.5 text-slate-900 focus:ring-slate-900">
                            <div>
                                <span class="block text-xs font-bold text-slate-900">Confidential (Rahasia)</span>
                                <span class="block text-[11px] text-slate-500 mt-0.5">Terbatas bagi Staf, Direksi, Biro pemilik, & Biro diizinkan.</span>
                            </div>
                        </label>
                    </div>

                    <div x-show="isConfidential" x-cloak class="p-4 rounded-xl bg-slate-50 border border-slate-300 space-y-3">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <span class="text-xs font-bold text-slate-900">Biro yang Diizinkan Mengakses SK Ini</span>
                            <input type="text" x-model="bureauSearch" placeholder="Filter nama biro..."
                                class="px-3 py-1.5 bg-white border border-slate-300 rounded-lg text-xs text-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-56 overflow-y-auto pr-1">
                            @foreach ($bureaus as $bureau)
                                <label x-show="bureauSearch === '' || {{ \Illuminate\Support\Js::from(strtolower($bureau->display_name)) }}.includes(bureauSearch.toLowerCase())"
                                    class="flex items-center gap-2.5 p-2.5 rounded-lg bg-white border border-slate-200 hover:border-slate-400 cursor-pointer text-xs">
                                    <input type="checkbox" name="allowed_bureau_ids[]" value="{{ $bureau->id }}"
                                        {{ in_array($bureau->id, $selectedAllowedIds, true) ? 'checked' : '' }}
                                        class="w-4 h-4 rounded border-slate-300 text-slate-900 focus:ring-slate-900">
                                    <span class="font-semibold text-slate-800 truncate">{{ $bureau->display_name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 {{ $isInternal ? 'md:grid-cols-2' : '' }} gap-4 pt-3 border-t border-slate-100">
                    <div>
                        @include('decrees.partials.replaceable-decree-combobox', [
                            'label' => 'Menggantikan SK Lama',
                            'initialReplaceableDecrees' => $initialReplaceableDecrees,
                            'selectedReplaceable' => $selectedReplaceable,
                            'excludeId' => $decree->id,
                        ])
                    </div>

                    @if ($isInternal)
                        <div>
                            <label for="validity_status" class="block text-xs font-bold text-slate-700 mb-1.5">
                                Status Masa Berlaku
                            </label>
                            <select id="validity_status" name="validity_status"
                                class="w-full px-4 py-2.5 bg-white border border-slate-300 rounded-xl text-sm font-semibold text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-slate-900">
                                @foreach (\App\Support\DecreeStatus::validityLabels() as $val => $label)
                                    <option value="{{ $val }}" {{ old('validity_status', $decree->validity_status) === $val ? 'selected' : '' }}>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                </div>

                <div class="pt-3 border-t border-slate-100">
                    <label for="change_note" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Catatan Alasan Perubahan <span class="text-slate-400 font-normal">(Opsional — akan tampil di Riwayat Perubahan)</span>
                    </label>
                    <input type="text" id="change_note" name="change_note" value="{{ old('change_note') }}"
                        placeholder="Contoh: Perbaikan typo nomor SK / pembaruan berkas PDF bertanda tangan basah"
                        class="w-full px-4 py-2.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-slate-900">
                </div>
            </div>

            <!-- Footer Buttons -->
            <div class="flex flex-col-reverse sm:flex-row sm:items-center justify-between gap-3 pt-2">
                <a href="{{ route('decrees.show', $decree) }}"
                    class="px-5 py-2.5 bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 text-xs font-bold rounded-xl text-center transition-all">
                    Batal
                </a>
                <button type="submit" :disabled="loading"
                    class="px-6 py-2.5 bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold rounded-xl shadow-xs transition-all cursor-pointer disabled:opacity-50">
                    <span x-show="!loading">{{ (! $isInternal && $decree->isNewProposal()) ? 'Simpan & Ajukan Review Ulang' : 'Simpan Perubahan' }}</span>
                    <span x-show="loading" x-cloak>Menyimpan...</span>
                </button>
            </div>
        </form>

        <!-- Lampiran Pendukung yang Sudah Ada (Form Hapus Terpisah) -->
        @if ($decree->attachments->isNotEmpty())
            <div class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 shadow-2xs space-y-3">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700 pb-2 border-b border-slate-100">
                    Lampiran Pendukung Tersimpan ({{ $decree->attachments->count() }})
                </h2>
                <div class="space-y-2">
                    @foreach ($decree->attachments as $att)
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                            <span class="font-semibold text-slate-800 truncate">{{ $att->file_name }}</span>
                            <div class="flex items-center gap-2 shrink-0">
                                <a href="{{ route('document.download', ['path' => $att->file_path, 'inline' => 1]) }}" target="_blank"
                                    class="px-3 py-1 bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 rounded-lg font-semibold">
                                    Buka
                                </a>
                                <form action="{{ route('decrees.attachments.destroy', [$decree, $att]) }}" method="POST"
                                    onsubmit="return confirm('Hapus lampiran {{ addslashes($att->file_name) }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        class="px-3 py-1 bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 rounded-lg font-semibold cursor-pointer">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
@endsection
