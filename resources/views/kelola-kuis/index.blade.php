<!DOCTYPE html>
<html lang="id" class="antialiased">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <meta name="csrf-token" content="{{ csrf_token() }}"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20,400,0,0" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com" rel="preconnect"/>
    <link crossorigin="" href="https://fonts.gstatic.com" rel="preconnect"/>
    <link href="https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet"/>
    <style>
        @layer base {
            html, body { margin: 0; padding: 0; }
            body {
                overscroll-behavior: none;
                font-feature-settings: "cv02", "cv03", "cv04", "cv11";
            }
        }
        ::-webkit-scrollbar { width: 5px; height: 5px; }
        ::-webkit-scrollbar-thumb { background: #d4d4d8; border-radius: 9999px; }
        ::-webkit-scrollbar-track { background: transparent; }
    </style>
    <script src="https://cdn.tailwindcss.com"></script>
    @include('layouts.partials.tailwind-config')
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link rel="stylesheet" href="{{ asset('css/mobile-navigation.css') }}">
    <title>Kelola Kuis — DebugTIK</title>
</head>
<body data-mobile-page="quiz-management" class="bg-[#fafafa] font-body-md text-body-md text-zinc-900 selection:bg-blue-100 selection:text-blue-900">

{{-- ── Sidebar Seragam (Crisp Light Linear-Style) ── --}}
<aside id="kelola-kuis-sidebar" data-mobile-sidebar class="fixed left-0 top-0 h-full w-64 bg-white border-r border-zinc-200/80 z-50 flex flex-col justify-between">
    <div>
        {{-- Brand Logo --}}
        <div class="h-14 px-5 flex items-center justify-between border-b border-zinc-100">
            <div class="flex items-center gap-2.5">
                <div class="w-7 h-7 rounded-lg bg-zinc-900 flex items-center justify-center text-white shadow-xs">
                    <span class="material-symbols-outlined text-[16px]">terminal</span>
                </div>
                <div class="flex items-baseline gap-1.5">
                    <span class="font-semibold text-[15px] tracking-tight text-zinc-900">Debug<span class="text-blue-600">TIK</span></span>
                    <span class="font-code-inline text-[10px] px-1.5 py-0.5 rounded bg-zinc-100 text-zinc-500 border border-zinc-200/70">EDU</span>
                </div>
            </div>
        </div>

        {{-- Label Section --}}
        <div class="px-4 pt-5 pb-2">
            <span class="font-label-badge text-[10px] uppercase tracking-widest text-zinc-400">Workspace Guru</span>
        </div>

        {{-- Navigasi --}}
        <nav class="flex flex-col gap-0.5 px-3">
            <a href="{{ url('/dashboard?tab=dashboard') }}"
               class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13.5px] font-medium text-zinc-600 hover:bg-zinc-100/80 hover:text-zinc-900 transition-colors">
                <span class="material-symbols-outlined text-[18px] text-zinc-400">space_dashboard</span>
                <span>Dasbor Utama</span>
            </a>

            <a href="{{ url('/dashboard?tab=kelola-materi') }}"
               class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13.5px] font-medium text-zinc-600 hover:bg-zinc-100/80 hover:text-zinc-900 transition-colors">
                <span class="material-symbols-outlined text-[18px] text-zinc-400">library_books</span>
                <span>Kelola Materi</span>
            </a>

            {{-- Kelola Kuis (Otomatis terbuka di halaman kuis) --}}
            <div class="relative" x-data="{ open: true }">
                <button @click="open = !open"
                        type="button"
                        class="w-full flex items-center justify-between gap-2 px-3 py-2 rounded-lg text-[13.5px] font-semibold text-zinc-900 bg-zinc-100 border border-zinc-200/80 transition-colors">
                    <div class="flex items-center gap-2.5">
                        <span class="material-symbols-outlined text-[18px] text-blue-600">quiz</span>
                        <span>Kelola Kuis</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="font-code-inline text-[11px] bg-white text-zinc-700 border border-zinc-200/80 px-1.5 py-0.2 rounded-md">{{ $kuisList->count() }}</span>
                        <span class="material-symbols-outlined text-[16px] text-zinc-500 transition-transform duration-150" :class="open ? 'rotate-180' : ''">expand_more</span>
                    </div>
                </button>

                <div x-show="open"
                     x-transition:enter="transition ease-out duration-100"
                     x-transition:enter-start="opacity-0 -translate-y-1"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     class="mt-1 ml-3.5 pl-2.5 border-l border-zinc-200 flex flex-col gap-0.5">

                    <a href="{{ route('kelola-kuis') }}"
                       class="flex items-center gap-1.5 px-2.5 py-1.5 rounded-md text-[12.5px] bg-blue-50 text-blue-700 font-semibold transition-colors">
                        <span class="material-symbols-outlined text-[15px]">list</span>
                        <span>Semua Kuis</span>
                    </a>

                    <div class="max-h-56 overflow-y-auto flex flex-col gap-0.5 pt-0.5">
                        @forelse($kuisList as $k)
                            <a href="{{ route('kuis.page', $k->id) }}"
                               class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-md text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900 transition-colors">
                                <div class="flex-1 min-w-0">
                                    <p class="text-[12.5px] font-medium truncate">{{ $k->nama_kuis ?? $k->id_kuis }}</p>
                                    @if($k->materi)
                                        <p class="text-[11px] text-zinc-400 truncate">{{ $k->materi->judul }}</p>
                                    @endif
                                </div>
                                <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ $k->isPublished() ? 'bg-emerald-500' : 'bg-zinc-300' }}"
                                      title="{{ $k->isPublished() ? 'Published' : 'Draft' }}"></span>
                            </a>
                        @empty
                            <div class="px-2.5 py-1.5 text-zinc-400 text-[12px]">
                                Belum ada kuis
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

            <a href="{{ url('/dashboard?tab=rekap') }}"
               class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13.5px] font-medium text-zinc-600 hover:bg-zinc-100/80 hover:text-zinc-900 transition-colors">
                <span class="material-symbols-outlined text-[18px] text-zinc-400">monitoring</span>
                <span>Rekap Nilai</span>
            </a>

            <a href="{{ url('/dashboard?tab=pengaturan') }}"
               class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13.5px] font-medium text-zinc-600 hover:bg-zinc-100/80 hover:text-zinc-900 transition-colors">
                <span class="material-symbols-outlined text-[18px] text-zinc-400">tune</span>
                <span>Pengaturan</span>
            </a>
        </nav>
    </div>

    {{-- User Footer --}}
    <div class="p-3 border-t border-zinc-100">
        <div class="flex items-center justify-between gap-2.5 px-2.5 py-2 rounded-lg hover:bg-zinc-50 transition-colors">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-7 h-7 rounded-full bg-zinc-900 text-white flex items-center justify-center text-xs font-semibold shrink-0">
                    {{ strtoupper(substr($guru->name ?? 'G', 0, 1)) }}
                </div>
                <div class="flex flex-col min-w-0">
                    <span class="text-[13px] font-medium text-zinc-900 truncate">{{ $guru->name ?? 'Guru TIK' }}</span>
                    <span class="text-[11px] text-zinc-400 truncate">Pengajar TIK</span>
                </div>
            </div>
            <form action="{{ route('logout') }}" method="POST" class="shrink-0">
                @csrf
                <button type="submit" title="Keluar" class="p-1.5 rounded-md text-zinc-400 hover:text-red-600 hover:bg-red-50 transition-colors">
                    <span class="material-symbols-outlined text-[17px] block">logout</span>
                </button>
            </form>
        </div>
    </div>
