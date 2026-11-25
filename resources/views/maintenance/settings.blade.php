@extends('layouts.app')

@section('title', 'Pengaturan Mode Pemeliharaan (Maintenance)')

@section('content')
    <div class="pb-4 border-b border-slate-200/80 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2">
                <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Pengaturan Pemeliharaan Sistem</h1>
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-300">
                    Khusus Direksi
                </span>
            </div>
            <p class="text-xs text-slate-500 mt-1">
                Kelola status maintenance aplikasi, ubah pesan pemberitahuan, dan jadwalkan estimasi selesai.
            </p>
        </div>

        <div class="flex items-center space-x-2.5">
            <a href="{{ route('maintenance.preview') }}" target="_blank"
                class="px-4 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs border border-slate-300 shadow-xs flex items-center space-x-2 transition-all">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                </svg>
                <span>Lihat Pratinjau Tampilan</span>
            </a>

            <!-- Quick Toggle Form -->
            <form action="{{ route('maintenance.toggle') }}" method="POST">
                @csrf
                @if ($status['is_enabled'])
                    <button type="submit"
                        onclick="return confirm('Apakah Anda yakin ingin MENONAKTIFKAN mode pemeliharaan? Sistem akan kembali terbuka untuk seluruh pengguna/staf.');"
                        class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs shadow-md shadow-rose-600/20 flex items-center space-x-2 transition-all cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                        </svg>
                        <span>Matikan Pemeliharaan</span>
                    </button>
                @else
                    <button type="submit"
                        onclick="return confirm('Aktifkan mode pemeliharaan sekarang? Pengguna staf tidak akan dapat masuk sampai mode ini dimatikan kembali.');"
                        class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white font-bold text-xs shadow-md shadow-amber-500/20 flex items-center space-x-2 transition-all cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                        </svg>
                        <span>Aktifkan Pemeliharaan</span>
                    </button>
                @endif
            </form>
        </div>
    </div>

    <!-- Notifications -->
    @if (session('success'))
        <div class="mt-4 p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl text-xs font-semibold flex items-center space-x-2 shadow-xs">
            <svg class="w-4 h-4 text-emerald-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <div class="mt-6 grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        <!-- Left Column: Current Status Overview -->
        <div class="lg:col-span-1 space-y-6">
            
            <!-- Status Card -->
            <div class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 shadow-2xs space-y-5">
                <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wider flex items-center space-x-2">
                    <span class="w-2 h-2 rounded-full {{ $status['is_enabled'] ? 'bg-amber-500' : 'bg-emerald-500' }}"></span>
                    <span>Status Pemeliharaan</span>
                </h3>

                @if ($status['is_enabled'])
                    <div class="p-4 bg-amber-50 rounded-2xl border border-amber-200 space-y-2">
                        <div class="flex items-center space-x-2 text-amber-800 font-bold text-sm">
                            <span class="relative flex h-3 w-3">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-amber-400 opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-3 w-3 bg-amber-500"></span>
                            </span>
                            <span>Sedang Aktif</span>
                        </div>
                        <p class="text-xs text-amber-900 leading-relaxed">
                            Sistem saat ini ditutup untuk publik dan staf. Hanya akun <strong>Direksi (Master)</strong> yang dapat masuk dan mengakses dashboard.
                        </p>
                    </div>
                @else
                    <div class="p-4 bg-emerald-50 rounded-2xl border border-emerald-200 space-y-2">
                        <div class="flex items-center space-x-2 text-emerald-800 font-bold text-sm">
                            <span class="w-3 h-3 rounded-full bg-emerald-500"></span>
                            <span>Nonaktif (Sistem Normal)</span>
                        </div>
                        <p class="text-xs text-emerald-900 leading-relaxed">
                            Aplikasi berjalan normal. Semua staf dan pengguna dapat masuk dan menggunakan seluruh fitur seperti biasa.
                        </p>
                    </div>
                @endif

                <div class="space-y-3 pt-2 text-xs border-t border-slate-100">
                    <div class="flex justify-between py-1.5 border-b border-slate-100/60">
                        <span class="text-slate-500 font-medium">Izin Akses Masuk</span>
                        <span class="font-bold text-slate-900">Khusus Role Master</span>
                    </div>
                    <div class="flex justify-between py-1.5 border-b border-slate-100/60">
                        <span class="text-slate-500 font-medium">Estimasi Waktu</span>
                        <span class="font-bold text-slate-900">{{ $status['end_time'] ?: 'Belum diatur' }}</span>
                    </div>
                    <div class="flex justify-between py-1.5 border-b border-slate-100/60">
                        <span class="text-slate-500 font-medium">Diaktifkan Oleh</span>
                        <span class="font-bold text-slate-900">{{ $status['enabled_by'] ?: '-' }}</span>
                    </div>
                    <div class="flex justify-between py-1.5">
                        <span class="text-slate-500 font-medium">Terakhir Diperbarui</span>
                        <span class="font-bold text-slate-900">
                            {{ $status['enabled_at'] ? \Carbon\Carbon::parse($status['enabled_at'])->isoFormat('D MMMM Y, HH:mm') : '-' }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- CLI Command Quick Card -->
            <div class="bg-slate-900 text-slate-100 rounded-2xl p-5 shadow-md space-y-4">
                <div class="flex items-center space-x-2 text-amber-400 font-bold text-xs">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l3 3-3 3m5 0h3M5 20h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                    <span>Perintah Terminal (Artisan CLI)</span>
                </div>
                <p class="text-[11px] text-slate-300 leading-relaxed">
                    Selain melalui halaman ini, Anda juga dapat mengontrol mode pemeliharaan langsung lewat terminal:
                </p>
                <div class="space-y-2 text-xs font-mono">
                    <div class="p-2.5 bg-slate-950/80 rounded-xl border border-slate-800">
                        <span class="text-slate-500"># Aktifkan</span><br>
                        <span class="text-emerald-400">php artisan maintenance:on</span>
                    </div>
                    <div class="p-2.5 bg-slate-950/80 rounded-xl border border-slate-800">
                        <span class="text-slate-500"># Matikan</span><br>
                        <span class="text-rose-400">php artisan maintenance:off</span>
                    </div>
                    <div class="p-2.5 bg-slate-950/80 rounded-xl border border-slate-800">
                        <span class="text-slate-500"># Cek Status</span><br>
                        <span class="text-amber-400">php artisan maintenance:status</span>
                    </div>
                </div>
            </div>

        </div>

        <!-- Right Column: Settings Form -->
        <div class="lg:col-span-2">
            <div class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-7 shadow-2xs space-y-6">
                
                <div class="border-b border-slate-100 pb-4">
                    <h2 class="text-base font-bold text-slate-900">Konfigurasi Halaman & Status Pemeliharaan</h2>
                    <p class="text-xs text-slate-500 mt-1">
                        Sesuaikan judul, pesan penjelasan, dan estimasi waktu yang akan ditampilkan kepada staf dan pengunjung ketika sistem dalam masa pemeliharaan.
                    </p>
                </div>

                <form action="{{ route('maintenance.update') }}" method="POST" class="space-y-5">
                    @csrf

                    <!-- Status Radio Options -->
                    <div>
                        <label class="block text-xs font-bold text-slate-900 uppercase tracking-wider mb-2">
                            Status Pemeliharaan (Maintenance Mode)
                        </label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <label class="flex items-center space-x-3 p-3.5 rounded-xl border cursor-pointer transition-all {{ $status['is_enabled'] ? 'border-amber-400 bg-amber-50/50 text-amber-900 font-bold' : 'border-slate-200 bg-white hover:bg-slate-50 text-slate-700' }}">
                                <input type="radio" name="is_enabled" value="1" {{ $status['is_enabled'] ? 'checked' : '' }}
                                    class="w-4 h-4 text-amber-600 focus:ring-amber-500 border-slate-300">
                                <div class="text-xs">
                                    <span class="block">Aktifkan Pemeliharaan</span>
                                    <span class="text-[10px] text-slate-500 font-normal">Sistem ditutup untuk selain Master</span>
                                </div>
                            </label>

                            <label class="flex items-center space-x-3 p-3.5 rounded-xl border cursor-pointer transition-all {{ !$status['is_enabled'] ? 'border-emerald-400 bg-emerald-50/50 text-emerald-900 font-bold' : 'border-slate-200 bg-white hover:bg-slate-50 text-slate-700' }}">
                                <input type="radio" name="is_enabled" value="0" {{ !$status['is_enabled'] ? 'checked' : '' }}
                                    class="w-4 h-4 text-emerald-600 focus:ring-emerald-500 border-slate-300">
                                <div class="text-xs">
                                    <span class="block">Nonaktifkan (Sistem Normal)</span>
                                    <span class="text-[10px] text-slate-500 font-normal">Sistem terbuka untuk semua staf</span>
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- Maintenance Title -->
                    <div>
                        <label for="title" class="block text-xs font-bold text-slate-900 uppercase tracking-wider mb-1.5">
                            Judul Pemeliharaan
                        </label>
                        <input type="text" name="title" id="title" required
                            value="{{ old('title', $status['title']) }}"
                            placeholder="Contoh: Sistem Sedang Dalam Pemeliharaan"
                            class="w-full text-xs font-semibold px-3.5 py-2.5 bg-slate-50/50 border border-slate-300 rounded-xl focus:ring-2 focus:ring-slate-900 focus:border-slate-900 transition-all">
                        <p class="text-[11px] text-slate-400 mt-1">Judul utama yang akan muncul pada kartu halaman maintenance.</p>
                    </div>

                    <!-- Maintenance Message -->
                    <div>
                        <label for="message" class="block text-xs font-bold text-slate-900 uppercase tracking-wider mb-1.5">
                            Pesan / Penjelasan untuk Pengguna
                        </label>
                        <textarea name="message" id="message" rows="4" required
                            placeholder="Tuliskan keterangan mengenai perbaikan atau pemeliharaan yang sedang dilakukan..."
                            class="w-full text-xs px-3.5 py-2.5 bg-slate-50/50 border border-slate-300 rounded-xl focus:ring-2 focus:ring-slate-900 focus:border-slate-900 transition-all leading-relaxed">{{ old('message', $status['message']) }}</textarea>
                        <p class="text-[11px] text-slate-400 mt-1">Pesan ini akan dibaca oleh para staf saat mencoba mengakses sistem.</p>
                    </div>

                    <!-- Estimated End Time -->
                    <div>
                        <label for="end_time" class="block text-xs font-bold text-slate-900 uppercase tracking-wider mb-1.5">
                            Estimasi Waktu Selesai (Opsional)
                        </label>
                        <input type="text" name="end_time" id="end_time"
                            value="{{ old('end_time', $status['end_time']) }}"
                            placeholder="Contoh: 16:00 WIB atau 12 November 2026, 17:00 WIB"
                            class="w-full text-xs font-semibold px-3.5 py-2.5 bg-slate-50/50 border border-slate-300 rounded-xl focus:ring-2 focus:ring-slate-900 focus:border-slate-900 transition-all">
                        <p class="text-[11px] text-slate-400 mt-1">Kosongkan jika estimasi waktu belum dapat dipastikan.</p>
                    </div>

                    <!-- Submit Button -->
                    <div class="pt-3 flex items-center justify-between border-t border-slate-100">
                        <a href="{{ route('maintenance.preview') }}" target="_blank"
                            class="text-xs font-bold text-slate-600 hover:text-slate-900 transition-all">
                            Pratinjau Halaman &rarr;
                        </a>

                        <button type="submit"
                            class="px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs shadow-md shadow-slate-900/10 flex items-center space-x-2 transition-all cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                            <span>Simpan Pengaturan</span>
                        </button>
                    </div>

                </form>

            </div>
        </div>

    </div>
@endsection

