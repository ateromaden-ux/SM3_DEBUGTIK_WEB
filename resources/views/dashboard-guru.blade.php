<!DOCTYPE html>
<html lang="id" class="antialiased">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <meta name="shell-type" content="web_dashboard"/>
    <meta name="csrf-token" content="{{ csrf_token() }}"/>

    {{-- Restore state sidebar sebelum render pertama agar tidak berkedip --}}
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
            main > :first-child { margin-top: 0 !important; }
            main > :last-child { margin-bottom: 0 !important; }
        }

        /* Biarkan #nav-sliding-pill yang menjadi background aktif */
        aside nav a[data-tab].bg-primary-container,
        aside nav a[data-tab].bg-primary,
        aside nav a[data-tab].active {
            background-color: transparent !important;
            color: #09090b !important;
            font-weight: 600 !important;
            box-shadow: none !important;
        }
        aside nav a[data-tab].bg-primary-container .material-symbols-outlined,
        aside nav a[data-tab].bg-primary .material-symbols-outlined,
        aside nav a[data-tab].active .material-symbols-outlined {
            color: #2563eb !important;
        }

        /* State Sidebar Collapsed (Mini Icon Mode 72px) */
        html[data-sidebar-collapsed="true"] #app-sidebar {
            width: 72px !important;
        }
        html[data-sidebar-collapsed="true"] #app-header {
            left: 72px !important;
        }
        html[data-sidebar-collapsed="true"] #main-shell {
            padding-left: 72px !important;
        }
        html[data-sidebar-collapsed="true"] .sidebar-label,
        html[data-sidebar-collapsed="true"] .sidebar-section-label,
        html[data-sidebar-collapsed="true"] .sidebar-dropdown-panel {
            opacity: 0 !important;
            width: 0 !important;
            overflow: hidden !important;
            pointer-events: none !important;
        }
        html[data-sidebar-collapsed="true"] #sidebar-collapse-icon {
            transform: rotate(180deg);
        }
