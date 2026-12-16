<div class="space-y-3">
    <div class="flex items-center justify-between text-xs text-slate-500 px-1">
        <span>
            Menampilkan <strong class="text-slate-800">{{ $decrees->total() }}</strong> dokumen SK
        </span>
        @if (! empty($listContextLabel ?? ''))
            <span class="font-semibold text-slate-700">{{ $listContextLabel }}</span>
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
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-200 text-slate-900 border border-slate-300">
                                Menunggu Review
                            </span>
                        @elseif ($decree->needsRevision())
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-900 border border-slate-400">
                                Perlu Revisi
                            </span>
                        @endif

                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-white text-slate-700 border border-slate-300">
                            {{ \App\Support\DecreeStatus::submissionShortLabel($decree->submission_type) }}
                        </span>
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
                {{ $emptyMessage ?? 'Coba ubah kata kunci pencarian atau pilih filter "Semua Status Berlaku".' }}
            </p>
        </div>
    @endforelse
</div>

@if ($decrees->hasPages())
    <div class="pt-2">
        {{ $decrees->links() }}
    </div>
@endif

