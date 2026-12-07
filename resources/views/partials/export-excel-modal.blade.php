@php
    $exportMode = $mode ?? 'incoming';
    $exportDefaultMonth = $defaultMonth ?? null;
    $exportDefaultMonthLabel = $defaultMonthLabel ?? null;
@endphp

<div x-data="exportExcelModal({
        exportUrl: @js($exportUrl),
        mode: @js($exportMode),
        defaultMonth: @js($exportDefaultMonth),
        defaultMonthLabel: @js($exportDefaultMonthLabel),
    })"
    @open-export-excel-modal.window="open($event.detail || {})"
    class="contents">
    <template x-teleport="body">
        <div x-show="isOpen" x-cloak
            class="fixed inset-0 z-[100000] flex items-center justify-center p-3 sm:p-6"
            role="dialog" aria-modal="true" aria-labelledby="export-excel-modal-title"
            @keydown.escape.window="if (isOpen) close()">
            <div class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm" @click="close()"></div>

            <div class="relative bg-white rounded-2xl shadow-2xl border border-slate-300 w-full max-w-xl max-h-[90vh] overflow-hidden flex flex-col"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95">

                <!-- Header -->
                <div class="px-6 py-5 border-b border-slate-200 flex items-start justify-between gap-4 bg-white">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-900 text-white uppercase tracking-wider">
                                Excel .XLSX
                            </span>
                            <h2 id="export-excel-modal-title" class="text-base font-bold text-slate-900">
                                {{ $title }}
                            </h2>
                        </div>
                        <p class="text-xs text-slate-500 mt-1">
                            {{ $dateBasisNote }}
                        </p>
                    </div>
                    <button type="button" @click="close()"
                        class="px-2.5 py-1 rounded-lg text-xs font-semibold text-slate-500 hover:text-slate-900 hover:bg-slate-100 transition-colors cursor-pointer">
                        Tutup
                    </button>
                </div>

                <!-- Body -->
                <form @submit.prevent="submitExport()" class="flex flex-col flex-1 overflow-hidden">
                    <div class="p-6 overflow-y-auto space-y-5 bg-slate-50/60">

                        <!-- Pilihan Cepat Rentang Waktu -->
                        <div class="bg-white border border-slate-200 rounded-2xl p-4 space-y-3 shadow-2xs">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600">
                                    Pilih Cepat Rentang Waktu
                                </span>
                                <span class="text-[11px] text-slate-400">
                                    Klik untuk mengisi tanggal otomatis
                                </span>
                            </div>

                            <div class="flex flex-wrap gap-2">
                                <template x-if="defaultMonth">
                                    <button type="button" @click="applyPreset('selected_month')"
                                        :class="activePreset === 'selected_month'
                                            ? 'bg-slate-900 text-white border-slate-900 shadow-xs'
                                            : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50'"
                                        class="px-3 py-1.5 rounded-xl border text-xs font-semibold transition-all cursor-pointer">
                                        Arsip <span x-text="defaultMonthLabel"></span>
                                    </button>
                                </template>

                                <button type="button" @click="applyPreset('all')"
                                    :class="activePreset === 'all'
                                        ? 'bg-slate-900 text-white border-slate-900 shadow-xs'
                                        : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50'"
                                    class="px-3 py-1.5 rounded-xl border text-xs font-semibold transition-all cursor-pointer">
                                    Semua Waktu
                                </button>
                                <button type="button" @click="applyPreset('today')"
                                    :class="activePreset === 'today'
                                        ? 'bg-slate-900 text-white border-slate-900 shadow-xs'
                                        : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50'"
                                    class="px-3 py-1.5 rounded-xl border text-xs font-semibold transition-all cursor-pointer">
                                    Hari Ini
                                </button>
                                <button type="button" @click="applyPreset('last_7_days')"
                                    :class="activePreset === 'last_7_days'
                                        ? 'bg-slate-900 text-white border-slate-900 shadow-xs'
                                        : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50'"
                                    class="px-3 py-1.5 rounded-xl border text-xs font-semibold transition-all cursor-pointer">
                                    7 Hari Terakhir
                                </button>
                                <button type="button" @click="applyPreset('this_month')"
                                    :class="activePreset === 'this_month'
                                        ? 'bg-slate-900 text-white border-slate-900 shadow-xs'
                                        : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50'"
                                    class="px-3 py-1.5 rounded-xl border text-xs font-semibold transition-all cursor-pointer">
                                    Bulan Ini
                                </button>
                                <button type="button" @click="applyPreset('last_month')"
                                    :class="activePreset === 'last_month'
                                        ? 'bg-slate-900 text-white border-slate-900 shadow-xs'
                                        : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50'"
                                    class="px-3 py-1.5 rounded-xl border text-xs font-semibold transition-all cursor-pointer">
                                    Bulan Lalu
                                </button>
                                <button type="button" @click="applyPreset('this_year')"
                                    :class="activePreset === 'this_year'
                                        ? 'bg-slate-900 text-white border-slate-900 shadow-xs'
                                        : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50'"
                                    class="px-3 py-1.5 rounded-xl border text-xs font-semibold transition-all cursor-pointer">
                                    Tahun Ini
                                </button>
                            </div>
                        </div>

                        <!-- Rentang Tanggal Manual -->
                        <div class="bg-white border border-slate-200 rounded-2xl p-4 space-y-3 shadow-2xs">
                            <span class="block text-[11px] font-bold uppercase tracking-wider text-slate-600">
                                Rentang Tanggal Spesifik
                            </span>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label for="export_date_from" class="block text-xs font-semibold text-slate-700 mb-1">
                                        Dari Tanggal
                                    </label>
                                    <input id="export_date_from" type="date" x-model="dateFrom"
                                        @input="onManualDateChange()"
                                        class="w-full px-3.5 py-2.5 bg-white border border-slate-300 rounded-xl text-xs font-medium text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-slate-900">
                                </div>
                                <div>
                                    <label for="export_date_to" class="block text-xs font-semibold text-slate-700 mb-1">
                                        Sampai Tanggal
                                    </label>
                                    <input id="export_date_to" type="date" x-model="dateTo"
                                        @input="onManualDateChange()"
                                        class="w-full px-3.5 py-2.5 bg-white border border-slate-300 rounded-xl text-xs font-medium text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-slate-900">
                                </div>
                            </div>

                            <p x-show="dateError" x-cloak role="alert"
                                class="text-xs font-semibold text-slate-900 bg-slate-100 border border-slate-300 rounded-xl px-3 py-2"
                                x-text="dateError"></p>

                            <p x-show="!dateError" class="text-[11px] text-slate-500">
                                Kosongkan kedua tanggal di atas apabila ingin mengekspor data dari seluruh waktu.
                            </p>
                        </div>

                        <!-- Opsi Filter Tambahan sesuai Halaman -->
                        <div class="bg-white border border-slate-200 rounded-2xl p-4 space-y-3 shadow-2xs">
                            @if ($exportMode === 'incoming')
                                <label for="export_progress" class="block text-[11px] font-bold uppercase tracking-wider text-slate-600">
                                    Filter Progres Dokumen
                                </label>
                                <select id="export_progress" x-model="progress"
                                    class="w-full px-3.5 py-2.5 bg-white border border-slate-300 rounded-xl text-xs font-semibold text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-slate-900">
                                    <option value="">Semua Progres Aktif (Tanpa Draft)</option>
                                    <option value="RECEIVE">RECEIVE</option>
                                    <option value="REVISI">REVISI</option>
                                    <option value="WAITING_RETURN">WAITING RETURN</option>
                                    <option value="RETURN">RETURN</option>
                                    <option value="DRAFT">Hanya DRAFT</option>
                                    <option value="ALL_WITH_DRAFT">Semua Progres (Termasuk Draft)</option>
                                </select>
                            @elseif ($exportMode === 'outgoing')
                                <label for="export_progress" class="block text-[11px] font-bold uppercase tracking-wider text-slate-600">
                                    Filter Progres Dokumen
                                </label>
                                <select id="export_progress" x-model="progress"
                                    class="w-full px-3.5 py-2.5 bg-white border border-slate-300 rounded-xl text-xs font-semibold text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-slate-900">
                                    <option value="">Semua Progres</option>
                                    <option value="READY_TO_DELIVERY">READY TO DELIVERY</option>
                                    <option value="WAITING_RECEIVE">WAITING RECEIVE</option>
                                    <option value="REVISI">REVISI</option>
                                    <option value="RECEIVE">RECEIVE</option>
                                </select>
                            @elseif ($exportMode === 'decree')
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label for="export_validity" class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                                            Status Masa Berlaku
                                        </label>
                                        <select id="export_validity" x-model="validity"
                                            class="w-full px-3.5 py-2.5 bg-white border border-slate-300 rounded-xl text-xs font-semibold text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-slate-900">
                                            <option value="all">Semua Status Berlaku</option>
                                            <option value="active">Hanya Masih Berlaku</option>
                                            <option value="inactive">Hanya Tidak Berlaku / Dicabut</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label for="export_approval" class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                                            Status Persetujuan
                                        </label>
                                        <select id="export_approval" x-model="approvalStatus"
                                            class="w-full px-3.5 py-2.5 bg-white border border-slate-300 rounded-xl text-xs font-semibold text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-slate-900">
                                            <option value="approved">Hanya SK Terbit</option>
                                            <option value="all">Semua Status Persetujuan</option>
                                            <option value="pending_review">Hanya Menunggu Review</option>
                                            <option value="needs_revision">Hanya Perlu Revisi</option>
                                        </select>
                                    </div>
                                </div>
                            @else
                                <label for="export_scope" class="block text-[11px] font-bold uppercase tracking-wider text-slate-600">
                                    Pilihan Sheet Laporan
                                </label>
                                <select id="export_scope" x-model="scope"
                                    class="w-full px-3.5 py-2.5 bg-white border border-slate-300 rounded-xl text-xs font-semibold text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-slate-900">
                                    <option value="all">Semua — Surat Masuk & Surat Keluar (2 Sheet)</option>
                                    <option value="incoming">Hanya Surat Masuk (1 Sheet)</option>
                                    <option value="outgoing">Hanya Surat Keluar (1 Sheet)</option>
                                </select>
                            @endif

                            <!-- Sinkronisasi Pencarian / Filter Aktif Halaman -->
                            <div x-show="hasActivePageFilters" x-cloak class="pt-2 border-t border-slate-100">
                                <label class="flex items-start gap-2.5 cursor-pointer select-none">
                                    <input type="checkbox" x-model="includePageFilters"
                                        class="mt-0.5 w-4 h-4 rounded border-slate-300 text-slate-900 focus:ring-slate-900 cursor-pointer">
                                    <span class="text-xs text-slate-700 leading-relaxed">
                                        Sertakan pencarian/filter yang sedang aktif di halaman ini
                                        <span x-show="activeSearchLabel" class="font-bold text-slate-900" x-text="'(' + activeSearchLabel + ')'"></span>
                                    </span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Footer -->
                    <div class="px-6 py-4 bg-white border-t border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <p class="text-[11px] text-slate-500 font-medium" x-text="periodSummary"></p>
                        <div class="flex items-center justify-end gap-2.5">
                            <button type="button" @click="close()" :disabled="isExporting"
                                class="px-4 py-2 bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 text-xs font-semibold rounded-xl transition-all cursor-pointer disabled:opacity-50">
                                Batal
                            </button>
                            <button type="submit" :disabled="Boolean(dateError) || isExporting"
                                class="px-5 py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold rounded-xl transition-all shadow-xs cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                                <span x-text="isExporting ? 'Menyiapkan File...' : 'Unduh Excel (.xlsx)'"></span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </template>
