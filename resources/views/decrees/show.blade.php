@extends('layouts.app')

@section('title', 'Detail SK — ' . $decree->decree_number)

@section('content')
    @php
        $user = auth()->user();
        $isInternal = $user?->isInternalUser() ?? false;
        $isActive = $decree->isValidityActive();
        $latestReplacement = $decree->supersededByDecrees->first();
        $fieldLabels = \App\Support\DecreeStatus::fieldLabels();
        $previewUrl = route('document.download', ['path' => $decree->file_path, 'inline' => 1]);
        $downloadUrl = route('document.download', ['path' => $decree->file_path]);
        if ($decree->isApproved()) {
            $backUrl = route('decrees.catalog', array_filter([
                'bureauKey' => $decree->owner_bureau_id ?? 'pusat',
                'year' => $decree->issued_date?->format('Y'),
            ]));
            $backLabel = '← Kembali ke Katalog ' . ($decree->ownerBureau?->display_name ?? 'Pusat / Sekretariat');
        } else {
            $backTab = $isInternal
                ? ($decree->isPendingReview() ? 'pending' : 'revision')
                : 'my_submissions';
            $backUrl = route('decrees.index', ['tab' => $backTab]);
            $backLabel = '← Kembali ke Repositori SK';
        }
    @endphp

    <div class="space-y-6">
        <!-- Header & Navigasi Kembali -->
        <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4 pb-5 border-b border-slate-200/80">
            <div class="space-y-2 min-w-0">
                <a href="{{ $backUrl }}"
                    class="inline-flex items-center px-3.5 py-1.5 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold rounded-xl border border-slate-300 shadow-2xs transition-all">
                    {{ $backLabel }}
                </a>

                <div class="flex flex-wrap items-center gap-2 pt-1">
                    <span class="font-mono text-xs font-bold text-slate-900 bg-slate-100 border border-slate-300 px-2.5 py-0.5 rounded-lg">
                        {{ $decree->decree_number }}
                    </span>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $isActive ? 'bg-slate-900 text-white' : 'bg-slate-200 text-slate-700' }}">
                        {{ $decree->effective_validity_label }}
                    </span>
                    @if ($decree->is_confidential)
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-900 text-white uppercase tracking-wider">
                            Confidential
                        </span>
                    @else
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                            Open Public
                        </span>
                    @endif
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $decree->isApproved() ? 'bg-slate-100 text-slate-800 border border-slate-300' : 'bg-amber-100 text-amber-900 border border-amber-300' }}">
                        {{ \App\Support\DecreeStatus::approvalLabel($decree->approval_status) }}
                    </span>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-white text-slate-700 border border-slate-300">
                        {{ \App\Support\DecreeStatus::submissionShortLabel($decree->submission_type) }}
                    </span>
                </div>

                <h1 class="text-lg sm:text-2xl font-bold text-slate-900 tracking-tight leading-snug">
                    {{ $decree->title }}
                </h1>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a href="{{ $downloadUrl }}"
                    class="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold rounded-xl shadow-xs transition-all">
                    Unduh PDF
                </a>
                <a href="{{ $previewUrl }}" target="_blank"
                    class="px-4 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-xs font-bold rounded-xl shadow-2xs transition-all">
                    Buka Tab Baru
                </a>
                @can('update', $decree)
                    @php
                        $needsMetadataCompletion = $decree->isApproved() && $decree->isNewProposal() && $decree->hasTemporaryProposalNumber();
                    @endphp
                    <a href="{{ route('decrees.edit', $decree) }}"
                        class="px-4 py-2 {{ $needsMetadataCompletion ? 'bg-slate-900 hover:bg-slate-800 text-white shadow-xs' : 'bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 shadow-2xs' }} text-xs font-bold rounded-xl transition-all">
                        {{ $needsMetadataCompletion ? 'Lengkapi Metadata SK' : 'Edit SK' }}
                    </a>
                @endcan
                @can('delete', $decree)
                    <form action="{{ route('decrees.destroy', $decree) }}" method="POST"
                        onsubmit="return confirm('Apakah Anda yakin ingin menghapus SK {{ addslashes($decree->decree_number) }}?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                            class="px-4 py-2 bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 text-xs font-bold rounded-xl shadow-2xs transition-all cursor-pointer">
                            Hapus
                        </button>
                    </form>
                @endcan
            </div>
        </div>

        <!-- Banner Peringatan SK Sudah Tidak Berlaku / Digantikan -->
        @if (! $isActive)
            <div class="p-4 sm:p-5 rounded-2xl bg-slate-900 text-white flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-sm">
                <div class="space-y-1">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-300">
                        Peringatan Masa Berlaku Dokumen
                    </p>
                    <p class="text-sm font-semibold">
                        SK ini berstatus <strong>{{ $decree->effective_validity_label }}</strong>.
                        @if ($latestReplacement)
                            SK ini telah digantikan oleh SK terbaru <strong>{{ $latestReplacement->decree_number }}</strong> ({{ $latestReplacement->title }}).
                        @else
                            Pastikan Anda tidak menggunakan dokumen ini sebagai acuan aturan aktif.
                        @endif
                    </p>
                </div>
                @if ($latestReplacement)
                    <a href="{{ route('decrees.show', $latestReplacement) }}"
                        class="px-4 py-2.5 bg-white hover:bg-slate-100 text-slate-900 text-xs font-bold rounded-xl whitespace-nowrap text-center transition-all shrink-0">
                        Lihat SK Pengganti Terbaru →
                    </a>
                @endif
            </div>
        @endif

        <!-- Banner Status Menunggu Review / Perlu Revisi -->
        @if ($decree->isPendingReview())
            <div class="p-4 rounded-2xl bg-slate-100 border-l-4 border-l-slate-900 text-xs text-slate-800 space-y-1">
                <p class="font-bold text-slate-900">Status: Menunggu Review Staf / Direksi</p>
                <p>Dokumen ini belum tampil pada pencarian umum biro-biro kampus sampai disetujui oleh Staf atau Direksi.</p>
            </div>
        @elseif ($decree->needsRevision())
            <div class="p-4 sm:p-5 rounded-2xl bg-white border-2 border-slate-900 text-xs text-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="space-y-1">
                    <p class="font-bold text-slate-900 uppercase tracking-wider text-[11px]">Status: Perlu Revisi</p>
                    <p class="text-sm text-slate-800 font-medium">{{ $decree->review_note ?: 'Reviewer meminta perbaikan pada dokumen ini.' }}</p>
                    @if ($decree->reviewer)
                        <p class="text-[11px] text-slate-500">
                            Ditinjau oleh {{ $decree->reviewer->name }} pada {{ $decree->reviewed_at?->format('d/m/Y H:i') }}
                        </p>
                    @endif
                </div>
                @can('update', $decree)
                    <a href="{{ route('decrees.edit', $decree) }}"
                        class="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold rounded-xl whitespace-nowrap text-center transition-all shrink-0">
                        Perbaiki & Ajukan Ulang
                    </a>
                @endcan
            </div>
        @elseif ($decree->isApproved() && $decree->isNewProposal() && $decree->hasTemporaryProposalNumber())
            @can('update', $decree)
                <div class="p-4 sm:p-5 rounded-2xl bg-slate-100 border-2 border-slate-900 text-xs text-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="space-y-1">
                        <p class="font-bold text-slate-900 uppercase tracking-wider text-[11px]">Pengajuan Telah Di-ACC — Silakan Lengkapi Metadata SK</p>
                        <p class="text-slate-700 leading-relaxed">
                            Pengajuan SK baru ini sudah disetujui. Lengkapi Nomor SK resmi, tanggal berlaku, unggah PDF bertanda tangan final (jika sudah tersedia), serta sifat dokumen. Perubahan langsung tersimpan tanpa mengulang review.
                        </p>
                    </div>
                    <a href="{{ route('decrees.edit', $decree) }}"
                        class="px-4 py-2.5 bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold rounded-xl whitespace-nowrap text-center transition-all shrink-0 shadow-xs">
                        Lengkapi Metadata SK →
                    </a>
                </div>
            @endcan
        @endif

        <!-- Panel Review Khusus Staf & Direksi -->
        @can('review', $decree)
            @if ($decree->isPendingReview() || $decree->needsRevision())
                <section class="bg-white border-2 border-slate-900 rounded-2xl p-5 sm:p-6 shadow-xs space-y-4">
                    <div class="pb-3 border-b border-slate-200">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">Panel Persetujuan Staf / Direksi</span>
                        <h2 class="text-base font-bold text-slate-900 mt-0.5">Tinjau Pengajuan SK Ini</h2>
                        <p class="text-xs text-slate-600 mt-0.5">
                            Periksa metadata dan pratinjau PDF di bawah, lalu pilih <strong>Setujui &amp; Terbitkan</strong> atau <strong>Minta Revisi</strong>.
                        </p>
                    </div>

                    @if ($errors->any())
                        <div class="p-3.5 rounded-xl bg-slate-100 border-l-4 border-l-slate-900 text-xs text-slate-900 space-y-1">
                            <p class="font-bold">Periksa kembali input persetujuan:</p>
                            <ul class="list-disc list-inside space-y-0.5 text-slate-700">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                        <!-- Form Setujui -->
                        <form action="{{ route('decrees.approve', $decree) }}" method="POST" enctype="multipart/form-data"
                            class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-3 flex flex-col justify-between">
                            @csrf
                            <div class="space-y-3">
                                <div>
                                    <label for="approve_decree_number" class="block text-xs font-bold text-slate-800 mb-1">
                                        Nomor SK Resmi <span class="text-slate-400 font-normal">(Opsional / Finalisasi)</span>
                                    </label>
                                    <input type="text" id="approve_decree_number" name="decree_number"
                                        value="{{ old('decree_number', $decree->decree_number) }}"
                                        placeholder="Contoh: 045/SK-REK/XII/2026"
                                        class="w-full px-3 py-2 bg-white border border-slate-300 rounded-xl text-xs font-mono text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900">
                                    @if ($decree->hasTemporaryProposalNumber())
                                        <p class="text-[11px] text-slate-600 mt-1">
                                            Saat ini menggunakan kode usulan sementara (<span class="font-mono font-semibold">{{ $decree->decree_number }}</span>). Ganti dengan nomor SK resmi bila sudah diterbitkan.
                                        </p>
                                    @endif
                                </div>

                                <div>
                                    <label for="approve_final_file" class="block text-xs font-bold text-slate-800 mb-1">
                                        Unggah PDF Final Bertanda Tangan <span class="text-slate-400 font-normal">(Opsional)</span>
                                    </label>
                                    <input type="file" id="approve_final_file" name="final_file" accept="application/pdf,.pdf"
                                        class="block w-full text-xs text-slate-700 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border file:border-slate-300 file:text-[11px] file:font-bold file:bg-white file:text-slate-800 hover:file:bg-slate-100 border border-slate-300 rounded-xl p-1 bg-white cursor-pointer">
                                    <p class="text-[11px] text-slate-500 mt-1">
                                        Jika diunggah, berkas final menggantikan draf dan versi draf sebelumnya otomatis tersimpan di Riwayat Perubahan.
                                    </p>
                                </div>

                                <div>
                                    <label for="approve_note" class="block text-xs font-bold text-slate-800 mb-1">
                                        Catatan Persetujuan <span class="text-slate-400 font-normal">(Opsional)</span>
                                    </label>
                                    <textarea id="approve_note" name="review_note" rows="2"
                                        placeholder="Contoh: Dokumen sudah sesuai dan siap diterbitkan ke seluruh biro."
                                        class="w-full px-3 py-2 bg-white border border-slate-300 rounded-xl text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900">{{ old('review_note') }}</textarea>
                                </div>
                            </div>
                            <button type="submit"
                                class="w-full py-2.5 px-4 bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold rounded-xl transition-all shadow-xs cursor-pointer">
                                Setujui & Terbitkan SK
                            </button>
                        </form>

                        <!-- Form Minta Revisi -->
                        <form action="{{ route('decrees.request-revision', $decree) }}" method="POST"
                            class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-3 flex flex-col justify-between">
                            @csrf
                            <div class="space-y-2">
                                <label for="revision_note" class="block text-xs font-bold text-slate-800">
                                    Catatan Revisi untuk Biro <span class="text-slate-900">*</span>
                                </label>
                                <textarea id="revision_note" name="review_note" rows="2" required
                                    placeholder="Jelaskan bagian yang perlu diperbaiki (misal: berkas PDF belum ada cap/tanda tangan)..."
                                    class="w-full px-3 py-2 bg-white border border-slate-300 rounded-xl text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900">{{ old('review_note') }}</textarea>
                                @error('review_note')
                                    <p class="text-xs font-semibold text-slate-900">{{ $message }}</p>
                                @enderror
                            </div>
                            <button type="submit"
                                class="w-full py-2.5 px-4 bg-white hover:bg-slate-100 text-slate-900 border border-slate-900 text-xs font-bold rounded-xl transition-all cursor-pointer">
                                Minta Revisi ke Biro
                            </button>
                        </form>
                    </div>
                </section>
            @endif
        @endcan

        <!-- Konten Utama: Pratinjau PDF + Sidebar Metadata -->
        <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
            <!-- Kolom Kiri (2/3): Pratinjau PDF Inline -->
            <div class="xl:col-span-2 space-y-6">
                <section class="bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-2xs">
                    <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                        <div class="min-w-0">
                            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700">Pratinjau Dokumen PDF</h2>
                            <p class="text-[11px] text-slate-500 truncate">{{ $decree->file_name }}</p>
                        </div>
                        <div class="flex items-center gap-2 text-xs">
                            <a href="{{ $previewUrl }}" target="_blank"
                                class="px-3 py-1 bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 rounded-lg font-semibold">
                                Layar Penuh
                            </a>
                            <a href="{{ $downloadUrl }}"
                                class="px-3 py-1 bg-slate-900 hover:bg-slate-800 text-white rounded-lg font-semibold">
                                Unduh
                            </a>
                        </div>
                    </div>
                    <div class="bg-slate-100">
                        <iframe src="{{ $previewUrl }}" title="Pratinjau PDF {{ $decree->decree_number }}"
                            class="w-full h-[540px] sm:h-[680px] border-0"></iframe>
                    </div>
                </section>

                <!-- Riwayat Perubahan & Persetujuan -->
                <section class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 shadow-2xs space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700">
                            Riwayat Perubahan & Persetujuan ({{ $decree->histories->count() }})
                        </h2>
                    </div>

                    @if ($decree->histories->isEmpty())
                        <p class="text-xs text-slate-400 italic">Belum ada riwayat tercatat.</p>
                    @else
                        <div class="space-y-3">
                            @foreach ($decree->histories as $history)
                                <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/70 space-y-2.5">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="px-2.5 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-slate-900 text-white">
                                                {{ \App\Support\DecreeStatus::actionLabel($history->action) }}
                                            </span>
                                            <span class="text-xs font-bold text-slate-900">
                                                {{ $history->user?->name ?? 'Sistem' }}
                                            </span>
                                            @if ($history->user?->bureau)
                                                <span class="text-[11px] text-slate-500">({{ $history->user->bureau->name }})</span>
                                            @endif
                                        </div>
                                        <span class="text-[11px] font-mono text-slate-500">
                                            {{ $history->created_at?->format('d/m/Y H:i') }}
                                        </span>
                                    </div>

                                    @if (filled($history->note))
                                        <p class="text-xs text-slate-700 leading-relaxed">{{ $history->note }}</p>
                                    @endif

                                    @if (! empty($history->changes) && is_array($history->changes))
                                        <div class="bg-white border border-slate-200 rounded-xl overflow-hidden text-[11px]">
                                            <table class="w-full text-left border-collapse">
                                                <thead>
                                                    <tr class="bg-slate-100 text-slate-600 border-b border-slate-200 font-bold uppercase text-[10px]">
                                                        <th class="py-2 px-3">Kolom</th>
                                                        <th class="py-2 px-3">Sebelum</th>
                                                        <th class="py-2 px-3">Sesudah</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="divide-y divide-slate-100">
                                                    @foreach ($history->changes as $field => $diff)
                                                        <tr>
                                                            <td class="py-2 px-3 font-bold text-slate-800 whitespace-nowrap">
                                                                {{ $fieldLabels[$field] ?? $field }}
                                                            </td>
                                                            <td class="py-2 px-3 text-slate-500 break-words">
                                                                {{ $diff['old'] ?? '-' }}
                                                            </td>
                                                            <td class="py-2 px-3 text-slate-900 font-semibold break-words">
                                                                {{ $diff['new'] ?? '-' }}
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    @endif

                                    @if (filled($history->previous_file_path))
                                        <div class="pt-1 flex flex-wrap items-center gap-2 text-[11px]">
                                            <span class="text-slate-500">Arsip PDF sebelum perubahan:</span>
                                            <a href="{{ route('document.download', ['path' => $history->previous_file_path, 'inline' => 1]) }}"
                                                target="_blank"
                                                class="font-semibold text-slate-900 underline">
                                                {{ $history->previous_file_name ?: basename($history->previous_file_path) }}
                                            </a>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>
            </div>

            <!-- Kolom Kanan (1/3): Informasi Metadata, Akses Confidential, & Lampiran -->
            <div class="space-y-6">
                <section class="bg-white border border-slate-200 rounded-2xl p-5 shadow-2xs space-y-4">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700 pb-2 border-b border-slate-100">
                        Informasi Dokumen SK
                    </h2>

                    <dl class="space-y-3 text-xs">
                        <div>
                            <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Nomor SK</dt>
                            <dd class="font-mono font-bold text-slate-900 mt-0.5">{{ $decree->decree_number }}</dd>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Tgl. Ditetapkan</dt>
                                <dd class="font-mono font-semibold text-slate-800 mt-0.5">{{ $decree->issued_date?->format('d/m/Y') ?? '-' }}</dd>
                            </div>
                            <div>
                                <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Tgl. Berlaku</dt>
                                <dd class="font-mono font-semibold text-slate-800 mt-0.5">{{ $decree->effective_date?->format('d/m/Y') ?? '-' }}</dd>
                            </div>
                        </div>
                        @if ($decree->expired_date)
                            <div>
                                <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Tgl. Berakhir</dt>
                                <dd class="font-mono font-semibold text-slate-800 mt-0.5">{{ $decree->expired_date->format('d/m/Y') }}</dd>
                            </div>
                        @endif
                        <div>
                            <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Biro Pemilik / Pengusul</dt>
                            <dd class="font-semibold text-slate-800 mt-0.5">{{ $decree->ownerBureau?->display_name ?? 'Pusat / Sekretariat' }}</dd>
                        </div>
                        <div>
                            <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Diunggah Oleh</dt>
                            <dd class="font-semibold text-slate-800 mt-0.5">
                                {{ $decree->creator?->name ?? '-' }}
                                <span class="text-slate-400 font-mono block text-[10px]">{{ $decree->created_at?->format('d/m/Y H:i') }}</span>
                            </dd>
                        </div>
                        @if ($decree->reviewer)
                            <div>
                                <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Direview Oleh</dt>
                                <dd class="font-semibold text-slate-800 mt-0.5">
                                    {{ $decree->reviewer->name }}
                                    <span class="text-slate-400 font-mono block text-[10px]">{{ $decree->reviewed_at?->format('d/m/Y H:i') }}</span>
                                </dd>
                            </div>
                        @endif
                        @if (filled($decree->summary))
                            <div class="pt-2 border-t border-slate-100">
                                <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Ringkasan / Kata Kunci</dt>
                                <dd class="text-slate-700 leading-relaxed whitespace-pre-line mt-1">{{ $decree->summary }}</dd>
                            </div>
                        @endif
                    </dl>
                </section>

                <!-- Relasi SK Lama yang Digantikan -->
                @if ($decree->replacedDecree)
                    <section class="bg-white border border-slate-200 rounded-2xl p-5 shadow-2xs space-y-2">
                        <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700">Menggantikan SK Lama</h2>
                        <a href="{{ route('decrees.show', $decree->replacedDecree) }}"
                            class="block p-3 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200 transition-all">
                            <span class="font-mono text-xs font-bold text-slate-900 block">{{ $decree->replacedDecree->decree_number }}</span>
                            <span class="text-xs text-slate-600 line-clamp-2 mt-0.5">{{ $decree->replacedDecree->title }}</span>
                        </a>
                    </section>
                @endif

                <!-- Daftar Akses Biro (Khusus Confidential) -->
                @if ($decree->is_confidential)
                    <section class="bg-white border border-slate-300 rounded-2xl p-5 shadow-2xs space-y-3">
                        <div class="flex items-center justify-between">
                            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-900">Akses Dokumen Confidential</h2>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-900 text-white uppercase">Rahasia</span>
                        </div>
                        <p class="text-[11px] text-slate-500">
                            Hanya dapat diakses oleh Staf, Direksi, Biro pemilik, dan daftar biro berikut:
                        </p>
                        @if ($decree->allowedBureaus->isEmpty())
                            <p class="text-xs text-slate-600 italic">Tidak ada biro tambahan (khusus Biro pemilik, Staf, & Direksi).</p>
                        @else
                            <div class="flex flex-wrap gap-1.5">
                                @foreach ($decree->allowedBureaus as $allowed)
                                    <span class="px-2.5 py-1 rounded-lg bg-slate-100 border border-slate-200 text-xs font-semibold text-slate-800">
                                        {{ $allowed->display_name }}
                                    </span>
                                @endforeach
                            </div>
                        @endif
                    </section>
                @endif

                <!-- Lampiran Pendukung -->
                <section class="bg-white border border-slate-200 rounded-2xl p-5 shadow-2xs space-y-3">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700 pb-2 border-b border-slate-100">
                        Lampiran Pendukung ({{ $decree->attachments->count() }})
                    </h2>
                    @if ($decree->attachments->isEmpty())
                        <p class="text-xs text-slate-400 italic">Tidak ada berkas lampiran tambahan.</p>
                    @else
                        <div class="space-y-2">
                            @foreach ($decree->attachments as $att)
                                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-2 text-xs">
                                    <span class="font-bold text-slate-900 block break-all">{{ $att->file_name }}</span>
                                    <div class="flex items-center gap-2">
                                        <a href="{{ route('document.download', ['path' => $att->file_path, 'inline' => 1]) }}" target="_blank"
                                            class="px-2.5 py-1 bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 rounded-lg font-semibold">
                                            Buka
                                        </a>
                                        <a href="{{ route('document.download', ['path' => $att->file_path]) }}"
                                            class="px-2.5 py-1 bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 rounded-lg font-semibold">
                                            Unduh
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>
            </div>
        </div>
    </div>
@endsection
