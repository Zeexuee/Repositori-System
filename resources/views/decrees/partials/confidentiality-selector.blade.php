<div class="pt-2 border-t border-slate-100 space-y-3">
    <input type="hidden" name="is_confidential" :value="isConfidential ? '1' : '0'">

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
                Biarkan tidak dicentang jika SK bersifat <strong>Terbuka untuk Semua Biro</strong>. Jika dicentang, hanya Staf, Direksi, Biro pemilik, dan biro yang Anda pilih di bawah yang dapat melihat SK ini.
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
