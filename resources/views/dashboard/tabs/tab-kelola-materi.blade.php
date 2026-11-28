{{--
    Tab: Kelola Materi Belajar — Crisp Light Linear-Style
    Variabel: $materiList, $metrics, $guru
--}}
<div id="view-kelola-materi" class="view-section hidden">
    <div class="flex flex-col w-full gap-6">

        {{-- ── KPI Strip Ringkas ── --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
            <div class="bg-white rounded-xl border border-zinc-200/80 px-4 py-3.5 flex items-center justify-between">
                <div>
                    <span class="text-[12px] font-medium text-zinc-500 block">Total Modul</span>
                    <div class="flex items-baseline gap-2 mt-1">
                        <span class="text-[24px] font-semibold tracking-tight text-zinc-900 tabular-nums">{{ $metrics['total_modul'] ?? 0 }}</span>
                        <span class="font-code-inline text-[11px] text-emerald-600 bg-emerald-50 border border-emerald-200/70 px-1.5 py-0.2 rounded">Aktif</span>
                    </div>
                </div>
                <div class="w-9 h-9 rounded-lg bg-zinc-50 border border-zinc-200/80 flex items-center justify-center text-zinc-600">
                    <span class="material-symbols-outlined text-[18px]">menu_book</span>
                </div>
            </div>

            <div class="bg-white rounded-xl border border-zinc-200/80 px-4 py-3.5 flex items-center justify-between">
                <div>
                    <span class="text-[12px] font-medium text-zinc-500 block">Bank Soal Kuis</span>
                    <div class="flex items-baseline gap-2 mt-1">
                        <span class="text-[24px] font-semibold tracking-tight text-zinc-900 tabular-nums">{{ $metrics['total_kuis'] ?? 0 }}</span>
                        <span class="font-code-inline text-[11px] text-blue-600 bg-blue-50 border border-blue-200/70 px-1.5 py-0.2 rounded">Soal</span>
                    </div>
                </div>
                <div class="w-9 h-9 rounded-lg bg-zinc-50 border border-zinc-200/80 flex items-center justify-center text-zinc-600">
                    <span class="material-symbols-outlined text-[18px]">quiz</span>
                </div>
            </div>

            <div class="bg-white rounded-xl border border-zinc-200/80 px-4 py-3.5 flex items-center justify-between">
                <div>
                    <span class="text-[12px] font-medium text-zinc-500 block">Aktivitas Siswa</span>
                    <div class="flex items-baseline gap-2 mt-1">
                        <span class="text-[24px] font-semibold tracking-tight text-zinc-900 tabular-nums">{{ $metrics['siswa_online'] ?? 0 }}</span>
                        <span class="inline-flex items-center gap-1 font-code-inline text-[11px] text-emerald-600 bg-emerald-50 border border-emerald-200/70 px-1.5 py-0.2 rounded">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>Online
                        </span>
                    </div>
                </div>
                <div class="w-9 h-9 rounded-lg bg-zinc-50 border border-zinc-200/80 flex items-center justify-center text-zinc-600">
                    <span class="material-symbols-outlined text-[18px]">people</span>
                </div>
            </div>
        </div>

        {{-- ── Panel Daftar Materi ── --}}
        <div class="bg-white rounded-xl border border-zinc-200/80 overflow-hidden">

            {{-- Header Panel --}}
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 px-5 py-4 border-b border-zinc-200/70">
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-[16px] font-semibold tracking-tight text-zinc-900">Daftar Materi Belajar</h2>
                        <span class="font-code-inline text-[11px] px-2 py-0.5 rounded-md bg-zinc-100 text-zinc-600 border border-zinc-200/80">
                            {{ $materiList->count() }} modul
                        </span>
                    </div>
                    <p class="text-[12.5px] text-zinc-500 mt-0.5">Kelola modul pembelajaran, lampiran file, dan struktur materi siswa.</p>
                </div>

                <button
                    type="button"
                    onclick="toggleModal(true)"
                    class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-lg bg-zinc-900 hover:bg-zinc-800 text-white text-[13px] font-medium transition-all active:scale-[0.99] shrink-0">
                    <span class="material-symbols-outlined text-[17px]">add</span>
                    <span>Tambah Materi</span>
                </button>
            </div>

            {{-- List Baris Materi --}}
            <div class="divide-y divide-zinc-100">
                @forelse($materiList as $materi)
                @php
                    $isPublished = $materi->kuisSettings?->isPublished();
                    $icons       = ['code', 'css', 'javascript', 'terminal', 'dataset'];
                    $icon        = $icons[$loop->index % 5];

                    $levelLower  = strtolower($materi->level ?? '');
                    $levelStyle  = match(true) {
                        str_contains($levelLower, 'pemula')   => 'bg-emerald-50 text-emerald-700 border-emerald-200/80',
                        str_contains($levelLower, 'menengah') => 'bg-amber-50 text-amber-700 border-amber-200/80',
                        str_contains($levelLower, 'lanjut')   => 'bg-rose-50 text-rose-700 border-rose-200/80',
                        default                               => 'bg-zinc-100 text-zinc-700 border-zinc-200/80',
                    };
                @endphp
                <div class="group flex flex-col md:flex-row md:items-center justify-between gap-4 px-5 py-4 hover:bg-zinc-50/80 transition-colors">

                    <div class="flex items-start gap-3.5 min-w-0 flex-1">
                        {{-- Ikon Monokrom Tajam --}}
                        <div class="w-10 h-10 rounded-lg bg-zinc-50 border border-zinc-200/80 group-hover:bg-white group-hover:border-zinc-300 flex items-center justify-center shrink-0 mt-0.5 transition-colors">
                            <span class="material-symbols-outlined text-zinc-700 text-[19px]">{{ $icon }}</span>
                        </div>

                        {{-- Info Utama --}}
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-1.5 flex-wrap mb-1">
                                <span class="px-2 py-0.5 rounded-md border font-code-inline text-[10.5px] uppercase tracking-wide {{ $levelStyle }}">
                                    {{ $materi->level }}
                                </span>
                                <span class="px-2 py-0.5 rounded-md bg-blue-50/80 text-blue-700 border border-blue-200/70 font-code-inline text-[10.5px]">
                                    {{ $materi->kategori }}
                                </span>
                                @if($isPublished)
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-zinc-100 text-zinc-600 border border-zinc-200/70 font-code-inline text-[10.5px]">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    Published
                                </span>
                                @endif
                            </div>

                            <h3 class="text-[14.5px] font-semibold text-zinc-900 tracking-tight line-clamp-1 group-hover:text-blue-600 transition-colors">
                                {{ $materi->judul }}
                            </h3>

                            @if($materi->deskripsi)
                            <p class="text-[13px] text-zinc-500 mt-0.5 line-clamp-1">
                                {{ $materi->deskripsi }}
                            </p>
                            @endif
                        </div>
                    </div>

                    {{-- Tombol Aksi Terstruktur --}}
                    <div class="flex items-center gap-1.5 shrink-0 self-end md:self-center">
                        {{-- Lampiran (Dengan label agar jelas fungsinya) --}}
                        <button
                            type="button"
                            title="Kelola file lampiran"
                            onclick="lihatFileLampiran('{{ $materi->id }}', '{{ addslashes($materi->judul) }}')"
                            class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border border-zinc-200/90 bg-white hover:bg-zinc-50 hover:border-zinc-300 text-zinc-700 text-[12px] font-medium transition-colors">
                            <span class="material-symbols-outlined text-[15px] text-zinc-500">folder_open</span>
                            <span>Lampiran</span>
                        </button>

                        {{-- Edit materi --}}
                        <button
                            type="button"
                            title="Edit materi"
                            onclick="openEditorModal(
                                '{{ $materi->id }}',
                                '{{ addslashes($materi->id_materi) }}',
                                '{{ addslashes($materi->judul) }}',
                                '{{ $materi->kategori }}',
                                '{{ $materi->level }}',
                                '{{ addslashes($materi->deskripsi ?? '') }}'
                            )"
                            class="w-8 h-8 rounded-lg border border-transparent hover:border-zinc-200 hover:bg-white flex items-center justify-center text-zinc-400 hover:text-zinc-900 transition-colors">
                            <span class="material-symbols-outlined text-[17px]">edit</span>
                        </button>

                        {{-- Hapus --}}
                        <button
                            type="button"
                            title="Hapus materi"
                            onclick="deleteMateri('{{ $materi->id }}')"
                            class="w-8 h-8 rounded-lg border border-transparent hover:border-red-200 hover:bg-red-50 flex items-center justify-center text-zinc-400 hover:text-red-600 transition-colors">
                            <span class="material-symbols-outlined text-[17px]">delete</span>
                        </button>
                    </div>

                </div>
                @empty
                <div class="flex flex-col items-center justify-center py-16 gap-3 text-center px-6">
                    <div class="w-12 h-12 rounded-xl bg-zinc-50 border border-zinc-200/80 flex items-center justify-center text-zinc-400">
                        <span class="material-symbols-outlined text-[24px]">menu_book</span>
                    </div>
                    <div>
                        <p class="text-[14px] font-semibold text-zinc-900">Belum ada materi belajar</p>
                        <p class="text-[12.5px] text-zinc-500 mt-0.5">Buat modul pertama untuk mulai mengelola materi dan kuis.</p>
                    </div>
                    <button
                        type="button"
                        onclick="toggleModal(true)"
                        class="mt-1 inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-zinc-900 hover:bg-zinc-800 text-white text-[13px] font-medium transition-all">
                        <span class="material-symbols-outlined text-[17px]">add</span>
                        <span>Tambah Materi Pertama</span>
                    </button>
                </div>
                @endforelse
            </div>
        </div>

    </div>
</div>