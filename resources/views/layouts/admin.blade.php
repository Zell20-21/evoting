<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'Super Admin Console | E-Voting Kabupaten Bogor' }}</title>

    <!-- Typography: single sans family for the admin console -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="{{ asset('images/logo-diskominfo.png') }}">

    <!-- Anti-FOUC inline script: read localStorage BEFORE first paint to apply sidebar-collapsed state -->
    <script>
        (function () {
            try {
                var isCollapsed = localStorage.getItem('admin_sidebar_collapsed') === 'true';
                if (isCollapsed) {
                    document.documentElement.classList.add('sidebar-collapsed');
                }
            } catch (e) {}
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        :root {
            --sidebar-expanded-width: 16rem;
            --sidebar-collapsed-width: 5rem;
            --ease-spring: cubic-bezier(0.32, 0.72, 0, 1);
        }

        #admin-sidebar {
            width: var(--sidebar-expanded-width);
            transition: width 220ms cubic-bezier(0.22, 1, 0.36, 1), transform 220ms cubic-bezier(0.22, 1, 0.36, 1);
        }

        #admin-main-wrapper {
            transition: padding-left 220ms cubic-bezier(0.22, 1, 0.36, 1);
        }

        @media (min-width: 1024px) {
            #admin-main-wrapper {
                padding-left: var(--sidebar-expanded-width);
            }

            html.sidebar-collapsed #admin-sidebar {
                width: var(--sidebar-collapsed-width);
            }

            html.sidebar-collapsed #admin-main-wrapper {
                padding-left: var(--sidebar-collapsed-width);
            }

            html.sidebar-collapsed .sidebar-label,
            html.sidebar-collapsed .sidebar-brand-text,
            html.sidebar-collapsed .sidebar-user-details,
            html.sidebar-collapsed .sidebar-section-heading {
                opacity: 0;
                width: 0;
                overflow: hidden;
                white-space: nowrap;
                pointer-events: none;
            }

            html.sidebar-collapsed .sidebar-nav-item {
                justify-content: center;
                padding-left: 0;
                padding-right: 0;
            }

            html.sidebar-collapsed .sidebar-brand-wrapper {
                justify-content: center;
                padding-left: 0;
                padding-right: 0;
            }

            html.sidebar-collapsed .sidebar-user-card {
                justify-content: center;
                padding: 0.5rem;
            }

            html.sidebar-collapsed .sidebar-logout-btn {
                justify-content: center;
                padding-left: 0.5rem;
                padding-right: 0.5rem;
            }

            html.sidebar-collapsed #sidebarToggleIcon {
                transform: rotate(180deg);
            }
        }

        /* Tooltip when sidebar is collapsed on desktop */
        .sidebar-tooltip {
            display: none;
        }

        @media (min-width: 1024px) {
            html.sidebar-collapsed .group:hover .sidebar-tooltip {
                display: block;
            }
        }
    </style>