</aside>
<button type="button"
        class="mobile-nav-backdrop"
        data-mobile-nav-close
        aria-label="Tutup menu navigasi"
        tabindex="-1"></button>

{{-- ── Konten Utama ── --}}
<div id="kelola-kuis-shell" data-mobile-shell class="pl-64 min-h-screen flex flex-col">

    {{-- Header --}}
    <header data-mobile-header class="h-14 bg-white/80 backdrop-blur-md border-b border-zinc-200/80 px-6 lg:px-8 flex items-center justify-between sticky top-0 z-40">
        <div class="flex items-center gap-2 text-[13px]">
            <button type="button"
                    class="mobile-nav-toggle"
                    data-mobile-nav-toggle
                    aria-controls="kelola-kuis-sidebar"
                    aria-expanded="false"
                    aria-label="Buka menu navigasi">
                <span class="material-symbols-outlined" data-mobile-nav-icon>menu</span>
            </button>
            <a data-mobile-crumb href="{{ route('dashboard') }}" class="text-zinc-400 hover:text-zinc-700 font-medium transition-colors">Portal Guru</a>
            <span data-mobile-crumb class="text-zinc-300">/</span>
            <span class="text-zinc-800 font-medium">Kelola Kuis</span>
        </div>

        <div class="flex items-center gap-3">
            <button type="button" onclick="toggleFormBuatKuis()" aria-label="Buat kuis baru" data-mobile-create-quiz
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-zinc-900 hover:bg-zinc-800 text-white text-[12.5px] font-medium transition-all active:scale-[0.99]">
                <span class="material-symbols-outlined text-[16px]">add</span>
                <span data-mobile-action-label>Buat Kuis Baru</span>
            </button>

            <div class="h-4 w-px bg-zinc-200"></div>

            <div class="flex items-center gap-2">
                <span class="text-[13px] font-medium text-zinc-700 hidden sm:inline">{{ $guru->name }}</span>
                <div class="w-7 h-7 rounded-full bg-blue-600 text-white flex items-center justify-center text-xs font-semibold overflow-hidden">
                    @if($guru->foto_profil)
                        <img src="{{ Storage::disk('public')->url($guru->foto_profil) }}" class="w-full h-full object-cover"/>
                    @else
                        {{ strtoupper(substr($guru->name ?? 'A', 0, 1)) }}
                    @endif
                </div>
            </div>
        </div>
    </header>

    <main data-mobile-content class="w-full flex-1 py-6 px-6 lg:px-8 max-w-[1360px] mx-auto flex flex-col gap-6">

        {{-- Flash success --}}
        @if(session('success'))
        <div class="flex items-center gap-2 px-4 py-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-[13px] font-medium">
            <span class="material-symbols-outlined text-[18px]">check_circle</span>
            {{ session('success') }}
        </div>
        @endif
        @if(session('warning'))
        <div class="flex items-center gap-space-sm px-space-md py-space-sm rounded-xl bg-error/10 border border-error/20 text-error font-body-sm text-body-sm font-semibold">
            <span class="material-symbols-outlined text-[18px]">warning</span>
            {{ session('warning') }}
        </div>
        @endif

        {{-- ── FORM BUAT KUIS BARU ── --}}
        <div id="form-buat-kuis" class="hidden bg-white rounded-xl border border-zinc-200/90 overflow-hidden">
            <div class="px-5 py-3.5 border-b border-zinc-200/70 flex items-center justify-between bg-zinc-50/70">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-blue-600 text-[18px]">add_circle</span>
                    <h2 class="text-[14.5px] font-semibold text-zinc-900">Buat Kuis Baru</h2>
                </div>
                <button type="button" onclick="toggleFormBuatKuis()" class="w-7 h-7 rounded-lg hover:bg-zinc-200/70 flex items-center justify-center text-zinc-500 transition-colors">
                    <span class="material-symbols-outlined text-[17px]">close</span>
                </button>
            </div>

            <form action="{{ route('kelola-kuis.store') }}" method="POST" class="p-5 flex flex-col gap-4">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="flex flex-col gap-1.5">
                        <label class="text-[12px] font-medium text-zinc-700">Nama Kuis <span class="text-rose-600">*</span></label>
                        <input name="nama_kuis" type="text" required
                            placeholder="Contoh: Ulangan Akhir Semester"
                            value="{{ old('nama_kuis') }}"
                            class="h-9 px-3 rounded-lg bg-white border border-zinc-200 text-[13.5px] text-zinc-900 focus:outline-none focus:border-zinc-900 focus:ring-2 focus:ring-zinc-900/10"/>
                        @error('nama_kuis')<p class="text-[12px] text-rose-600">{{ $message }}</p>@enderror
                    </div>

                    <p class="self-end text-[12px] text-zinc-500 pb-2">ID kuis dibuat otomatis setelah disimpan dan hanya dapat disalin.</p>
                </div>

                <div class="flex flex-col gap-1.5">
                    <label class="text-[12px] font-medium text-zinc-700">KKM Kelulusan (%) <span class="text-rose-600">*</span></label>
                    <div class="flex items-center gap-3 h-9">
                        <input name="kkm" type="range" min="0" max="100" value="{{ old('kkm', 70) }}"
                            class="flex-1 accent-zinc-900 cursor-pointer"
                            oninput="document.getElementById('kkm-val').textContent = this.value + '%'"/>
                        <span id="kkm-val" class="w-12 text-right font-code-inline text-[13px] font-semibold text-zinc-900">{{ old('kkm', 70) }}%</span>
                    </div>
                </div>

                <div class="flex flex-col gap-1.5">
                    <label class="text-[12px] font-medium text-zinc-700">Deskripsi <span class="text-zinc-400 font-normal">(opsional)</span></label>
                    <textarea name="deskripsi" rows="2"
                        placeholder="Keterangan singkat tentang kuis ini..."
                        class="w-full px-3 py-2 rounded-lg bg-white border border-zinc-200 text-[13px] text-zinc-900 focus:outline-none focus:border-zinc-900 focus:ring-2 focus:ring-zinc-900/10 resize-none">{{ old('deskripsi') }}</textarea>
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t border-zinc-100">
                    <button type="button" onclick="toggleFormBuatKuis()"
                        class="px-3.5 py-2 rounded-lg border border-zinc-200 bg-white hover:bg-zinc-50 text-zinc-700 text-[13px] font-medium transition-colors">
                        Batal
                    </button>
                    <button type="submit"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-zinc-900 hover:bg-zinc-800 text-white text-[13px] font-medium transition-all">
                        <span>Buat & Mulai Tambah Soal</span>
                        <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
                    </button>
                </div>
            </form>
        </div>

        {{-- ── KPI Strip ── --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
            <div class="bg-white rounded-xl border border-zinc-200/80 p-4">
                <span class="text-[12px] font-medium text-zinc-500">Total Kuis</span>
                <div class="text-[24px] font-semibold tracking-tight text-zinc-900 mt-1 tabular-nums">{{ $stats['total_kuis'] }}</div>
            </div>
            <div class="bg-white rounded-xl border border-zinc-200/80 p-4">
                <span class="text-[12px] font-medium text-zinc-500">Total Soal</span>
                <div class="text-[24px] font-semibold tracking-tight text-blue-600 mt-1 tabular-nums">{{ $stats['total_soal'] }}</div>
            </div>
            <div class="bg-white rounded-xl border border-zinc-200/80 p-4">
                <span class="text-[12px] font-medium text-zinc-500">Published</span>
                <div class="text-[24px] font-semibold tracking-tight text-emerald-600 mt-1 tabular-nums">{{ $stats['total_published'] }}</div>
            </div>
            <div class="bg-white rounded-xl border border-zinc-200/80 p-4">
                <span class="text-[12px] font-medium text-zinc-500">Draft</span>
                <div class="text-[24px] font-semibold tracking-tight text-zinc-500 mt-1 tabular-nums">{{ $stats['total_draft'] }}</div>
            </div>
        </div>

        {{-- ── Daftar Kuis ── --}}
        <div class="bg-white rounded-xl border border-zinc-200/80 overflow-hidden">
            <div class="px-5 py-4 border-b border-zinc-200/70 flex items-center justify-between">
                <div>
                    <h2 class="text-[16px] font-semibold tracking-tight text-zinc-900">Daftar Kuis</h2>
                    <p class="text-[12.5px] text-zinc-500 mt-0.5">Pilih kuis untuk mengelola butir soal, kunci jawaban, dan pengaturan KKM.</p>
                </div>
            </div>

            @if($kuisList->isEmpty())
            <div class="flex flex-col items-center justify-center py-16 gap-3 text-center px-6">
                <div class="w-12 h-12 rounded-xl bg-zinc-50 border border-zinc-200/80 flex items-center justify-center text-zinc-400">
                    <span class="material-symbols-outlined text-[24px]">quiz</span>
                </div>
                <div>
                    <p class="text-[14px] font-semibold text-zinc-900">Belum ada kuis</p>
                    <p class="text-[12.5px] text-zinc-500 mt-0.5">Klik "Buat Kuis Baru" untuk mulai membuat evaluasi pertama.</p>
                </div>
                <button type="button" onclick="toggleFormBuatKuis()"
                    class="mt-1 inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-zinc-900 hover:bg-zinc-800 text-white text-[13px] font-medium transition-all">
                    <span class="material-symbols-outlined text-[17px]">add</span>
                    <span>Buat Kuis Pertama</span>
                </button>
            </div>
            @else
            <div class="divide-y divide-zinc-100">
                @foreach($kuisList as $kuis)
                @php
                    $jumlahSoal  = $kuis->soal->count();
                    $isPublished = $kuis->isPublished();
                @endphp
                <div data-mobile-quiz-row class="flex items-center gap-4 px-5 py-4 hover:bg-zinc-50/80 transition-colors">
                <a href="{{ route('kuis.page', $kuis->id) }}"
                   class="group flex min-w-0 flex-1 items-center justify-between gap-4">

                    <div class="flex items-start gap-3.5 min-w-0 flex-1">
                        <div class="w-10 h-10 rounded-lg bg-zinc-50 border border-zinc-200/80 group-hover:bg-white group-hover:border-zinc-300 flex items-center justify-center shrink-0 mt-0.5 transition-colors">
                            <span class="material-symbols-outlined text-zinc-700 text-[19px]">quiz</span>
                        </div>

                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-1.5 flex-wrap mb-1">
                                @if($isPublished)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200/80 font-code-inline text-[10.5px]">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Published
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-zinc-100 text-zinc-600 border border-zinc-200/80 font-code-inline text-[10.5px]">
                                        <span class="w-1.5 h-1.5 rounded-full bg-zinc-400"></span> Draft
                                    </span>
                                @endif

                                @if($kuis->materi)
                                    <span class="px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 border border-blue-200/70 font-code-inline text-[10.5px]">
                                        {{ $kuis->materi->judul }}
                                    </span>
                                @endif
                            </div>

                            <h3 class="text-[14.5px] font-semibold text-zinc-900 tracking-tight group-hover:text-blue-600 transition-colors">
                                {{ $kuis->nama_kuis ?? $kuis->id_kuis }}
                            </h3>

                            @if($kuis->deskripsi)
                            <p class="text-[13px] text-zinc-500 mt-0.5 line-clamp-1">{{ $kuis->deskripsi }}</p>
                            @endif

                            <div data-mobile-quiz-meta class="flex items-center gap-3 mt-1.5 font-code-inline text-[11.5px] text-zinc-400">
                                <span>{{ $kuis->id_kuis }}</span>
                                <span>•</span>
                                <span class="{{ $jumlahSoal > 0 ? 'text-zinc-600 font-medium' : '' }}">{{ $jumlahSoal }} soal</span>
                                <span>•</span>
                                <span>KKM {{ $kuis->kkm }}%</span>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <span class="text-[12.5px] font-medium text-blue-600 opacity-0 group-hover:opacity-100 transition-opacity">Kelola Soal</span>
                        <span class="material-symbols-outlined text-zinc-300 text-[18px] group-hover:text-zinc-700 transition-colors">chevron_right</span>
                    </div>
                    </a>

                    <form action="{{ route('kelola-kuis.destroy', $kuis->id) }}" method="POST"
                          class="shrink-0"
                          data-confirm="Hapus kuis {{ $kuis->nama_kuis ?? $kuis->id_kuis }} beserta semua soalnya? Tindakan ini tidak dapat dibatalkan."
                          onsubmit="return confirm(this.dataset.confirm)">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                                aria-label="Hapus kuis {{ $kuis->nama_kuis ?? $kuis->id_kuis }}"
                                title="Hapus kuis"
                                class="flex items-center gap-space-2xs px-space-sm py-space-xs rounded-lg text-error hover:bg-error/10 focus-visible:outline focus-visible:outline-2 focus-visible:outline-error transition-colors">
                            <span class="material-symbols-outlined text-[18px]">delete</span>
                            <span class="font-body-sm text-body-sm font-semibold">Hapus</span>
                        </button>
                    </form>
                </div>
                @endforeach
            </div>
            @endif
        </div>

    </main>
</div>

<script>
function toggleFormBuatKuis() {
    const form = document.getElementById('form-buat-kuis');
    form.classList.toggle('hidden');
    if (!form.classList.contains('hidden')) {
        form.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
}

@if($errors->any())
document.addEventListener('DOMContentLoaded', () => toggleFormBuatKuis());
@endif
</script>
<script defer src="{{ asset('js/mobile-navigation.js') }}"></script>

</body>
</html>