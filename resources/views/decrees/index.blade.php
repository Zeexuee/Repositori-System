@extends('layouts.app')

@section('title', 'Repositori SK Kampus')

@section('content')
    <div class="space-y-6">
        <!-- Header & Action Buttons -->
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 pb-5 border-b border-slate-200/80">
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">
                        Repositori SK Kampus
                    </h1>
                    @if (! $isInternal && auth()->user()?->bureau)
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-slate-900 text-white">
                            {{ auth()->user()->bureau->display_name }}
                        </span>
                    @endif
                </div>
                <p class="text-xs text-slate-500 mt-1">
                    Pusat pencarian, pratinjau, dan arsip Surat Keputusan resmi lintas biro di lingkungan kampus.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <button type="button"
                    onclick="window.dispatchEvent(new CustomEvent('open-export-excel-modal', { detail: { search: document.querySelector('#decree-search-input')?.value || '' } }))"
                    class="inline-flex items-center px-4 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-xs font-bold rounded-xl transition-all shadow-2xs cursor-pointer">
                    Export Excel
                </button>

                @if ($isInternal)
                    <a href="{{ route('bureaus.index') }}"
                        class="inline-flex items-center px-4 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-xs font-bold rounded-xl transition-all shadow-2xs">
                        Kelola Biro & Akun
                    </a>
                @endif

                @can('create', App\Models\Decree::class)
                    <a href="{{ route('decrees.create') }}"
                        class="inline-flex items-center px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold rounded-xl transition-all shadow-xs">
                        + Unggah SK Baru
                    </a>
                @endcan
            </div>
        </div>

        <!-- Tabs -->
        <div class="flex flex-wrap items-center gap-2 border-b border-slate-200 pb-3">
            @if ($isInternal)
                <a href="{{ route('decrees.index', array_filter(['tab' => 'catalog', 'search' => $search])) }}"
                    class="px-4 py-2 rounded-xl text-xs font-bold transition-all border {{ $tab === 'catalog' ? 'bg-slate-900 text-white border-slate-900 shadow-xs' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50' }}">
                    Katalog SK Terbit
                </a>
                <a href="{{ route('decrees.index', array_filter(['tab' => 'pending', 'search' => $search])) }}"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold transition-all border {{ $tab === 'pending' ? 'bg-slate-900 text-white border-slate-900 shadow-xs' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50' }}">
                    <span>Menunggu Review</span>
                    @if ($pendingCount > 0)
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $tab === 'pending' ? 'bg-white text-slate-900' : 'bg-slate-900 text-white' }}">
                            {{ $pendingCount }}
                        </span>
                    @endif
                </a>
                <a href="{{ route('decrees.index', array_filter(['tab' => 'revision', 'search' => $search])) }}"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold transition-all border {{ $tab === 'revision' ? 'bg-slate-900 text-white border-slate-900 shadow-xs' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50' }}">
                    <span>Perlu Revisi</span>
                    @if ($revisionCount > 0)
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $tab === 'revision' ? 'bg-white text-slate-900' : 'bg-slate-200 text-slate-800' }}">
                            {{ $revisionCount }}
                        </span>
                    @endif
                </a>
            @else
                <a href="{{ route('decrees.index', array_filter(['tab' => 'catalog', 'search' => $search])) }}"
                    class="px-4 py-2 rounded-xl text-xs font-bold transition-all border {{ $tab === 'catalog' ? 'bg-slate-900 text-white border-slate-900 shadow-xs' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50' }}">
                    Katalog SK Kampus
                </a>
                <a href="{{ route('decrees.index', array_filter(['tab' => 'my_submissions', 'search' => $search])) }}"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold transition-all border {{ $tab === 'my_submissions' ? 'bg-slate-900 text-white border-slate-900 shadow-xs' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50' }}">
                    <span>Pengajuan Biro Saya</span>
                    @if ($myPendingCount + $myRevisionCount > 0)
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $tab === 'my_submissions' ? 'bg-white text-slate-900' : 'bg-slate-900 text-white' }}">
                            {{ $myPendingCount + $myRevisionCount }}
                        </span>
                    @endif
                </a>
            @endif
        </div>

        <!-- Search & Filter Bar -->
        <form method="GET" action="{{ route('decrees.index') }}" class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-5 shadow-2xs space-y-4">
            <input type="hidden" name="tab" value="{{ $tab }}">

            <div class="flex flex-col sm:flex-row gap-3">
                <div class="flex-1">
                    <input type="text" id="decree-search-input" name="search" value="{{ $search }}"
                        placeholder="Cari nomor SK, tentang / judul SK, kategori, pejabat penandatangan, atau kata kunci..."
                        class="w-full px-4 py-3 bg-white border-2 border-slate-300 rounded-xl text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-slate-900 transition-all">
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit"
                        class="w-full sm:w-auto px-5 py-3 bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold rounded-xl transition-all shadow-xs cursor-pointer">
                        Cari SK
                    </button>
                    @if ($search !== '' || $year !== '' || $category !== '' || $bureauId !== '' || $confidentiality !== 'all' || ($tab === 'catalog' && $validity !== 'active') || ($tab !== 'catalog' && $validity !== 'all'))
                        <a href="{{ route('decrees.index', ['tab' => $tab]) }}"
                            class="px-4 py-3 bg-white hover:bg-slate-50 text-slate-600 border border-slate-300 text-xs font-semibold rounded-xl transition-all whitespace-nowrap">
                            Reset
                        </a>
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                <div>
                    <label for="filter_year" class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Tahun</label>
                    <select id="filter_year" name="year" onchange="this.form.submit()"
                        class="w-full px-3 py-2 bg-slate-50/70 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-900">
                        <option value="">Semua Tahun</option>
                        @foreach ($years as $yr)
                            <option value="{{ $yr }}" {{ $year === (string) $yr ? 'selected' : '' }}>{{ $yr }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filter_category" class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Kategori SK</label>
                    <select id="filter_category" name="category" onchange="this.form.submit()"
                        class="w-full px-3 py-2 bg-slate-50/70 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-900">
                        <option value="">Semua Kategori</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat }}" {{ $category === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filter_bureau" class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Biro / Unit</label>
                    <select id="filter_bureau" name="bureau_id" onchange="this.form.submit()"
                        class="w-full px-3 py-2 bg-slate-50/70 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-900">
                        <option value="">Semua Biro</option>
                        @foreach ($bureaus as $bureau)
                            <option value="{{ $bureau->id }}" {{ $bureauId === $bureau->id ? 'selected' : '' }}>
                                {{ $bureau->display_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filter_validity" class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Status Berlaku</label>
                    <select id="filter_validity" name="validity" onchange="this.form.submit()"
                        class="w-full px-3 py-2 bg-slate-50/70 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-900">
                        <option value="active" {{ $validity === 'active' ? 'selected' : '' }}>Hanya Masih Berlaku</option>
                        <option value="all" {{ $validity === 'all' ? 'selected' : '' }}>Semua Status Berlaku</option>
                        <option value="inactive" {{ $validity === 'inactive' ? 'selected' : '' }}>Tidak Berlaku / Dicabut</option>
                    </select>
                </div>

                <div>
                    <label for="filter_confidentiality" class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Sifat Dokumen</label>
                    <select id="filter_confidentiality" name="confidentiality" onchange="this.form.submit()"
                        class="w-full px-3 py-2 bg-slate-50/70 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-900">
                        <option value="all" {{ $confidentiality === 'all' ? 'selected' : '' }}>Semua Sifat</option>
                        <option value="public" {{ $confidentiality === 'public' ? 'selected' : '' }}>Terbuka (Semua Biro)</option>
                        <option value="confidential" {{ $confidentiality === 'confidential' ? 'selected' : '' }}>Confidential (Rahasia)</option>
                    </select>
                </div>
            </div>
        </form>

        <!-- Pemberitahuan jika ada SK Tidak Berlaku yang tersembunyi oleh filter default -->
        @if ($tab === 'catalog' && $validity === 'active' && $inactiveMatchingCount > 0)
            <div class="px-4 py-3 rounded-xl bg-slate-100 border border-slate-300 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs text-slate-700">
                <span>
                    Terdapat <strong class="text-slate-900">{{ $inactiveMatchingCount }} SK lama / tidak berlaku</strong> yang cocok dengan kriteria Anda dan disembunyikan agar fokus pada SK yang masih berlaku.
                </span>
                <a href="{{ route('decrees.index', array_merge(request()->query(), ['validity' => 'all'])) }}"
                    class="font-bold text-slate-900 underline whitespace-nowrap">
                    Tampilkan semua status →
                </a>
            </div>
        @endif

        <!-- Daftar SK -->
        <div class="space-y-3">
            <div class="flex items-center justify-between text-xs text-slate-500 px-1">
                <span>
                    Menampilkan <strong class="text-slate-800">{{ $decrees->total() }}</strong> dokumen SK
                </span>
                @if ($tab === 'pending')
                    <span class="font-semibold text-slate-700">Antrean SK unggahan Biro menunggu persetujuan</span>
                @endif
            </div>

            @forelse ($decrees as $decree)
                @php
                    $isActive = $decree->isValidityActive();
                    $latestReplacement = $decree->supersededByDecrees->first();
                @endphp
                <article class="bg-white border border-slate-200 hover:border-slate-400 rounded-2xl p-4 sm:p-5 shadow-2xs transition-all">
                    <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
                        <div class="space-y-2 min-w-0 flex-1">
                            <!-- Badges Bar -->
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-xs font-bold text-slate-900 bg-slate-100 border border-slate-200 px-2.5 py-0.5 rounded-lg">
                                    {{ $decree->decree_number }}
                                </span>

                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $isActive ? 'bg-slate-900 text-white' : 'bg-slate-200 text-slate-700' }}">
                                    {{ $decree->effective_validity_label }}
                                </span>

                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-white border border-slate-300 text-slate-700">
                                    {{ $decree->category }}
                                </span>

                                @if ($decree->is_confidential)
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-900 text-white uppercase tracking-wider">
                                        Confidential
                                    </span>
                                @endif

                                @if ($decree->isPendingReview())
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-900 border border-amber-300">
                                        Menunggu Review
                                    </span>
                                @elseif ($decree->needsRevision())
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-900 border border-slate-400">
                                        Perlu Revisi
                                    </span>
                                @endif
                            </div>

                            <!-- Title -->
                            <h2 class="text-sm sm:text-base font-bold text-slate-900 leading-snug">
                                <a href="{{ route('decrees.show', $decree) }}" class="hover:underline">
                                    {{ $decree->title }}
                                </a>
                            </h2>

                            <!-- Summary Snippet -->
                            @if (filled($decree->summary))
                                <p class="text-xs text-slate-600 line-clamp-2 leading-relaxed">
                                    {{ $decree->summary }}
                                </p>
                            @endif

                            <!-- Superseded Notice -->
                            @if (! $isActive && $latestReplacement)
                                <div class="inline-flex flex-wrap items-center gap-1.5 text-[11px] bg-slate-100 border border-slate-300 text-slate-800 px-3 py-1.5 rounded-xl">
                                    <span class="font-semibold">Digantikan oleh SK terbaru:</span>
                                    <a href="{{ route('decrees.show', $latestReplacement) }}" class="font-mono font-bold text-slate-900 underline">
                                        {{ $latestReplacement->decree_number }}
                                    </a>
                                </div>
                            @endif

                            <!-- Revision Note Preview -->
                            @if ($decree->needsRevision() && filled($decree->review_note))
                                <div class="text-xs bg-slate-100 border-l-4 border-l-slate-900 px-3 py-2 rounded-r-xl text-slate-800">
                                    <span class="font-bold">Catatan Revisi:</span> {{ $decree->review_note }}
                                </div>
                            @endif

                            <!-- Metadata Footer -->
                            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-[11px] text-slate-500 pt-1">
                                <span>Ditetapkan: <strong class="text-slate-700 font-mono">{{ $decree->issued_date?->format('d/m/Y') ?? '-' }}</strong></span>
                                @if ($decree->signer_official)
                                    <span>Penandatangan: <strong class="text-slate-700">{{ $decree->signer_official }}</strong></span>
                                @endif
                                <span>Biro Pemilik: <strong class="text-slate-700">{{ $decree->ownerBureau?->display_name ?? 'Pusat / Sekretariat' }}</strong></span>
                                @if ($decree->attachments_count > 0)
                                    <span>Lampiran: <strong class="text-slate-700">{{ $decree->attachments_count }} berkas</strong></span>
                                @endif
                            </div>
                        </div>

                        <!-- Actions -->
                        <div class="flex flex-wrap lg:flex-col items-stretch sm:items-center lg:items-end gap-2 shrink-0">
                            <a href="{{ route('decrees.show', $decree) }}"
                                class="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold rounded-xl text-center transition-all shadow-xs whitespace-nowrap">
                                {{ ($isInternal && $decree->isPendingReview()) ? 'Tinjau & Review' : 'Pratinjau & Detail' }}
                            </a>

                            <div class="flex items-center gap-2">
                                <a href="{{ route('document.download', ['path' => $decree->file_path]) }}"
                                    class="px-3 py-1.5 bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 text-xs font-semibold rounded-xl transition-all whitespace-nowrap">
                                    Unduh PDF
                                </a>

                                @can('update', $decree)
                                    <a href="{{ route('decrees.edit', $decree) }}"
                                        class="px-3 py-1.5 bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 text-xs font-semibold rounded-xl transition-all whitespace-nowrap">
                                        Edit
                                    </a>
                                @endcan
                            </div>
                        </div>
                    </div>
                </article>
            @empty
                <div class="bg-white border border-slate-200 rounded-2xl p-10 text-center space-y-2">
                    <p class="text-sm font-bold text-slate-800">
                        Tidak ada dokumen SK yang ditemukan.
                    </p>
                    <p class="text-xs text-slate-500">
                        @if ($tab === 'pending')
                            Saat ini belum ada pengajuan SK dari Biro yang menunggu persetujuan.
                        @elseif ($tab === 'revision')
                            Tidak ada SK yang sedang dalam status revisi.
                        @else
                            Coba ubah kata kunci pencarian atau pilih filter "Semua Status Berlaku".
                        @endif
                    </p>
                </div>
            @endforelse
        </div>

        @if ($decrees->hasPages())
            <div class="pt-2">
                {{ $decrees->links() }}
            </div>
        @endif
    </div>

    @include('partials.export-excel-modal', [
        'exportUrl' => route('decrees.export'),
        'title' => 'Export Excel — Repositori SK',
        'dateBasisNote' => 'Rentang waktu disaring berdasarkan Tanggal Ditetapkan SK.',
        'mode' => 'decree',
    ])
@endsection
