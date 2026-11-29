@php $userObj = $guru ?? Auth::user(); @endphp
<header id="app-header"
        data-mobile-header
        class="fixed top-0 left-64 right-0 h-14 bg-white/80 backdrop-blur-md border-b border-zinc-200/80 z-40 flex items-center justify-between px-6 lg:px-8 transition-[left] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)]">
    {{-- Kiri: Breadcrumb Konteks --}}
    <div class="flex min-w-0 items-center gap-2 text-[13px]">
        <button type="button"
                class="mobile-nav-toggle"
                data-mobile-nav-toggle
                aria-controls="app-sidebar"
                aria-expanded="false"
                aria-label="Buka menu navigasi">
            <span class="material-symbols-outlined" data-mobile-nav-icon>menu</span>
        </button>
        <span data-mobile-crumb class="shrink-0 text-zinc-400 font-medium">Portal Guru</span>
        <span data-mobile-crumb class="shrink-0 text-zinc-300">/</span>
        <span id="header-active-tab" class="text-zinc-800 font-medium">Dasbor Utama</span>
        <span class="hidden sm:inline-flex items-center gap-1.5 ml-2 px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200/70 font-code-inline text-[11px]">
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
            Aktif
        </span>
    </div>

    {{-- Kanan: Search & Status --}}
    <div class="flex items-center gap-3">
        <div class="hidden md:flex items-center bg-zinc-100/80 border border-zinc-200/80 rounded-lg px-2.5 py-1 gap-2 focus-within:bg-white focus-within:border-zinc-400 transition-all">
            <span class="material-symbols-outlined text-zinc-400 text-[16px]">search</span>
            <input class="bg-transparent border-none outline-none text-[13px] text-zinc-800 placeholder:text-zinc-400 w-48"
                   placeholder="Cari materi atau kuis..."
                   type="search"
                   aria-label="Search">
        </div>

        <div class="h-4 w-px bg-zinc-200 hidden md:block"></div>

        <div class="flex items-center gap-2">
            <span id="display-name" class="text-[13px] font-medium text-zinc-700 hidden sm:inline">{{ $userObj->name ?? 'Admin' }}</span>
            <div class="w-7 h-7 rounded-full bg-blue-600 text-white flex items-center justify-center text-xs font-semibold overflow-hidden">
                @if(!empty($userObj?->foto_profil))
                    <img src="{{ Storage::disk('public')->url($userObj->foto_profil) }}" alt="Avatar" class="w-full h-full object-cover">
                @else
                    {{ strtoupper(substr($userObj->name ?? 'A', 0, 1)) }}
                @endif
            </div>
        </div>
    </div>
</header>