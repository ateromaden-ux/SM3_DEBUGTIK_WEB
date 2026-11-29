<!DOCTYPE html>
<html lang="id" class="antialiased">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <meta name="csrf-token" content="{{ csrf_token() }}"/>
    <script>
        if (localStorage.getItem('debugtik_sidebar_collapsed') === 'true') {
            document.documentElement.dataset.sidebarCollapsed = 'true';
        }
    </script>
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
        ::-webkit-scrollbar { width: 4px; height: 4px; }
        ::-webkit-scrollbar-thumb { background: #d4d4d8; border-radius: 9999px; }
        ::-webkit-scrollbar-track { background: transparent; }

        .soal-item.active { border-left: 3px solid #2563eb; background-color: #f4f4f5; }
        .soal-item button:hover { background-color: #fef2f2; color: #dc2626; }
        input:focus, textarea:focus { border-color: #18181b; }
        html[data-sidebar-collapsed="true"] #app-sidebar { width: 72px !important; }
        html[data-sidebar-collapsed="true"] #app-header { left: 72px !important; }
        html[data-sidebar-collapsed="true"] #main-shell { padding-left: 72px !important; }
        html[data-sidebar-collapsed="true"] .sidebar-label,
        html[data-sidebar-collapsed="true"] .sidebar-section-label,
        html[data-sidebar-collapsed="true"] .sidebar-dropdown-panel {
            opacity: 0 !important;
            width: 0 !important;
            overflow: hidden !important;
            pointer-events: none !important;
        }
        html[data-sidebar-collapsed="true"] #sidebar-collapse-icon { transform: rotate(180deg); }
    </style>
    <script src="https://cdn.tailwindcss.com"></script>
    @include('layouts.partials.tailwind-config')
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link rel="stylesheet" href="{{ asset('css/mobile-navigation.css') }}">
    <title>Kelola Soal Kuis — {{ $judulKuis }}</title>
</head>
<body data-mobile-page="quiz-editor" class="bg-[#fafafa] font-body-md text-body-md text-zinc-900 h-screen overflow-hidden">

{{-- ── Sidebar ── --}}
@include('kuis.partials.sidebar')
<button type="button"
        class="mobile-nav-backdrop"
        data-mobile-nav-close
        aria-label="Tutup menu navigasi"
        tabindex="-1"></button>

{{-- ── Konten utama ── --}}
<div id="main-shell" data-mobile-shell class="pl-64 pt-14 h-screen flex flex-col min-w-0 overflow-hidden transition-[padding] duration-300">

    {{-- Header --}}
    @include('kuis.partials.header')

    {{-- Body: panel kiri + panel kanan --}}
    <div class="flex-1 flex overflow-hidden">

        {{-- Panel Kiri: pengaturan + daftar soal --}}
        <div class="w-80 shrink-0 border-r border-zinc-200/80 flex flex-col bg-white overflow-hidden">
            @include('kuis.partials.panel-settings')
            @include('kuis.partials.panel-soal-list')
        </div>

        {{-- Panel Kanan: editor soal --}}
        <div class="flex-1 flex flex-col overflow-hidden bg-[#fafafa]">
            @include('kuis.partials.soal-editor')
        </div>
    </div>
</div>

{{-- Toast notification --}}
<div id="toast" class="fixed bottom-6 right-6 z-[200] hidden items-center gap-2 px-4 py-3 rounded-xl shadow-lg font-body-sm text-body-sm font-medium transition-all"></div>

{{-- Modal Simulasi (Livewire kuis-player) --}}
<div id="modal-simulasi" class="hidden fixed inset-0 z-[100] bg-black/80 flex items-center justify-center p-4">
    <div class="relative w-full max-w-lg h-[85vh] bg-indigo-900 rounded-3xl overflow-hidden shadow-2xl flex flex-col">
        <button onclick="tutupSimulasi()" class="absolute top-4 right-4 text-white z-50 bg-black/50 p-2 rounded-full hover:bg-black">
            <span class="material-symbols-outlined text-white">close</span>
        </button>
        <div class="w-full h-full overflow-y-auto">
            <livewire:kuis-player :materi="$settings->materi" />
        </div>
    </div>
</div>

{{-- Data dari server untuk dipakai JavaScript --}}
<script>
    const CSRF             = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const KUIS_SETTINGS_ID = {{ $settings->id }};
    const MATERI_ID_PAGE   = {{ $settings->id }};
    let isKuisPublished = {{ $settings && $settings->isPublished() ? 'true' : 'false' }};

    let soalData = @json($soalList->keyBy('id'));
</script>

<script src="{{ asset('js/app.js') }}"></script>
<script src="{{ asset('js/pages/kuis-editor.js') }}"></script>
<script defer src="{{ asset('js/mobile-navigation.js') }}"></script>

<script>
    window.toggleSidebar = function () {
        const root = document.documentElement;
        const nextState = root.dataset.sidebarCollapsed !== 'true';
        root.dataset.sidebarCollapsed = nextState ? 'true' : 'false';
        localStorage.setItem('debugtik_sidebar_collapsed', nextState ? 'true' : 'false');
    };

    function bukaSimulasi() {
        document.getElementById('modal-simulasi').classList.remove('hidden');
    }
    function tutupSimulasi() {
        document.getElementById('modal-simulasi').classList.add('hidden');
        window.location.reload();
    }

    @if($settings && $settings->isPublished())
    (function () {
        if (typeof _updatePublishUI === 'function') {
            _updatePublishUI('published');
        }
    })();
    @endif
</script>

</body>
</html>