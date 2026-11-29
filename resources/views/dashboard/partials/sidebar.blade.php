{{-- Sidebar navigasi utama — Crisp Light Linear-Style + Smooth Collapsible --}}
<aside id="app-sidebar"
       data-mobile-sidebar
       class="fixed left-0 top-0 h-full w-64 bg-white border-r border-zinc-200/80 z-50 flex flex-col justify-between transition-[width] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] select-none overflow-x-hidden">

    <div>
        {{-- Brand Logo + Tombol Open/Close Sidebar --}}
        <div id="sidebar-brand-bar" class="h-14 px-4 flex items-center justify-between border-b border-zinc-100 transition-all duration-300">
            <div class="sidebar-brand-logo flex items-center gap-2.5 min-w-0 overflow-hidden transition-all duration-200">
                <div class="w-7 h-7 rounded-lg bg-zinc-900 flex items-center justify-center text-white shrink-0">
                    <span class="material-symbols-outlined text-[16px]">terminal</span>
                </div>
                <div class="flex items-baseline gap-1.5 whitespace-nowrap">
                    <span class="font-semibold text-[15px] tracking-tight text-zinc-900">Debug<span class="text-blue-600">TIK</span></span>
                    <span class="font-code-inline text-[10px] px-1.5 py-0.5 rounded bg-zinc-100 text-zinc-500 border border-zinc-200/70">EDU</span>
                </div>
            </div>

            <button type="button"
                    data-sidebar-collapse-toggle
                    onclick="toggleSidebar()"
                    title="Tutup / Buka Sidebar"
                    aria-label="Toggle Sidebar"
                    class="w-8 h-8 rounded-lg text-zinc-500 hover:text-zinc-900 hover:bg-zinc-100 flex items-center justify-center transition-colors shrink-0">
                <span id="sidebar-collapse-icon" class="material-symbols-outlined text-[18px] transition-transform duration-300 ease-[cubic-bezier(0.22,1,0.36,1)]">left_panel_close</span>
            </button>
        </div>

        {{-- Label Section --}}
        <div class="sidebar-section-label px-4 pt-5 pb-2 transition-opacity duration-200">
            <span class="font-label-badge text-[10px] uppercase tracking-widest text-zinc-400 whitespace-nowrap">Workspace Guru</span>
        </div>

        {{-- Navigasi dengan Sliding Pill --}}
        <nav id="sidebar-nav" class="relative flex flex-col gap-0.5 px-3 touch-none">
            {{-- Indikator Aktif yang Meluncur (Sliding Pill) --}}
            <div id="nav-sliding-pill"
                 aria-hidden="true"
                 class="pointer-events-none absolute left-3 right-3 rounded-lg bg-zinc-100 border border-zinc-200/80 transition-all duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] opacity-0"
                 style="top: 0; height: 36px;"></div>

            <a class="nav-tab-item relative z-10 flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13.5px] font-medium text-zinc-600 hover:text-zinc-900 transition-colors"
               href="#"
               data-tab="dashboard"
               data-label="Dasbor Utama"
               title="Dasbor Utama"
               aria-label="Navigasi ke Dasbor Utama">
                <span class="material-symbols-outlined text-[18px] text-zinc-400 shrink-0 transition-colors">space_dashboard</span>
                <span class="sidebar-label whitespace-nowrap transition-opacity duration-200">Dasbor Utama</span>
            </a>

            <a class="nav-tab-item relative z-10 flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13.5px] font-medium text-zinc-600 hover:text-zinc-900 transition-colors"
               href="#"
               data-tab="kelola-materi"
               data-label="Kelola Materi"
               title="Kelola Materi"
               aria-label="Navigasi ke Kelola Materi Belajar">
                <span class="material-symbols-outlined text-[18px] text-zinc-400 shrink-0 transition-colors">library_books</span>
                <span class="sidebar-label whitespace-nowrap transition-opacity duration-200">Kelola Materi</span>
            </a>

            {{-- Kelola Kuis (Dropdown) --}}
            <div class="relative z-10" x-data="{ open: false }">
                <button @click="if (document.documentElement.dataset.sidebarCollapsed === 'true') { window.location.href = '{{ route('kelola-kuis') }}'; } else { open = !open; }"
                        type="button"
                        title="Kelola Kuis"
                        aria-label="Buka/tutup daftar kuis"
                        :aria-expanded="open"
                        class="w-full flex items-center justify-between gap-2 px-3 py-2 rounded-lg text-[13.5px] font-medium text-zinc-600 hover:bg-zinc-100/80 hover:text-zinc-900 transition-colors">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="material-symbols-outlined text-[18px] text-zinc-400 shrink-0">quiz</span>
                        <span class="sidebar-label whitespace-nowrap transition-opacity duration-200">Kelola Kuis</span>
                    </div>
                    <div class="sidebar-label flex items-center gap-1.5 shrink-0 transition-opacity duration-200">
                        <span class="font-code-inline text-[11px] bg-zinc-100 text-zinc-600 border border-zinc-200/80 px-1.5 py-0.2 rounded-md">{{ $kuisList->count() }}</span>
                        <span class="material-symbols-outlined text-[16px] text-zinc-400 transition-transform duration-150" :class="open ? 'rotate-180' : ''">expand_more</span>
                    </div>
                </button>

                <div x-show="open"
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 -translate-y-1"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     x-transition:leave="transition ease-in duration-100"
                     x-transition:leave-start="opacity-100 translate-y-0"
                     x-transition:leave-end="opacity-0 -translate-y-1"
                     class="sidebar-dropdown-panel mt-1 ml-3.5 pl-2.5 border-l border-zinc-200 flex flex-col gap-0.5"
                     @click.away="open = false">

                    <a href="{{ route('kelola-kuis') }}"
                       class="flex items-center gap-1.5 px-2.5 py-1.5 rounded-md text-[12.5px] text-blue-600 hover:bg-blue-50/70 transition-colors font-medium">
                        <span class="material-symbols-outlined text-[15px]">arrow_outward</span>
                        <span>Semua Kuis</span>
                    </a>

                    <div class="max-h-56 overflow-y-auto flex flex-col gap-0.5 pt-0.5">
                        @forelse($kuisList as $kuis)
                            <a href="{{ route('kuis.page', $kuis->id) }}"
                               class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-md text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900 transition-colors group">
                                <div class="flex-1 min-w-0">
                                    <p class="text-[12.5px] font-medium truncate">{{ $kuis->nama_kuis }}</p>
                                    @if($kuis->materi)
                                        <p class="text-[11px] text-zinc-400 truncate">{{ $kuis->materi->judul }}</p>
                                    @endif
                                </div>
                                <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ $kuis->status === 'published' ? 'bg-emerald-500' : 'bg-zinc-300' }}"
                                      title="{{ $kuis->status === 'published' ? 'Published' : 'Draft' }}"></span>
                            </a>
                        @empty
                            <div class="px-2.5 py-1.5 text-zinc-400 text-[12px]">
                                Belum ada kuis
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

            <a class="nav-tab-item relative z-10 flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13.5px] font-medium text-zinc-600 hover:text-zinc-900 transition-colors"
               href="#"
               data-tab="rekap"
               data-label="Rekap Nilai"
               title="Rekap Nilai"
               aria-label="Navigasi ke Rekap Nilai">
                <span class="material-symbols-outlined text-[18px] text-zinc-400 shrink-0 transition-colors">monitoring</span>
                <span class="sidebar-label whitespace-nowrap transition-opacity duration-200">Rekap Nilai</span>
            </a>

            <a class="nav-tab-item relative z-10 flex items-center gap-2.5 px-3 py-2 rounded-lg text-[13.5px] font-medium text-zinc-600 hover:text-zinc-900 transition-colors"
               href="#"
               data-tab="pengaturan"
               data-label="Pengaturan"
               title="Pengaturan"
               aria-label="Navigasi ke Pengaturan">
                <span class="material-symbols-outlined text-[18px] text-zinc-400 shrink-0 transition-colors">tune</span>
                <span class="sidebar-label whitespace-nowrap transition-opacity duration-200">Pengaturan</span>
            </a>
        </nav>
    </div>

    {{-- User Footer --}}
    <div class="p-3 border-t border-zinc-100">
        @php $userObj = $guru ?? Auth::user(); @endphp
        <div id="sidebar-footer-row" class="flex items-center justify-between gap-2.5 px-2.5 py-2 rounded-lg hover:bg-zinc-50 transition-all">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-7 h-7 rounded-full bg-zinc-900 text-white flex items-center justify-center text-xs font-semibold shrink-0 overflow-hidden"
                     title="{{ $userObj->name ?? 'Guru TIK' }}">
                    @if(!empty($userObj?->foto_profil))
                        <img src="{{ Storage::disk('public')->url($userObj->foto_profil) }}" alt="Profil" class="w-full h-full object-cover">
                    @else
                        {{ strtoupper(substr($userObj->name ?? 'G', 0, 1)) }}
                    @endif
                </div>
                <div class="sidebar-label flex flex-col min-w-0 transition-opacity duration-200">
                    <span class="text-[13px] font-medium text-zinc-900 truncate">{{ $userObj->name ?? 'Guru TIK' }}</span>
                    <span class="text-[11px] text-zinc-400 truncate">Pengajar TIK</span>
                </div>
            </div>
            <form action="{{ route('logout') }}" method="POST" class="sidebar-label shrink-0 transition-opacity duration-200">
                @csrf
                <button type="submit" title="Keluar" class="p-1.5 rounded-md text-zinc-400 hover:text-red-600 hover:bg-red-50 transition-colors">
                    <span class="material-symbols-outlined text-[17px] block">logout</span>
                </button>
            </form>
        </div>
    </div>
</aside>