</head>
<body class="admin-canvas min-h-full font-sans text-console-ink antialiased selection:bg-console-maroon selection:text-white">

    @php
        $navSections = [
            'Menu Utama' => [
                [
                    'label' => 'Dashboard Overview',
                    'route' => 'admin.dashboard',
                    'active' => 'admin.dashboard',
                    'icon' => 'dashboard',
                ],
                [
                    'label' => 'Fase Pemilihan',
                    'route' => 'admin.phases.index',
                    'active' => 'admin.phases.*',
                    'icon' => 'calendar',
                ],
                [
                    'label' => 'Manajemen Kandidat',
                    'route' => 'admin.candidates.index',
                    'active' => 'admin.candidates.*',
                    'icon' => 'users',
                ],
            ],
            'Wilayah & Pemilih' => [
                [
                    'label' => 'Wilayah & TPS',
                    'route' => 'admin.regions.index',
                    'active' => 'admin.regions.*',
                    'icon' => 'map-pin',
                ],
                [
                    'label' => 'DPT & Pemilih',
                    'route' => 'admin.voters.index',
                    'active' => 'admin.voters.*',
                    'icon' => 'identification',
                ],
            ],
            'Tabulasi & Audit' => [
                [
                    'label' => 'Rekapitulasi Suara',
                    'route' => 'admin.tabulation.index',
                    'active' => 'admin.tabulation.*',
                    'icon' => 'chart-bar',
                ],
                [
                    'label' => 'Audit Log',
                    'route' => 'admin.audit-logs.index',
                    'active' => 'admin.audit-logs.*',
                    'icon' => 'document-text',
                ],
            ],
        ];
    @endphp

    <!-- Mobile Backdrop Overlay -->
    <div id="mobileSidebarBackdrop"
         class="fixed inset-0 z-40 hidden bg-slate-950/60 opacity-0 backdrop-blur-sm transition-opacity duration-200 md:hidden lg:hidden"
         aria-hidden="true"></div>

    <!-- ============================ SIDEBAR NAVIGATION ============================ -->
    <aside id="admin-sidebar"
           aria-label="Admin Sidebar"
           class="admin-sidebar-surface fixed inset-y-0 left-0 z-50 flex -translate-x-full flex-col text-slate-200 shadow-2xl md:translate-x-0 lg:translate-x-0">

        <!-- Brand Header -->
        <div class="sidebar-brand-wrapper flex h-16 shrink-0 items-center justify-between border-b border-white/10 px-4">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 overflow-hidden focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-console-gold">
                <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-white p-1.5">
                    <img src="{{ asset('images/logo-diskominfo.png') }}"
                         alt="Logo Kabupaten Bogor"
                         class="size-full object-contain">
                </div>
                <div class="sidebar-brand-text flex flex-col transition-opacity duration-150">
                    <span class="text-[14px] leading-tight font-bold tracking-tight text-white">E-Voting Bogor</span>
                    <span class="mt-0.5 inline-flex items-center gap-1.5 text-[10px] font-semibold tracking-[0.12em] text-console-gold uppercase">
                        <span class="size-1.5 rounded-full bg-console-gold" aria-hidden="true"></span>
                        Super Admin
                    </span>
                </div>
            </a>

            <!-- Mobile Close Button -->
            <button type="button"
                    id="mobileSidebarCloseBtn"
                    aria-label="Tutup menu navigasi"
                    class="inline-flex size-8 items-center justify-center rounded-lg text-slate-400 transition-colors hover:bg-white/10 hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-console-gold lg:hidden">
                <x-admin.icon name="close" class="size-4" />
            </button>
        </div>

        <!-- Navigation Menu -->
        <nav class="flex-1 space-y-5 overflow-x-hidden overflow-y-auto px-3 py-5" aria-label="Menu Utama Super Admin">
            @foreach ($navSections as $heading => $items)
                <div class="space-y-1">
                    <div class="sidebar-section-heading flex items-center gap-2 px-3 pb-1.5">
                        <span class="text-[10px] font-bold tracking-[0.14em] text-slate-400 uppercase">
                            {{ $heading }}
                        </span>
                    </div>

                    @foreach ($items as $item)
                        @php
                            $isActive = request()->routeIs($item['active']);
                        @endphp
                        <a href="{{ route($item['route']) }}"
                           @if ($isActive) aria-current="page" @endif
                           class="sidebar-nav-item group admin-nav-link {{ $isActive ? 'is-active' : '' }}">
                            <x-admin.icon :name="$item['icon']" class="admin-nav-icon size-[18px]" />
                            <span class="sidebar-label truncate transition-opacity duration-150">{{ $item['label'] }}</span>
                            <span class="sidebar-tooltip pointer-events-none absolute left-full z-50 ml-3 rounded-lg border border-white/10 bg-slate-900 px-2.5 py-1.5 text-xs font-semibold whitespace-nowrap text-white shadow-xl">
                                {{ $item['label'] }}
                            </span>
                        </a>
                    @endforeach
                </div>
            @endforeach
        </nav>

        <!-- Authenticated User Profile & Logout Footer -->
        <div class="shrink-0 border-t border-white/10 p-3">
            @php
                $adminUser = auth()->user();
                $adminName = $adminUser?->name ?? 'Super Administrator';
                $adminEmail = $adminUser?->email ?? 'superadmin@bogorkab.go.id';
                $initials = strtoupper(substr($adminName, 0, 2));
            @endphp

            <div class="sidebar-user-card mb-2 flex items-center gap-3 rounded-xl bg-white/5 p-2.5">
                <div class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-console-maroon text-xs font-bold text-white">
                    {{ $initials }}
                </div>
                <div class="sidebar-user-details min-w-0 flex-1 transition-opacity duration-150">
                    <p class="truncate text-[13px] font-semibold text-white">{{ $adminName }}</p>
                    <p class="truncate text-[11px] text-slate-400">{{ $adminEmail }}</p>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.logout') }}" class="w-full">
                @csrf
                <button type="submit"
                        id="adminLogoutBtn"
                        class="sidebar-logout-btn group relative flex h-9 w-full items-center gap-2.5 rounded-lg px-3 text-[12.5px] font-semibold text-slate-300 transition-colors hover:bg-white/10 hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-console-gold">
                    <x-admin.icon name="logout" class="size-4 text-slate-400 transition-colors group-hover:text-white" />
                    <span class="sidebar-label truncate">Keluar Konsol</span>
                    <span class="sidebar-tooltip pointer-events-none absolute left-full z-50 ml-3 rounded-lg bg-slate-900 px-2.5 py-1.5 text-xs font-semibold whitespace-nowrap text-white shadow-xl">
                        Keluar Sesi
                    </span>
                </button>
            </form>
        </div>
    </aside>

    <!-- ============================ MAIN CONTENT WRAPPER ============================ -->
    <div id="admin-main-wrapper" class="flex min-h-screen flex-col">

        <!-- Sticky Top Header Bar -->
        <header class="sticky top-0 z-30 flex h-16 shrink-0 items-center justify-between border-b border-slate-200/90 bg-white/95 px-4 backdrop-blur-md sm:px-6 lg:px-8 shadow-xs">
            <div class="flex items-center gap-3">
                <!-- Mobile Drawer Toggle Button -->
                <button type="button"
                        id="mobileSidebarToggleBtn"
                        aria-label="Buka menu navigasi"
                        aria-controls="admin-sidebar"
                        class="inline-flex size-9 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-700 transition-colors hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 lg:hidden shadow-xs">
                    <x-admin.icon name="menu" class="size-[18px]" />
                </button>

                <!-- Desktop Collapsible Sidebar Toggle Button -->
                <button type="button"
                        id="sidebarToggleBtn"
                        aria-label="Toggle Sidebar Navigation"
                        aria-controls="admin-sidebar"
                        aria-expanded="true"
                        title="Ciutkan / Bentangkan Sidebar"
                        class="hidden size-9 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 transition-colors hover:bg-slate-50 hover:text-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 lg:inline-flex shadow-xs">
                    <span id="sidebarToggleIcon" class="inline-flex transition-transform duration-200">
                        <x-admin.icon name="chevron-double-left" class="size-4" />
                    </span>
                </button>

                <div class="hidden h-5 w-px bg-slate-200 sm:block" aria-hidden="true"></div>

                <!-- Breadcrumb Context -->
                <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-[13px]">
                    <span class="hidden items-center gap-1.5 font-bold text-slate-800 sm:inline-flex">
                        <x-admin.icon name="shield-check" class="size-4 text-brand-600" />
                        Konsol Admin
                    </span>
                    <span class="hidden text-slate-300 sm:inline" aria-hidden="true">/</span>
                    <span class="flex flex-col leading-tight sm:hidden">
                        <span class="text-[10px] font-bold tracking-[0.06em] text-slate-800">Konsol Admin</span>
                        <span class="mt-0.5 text-[9px] font-bold tracking-[0.08em] text-slate-500 uppercase">
                            @yield('breadcrumb', 'RINGKASAN EKSEKUTIF')
                        </span>
                    </span>
                    <span class="hidden items-center text-[11px] font-bold tracking-[0.08em] text-slate-500 uppercase sm:inline-flex">
                        @yield('breadcrumb', 'RINGKASAN EKSEKUTIF')
                    </span>
                </nav>
            </div>

            <!-- Capsule Search Stub (Cork Modern Dark Menu style) -->
            <div class="hidden xl:flex items-center gap-2 rounded-full border border-slate-200 bg-slate-100/90 px-3.5 py-1.5 text-xs text-slate-500 w-72 shadow-2xs">
                <x-admin.icon name="search" class="size-3.5 text-slate-400" />
                <span class="flex-1 truncate text-slate-500">Pencarian cepat...</span>
                <kbd class="rounded border border-slate-300 bg-white px-1.5 py-0.5 text-[10px] font-semibold text-slate-600 shadow-xs">Ctrl + /</kbd>
            </div>

            <!-- Right Header Telemetry & Public Portal Link -->
            <div class="flex items-center gap-3">
                <div class="hidden items-center gap-2 rounded-full border border-emerald-500/20 bg-emerald-50 px-3 py-1 text-[11px] font-bold tracking-[0.04em] text-emerald-800 uppercase md:inline-flex shadow-xs">
                    <span class="relative flex size-2">
                        <span class="absolute inline-flex h-full w-full rounded-full bg-emerald-500 opacity-75 motion-safe:animate-ping"></span>
                        <span class="relative inline-flex size-2 rounded-full bg-emerald-600"></span>
                    </span>
                    Server KPUD aktif
                </div>

                <a href="{{ route('landing') }}"
                   class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-[12.5px] font-semibold text-slate-700 transition-colors hover:border-slate-400 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 shadow-xs">
                    <x-admin.icon name="globe" class="size-3.5 text-brand-600" />
                    <span>Portal Publik</span>
                </a>
            </div>
        </header>

        <!-- Flash Notifications -->
        @if (session('success') || session('error'))
            <div class="mx-auto w-full max-w-7xl px-4 pt-6 sm:px-6 lg:px-8">
                @if (session('success'))
                    <div role="status" class="flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-[13px] font-medium text-emerald-800 shadow-admin-xs">
                        <x-admin.icon name="check-circle" class="size-[18px] text-emerald-600" />
                        <span>{{ session('success') }}</span>
                    </div>
                @endif

                @if (session('error'))
                    <div role="alert" class="flex items-center gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-[13px] font-medium text-rose-800 shadow-admin-xs">
                        <x-admin.icon name="alert" class="size-[18px] text-rose-600" />
                        <span>{{ session('error') }}</span>
                    </div>
                @endif
            </div>
        @endif

        <!-- Main Page Content -->
        <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6 lg:px-8">
            @yield('content')
        </main>

        <!-- Footer -->
        <footer class="mt-auto border-t border-console-border bg-white px-4 py-4 sm:px-6 lg:px-8">
            <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-2 text-xs text-console-label sm:flex-row">
                <p class="font-medium">&copy; {{ date('Y') }} Pemerintah Kabupaten Bogor &bull; Komisi Pemilihan Umum Daerah</p>
                <p class="flex items-center gap-3">
                    <span class="inline-flex items-center gap-1.5 rounded-md border border-emerald-700 bg-emerald-700 px-2 py-0.5 text-[11px] font-semibold text-white">
                        <x-admin.icon name="lock" class="size-3 text-emerald-200" />
                        AES-256 / Bcrypt
                    </span>
                    <span class="text-console-label">Konsol Eksekutif v2.0</span>
                </p>
            </div>
        </footer>
    </div>

    <!-- Sidebar Toggle & Drawer Controller -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const toggleBtn = document.getElementById('sidebarToggleBtn');
            const mobileToggleBtn = document.getElementById('mobileSidebarToggleBtn');
            const mobileCloseBtn = document.getElementById('mobileSidebarCloseBtn');
            const mobileBackdrop = document.getElementById('mobileSidebarBackdrop');
            const sidebar = document.getElementById('admin-sidebar');

            if (toggleBtn) {
                toggleBtn.setAttribute(
                    'aria-expanded',
                    (!document.documentElement.classList.contains('sidebar-collapsed')).toString()
                );

                toggleBtn.addEventListener('click', function () {
                    const isCollapsed = document.documentElement.classList.toggle('sidebar-collapsed');
                    try {
                        localStorage.setItem('admin_sidebar_collapsed', isCollapsed ? 'true' : 'false');
                    } catch (e) {}
                    toggleBtn.setAttribute('aria-expanded', (!isCollapsed).toString());
                });
            }

            function setMobileSidebar(open) {
                if (!sidebar || !mobileBackdrop) return;

                if (open) {
                    sidebar.classList.remove('-translate-x-full');
                    mobileBackdrop.classList.remove('hidden');
                    void mobileBackdrop.offsetWidth;
                    mobileBackdrop.classList.add('opacity-100');
                    mobileBackdrop.classList.remove('opacity-0');
                } else {
                    sidebar.classList.add('-translate-x-full');
                    mobileBackdrop.classList.remove('opacity-100');
                    mobileBackdrop.classList.add('opacity-0');
                    setTimeout(function () {
                        mobileBackdrop.classList.add('hidden');
                    }, 200);
                }
            }

            if (mobileToggleBtn) {
                mobileToggleBtn.addEventListener('click', function () {
                    setMobileSidebar(true);
                });
            }

            if (mobileCloseBtn) {
                mobileCloseBtn.addEventListener('click', function () {
                    setMobileSidebar(false);
                });
            }

            if (mobileBackdrop) {
                mobileBackdrop.addEventListener('click', function () {
                    setMobileSidebar(false);
                });
            }

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') {
                    setMobileSidebar(false);
                }
            });
        });
    </script>
</body>
</html>