html[data-sidebar-collapsed="true"] #sidebar-brand-bar {
            justify-content: center !important;
            padding-left: 0 !important;
            padding-right: 0 !important;
        }
        html[data-sidebar-collapsed="true"] .sidebar-brand-logo {
            width: 0 !important;
            opacity: 0 !important;
        }
        html[data-sidebar-collapsed="true"] #sidebar-footer-row {
            justify-content: center !important;
            padding-left: 0 !important;
            padding-right: 0 !important;
        }

        /* Motion transisi konten tab */
        @keyframes tabFadeSlide {
            from {
                opacity: 0;
                transform: translateY(6px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        .view-section.tab-animate-in {
            animation: tabFadeSlide 0.24s cubic-bezier(0.22, 1, 0.36, 1) forwards;
        }

        ::-webkit-scrollbar { width: 5px; height: 5px; }
        ::-webkit-scrollbar-thumb { background: #d4d4d8; border-radius: 9999px; }
        ::-webkit-scrollbar-track { background: transparent; }
    </style>

    <script src="https://cdn.tailwindcss.com"></script>
    @include('layouts.partials.tailwind-config')
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link rel="stylesheet" href="{{ asset('css/mobile-navigation.css') }}">
    <title>Dasbor Guru - DebugTIK</title>
</head>
<body data-mobile-page="dashboard" class="bg-[#fafafa] font-body-md text-body-md text-zinc-900 selection:bg-blue-100 selection:text-blue-900">

    {{-- Sidebar --}}
    @include('dashboard.partials.sidebar')
    <button type="button"
            class="mobile-nav-backdrop"
            data-mobile-nav-close
            aria-label="Tutup menu navigasi"
            tabindex="-1"></button>

    <div id="main-shell" data-mobile-shell class="pl-64 min-w-0 min-h-screen flex flex-col transition-[padding] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)]">
        {{-- Header --}}
        @include('dashboard.partials.header')

        {{-- Konten Tab --}}
        <main data-mobile-content class="w-full flex-1 pt-20 pb-10 px-6 lg:px-8 max-w-[1360px] mx-auto">
            @include('dashboard.tabs.tab-dashboard')
            @include('dashboard.tabs.tab-kelola-materi')
            @include('dashboard.tabs.tab-rekap')
            @include('dashboard.tabs.tab-pengaturan')
        </main>
    </div>

    {{-- Modals --}}
    @include('dashboard.modals.modal-materi')
    @include('dashboard.modals.modal-lab')
    @include('dashboard.modals.modal-file-viewer')

    {{-- JavaScript --}}
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite('resources/js/docx-preview.js')
    @endif
    <script src="{{ asset('js/app.js') }}"></script>
    <script src="{{ asset('js/pages/dashboard.js') }}"></script>
    <script defer src="{{ asset('js/mobile-navigation.js') }}"></script>

    {{-- Motion Controller: Collapsible Sidebar + Sliding Pill + Drag/Swipe Menu --}}
    <script>
        (function () {
            const nav = document.getElementById('sidebar-nav');
            const pill = document.getElementById('nav-sliding-pill');
            const headerLabel = document.getElementById('header-active-tab');

            function movePillToElement(el, instant = false) {
                if (!nav || !pill || !el) return;
                const navRect = nav.getBoundingClientRect();
                const elRect = el.getBoundingClientRect();
                const top = elRect.top - navRect.top;

                if (instant) {
                    pill.style.transition = 'none';
                } else {
                    pill.style.transition = 'all 0.3s cubic-bezier(0.22, 1, 0.36, 1)';
                }

                pill.style.top = `${top}px`;
                pill.style.height = `${elRect.height}px`;
                pill.style.opacity = '1';

                if (instant) {
                    pill.offsetHeight; // force reflow
                    pill.style.transition = '';
                }
            }

            function syncActivePill(instant = false) {
                const activeLink = document.querySelector('#sidebar-nav a[data-tab].bg-primary-container, #sidebar-nav a[data-tab].active');
                if (activeLink) {
                    movePillToElement(activeLink, instant);
                    if (headerLabel && activeLink.dataset.label) {
                        headerLabel.textContent = activeLink.dataset.label;
                    }
                }
            }

            // Wrap switchTab bawaan dashboard.js agar otomatis menggerakkan pill & animasi konten
            if (typeof window.switchTab === 'function') {
                const originalSwitchTab = window.switchTab;
                window.switchTab = function (tabName) {
                    originalSwitchTab(tabName);
                    syncActivePill(false);

                    const viewId = tabName === 'kelola-materi' ? 'view-kelola-materi' : `view-${tabName}`;
                    const section = document.getElementById(viewId);
                    if (section) {
                        section.classList.remove('tab-animate-in');
                        void section.offsetWidth;
                        section.classList.add('tab-animate-in');
                    }
                };
            }

            // Toggle Open / Close Sidebar
            window.toggleSidebar = function () {
                const root = document.documentElement;
                const nextState = root.dataset.sidebarCollapsed !== 'true';
                root.dataset.sidebarCollapsed = nextState ? 'true' : 'false';
                localStorage.setItem('debugtik_sidebar_collapsed', nextState ? 'true' : 'false');
                setTimeout(() => syncActivePill(true), 310);
            };

            // Gestur Drag / Swipe Vertikal pada Menu Sidebar
            if (nav && pill) {
                let isPointerDown = false;
                let isDragging = false;
                let startY = 0;
                let hoveredTabItem = null;

                const tabItems = () => Array.from(nav.querySelectorAll('a[data-tab]'));

                nav.addEventListener('pointerdown', (e) => {
                    if (e.pointerType === 'touch') return;
                    if (e.button !== 0 && e.pointerType === 'mouse') return;
                    isPointerDown = true;
                    isDragging = false;
                    startY = e.clientY;
                    hoveredTabItem = null;
                });

                window.addEventListener('pointermove', (e) => {
                    if (!isPointerDown) return;
                    const deltaY = Math.abs(e.clientY - startY);

                    if (!isDragging && deltaY > 6) {
                        isDragging = true;
                        pill.style.transition = 'transform 0.08s ease-out';
                        pill.style.transform = 'scale(0.98)';
                    }

                    if (!isDragging) return;

                    const navRect = nav.getBoundingClientRect();
                    const pillH = pill.offsetHeight || 36;
                    const clampedTop = Math.max(0, Math.min(navRect.height - pillH, e.clientY - navRect.top - pillH / 2));
                    pill.style.top = `${clampedTop}px`;

                    // Cari item tab terdekat dari posisi kursor/jari
                    const items = tabItems();
                    let closest = null;
                    let minDist = Infinity;
                    items.forEach((item) => {
                        const r = item.getBoundingClientRect();
                        const centerY = r.top + r.height / 2;
                        const dist = Math.abs(e.clientY - centerY);
                        if (dist < minDist) {
                            minDist = dist;
                            closest = item;
                        }
                    });
                    hoveredTabItem = closest;
                });

                window.addEventListener('pointerup', () => {
                    if (!isPointerDown) return;
                    isPointerDown = false;
                    pill.style.transform = 'scale(1)';

                    if (isDragging) {
                        if (hoveredTabItem && hoveredTabItem.dataset.tab) {
                            window.switchTab(hoveredTabItem.dataset.tab);
                        } else {
                            syncActivePill(false);
                        }
                        // Cegah klik bawaan terpicu setelah selesai menggeser
                        setTimeout(() => { isDragging = false; }, 50);
                    }
                });

                nav.addEventListener('click', (e) => {
                    if (isDragging) {
                        e.preventDefault();
                        e.stopPropagation();
                    }
                }, true);

                // Ikuti perubahan tinggi nav (misal saat dropdown Kelola Kuis dibuka/tutup)
                new ResizeObserver(() => {
                    if (!isDragging) syncActivePill(false);
                }).observe(nav);
            }

            // Posisikan pill saat halaman pertama kali dimuat
            requestAnimationFrame(() => syncActivePill(true));
        })();
    </script>
</body>
</html>