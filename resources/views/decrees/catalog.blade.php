@extends('layouts.app')

@section('title', 'Katalog SK — ' . $catalogTitle . ($selectedYear !== '' ? ' (' . $selectedYear . ')' : ''))

@section('content')
    <div class="space-y-6">
        <!-- Header & Navigasi Kembali -->
        <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4 pb-5 border-b border-slate-200/80">
            <div class="space-y-2 min-w-0">
                <a href="{{ route('decrees.index', ['tab' => 'catalog']) }}"
                    class="inline-flex items-center px-3.5 py-1.5 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold rounded-xl border border-slate-300 shadow-2xs transition-all">
                    ← Kembali ke Katalog SK
                </a>

                <div class="flex flex-wrap items-center gap-2.5 pt-1">
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">
                        {{ $catalogTitle }}
                    </h1>
                    @if (filled($catalogCode))
                        <span class="px-2.5 py-0.5 rounded-md text-xs font-mono font-bold bg-slate-100 text-slate-700 border border-slate-200">
                            {{ $catalogCode }}
                        </span>
                    @elseif ($bureau === null)
                        <span class="px-2.5 py-0.5 rounded-md text-xs font-mono font-bold bg-slate-100 text-slate-700 border border-slate-200">
                            PUSAT
                        </span>
                    @endif
                    @if ($selectedYear !== '')
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-900 text-white">
                            SK {{ $selectedYear }}
                        </span>
                    @endif
                </div>

                @if (filled($catalogDescription))
                    <p class="text-xs text-slate-500">
                        {{ $catalogDescription }}
                    </p>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <button type="button"
                    onclick="window.dispatchEvent(new CustomEvent('open-export-excel-modal', { detail: { search: document.querySelector('#catalog-search-input')?.value || '' } }))"
                    class="inline-flex items-center px-4 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-xs font-bold rounded-xl transition-all shadow-2xs cursor-pointer">
                    Export Excel
                </button>

                @can('create', App\Models\Decree::class)
                    <a href="{{ route('decrees.create') }}"
                        class="inline-flex items-center px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold rounded-xl transition-all shadow-xs">
                        + Unggah SK Baru
                    </a>
                @endcan
            </div>
        </div>

        <!-- Navigasi Pilihan Tahun untuk Biro Ini -->
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('decrees.catalog', array_filter(['bureauKey' => $bureauKey, 'validity' => $validity !== 'active' ? $validity : null])) }}"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold border transition-all {{ $selectedYear === '' ? 'bg-slate-900 text-white border-slate-900 shadow-xs' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50' }}">
                <span>Semua Tahun</span>
                <span class="font-mono text-[10px] px-1.5 py-0.5 rounded-full {{ $selectedYear === '' ? 'bg-white text-slate-900' : 'bg-slate-100 text-slate-700' }}">
                    {{ $totalBureauDecrees }}
                </span>
            </a>

            @foreach ($bureauYearCounts as $yr => $count)
                <a href="{{ route('decrees.catalog', array_filter(['bureauKey' => $bureauKey, 'year' => $yr, 'validity' => $validity !== 'active' ? $validity : null])) }}"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold border transition-all {{ $selectedYear === (string) $yr ? 'bg-slate-900 text-white border-slate-900 shadow-xs' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50' }}">
                    <span>SK {{ $yr }}</span>
                    <span class="font-mono text-[10px] px-1.5 py-0.5 rounded-full {{ $selectedYear === (string) $yr ? 'bg-white text-slate-900' : 'bg-slate-100 text-slate-700' }}">
                        {{ $count }}
                    </span>
                </a>
            @endforeach
        </div>

        <!-- Pencarian & Filter Khusus Biro/Tahun Terpilih -->
        <form method="GET"
            action="{{ route('decrees.catalog', array_filter(['bureauKey' => $bureauKey, 'year' => $selectedYear !== '' ? $selectedYear : null])) }}"
            class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-5 shadow-2xs space-y-4">

            <div class="flex flex-col sm:flex-row gap-3">
                <div class="flex-1">
                    <input type="text" id="catalog-search-input" name="search" value="{{ $search }}"
                        placeholder="Cari nomor SK, judul SK, kategori, atau pejabat penandatangan..."
                        class="w-full px-4 py-3 bg-white border-2 border-slate-300 rounded-xl text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-slate-900 transition-all">
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit"
                        class="w-full sm:w-auto px-5 py-3 bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold rounded-xl transition-all shadow-xs cursor-pointer">
                        Cari SK
                    </button>
                    @if ($search !== '' || $category !== '' || $confidentiality !== 'all' || $validity !== 'active')
                        <a href="{{ route('decrees.catalog', array_filter(['bureauKey' => $bureauKey, 'year' => $selectedYear !== '' ? $selectedYear : null])) }}"
                            class="px-4 py-3 bg-white hover:bg-slate-50 text-slate-600 border border-slate-300 text-xs font-semibold rounded-xl transition-all whitespace-nowrap">
                            Reset
                        </a>
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label for="catalog_filter_category" class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Kategori SK</label>
                    <select id="catalog_filter_category" name="category" onchange="this.form.submit()"
                        class="w-full px-3 py-2 bg-slate-50/70 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-900">
                        <option value="">Semua Kategori</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat }}" {{ $category === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="catalog_filter_validity" class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Status Berlaku</label>
                    <select id="catalog_filter_validity" name="validity" onchange="this.form.submit()"
                        class="w-full px-3 py-2 bg-slate-50/70 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-900">
                        <option value="active" {{ $validity === 'active' ? 'selected' : '' }}>Hanya Masih Berlaku</option>
                        <option value="all" {{ $validity === 'all' ? 'selected' : '' }}>Semua Status Berlaku</option>
                        <option value="inactive" {{ $validity === 'inactive' ? 'selected' : '' }}>Tidak Berlaku / Dicabut</option>
                    </select>
                </div>

                <div>
                    <label for="catalog_filter_confidentiality" class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Sifat Dokumen</label>
                    <select id="catalog_filter_confidentiality" name="confidentiality" onchange="this.form.submit()"
                        class="w-full px-3 py-2 bg-slate-50/70 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-900">
                        <option value="all" {{ $confidentiality === 'all' ? 'selected' : '' }}>Semua Sifat</option>
                        <option value="public" {{ $confidentiality === 'public' ? 'selected' : '' }}>Terbuka (Semua Biro)</option>
                        <option value="confidential" {{ $confidentiality === 'confidential' ? 'selected' : '' }}>Confidential (Rahasia)</option>
                    </select>
                </div>
            </div>
        </form>

        <!-- Pemberitahuan jika ada SK Tidak Berlaku yang tersembunyi oleh filter default -->
        @if ($validity === 'active' && $inactiveMatchingCount > 0)
            <div class="px-4 py-3 rounded-xl bg-slate-100 border border-slate-300 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs text-slate-700">
                <span>
                    Terdapat <strong class="text-slate-900">{{ $inactiveMatchingCount }} SK lama / tidak berlaku</strong> yang cocok dengan kriteria Anda dan disembunyikan agar fokus pada SK yang masih berlaku.
                </span>
                <a href="{{ route('decrees.catalog', array_merge(request()->query(), array_filter(['bureauKey' => $bureauKey, 'year' => $selectedYear !== '' ? $selectedYear : null]), ['validity' => 'all'])) }}"
                    class="font-bold text-slate-900 underline whitespace-nowrap">
                    Tampilkan semua status →
                </a>
            </div>
        @endif

        @include('decrees.partials.decree-list', [
            'decrees' => $decrees,
            'isInternal' => $isInternal,
            'listContextLabel' => $selectedYear !== ''
                ? "Katalog SK Terbit — {$catalogTitle} (Tahun {$selectedYear})"
                : "Katalog SK Terbit — {$catalogTitle}",
            'emptyMessage' => $selectedYear !== ''
                ? "Tidak ada dokumen SK terbit untuk {$catalogTitle} pada tahun {$selectedYear} dengan filter saat ini."
                : "Belum ada dokumen SK terbit untuk {$catalogTitle} dengan filter saat ini.",
        ])
    </div>

    @include('partials.export-excel-modal', [
        'exportUrl' => route('decrees.export'),
        'title' => 'Export Excel — Repositori SK',
        'dateBasisNote' => 'Rentang waktu disaring berdasarkan Tanggal Ditetapkan SK.',
        'mode' => 'decree',
    ])
@endsection

