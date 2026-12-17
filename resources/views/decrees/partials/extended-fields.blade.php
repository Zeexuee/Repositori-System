<div class="space-y-6">
    <!-- Masa Berlaku & Ringkasan -->
    <div class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 shadow-2xs space-y-4">
        <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700 pb-2 border-b border-slate-100">
            {{ $metaHeading ?? 'Masa Berlaku & Ringkasan (Opsional)' }}
        </h2>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="effective_date" class="block text-xs font-bold text-slate-700 mb-1.5">
                    Tanggal Mulai Berlaku <span class="text-slate-400 font-normal">(Opsional)</span>
                </label>
                <input type="date" id="effective_date" name="effective_date" value="{{ old('effective_date') }}"
                    class="w-full px-4 py-2.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-slate-900">
            </div>
            <div>
                <label for="expired_date" class="block text-xs font-bold text-slate-700 mb-1.5">
                    Tanggal Berakhir <span class="text-slate-400 font-normal">(Opsional)</span>
                </label>
                <input type="date" id="expired_date" name="expired_date" value="{{ old('expired_date') }}"
                    class="w-full px-4 py-2.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-slate-900">
            </div>
        </div>

        <div>
            <label for="summary" class="block text-xs font-bold text-slate-700 mb-1.5">
                Ringkasan Isi / Kata Kunci Pencarian <span class="text-slate-400 font-normal">(Opsional)</span>
            </label>
            <textarea id="summary" name="summary" rows="3"
                placeholder="Tuliskan ringkasan singkat isi SK atau kata kunci tambahan agar biro lain lebih mudah menemukan SK ini..."
                class="w-full px-4 py-2.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-slate-900">{{ old('summary') }}</textarea>
        </div>
    </div>

    <!-- Lampiran & Relasi SK Lama -->
    <div class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 shadow-2xs space-y-5">
        <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700 pb-2 border-b border-slate-100">
            {{ $filesHeading ?? 'Lampiran Pendukung & Relasi SK Lama (Opsional)' }}
        </h2>

        <div>
            <label for="attachments" class="block text-xs font-bold text-slate-700 mb-1.5">
                Lampiran Pendukung Tambahan <span class="text-slate-400 font-normal">(Opsional, bisa pilih lebih dari 1 berkas)</span>
            </label>
            <input type="file" id="attachments" name="attachments[]" multiple
                accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx"
                class="block w-full text-xs text-slate-700 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border file:border-slate-300 file:text-xs file:font-semibold file:bg-white file:text-slate-800 hover:file:bg-slate-100 border border-slate-300 rounded-xl p-1.5 bg-slate-50/60 cursor-pointer">
            <p class="text-[11px] text-slate-500 mt-1">Mendukung PDF, gambar, Word, atau Excel (maksimal 15 MB per berkas).</p>
        </div>

        <div class="pt-3 border-t border-slate-100">
            @include('decrees.partials.replaceable-decree-combobox', [
                'label' => 'Apakah SK ini Menggantikan / Mencabut SK Lama?',
                'initialReplaceableDecrees' => $initialReplaceableDecrees,
                'selectedReplaceable' => $selectedReplaceable,
                'helperText' => 'Jika dipilih, begitu SK baru ini resmi terbit, SK lama tersebut otomatis ditandai <strong>Tidak Berlaku (Digantikan)</strong> dan saling terhubung.',
            ])
        </div>
    </div>
</div>
