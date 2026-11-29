@php $userObj = $guru ?? Auth::user(); @endphp
<header id="app-header"
        data-mobile-header
        class="fixed top-0 left-64 right-0 h-14 min-w-0 overflow-hidden bg-white/80 backdrop-blur-md border-b border-zinc-200/80 z-40 flex items-center gap-4 px-6 lg:px-8 transition-[left] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)]">
    {{-- Kiri: Breadcrumb Konteks --}}
    <div class="flex min-w-0 flex-1 items-center gap-2 overflow-hidden whitespace-nowrap text-[13px]">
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
        <span id="header-active-tab" class="shrink-0 text-zinc-800 font-medium">Kelola Soal Kuis</span>
        <span class="hidden 2xl:inline shrink-0 text-zinc-300">/</span>
        <span class="hidden 2xl:inline-block min-w-0 max-w-48 truncate text-zinc-600">{{ $judulKuis }}</span>
        @if($settings && $settings->isPublished())
            <div class="hidden lg:flex shrink-0 items-center gap-space-xs px-space-sm py-space-2xs rounded-full bg-tertiary/10 border border-tertiary/30 whitespace-nowrap" id="status-badge">
                <span class="w-2 h-2 rounded-full bg-tertiary animate-pulse"></span>
                <span class="font-label-badge text-label-badge text-tertiary font-bold">PUBLISHED</span>
            </div>
        @else
            <div class="hidden lg:flex shrink-0 items-center gap-space-xs px-space-sm py-space-2xs rounded-full bg-outline/10 border border-outline/20 whitespace-nowrap" id="status-badge">
                <span class="w-2 h-2 rounded-full bg-outline"></span>
                <span class="font-label-badge text-label-badge text-outline font-bold">DRAFT</span>
            </div>
        @endif
        <span id="soal-counter" class="hidden xl:inline-flex shrink-0 px-space-sm py-space-2xs rounded-full bg-secondary/10 text-secondary font-label-badge text-label-badge font-semibold whitespace-nowrap">
            {{ $soalList->count() }} soal
        </span>
    </div>

    {{-- Kanan: Search & Profil --}}
    <div class="flex shrink-0 items-center gap-3 whitespace-nowrap">
        @if($settings && $settings->isPublished())
            <button type="button" onclick="unpublishKuis()"
                aria-label="Tarik kuis ke Draft" title="Tarik ke Draft"
                class="flex shrink-0 items-center gap-space-xs px-space-md py-space-xs rounded-xl border-2 border-error/40 text-error hover:bg-error-container font-body-sm text-body-sm font-semibold transition-all whitespace-nowrap"
                id="btn-publish">
                <span class="material-symbols-outlined text-[16px]">unpublished</span>
                <span class="hidden sm:inline">Tarik ke Draft</span>
            </button>
        @else
            <button type="button" onclick="publishKuis()"
                aria-label="Publish Kuis" title="Publish Kuis"
                class="flex shrink-0 items-center gap-space-xs px-space-md py-space-xs rounded-xl bg-tertiary text-on-tertiary font-body-sm text-body-sm font-semibold hover:opacity-90 transition-opacity shadow-sm whitespace-nowrap"
                id="btn-publish"
                {{ !$settings ? 'disabled' : '' }}>
                <span class="material-symbols-outlined text-[16px]">publish</span>
                <span class="hidden sm:inline">Publish Kuis</span>
            </button>
        @endif

        <div class="hidden 2xl:flex shrink-0 items-center bg-zinc-100/80 border border-zinc-200/80 rounded-lg px-2.5 py-1 gap-2 focus-within:bg-white focus-within:border-zinc-400 transition-all">
            <span class="material-symbols-outlined text-zinc-400 text-[16px]">search</span>
            <input class="w-48 shrink-0 bg-transparent border-none outline-none text-[13px] text-zinc-800 placeholder:text-zinc-400"
                   placeholder="Cari materi atau kuis..."
                   type="search"
                   aria-label="Search">
        </div>

        <div class="hidden 2xl:block h-4 w-px shrink-0 bg-zinc-200"></div>

        <div class="flex shrink-0 items-center gap-2">
            <span id="display-name" class="hidden 2xl:inline whitespace-nowrap text-[13px] font-medium text-zinc-700">{{ $userObj->name ?? 'Admin' }}</span>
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