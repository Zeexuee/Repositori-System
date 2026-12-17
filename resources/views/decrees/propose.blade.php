@extends('layouts.app')

@section('title', 'Ajukan SK Baru')

@section('content')
    @php
        $user = auth()->user();
        $isInternal = $user?->isInternalUser() ?? false;
    @endphp

    <div class="max-w-3xl mx-auto space-y-6">
        <!-- Header & Navigasi Kembali -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-200/80">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Ajukan SK Baru</h1>
                <p class="text-xs text-slate-500 mt-1">
                    Ajukan nama / judul Surat Keputusan baru beserta berkas draf awal untuk disetujui (ACC) oleh Staf / Direksi.
                </p>
            </div>
            <a href="{{ route('decrees.index') }}"
                class="inline-flex items-center justify-center px-4 py-2 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold rounded-xl border border-slate-300 shadow-2xs transition-all">
                ← Kembali ke Repositori SK
            </a>
        </div>

        <!-- Informasi Alur Sederhana -->
        <div class="p-4 rounded-2xl bg-slate-100 border border-slate-300 text-xs text-slate-800 leading-relaxed">
            <strong class="text-slate-900">Pengajuan Sederhana:</strong>
            Saat ini cukup isi <strong>Nama / Judul Usulan SK</strong> dan unggah <strong>berkas PDF draf awal</strong>. Setelah pengajuan di-ACC oleh Staf / Direksi, Nomor SK resmi dan metadata lengkap dapat langsung dilengkapi tanpa review ulang.
        </div>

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

        <form action="{{ route('decrees.store') }}" method="POST" enctype="multipart/form-data"
            x-data="{ loading: false }"
            @submit="loading = true"
            class="space-y-6">
            @csrf
            <input type="hidden" name="submission_type" value="{{ \App\Support\DecreeStatus::SUBMISSION_NEW_PROPOSAL }}">

            <div class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 shadow-2xs space-y-5">
                <!-- Nama / Judul Usulan SK -->
                <div>
                    <label for="title" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Nama / Judul Usulan SK <span class="text-slate-900">*</span>
                    </label>
                    <input type="text" id="title" name="title" value="{{ old('title') }}" required
                        placeholder="Contoh: Usulan Pedoman Kegiatan Kemahasiswaan Tahun 2027"
                        class="w-full px-4 py-3 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-slate-900">
                </div>

                <!-- Berkas PDF Draf -->
                <div>
                    <label for="file" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Berkas PDF Draf / Usulan SK <span class="text-slate-900">*</span>
                    </label>
                    <input type="file" id="file" name="file" accept="application/pdf,.pdf" required
                        class="block w-full text-xs text-slate-700 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-slate-900 file:text-white hover:file:bg-slate-800 border border-slate-300 rounded-xl p-1.5 bg-slate-50/60 cursor-pointer">
                    <p class="text-[11px] text-slate-500 mt-1">
                        Format wajib PDF (maksimal 20 MB). Berkas resmi bertanda tangan dan metadata lainnya dapat dilengkapi setelah pengajuan di-ACC.
                    </p>
                </div>

                <!-- Biro Pengusul -->
                <div>
                    <label for="owner_bureau_id" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Biro Pengusul
                    </label>
                    @if ($isInternal)
                        <select id="owner_bureau_id" name="owner_bureau_id"
                            class="w-full px-4 py-2.5 bg-white border border-slate-300 rounded-xl text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-slate-900">
                            <option value="">Pusat / Sekretariat (Tanpa Biro Khusus)</option>
                            @foreach ($bureaus as $bureau)
                                <option value="{{ $bureau->id }}" {{ old('owner_bureau_id') === $bureau->id ? 'selected' : '' }}>
                                    {{ $bureau->display_name }}
                                </option>
                            @endforeach
                        </select>
                    @else
                        <input type="text" readonly
                            value="{{ $user?->bureau?->display_name ?? 'Biro Anda' }}"
                            class="w-full px-4 py-2.5 bg-slate-100 border border-slate-200 rounded-xl text-sm font-semibold text-slate-700 cursor-not-allowed">
                    @endif
                </div>
            </div>

            <!-- Footer Buttons -->
            <div class="flex flex-col-reverse sm:flex-row sm:items-center justify-between gap-3 pt-2">
                <a href="{{ route('decrees.index') }}"
                    class="px-5 py-2.5 bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 text-xs font-bold rounded-xl text-center transition-all">
                    Batal
                </a>
                <button type="submit" :disabled="loading"
                    class="px-6 py-2.5 bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold rounded-xl shadow-xs transition-all cursor-pointer disabled:opacity-50">
                    <span x-show="!loading">Kirim Pengajuan SK Baru</span>
                    <span x-show="loading" x-cloak>Mengirim Pengajuan...</span>
                </button>
            </div>
        </form>
    </div>
@endsection