</div>

@once
    @push('scripts')
        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('exportExcelModal', (config) => ({
                    exportUrl: config.exportUrl,
                    mode: config.mode || 'incoming',
                    defaultMonth: config.defaultMonth || null,
                    defaultMonthLabel: config.defaultMonthLabel || '',
                    isOpen: false,
                    isExporting: false,
                    activePreset: config.defaultMonth ? 'selected_month' : 'all',
                    dateFrom: '',
                    dateTo: '',
                    progress: '',
                    scope: 'all',
                    validity: 'all',
                    approvalStatus: 'approved',
                    includePageFilters: true,
                    pageSearch: '',
                    pageExtraParams: {},

                    open(detail = {}) {
                        const urlParams = new URLSearchParams(window.location.search);

                        // Ambil pencarian live dari halaman (jika dikirim lewat event) atau dari URL
                        const liveSearch = typeof detail.search === 'string'
                            ? detail.search.trim()
                            : (urlParams.get('search') || '').trim();
                        this.pageSearch = liveSearch;

                        // Simpan parameter filter tambahan dari URL agar ikut tersinkron jika dicentang
                        const extraKeys = this.mode === 'incoming'
                            ? ['mail_number', 'received_date', 'sender', 'recipient', 'status', 'subject', 'outgoing_date', 'disposition_note', 'recipient_name']
                            : (this.mode === 'outgoing'
                                ? ['status']
                                : (this.mode === 'decree'
                                    ? ['category', 'bureau_id', 'confidentiality']
                                    : ['sender', 'recipient']));

                        const extras = {};
                        extraKeys.forEach((key) => {
                            const val = (urlParams.get(key) || '').trim();
                            if (val !== '') {
                                extras[key] = val;
                            }
                        });
                        this.pageExtraParams = extras;
                        this.includePageFilters = true;

                        // Sinkronkan filter progres / status awal dari URL
                        if (this.mode === 'incoming' || this.mode === 'outgoing') {
                            this.progress = (urlParams.get('progress') || '').trim();
                        } else if (this.mode === 'decree') {
                            this.validity = (urlParams.get('validity') || 'all').trim();
                            const tabParam = (urlParams.get('tab') || 'catalog').trim();
                            this.approvalStatus = tabParam === 'pending'
                                ? 'pending_review'
                                : (tabParam === 'revision' ? 'needs_revision' : 'approved');
                        } else {
                            this.scope = detail.scope || 'all';
                        }

                        // Terapkan preset awal
                        if (this.defaultMonth) {
                            this.applyPreset('selected_month');
                        } else {
                            this.applyPreset('all');
                        }

                        this.isExporting = false;
                        this.isOpen = true;
                        document.body.dataset.exportModalOpen = 'true';
                        document.body.style.overflow = 'hidden';
                    },

                    close() {
                        this.isOpen = false;
                        delete document.body.dataset.exportModalOpen;
                        document.body.style.overflow = '';
                    },

                    formatIsoDate(dateObj) {
                        const y = dateObj.getFullYear();
                        const m = String(dateObj.getMonth() + 1).padStart(2, '0');
                        const d = String(dateObj.getDate()).padStart(2, '0');
                        return `${y}-${m}-${d}`;
                    },

                    formatDisplayDate(iso) {
                        if (!iso || !/^\d{4}-\d{2}-\d{2}$/.test(iso)) return '';
                        const [y, m, d] = iso.split('-');
                        return `${d}/${m}/${y}`;
                    },

                    applyPreset(preset) {
                        this.activePreset = preset;
                        const now = new Date();

                        if (preset === 'all') {
                            this.dateFrom = '';
                            this.dateTo = '';
                            return;
                        }

                        if (preset === 'selected_month' && this.defaultMonth) {
                            const [yearStr, monthStr] = this.defaultMonth.split('-');
                            const year = parseInt(yearStr, 10);
                            const monthIndex = parseInt(monthStr, 10) - 1;
                            const firstDay = new Date(year, monthIndex, 1);
                            const lastDay = new Date(year, monthIndex + 1, 0);
                            this.dateFrom = this.formatIsoDate(firstDay);
                            this.dateTo = this.formatIsoDate(lastDay);
                            return;
                        }

                        if (preset === 'today') {
                            const today = this.formatIsoDate(now);
                            this.dateFrom = today;
                            this.dateTo = today;
                            return;
                        }

                        if (preset === 'last_7_days') {
                            const start = new Date(now);
                            start.setDate(now.getDate() - 6);
                            this.dateFrom = this.formatIsoDate(start);
                            this.dateTo = this.formatIsoDate(now);
                            return;
                        }

                        if (preset === 'this_month') {
                            const firstDay = new Date(now.getFullYear(), now.getMonth(), 1);
                            const lastDay = new Date(now.getFullYear(), now.getMonth() + 1, 0);
                            this.dateFrom = this.formatIsoDate(firstDay);
                            this.dateTo = this.formatIsoDate(lastDay);
                            return;
                        }

                        if (preset === 'last_month') {
                            const firstDay = new Date(now.getFullYear(), now.getMonth() - 1, 1);
                            const lastDay = new Date(now.getFullYear(), now.getMonth(), 0);
                            this.dateFrom = this.formatIsoDate(firstDay);
                            this.dateTo = this.formatIsoDate(lastDay);
                            return;
                        }

                        if (preset === 'this_year') {
                            const firstDay = new Date(now.getFullYear(), 0, 1);
                            const lastDay = new Date(now.getFullYear(), 11, 31);
                            this.dateFrom = this.formatIsoDate(firstDay);
                            this.dateTo = this.formatIsoDate(lastDay);
                        }
                    },

                    onManualDateChange() {
                        if (!this.dateFrom && !this.dateTo) {
                            this.activePreset = 'all';
                        } else {
                            this.activePreset = 'custom';
                        }
                    },

                    get dateError() {
                        if (this.dateFrom && this.dateTo && this.dateFrom > this.dateTo) {
                            return 'Tanggal awal tidak boleh lebih besar dari tanggal akhir.';
                        }
                        return '';
                    },

                    get hasActivePageFilters() {
                        return this.pageSearch !== '' || Object.keys(this.pageExtraParams).length > 0;
                    },

                    get activeSearchLabel() {
                        const parts = [];
                        if (this.pageSearch !== '') {
                            parts.push(`"${this.pageSearch}"`);
                        }
                        const extraCount = Object.keys(this.pageExtraParams).length;
                        if (extraCount > 0) {
                            parts.push(`${extraCount} filter kolom`);
                        }
                        return parts.join(', ');
                    },

                    get periodSummary() {
                        if (this.dateError) {
                            return 'Perbaiki rentang tanggal terlebih dahulu.';
                        }
                        if (this.dateFrom && this.dateTo) {
                            return `Periode: ${this.formatDisplayDate(this.dateFrom)} s/d ${this.formatDisplayDate(this.dateTo)}`;
                        }
                        if (this.dateFrom) {
                            return `Periode: Mulai ${this.formatDisplayDate(this.dateFrom)}`;
                        }
                        if (this.dateTo) {
                            return `Periode: Sampai ${this.formatDisplayDate(this.dateTo)}`;
                        }
                        return 'Periode: Semua Waktu';
                    },

                    submitExport() {
                        if (this.dateError || this.isExporting) {
                            return;
                        }

                        this.isExporting = true;

                        const params = new URLSearchParams();

                        if (this.dateFrom) {
                            params.set('date_from', this.dateFrom);
                        }
                        if (this.dateTo) {
                            params.set('date_to', this.dateTo);
                        }

                        if (this.mode === 'incoming' || this.mode === 'outgoing') {
                            if (this.progress) {
                                params.set('progress', this.progress);
                            }
                        } else if (this.mode === 'decree') {
                            if (this.validity) {
                                params.set('validity', this.validity);
                            }
                            if (this.approvalStatus) {
                                params.set('approval_status', this.approvalStatus);
                            }
                        } else if (this.mode === 'repository') {
                            if (this.scope) {
                                params.set('scope', this.scope);
                            }
                            if (this.activePreset === 'selected_month' && this.defaultMonth) {
                                params.set('month', this.defaultMonth);
                            }
                        }

                        if (this.includePageFilters) {
                            if (this.pageSearch !== '') {
                                params.set('search', this.pageSearch);
                            }
                            Object.entries(this.pageExtraParams).forEach(([key, val]) => {
                                if (val !== '') {
                                    params.set(key, val);
                                }
                            });
                        }

                        const queryString = params.toString();
                        const targetUrl = queryString ? `${this.exportUrl}?${queryString}` : this.exportUrl;

                        window.location.assign(targetUrl);

                        setTimeout(() => {
                            this.isExporting = false;
                            this.close();
                        }, 1200);
                    },
                }));
            });
        </script>
    @endpush
@endonce
