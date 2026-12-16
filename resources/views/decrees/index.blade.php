@extends('layouts.app')

@section('title', 'Repositori SK Kampus')

@section('content')
    <div class="space-y-6">
        <!-- Header & Action Buttons -->
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 pb-5 border-b border-slate-200/80">
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">
                        Repositori Surat Keputusan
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
                @if ($isInternal)
                    <a href="{{ route('bureaus.index') }}"
                        class="inline-flex items-center px-4 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-xs font-bold rounded-xl transition-all shadow-2xs">
                        Kelola Biro & Akun
                    </a>
                @endif

                <a href="https://drive.google.com/drive/folders/1ve7SCTSk244eD0qwGOfbJV1ZTRIHlH1B?usp=sharing"
                    target="_blank" rel="noopener noreferrer"
                    class="inline-flex items-center gap-1.5 px-4 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-xs font-bold rounded-xl transition-all shadow-2xs">
                    <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                    </svg>
                    <span>Unduh Template</span>
                </a>

                @can('create', App\Models\Decree::class)
                    <a href="{{ route('decrees.create', ['mode' => 'signed_upload']) }}"
                        class="inline-flex items-center px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold rounded-xl transition-all shadow-xs">
                        + Upload SK Bertanda Tangan
                    </a>
                    <a href="{{ route('decrees.create', ['mode' => 'new_proposal']) }}"
                        class="inline-flex items-center px-4 py-2 bg-white hover:bg-slate-50 text-slate-800 text-xs font-bold rounded-xl border border-slate-300 shadow-2xs transition-all">
                        + Ajukan SK Baru
                    </a>
                @endcan
            </div>
        </div>

        <!-- Tabs: Urutan Menunggu Review -> Perlu Revisi -> Katalog SK Terbit -->
        <div class="flex flex-wrap items-center gap-2 border-b border-slate-200 pb-3">
            @if ($isInternal)
                <a href="{{ route('decrees.index', ['tab' => 'pending']) }}"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold transition-all border {{ $tab === 'pending' ? 'bg-slate-900 text-white border-slate-900 shadow-xs' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50' }}">
                    <span>Menunggu Review</span>
                    @if ($pendingCount > 0)
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $tab === 'pending' ? 'bg-white text-slate-900' : 'bg-slate-900 text-white' }}">
                            {{ $pendingCount }}
                        </span>
                    @endif
                </a>
                <a href="{{ route('decrees.index', ['tab' => 'revision']) }}"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold transition-all border {{ $tab === 'revision' ? 'bg-slate-900 text-white border-slate-900 shadow-xs' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50' }}">
                    <span>Perlu Revisi</span>
                    @if ($revisionCount > 0)
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $tab === 'revision' ? 'bg-white text-slate-900' : 'bg-slate-200 text-slate-800' }}">
                            {{ $revisionCount }}
                        </span>
                    @endif
                </a>
                <a href="{{ route('decrees.index', ['tab' => 'catalog']) }}"
                    class="px-4 py-2 rounded-xl text-xs font-bold transition-all border {{ $tab === 'catalog' ? 'bg-slate-900 text-white border-slate-900 shadow-xs' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50' }}">
                    Katalog SK Terbit
                </a>
            @else
                <a href="{{ route('decrees.index', ['tab' => 'catalog']) }}"
                    class="px-4 py-2 rounded-xl text-xs font-bold transition-all border {{ $tab === 'catalog' ? 'bg-slate-900 text-white border-slate-900 shadow-xs' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50' }}">
                    Katalog SK Kampus
                </a>
                <a href="{{ route('decrees.index', ['tab' => 'my_submissions']) }}"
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

        @if ($tab === 'catalog')
            <!-- Katalog SK Berbasis Card (Per Biro & Per Tahun) -->
            <div x-data="{
                    query: @js($search),
                    matches(haystack) {
                        const q = this.query.trim().toLowerCase();
                        if (!q) return true;
                        return haystack.toLowerCase().includes(q);
                    },
                }"
                class="space-y-5">

                <!-- Search Bar Terpusat Tanpa Tombol Cari -->
                <div class="max-w-2xl mx-auto w-full">
                    <input type="text"
                        id="decree-search-input"
                        x-model="query"
                        @keydown.escape="query = ''"
                        autocomplete="off"
                        placeholder="Cari unit biro, kode biro, atau tahun SK (contoh: BAAK, 2024)..."
                        class="w-full px-5 py-3 bg-white border-2 border-slate-300 rounded-xl text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-slate-900 shadow-sm transition-all">
                    <div x-show="query.trim().length > 0" x-cloak class="mt-1.5 text-xs text-slate-500 text-center">
                        Menyaring kartu katalog untuk "<span class="font-semibold text-slate-800" x-text="query.trim()"></span>"
                        <button type="button" @click="query = ''" class="ml-2 text-slate-700 hover:text-slate-900 font-semibold underline cursor-pointer">
                            Reset
                        </button>
                    </div>
                </div>

                @if ($catalogCards === [])
                    <div class="bg-white border border-slate-200 rounded-2xl p-10 text-center space-y-2 shadow-2xs">
                        <p class="text-sm font-bold text-slate-800">
                            Belum ada SK terbit pada Katalog SK.
                        </p>
                        <p class="text-xs text-slate-500">
                            SK yang telah disetujui dan diterbitkan akan dikelompokkan otomatis berdasarkan Unit Biro dan Tahun terbit.
                        </p>
                    </div>
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
                        @foreach ($catalogCards as $card)
                            @php
                                $yearsSearchTokens = collect(array_keys($card['years']))
                                    ->map(fn ($yr) => $yr.' sk '.$yr)
                                    ->implode(' ');
                                $searchHaystack = trim(implode(' ', array_filter([
                                    $card['name'],
                                    $card['code'] ?? '',
                                    $card['description'] ?? '',
                                    $yearsSearchTokens,
                                ])));
                            @endphp

                            <article x-show="matches(@js($searchHaystack))"
                                class="bg-white border border-slate-200/90 hover:border-slate-300 rounded-2xl p-5 shadow-2xs hover:shadow-md transition-all flex flex-col justify-between gap-4">
                                <div class="space-y-4">
                                    <!-- Identitas Unit Biro -->
                                    <div class="space-y-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h2 class="text-base font-bold text-slate-900 leading-snug break-words">
                                                {{ $card['name'] }}
                                            </h2>
                                            @if (filled($card['code']))
                                                <span class="px-2 py-0.5 rounded-md text-[10px] font-mono font-bold bg-slate-100 text-slate-700 border border-slate-200 flex-shrink-0">
                                                    {{ $card['code'] }}
                                                </span>
                                            @elseif ($card['is_pusat'])
                                                <span class="px-2 py-0.5 rounded-md text-[10px] font-mono font-bold bg-slate-100 text-slate-700 border border-slate-200 flex-shrink-0">
                                                    PUSAT
                                                </span>
                                            @endif
                                        </div>

                                        @if (filled($card['description']))
                                            <p class="text-xs text-slate-500 leading-relaxed line-clamp-2">
                                                {{ $card['description'] }}
                                            </p>
                                        @endif
                                    </div>

                                    <!-- Arsip SK per Tahun (Membuka Halaman Katalog Terpisah) -->
                                    <div class="p-3.5 rounded-xl bg-slate-50/80 border border-slate-200/80 space-y-2.5">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500">
                                                Arsip SK per Tahun
                                            </span>
                                            <span class="text-[11px] font-mono font-bold text-slate-800">
                                                Total {{ $card['total_count'] }} SK
                                            </span>
                                        </div>

                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach ($card['years'] as $yr => $counts)
                                                @if (ctype_digit((string) $yr))
                                                    <a href="{{ route('decrees.catalog', ['bureauKey' => $card['key'], 'year' => $yr]) }}"
                                                        title="Buka {{ $counts['total'] }} SK {{ $card['name'] }} tahun {{ $yr }}"
                                                        class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-white hover:bg-slate-900 hover:text-white border border-slate-200 hover:border-slate-900 text-[11px] font-semibold text-slate-700 transition-colors group">
                                                        <span>SK {{ $yr }}</span>
                                                        <span class="font-mono font-bold text-slate-900 group-hover:text-white">{{ $counts['total'] }}</span>
                                                    </a>
                                                @else
                                                    <a href="{{ route('decrees.catalog', ['bureauKey' => $card['key']]) }}"
                                                        class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-white hover:bg-slate-900 hover:text-white border border-slate-200 hover:border-slate-900 text-[11px] font-semibold text-slate-700 transition-colors group">
                                                        <span>SK {{ $yr }}</span>
                                                        <span class="font-mono font-bold text-slate-900 group-hover:text-white">{{ $counts['total'] }}</span>
                                                    </a>
                                                @endif
                                            @endforeach
                                        </div>
                                    </div>
                                </div>

                                <!-- Footer Card: Buka Halaman Terpisah Semua SK Biro -->
                                <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-3">
                                    <span class="text-[11px] text-slate-500">
                                        <strong class="font-mono text-slate-800">{{ $card['active_count'] }}</strong> masih berlaku
                                    </span>

                                    <a href="{{ route('decrees.catalog', ['bureauKey' => $card['key']]) }}"
                                        class="px-3.5 py-1.5 bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold rounded-xl transition-all shadow-2xs whitespace-nowrap">
                                        Buka Katalog Biro →
                                    </a>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif
            </div>
        @else
            <!-- Search & Filter Bar untuk Tab Antrean Review / Revisi / Pengajuan Biro -->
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
                        @if ($search !== '' || ($tab !== 'my_submissions' && ($year !== '' || $category !== '' || $bureauId !== '' || $confidentiality !== 'all' || $validity !== 'all')))
                            <a href="{{ route('decrees.index', ['tab' => $tab]) }}"
                                class="px-4 py-3 bg-white hover:bg-slate-50 text-slate-600 border border-slate-300 text-xs font-semibold rounded-xl transition-all whitespace-nowrap">
                                Reset
                            </a>
                        @endif
                    </div>
                </div>

                @if ($tab !== 'my_submissions')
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
                                <option value="all" {{ $validity === 'all' ? 'selected' : '' }}>Semua Status Berlaku</option>
                                <option value="active" {{ $validity === 'active' ? 'selected' : '' }}>Hanya Masih Berlaku</option>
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
                @endif
            </form>

            @include('decrees.partials.decree-list', [
                'decrees' => $decrees,
                'isInternal' => $isInternal,
                'listContextLabel' => $tab === 'pending'
                    ? 'Antrean pengajuan SK baru dari Biro menunggu persetujuan'
                    : ($tab === 'revision'
                        ? 'Daftar pengajuan SK yang memerlukan perbaikan'
                        : ($search !== ''
                            ? 'Hasil pencarian seluruh SK & pengajuan dari biro Anda'
                            : 'Daftar pengajuan SK baru biro Anda yang menunggu review atau revisi')),
                'emptyMessage' => $tab === 'pending'
                    ? 'Saat ini belum ada pengajuan SK baru dari Biro yang menunggu persetujuan.'
                    : ($tab === 'revision'
                        ? 'Tidak ada pengajuan SK yang sedang dalam status revisi.'
                        : ($search !== ''
                            ? 'Tidak ada SK atau pengajuan yang cocok dengan pencarian Anda.'
                            : 'Belum ada pengajuan SK baru yang menunggu review atau perlu revisi.')),
            ])
        @endif
    </div>
@endsection
