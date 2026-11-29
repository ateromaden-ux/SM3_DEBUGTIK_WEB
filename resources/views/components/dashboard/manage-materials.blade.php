{{--
    Komponen: Kelola Materi (Dasbor Utama) — Crisp Light Linear-Style
    Variabel: $materiList (Collection MateriBelajar)
--}}
<div class="xl:col-span-5">
    <div class="bg-white rounded-xl border border-zinc-200/80 overflow-hidden">

        {{-- Header --}}
        <div class="px-5 py-3.5 flex items-center justify-between border-b border-zinc-200/70">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-zinc-700 text-[19px]">menu_book</span>
                <h2 class="text-[15px] font-semibold tracking-tight text-zinc-900">Materi Terbaru</h2>
            </div>
            <button type="button" onclick="toggleModal(true)"
                class="inline-flex items-center gap-1 text-[12.5px] font-medium text-blue-600 hover:text-blue-700 transition-colors">
                <span class="material-symbols-outlined text-[16px]">add</span>
                <span>Tambah</span>
            </button>
        </div>

        {{-- List materi --}}
        <div class="divide-y divide-zinc-100">
            @forelse($materiList as $materi)
            @php
                $icons = ['code', 'css', 'javascript', 'terminal', 'dataset'];
                $icon  = $icons[$loop->index % 5];
            @endphp
            <div class="group flex items-center gap-3 px-5 py-3.5 hover:bg-zinc-50/80 transition-colors">

                {{-- Ikon materi --}}
                <div class="w-9 h-9 rounded-lg bg-zinc-50 border border-zinc-200/80 group-hover:bg-white flex items-center justify-center shrink-0 transition-colors">
                    <span class="material-symbols-outlined text-zinc-600 text-[18px]">{{ $icon }}</span>
                </div>

                {{-- Info materi --}}
                <div class="flex flex-col flex-1 min-w-0">
                    <button type="button"
                        onclick="lihatFileLampiran({{ (int) $materi->id }}, @js($materi->judul), @js($materi->deskripsi ?? ''))"
                        class="text-left text-[13.5px] font-semibold text-zinc-900 truncate group-hover:text-blue-600 transition-colors"
                        aria-label="Lihat materi {{ $materi->judul }}">
                        {{ $materi->judul }}
                    </button>
                    @if($materi->deskripsi)
                    <span class="text-[12px] text-zinc-500 mt-0.5 line-clamp-1">{{ $materi->deskripsi }}</span>
                    @endif
                    <div class="flex items-center gap-1.5 mt-1.5">
                        <span class="font-code-inline text-[10.5px] px-1.5 py-0.2 rounded bg-zinc-100 text-zinc-600 border border-zinc-200/70">
                            {{ $materi->kategori }}
                        </span>
                        <button type="button"
                            class="inline-flex items-center gap-1 font-code-inline text-[10.5px] text-zinc-500 hover:text-zinc-900"
                            data-copy-text="{{ $materi->id_materi }}"
                            onclick="event.stopPropagation(); copyGeneratedId(this)"
                            aria-label="Salin ID materi {{ $materi->id_materi }}">
                            {{ $materi->id_materi }}
                            <span class="material-symbols-outlined text-[13px]">content_copy</span>
                        </button>
                    </div>
                </div>

                {{-- Tombol aksi hover --}}
                <div data-mobile-material-actions class="flex items-center gap-1 shrink-0">
                    <button type="button" title="Lihat materi"
                        onclick="lihatFileLampiran({{ (int) $materi->id }}, @js($materi->judul), @js($materi->deskripsi ?? ''))"
                        class="inline-flex items-center gap-1 px-2 py-1 rounded-md border border-blue-200 bg-blue-50 text-blue-700 hover:bg-blue-100 transition-colors">
                        <span class="material-symbols-outlined text-[15px]">visibility</span>
                        <span class="text-[11px] font-medium">Lihat</span>
                    </button>
                    <button type="button" title="Edit materi"
                        onclick="event.stopPropagation(); openEditorModal(
                            {{ (int) $materi->id }},
                            @js($materi->id_materi),
                            @js($materi->judul),
                            @js($materi->kategori),
                            @js($materi->deskripsi ?? '')
                        )"
                        class="w-7 h-7 rounded-md border border-zinc-200 bg-white flex items-center justify-center text-zinc-500 hover:text-zinc-900 transition-colors">
                        <span class="material-symbols-outlined text-[15px]">edit</span>
                    </button>
                    <button type="button" title="Hapus materi"
                        onclick="event.stopPropagation(); deleteMateri('{{ $materi->id }}')"
                        class="w-7 h-7 rounded-md border border-zinc-200 bg-white flex items-center justify-center text-zinc-500 hover:text-red-600 hover:border-red-200 transition-colors">
                        <span class="material-symbols-outlined text-[15px]">delete</span>
                    </button>
                </div>

                <span class="material-symbols-outlined text-zinc-300 text-[18px] shrink-0 group-hover:text-zinc-600 transition-colors">chevron_right</span>
            </div>
            @empty
            <div class="flex flex-col items-center justify-center py-10 gap-2.5 text-center px-5">
                <div class="w-10 h-10 rounded-lg bg-zinc-50 border border-zinc-200/80 flex items-center justify-center text-zinc-400">
                    <span class="material-symbols-outlined text-[20px]">menu_book</span>
                </div>
                <p class="text-[12.5px] text-zinc-500">Belum ada materi.<br>Klik "Tambah" untuk membuat modul baru.</p>
            </div>
            @endforelse
        </div>

        @if($materiList->count() > 0)
        <div class="border-t border-zinc-100 px-5 py-2.5 bg-zinc-50/40">
            <a href="{{ route('dashboard', ['tab' => 'kelola-materi']) }}"
                class="w-full text-center text-[12.5px] text-zinc-600 hover:text-zinc-900 font-medium transition-colors py-0.5">
                Lihat Semua Materi →
            </a>
        </div>
        @endif
    </div>
</div>