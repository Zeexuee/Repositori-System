@if ($bureaus->isEmpty())
    <div class="bg-white border border-slate-200 rounded-2xl p-10 text-center space-y-2 shadow-2xs">
        <p class="text-sm font-bold text-slate-800">
            {{ $search !== '' ? 'Unit biro tidak ditemukan' : 'Belum ada Master Unit Biro terdaftar' }}
        </p>
        <p class="text-xs text-slate-500">
            @if ($search !== '')
                Tidak ada unit biro atau akun biro yang cocok dengan kata kunci "<span class="font-semibold text-slate-700">{{ $search }}</span>".
            @else
                Klik tombol "+ Tambah Unit Biro" untuk mendaftarkan unit biro baru.
            @endif
        </p>
    </div>
@else
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
        @foreach ($bureaus as $bureau)
            @php
                $yearlyCounts = $decreesByBureauYear[$bureau->id] ?? [];
                $accountsCount = $bureau->users->count();
                $matchedAccounts = collect();

                if ($search !== '') {
                    $needle = mb_strtolower($search);
                    $matchedAccounts = $bureau->users->filter(
                        fn ($acc) => str_contains(mb_strtolower($acc->name), $needle)
                            || str_contains(mb_strtolower($acc->email), $needle)
                    );
                }
            @endphp

            <article class="bg-white border border-slate-200/90 hover:border-slate-300 rounded-2xl p-5 shadow-2xs hover:shadow-md transition-all flex flex-col justify-between gap-4">
                <div class="space-y-4">
                    <!-- Identitas Biro & Status -->
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0 space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-base font-bold text-slate-900 leading-snug break-words">
                                    {{ $bureau->name }}
                                </h3>
                                @if ($bureau->code)
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-mono font-bold bg-slate-100 text-slate-700 border border-slate-200 flex-shrink-0">
                                        {{ $bureau->code }}
                                    </span>
                                @endif
                            </div>

                            @if ($bureau->description)
                                <p class="text-xs text-slate-500 leading-relaxed line-clamp-2">
                                    {{ $bureau->description }}
                                </p>
                            @endif
                        </div>

                        @unless ($bureau->is_active)
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold flex-shrink-0 bg-slate-200 text-slate-600">
                                Nonaktif
                            </span>
                        @endunless
                    </div>

                    @if ($matchedAccounts->isNotEmpty())
                        <div class="px-3 py-2 rounded-xl bg-slate-100/90 border border-slate-200 text-[11px] text-slate-700">
                            <span class="font-bold text-slate-900">Cocok akun:</span>
                            {{ $matchedAccounts->take(2)->map(fn ($u) => $u->name.' ('.$u->email.')')->implode(', ') }}
                            @if ($matchedAccounts->count() > 2)
                                <span class="text-slate-500">+{{ $matchedAccounts->count() - 2 }} lainnya</span>
                            @endif
                        </div>
                    @endif

                    <!-- Arsip SK Per Tahun -->
                    <div class="p-3.5 rounded-xl bg-slate-50/80 border border-slate-200/80 space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500">
                                Arsip SK per Tahun
                            </span>
                            <span class="text-[11px] font-mono font-bold text-slate-800">
                                Total {{ $bureau->owned_decrees_count }} SK
                            </span>
                        </div>

                        @if ($yearlyCounts !== [])
                            <div class="flex flex-wrap gap-1.5">
                                @foreach ($yearlyCounts as $year => $count)
                                    @if (ctype_digit((string) $year))
                                        <a href="{{ route('decrees.catalog', ['bureauKey' => $bureau->id, 'year' => $year, 'validity' => 'all']) }}"
                                            title="Lihat {{ $count }} arsip SK {{ $bureau->name }} tahun {{ $year }}"
                                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white hover:bg-slate-900 hover:text-white border border-slate-200 hover:border-slate-900 text-[11px] font-semibold text-slate-700 transition-colors group">
                                            <span>SK {{ $year }}</span>
                                            <span class="font-mono font-bold text-slate-900 group-hover:text-white">{{ $count }}</span>
                                        </a>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-[11px] font-semibold text-slate-700">
                                            <span>SK {{ $year }}</span>
                                            <span class="font-mono font-bold text-slate-900">{{ $count }}</span>
                                        </span>
                                    @endif
                                @endforeach
                            </div>
                        @else
                            <p class="text-[11px] text-slate-400 italic">
                                Belum ada arsip SK tercatat untuk biro ini.
                            </p>
                        @endif
                    </div>

                    <!-- Ringkasan Akun Login Biro -->
                    <div class="px-3.5 py-2.5 rounded-xl bg-white border border-slate-200/80 flex items-center justify-between gap-3">
                        <div>
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">
                                Akun Login Biro
                            </span>
                            <span class="text-xs font-mono font-bold text-slate-900">
                                {{ $accountsCount }} Akun
                            </span>
                        </div>

                        @if ($accountsCount > 0)
                            <button type="button"
                                @click="openBureauAccounts('{{ $bureau->id }}')"
                                class="px-3 py-1.5 bg-slate-100 hover:bg-slate-900 text-slate-800 hover:text-white text-[11px] font-bold rounded-lg transition-colors cursor-pointer">
                                Kelola Akun
                            </button>
                        @else
                            <button type="button"
                                @click="openCreateAccount('{{ $bureau->id }}')"
                                class="px-3 py-1.5 bg-slate-100 hover:bg-slate-900 text-slate-800 hover:text-white text-[11px] font-bold rounded-lg transition-colors cursor-pointer">
                                + Tambah Akun
                            </button>
                        @endif
                    </div>
                </div>

                <!-- Aksi Card -->
                <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                    <a href="{{ route('decrees.catalog', ['bureauKey' => $bureau->id, 'validity' => 'all']) }}"
                        class="text-[11px] font-semibold text-slate-600 hover:text-slate-900 hover:underline">
                        Lihat Semua SK
                    </a>

                    <div class="inline-flex items-center gap-2">
                        <button type="button"
                            @click="openEditBureau('{{ $bureau->id }}')"
                            class="px-3 py-1.5 bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 text-xs font-bold rounded-lg transition-colors cursor-pointer">
                            Edit
                        </button>
                        <form action="{{ route('bureaus.destroy', $bureau) }}" method="POST"
                            onsubmit="return confirm('Hapus biro {{ addslashes($bureau->name) }}?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                class="px-3 py-1.5 bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 text-xs font-bold rounded-lg transition-colors cursor-pointer">
                                Hapus
                            </button>
                        </form>
                    </div>
                </div>
            </article>
        @endforeach
    </div>
@endif
