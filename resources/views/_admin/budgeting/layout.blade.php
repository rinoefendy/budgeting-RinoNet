<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageTitle ?? 'Budgeting' }} | RINO.NET Budgeting</title>
    <meta name="theme-color" content="#052659">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="icon" type="image/png" sizes="96x96" href="/favicon/favicon-96x96.png?v=1">
    <link rel="apple-touch-icon" sizes="180x180" href="/favicon/apple-touch-icon.png?v=1">
    <link rel="manifest" href="/favicon/site.webmanifest?v=1">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script>
        (function () {
            const saved = localStorage.getItem('rinonet_theme');
            if (saved === 'dark') document.documentElement.classList.add('dark');
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{-- Modern Web Guidance: Speculation Rules for instant 0ms-feel menu switches on internal GET routes --}}
    <script type="speculationrules">
    {
        "prerender": [{
            "where": {
                "and": [
                    { "href_matches": "/admin/*" },
                    { "not": { "href_matches": "/admin/settings/backup*" } },
                    { "not": { "href_matches": "/logout*" } }
                ]
            },
            "eagerness": "moderate"
        }],
        "prefetch": [{
            "where": {
                "and": [
                    { "href_matches": "/admin/*" },
                    { "not": { "href_matches": "/admin/settings/backup*" } }
                ]
            },
            "eagerness": "conservative"
        }]
    }
    </script>
</head>
<body class="min-h-full rn-canvas text-slate-900 dark:text-slate-100 antialiased overflow-x-clip">
    @include('partials.impersonation_guard')
    {{-- Subtle 2px top navigation progress bar (Antislop R-27 loading feedback) --}}
    <div id="rn-nav-progress" aria-hidden="true" class="fixed top-0 left-0 h-[2.5px] w-0 bg-[#5483B3] dark:bg-[#C1E8FF] z-[9999] transition-all duration-300 pointer-events-none opacity-0"></div>
    @php
        $user = auth()->user();
        $isSuperAdmin = $user && (int) $user->access_type === \App\Constants\UserConst::SUPERADMIN;
        $activeMonth = $month ?? ($data['month'] ?? ($globalActiveMonth ?? now()->format('Y-m')));
        $monthCarbon = \Carbon\Carbon::createFromFormat('Y-m-d', $activeMonth.'-01');
        $prevMonthVal = $monthCarbon->copy()->subMonth()->format('Y-m');
        $nextMonthVal = $monthCarbon->copy()->addMonth()->format('Y-m');

        // 4 Clean Core Menus (Opsi 1: Ringkasan+Perbandingan, Riwayat+Kas+Pengeluaran, Anggaran, Pengaturan+Pengguna)
        $menuGroups = [
            [
                'heading' => 'Menu Utama',
                'items' => [
                    ['route' => 'admin.dashboard', 'match' => ['admin.dashboard', 'admin.comparison.*'], 'label' => 'Dasbor', 'icon' => 'dashboard'],
                    ['route' => 'admin.history.index', 'match' => ['admin.history.*', 'admin.cash.*', 'admin.expenses.*'], 'label' => 'Riwayat', 'icon' => 'history'],
                    ['route' => 'admin.budgets.index', 'match' => ['admin.budgets.*'], 'label' => 'Anggaran', 'icon' => 'budget', 'dot' => !empty($budgetHasOverBudget)],
                    ['route' => 'admin.settings.index', 'match' => ['admin.settings.*', 'admin.users.*'], 'label' => 'Pengaturan', 'icon' => 'settings'],
                ],
            ],
        ];

        $mobileBottomItems = [
            ['route' => 'admin.dashboard', 'match' => ['admin.dashboard', 'admin.comparison.*'], 'label' => 'Dasbor'],
            ['route' => 'admin.history.index', 'match' => ['admin.history.*', 'admin.cash.*', 'admin.expenses.*'], 'label' => 'Riwayat'],
            ['route' => 'admin.budgets.index', 'match' => ['admin.budgets.*'], 'label' => 'Anggaran', 'dot' => !empty($budgetHasOverBudget)],
            ['route' => 'admin.settings.index', 'match' => ['admin.settings.*', 'admin.users.*'], 'label' => 'Pengaturan'],
        ];

        $showGlobalMonth = !request()->routeIs('admin.comparison.*', 'admin.users.*');
    @endphp

    <div class="min-h-dvh flex">
        {{-- Mobile Sidebar Backdrop --}}
        <div id="mobile-sidebar-backdrop" class="fixed inset-0 z-40 bg-[#021024]/70 backdrop-blur-xs hidden lg:hidden" onclick="toggleMobileSidebar(false)" aria-hidden="true"></div>

        {{-- DEEP NAVY SIDEBAR (#052659 -> #021024) --}}
        <aside id="app-sidebar" aria-label="Navigasi utama" class="rn-sidebar fixed inset-y-0 left-0 z-50 w-64 text-white flex flex-col transform -translate-x-full lg:translate-x-0 transition-transform duration-200">
            {{-- Brand + User Profile Block (Reference Image 1) --}}
            <div class="px-5 pt-5 pb-4 border-b border-white/10">
                <div class="flex items-center justify-between gap-2">
                    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 min-w-0">
                        <img src="{{ asset('images/rinonet-logo.png') }}" alt="Logo RINO.NET" width="42" height="42" class="w-10 h-10 rounded-xl object-cover bg-[#021024] ring-2 ring-[#C1E8FF]/40 shrink-0">
                        <div class="min-w-0">
                            <div class="text-base font-extrabold tracking-tight text-white leading-none">RINO.NET</div>
                            <div class="text-[11px] font-medium text-[#C1E8FF] mt-1 truncate">{{ $user->name ?? 'RinoEfendy' }} · {{ $isSuperAdmin ? 'Super Admin' : 'Admin' }}</div>
                        </div>
                    </a>
                    <button type="button" class="lg:hidden inline-flex items-center justify-center w-11 h-11 rounded-lg text-[#C1E8FF] hover:bg-white/10" onclick="toggleMobileSidebar(false)" aria-label="Tutup menu">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>

            {{-- Grouped Navigation with Curved Active Notch --}}
            <nav class="flex-1 overflow-y-auto overflow-x-hidden py-4 px-3 space-y-5">
                @foreach ($menuGroups as $group)
                    <div>
                        <div class="px-3 mb-1.5 text-[11px] font-bold uppercase tracking-wider text-[#7DA0CA]">
                            {{ $group['heading'] }}
                        </div>
                        <div class="space-y-1">
                            @foreach ($group['items'] as $item)
                                @php $active = request()->routeIs($item['match']); @endphp
                                <a href="{{ route($item['route']) }}"
                                   @if($active) aria-current="page" @endif
                                   class="rn-nav-link flex items-center justify-between gap-3 px-3.5 min-h-[44px] rounded-xl text-sm font-semibold {{ $active ? 'rn-nav-link-active font-bold' : 'text-white/85 hover:bg-white/10 hover:text-white' }}">
                                    <span class="flex items-center gap-3 min-w-0">
                                        @if ($item['icon'] === 'dashboard')
                                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13h8V3H3v10zm10 8h8V11h-8v10zM3 21h8v-6H3v6zm10-10h8V3h-8v8z"/></svg>
                                        @elseif ($item['icon'] === 'history')
                                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        @elseif ($item['icon'] === 'budget')
                                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z"/><path stroke-linecap="round" stroke-linejoin="round" d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z"/></svg>
                                        @else
                                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                        @endif
                                        <span class="truncate">{{ $item['label'] }}</span>
                                    </span>
                                    @if (!empty($item['dot']))
                                        <span class="w-2.5 h-2.5 rounded-full bg-rose-500 ring-2 ring-white/40 shrink-0" title="Ada kategori periode berjalan melebihi anggaran" aria-label="Ada kategori melebihi anggaran"></span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </nav>

            {{-- Sidebar Footer Logout --}}
            <div class="p-3 border-t border-white/10">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full flex items-center gap-3 px-3.5 min-h-[44px] rounded-xl text-sm font-semibold text-[#C1E8FF] hover:bg-white/10 transition-colors">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </aside>

        {{-- MAIN WORKSPACE COLUMN --}}
        <div class="flex-1 flex flex-col min-w-0 lg:pl-64">
            {{-- Floating Glass Top Bar (Compact 2-row on Mobile: Controls + 4 Nav Tabs in Header) --}}
            <div class="sticky top-0 z-30 px-2.5 sm:px-5 pt-2.5 sm:pt-3">
                <header class="rn-glass-bar rounded-2xl px-3 sm:px-5 py-2 space-y-2">
                    {{-- Row 1: Menu/Title + Compact Month Switcher + Utilities --}}
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <button type="button" onclick="toggleMobileSidebar(true)" class="lg:hidden btn-rn-glass inline-flex items-center gap-1 min-h-[40px] px-2.5 rounded-xl text-xs font-bold shrink-0" aria-label="Buka menu navigasi">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                                <span class="hidden xs:inline">Menu</span>
                            </button>
                            <div class="hidden lg:block min-w-0">
                                <div class="text-xs font-semibold text-[#5483B3] dark:text-[#C1E8FF] truncate">Halo, {{ $user->name ?? 'RinoEfendy' }}</div>
                                <div class="text-sm font-extrabold text-[#052659] dark:text-white truncate">{{ $pageTitle ?? 'Dasbor Laporan' }}</div>
                            </div>
                        </div>

                        <div class="flex items-center gap-1.5 sm:gap-2">
                            @if ($showGlobalMonth)
                                <div class="flex items-center gap-0.5 bg-white/80 dark:bg-[#021024]/60 p-0.5 rounded-xl border border-[#7DA0CA]/40">
                                    <a href="{{ request()->fullUrlWithQuery(['month' => $prevMonthVal]) }}" class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-[#052659] dark:text-[#C1E8FF] hover:bg-[#C1E8FF]/40 font-bold text-xs" aria-label="Bulan sebelumnya">&#8592;</a>
                                    <form method="GET" action="{{ url()->current() }}" class="inline-flex items-center">
                                        @foreach (request()->except('month') as $k => $v)
                                            @if (!is_array($v))
                                                <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                                            @endif
                                        @endforeach
                                        <label for="global-month-picker" class="sr-only">Pilih Bulan Aktif</label>
                                        <input id="global-month-picker" type="month" name="month" value="{{ $activeMonth }}" onchange="this.form.submit()" class="rounded-lg px-1.5 py-0.5 !min-h-[32px] !border-0 bg-transparent text-xs font-extrabold text-[#052659] dark:text-[#C1E8FF] max-w-[132px]">
                                    </form>
                                    <a href="{{ request()->fullUrlWithQuery(['month' => $nextMonthVal]) }}" class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-[#052659] dark:text-[#C1E8FF] hover:bg-[#C1E8FF]/40 font-bold text-xs" aria-label="Bulan berikutnya">&#8594;</a>
                                </div>
                            @endif

                            {{-- Desktop Quick Buttons --}}
                            <button type="button" onclick="openGlobalCashDialog()" class="hidden md:inline-flex btn-rn-glass items-center gap-1.5 min-h-[40px] px-3 rounded-xl text-xs font-bold" title="Catat Kas Harian (K)">
                                <span>+ Kas</span>
                                <kbd class="hidden xl:inline px-1.5 py-0.5 text-[10px] rounded bg-[#C1E8FF]/60 dark:bg-white/10">K</kbd>
                            </button>
                            <button type="button" onclick="openGlobalExpenseDialog()" class="hidden md:inline-flex btn-rn-primary items-center gap-1.5 min-h-[40px] px-3 rounded-xl text-xs font-bold" title="Catat Pengeluaran (E)">
                                <span>+ Keluar</span>
                                <kbd class="hidden xl:inline px-1.5 py-0.5 text-[10px] rounded bg-white/20">E</kbd>
                            </button>

                            <button type="button" onclick="toggleRinoTheme()" class="btn-rn-glass inline-flex items-center justify-center w-10 h-10 rounded-xl shrink-0" aria-label="Ganti tema">
                                <svg class="w-4 h-4 block dark:hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
                                <svg class="w-4 h-4 hidden dark:block" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                            </button>

                            <div class="relative">
                                <button type="button" id="notif-bell-btn" onclick="toggleNotifPanel()" aria-expanded="false" aria-controls="notif-panel" aria-label="Notifikasi anggaran" class="btn-rn-glass relative inline-flex items-center justify-center w-10 h-10 rounded-xl shrink-0">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                                    @if (($headerUnreadCount ?? 0) > 0)
                                        <span class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-rose-600 text-white text-[10px] font-bold flex items-center justify-center num">{{ $headerUnreadCount }}</span>
                                    @endif
                                </button>

                                <div id="notif-panel" class="hidden absolute right-0 mt-2 w-80 sm:w-96 rn-glass-panel rounded-2xl overflow-hidden z-50">
                                    <div class="px-4 py-3 border-b border-slate-200 dark:border-white/10 flex items-center justify-between">
                                        <span class="text-sm font-bold text-[#052659] dark:text-white">Peringatan Anggaran</span>
                                        @if (($headerUnreadCount ?? 0) > 0)
                                            <form method="POST" action="{{ route('admin.notifications.read_all') }}">
                                                @csrf
                                                <button type="submit" class="text-xs font-semibold text-[#5483B3] dark:text-[#C1E8FF] hover:underline">Tandai semua dibaca</button>
                                            </form>
                                        @endif
                                    </div>
                                    <div class="max-h-96 overflow-y-auto divide-y divide-slate-100 dark:divide-white/10">
                                        @forelse ($headerNotifications ?? [] as $notif)
                                            @php
                                                $notifMonth = sprintf('%04d-%02d', $notif->year, $notif->month);
                                                $isCritical = $notif->level === 'critical';
                                            @endphp
                                            <form method="POST" action="{{ route('admin.notifications.read', $notif->id) }}">
                                                @csrf
                                                <input type="hidden" name="month" value="{{ $notifMonth }}">
                                                <input type="hidden" name="period" value="{{ $notif->period_key }}">
                                                <input type="hidden" name="category_id" value="{{ $notif->category_id }}">
                                                <button type="submit" class="w-full text-left px-4 py-3 hover:bg-[#EBF4FC]/70 dark:hover:bg-white/10 transition-colors flex items-start gap-3 {{ $notif->is_read ? 'opacity-70' : '' }}">
                                                    <span class="mt-1 w-2.5 h-2.5 rounded-full shrink-0 {{ $isCritical ? 'bg-rose-600' : 'bg-amber-500' }}"></span>
                                                    <div class="min-w-0 flex-1">
                                                        <div class="text-xs font-semibold {{ $isCritical ? 'text-rose-700 dark:text-rose-300' : 'text-amber-700 dark:text-amber-300' }}">
                                                            {{ $isCritical ? 'Kritis (> 100%)' : 'Peringatan (>= 80%)' }}
                                                        </div>
                                                        <p class="text-sm text-slate-800 dark:text-slate-100 mt-0.5 leading-snug">{{ $notif->message }}</p>
                                                        <div class="text-xs text-slate-500 dark:text-[#C1E8FF]/70 mt-1">
                                                            Periode {{ $notif->period_key }} ({{ $notifMonth }}) · {{ \Carbon\Carbon::parse($notif->notified_at)->diffForHumans() }}
                                                        </div>
                                                    </div>
                                                </button>
                                            </form>
                                        @empty
                                            <div class="px-4 py-8 text-center text-sm text-slate-500 dark:text-[#C1E8FF]/70">
                                                Belum ada peringatan anggaran dalam 14 hari terakhir.
                                            </div>
                                        @endforelse
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Row 2 (Mobile/Tablet < lg): 4 Main Menu Tabs moved from Bottom Bar into Header --}}
                    <nav aria-label="Navigasi utama mobile" class="lg:hidden grid grid-cols-4 gap-1 pt-1.5 border-t border-[#7DA0CA]/25">
                        @foreach ($mobileBottomItems as $item)
                            @php $active = request()->routeIs($item['match']); @endphp
                            <a href="{{ route($item['route']) }}"
                               @if($active) aria-current="page" @endif
                               class="relative flex items-center justify-center min-h-[38px] px-1.5 rounded-xl text-xs font-bold transition-colors {{ $active ? 'bg-[#052659] text-white dark:bg-[#5483B3] dark:text-[#021024] shadow-sm' : 'text-[#052659] dark:text-[#C1E8FF] hover:bg-[#C1E8FF]/40 dark:hover:bg-white/10' }}">
                                <span>{{ $item['label'] }}</span>
                                @if (!empty($item['dot']))
                                    <span class="absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-rose-500"></span>
                                @endif
                            </a>
                        @endforeach
                    </nav>
                </header>
            </div>

            {{-- Main Content Area with Safe Bottom Padding for Mobile --}}
            <main class="flex-1 px-3 sm:px-5 pt-4 rn-mobile-safe-pad max-w-[1440px] w-full mx-auto">
                @if (session('success'))
                    <div role="status" class="mb-4 px-4 py-3 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 text-sm font-medium flex items-center justify-between gap-3">
                        <span>{{ session('success') }}</span>
                        <button type="button" onclick="this.parentElement.remove()" class="text-emerald-700 dark:text-emerald-300 font-bold px-2" aria-label="Tutup pesan">&times;</button>
                    </div>
                @endif

                @if (session('error'))
                    <div role="alert" class="mb-4 px-4 py-3 rounded-xl bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200 text-sm font-medium flex items-center justify-between gap-3">
                        <span>{{ session('error') }}</span>
                        <button type="button" onclick="this.parentElement.remove()" class="text-rose-700 dark:text-rose-300 font-bold px-2" aria-label="Tutup pesan">&times;</button>
                    </div>
                @endif

                @if ($errors->any())
                    <div role="alert" class="mb-4 px-4 py-3 rounded-xl bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200 text-sm">
                        <div class="font-bold mb-1">Periksa kembali input Anda:</div>
                        <ul class="list-disc pl-5 space-y-0.5">
                            @foreach ($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    {{-- GLOBAL NATIVE DIALOG 1: Catat / Ubah Kas Harian (Compact 2-Column Glass Style) --}}
    <dialog id="global-cash-dialog" class="rn-dialog" aria-labelledby="gcash-title">
        <div class="rn-glass-panel rounded-2xl max-h-[92vh] overflow-y-auto">
            <div class="px-4 sm:px-5 py-3 border-b border-slate-200/70 dark:border-white/10 flex items-center justify-between">
                <h2 id="gcash-title" class="text-base font-extrabold text-[#052659] dark:text-white">Catat Kas Harian</h2>
                <button type="button" onclick="document.getElementById('global-cash-dialog').close()" class="w-9 h-9 rounded-lg text-slate-500 dark:text-[#C1E8FF] hover:bg-slate-100/70 dark:hover:bg-white/10 text-xl" aria-label="Tutup">&times;</button>
            </div>

            <form id="gcash-form" method="POST" action="{{ route('admin.cash.store') }}" class="p-4 sm:p-5 space-y-3.5">
                @csrf
                <input type="hidden" name="from_global" value="1">
                <input type="hidden" name="save_and_reset" id="gcash-save-reset" value="0">

                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label for="gc-date" class="text-xs font-bold text-[#052659] dark:text-[#C1E8FF]">Tanggal Kas</label>
                    <input id="gc-date" name="report_date" type="date" required value="{{ now()->toDateString() }}" onchange="fetchGlobalCashByDate(this.value)" class="rounded-xl px-2.5 py-1.5 bg-white/90 dark:bg-[#021024]/80 text-sm">
                </div>
                <div id="gc-existing-notice" class="hidden text-xs font-medium text-amber-800 dark:text-amber-300 bg-amber-50 dark:bg-amber-950/50 border border-amber-200 dark:border-amber-800 rounded-xl px-3 py-2">
                    Laporan tanggal ini sudah ada. Menyimpan akan memperbarui laporan tersebut.
                </div>

                <fieldset>
                    <legend class="text-xs font-extrabold uppercase tracking-wider text-[#5483B3] dark:text-[#C1E8FF] mb-2">Saldo 6 Saluran (Rp)</legend>
                    <div class="grid grid-cols-2 lg:grid-cols-3 gap-2.5">
                        @foreach ([
                            'saldo_tripay' => 'Tripay',
                            'saldo_bsi' => 'BSI',
                            'saldo_bca' => 'BCA',
                            'saldo_mandiri' => 'Mandiri',
                            'saldo_bri' => 'BRI',
                            'saldo_emoney' => 'E-Money',
                        ] as $field => $label)
                            <div>
                                <label for="gc-{{ $field }}" class="block text-xs font-semibold text-slate-600 dark:text-[#C1E8FF]/80 mb-1">{{ $label }}</label>
                                <input id="gc-{{ $field }}" name="{{ $field }}" type="text" inputmode="numeric" data-rupiah-input class="w-full rounded-xl px-2.5 py-1.5 num bg-white/90 dark:bg-[#021024]/80 text-sm" placeholder="0" oninput="recalcGlobalCashLive()">
                            </div>
                        @endforeach
                    </div>
                </fieldset>

                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label for="gc-billing" class="block text-xs font-semibold text-[#052659] dark:text-[#C1E8FF] mb-1">Pemasukan Billing</label>
                        <input id="gc-billing" name="billing_income" type="text" inputmode="numeric" data-rupiah-input class="w-full rounded-xl px-2.5 py-1.5 num bg-white/90 dark:bg-[#021024]/80 text-sm" placeholder="0" oninput="recalcGlobalCashLive()">
                    </div>
                    <div>
                        <label for="gc-manual" class="block text-xs font-semibold text-[#052659] dark:text-[#C1E8FF] mb-1">Pemasukan Manual</label>
                        <input id="gc-manual" name="manual_income" type="text" inputmode="numeric" data-rupiah-input class="w-full rounded-xl px-2.5 py-1.5 num bg-white/90 dark:bg-[#021024]/80 text-sm" placeholder="0">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2.5 p-3 rounded-xl bg-[#EBF4FC]/90 dark:bg-[#021024]/70 border border-[#7DA0CA]/35">
                    <div>
                        <div class="text-[11px] font-semibold text-[#5483B3] dark:text-[#C1E8FF]">Total Uang (6 Saluran)</div>
                        <div id="gc-live-total" class="text-sm sm:text-base font-extrabold num text-[#052659] dark:text-white mt-0.5">Rp 0</div>
                    </div>
                    <div>
                        <div class="text-[11px] font-semibold text-[#5483B3] dark:text-[#C1E8FF]">Selisih (Total - Billing)</div>
                        <div id="gc-live-diff" class="text-sm sm:text-base font-extrabold num text-emerald-700 dark:text-emerald-400 mt-0.5">Rp 0</div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-end gap-2 pt-2 border-t border-slate-200/70 dark:border-white/10">
                    <button type="button" onclick="document.getElementById('global-cash-dialog').close()" class="min-h-[42px] px-3.5 rounded-xl border border-slate-300 dark:border-white/20 text-xs font-bold">Batal</button>
                    <button type="submit" onclick="document.getElementById('gcash-save-reset').value='1'" class="btn-rn-glass min-h-[42px] px-3.5 rounded-xl text-xs font-bold">
                        Simpan & Kosongkan
                    </button>
                    <button type="submit" onclick="document.getElementById('gcash-save-reset').value='0'" class="btn-rn-primary min-h-[42px] px-4 rounded-xl text-xs font-bold">
                        Simpan
                    </button>
                </div>
            </form>
        </div>
    </dialog>

    {{-- GLOBAL NATIVE DIALOG 2: Catat / Edit / Hapus Pengeluaran (Compact Glass Style) --}}
    <dialog id="global-expense-dialog" class="rn-dialog" aria-labelledby="gexp-title">
        <div class="rn-glass-panel rounded-2xl max-w-md mx-auto">
            <div class="px-5 py-3.5 border-b border-slate-200/70 dark:border-white/10 flex items-center justify-between">
                <h2 id="gexp-title" class="text-base font-extrabold text-[#052659] dark:text-white">Catat Pengeluaran</h2>
                <button type="button" onclick="document.getElementById('global-expense-dialog').close()" class="w-9 h-9 rounded-lg text-slate-500 dark:text-[#C1E8FF] hover:bg-slate-100/70 dark:hover:bg-white/10 text-xl" aria-label="Tutup">&times;</button>
            </div>
            <div class="p-5">
                <form id="gexp-form" method="POST" action="{{ route('admin.expenses.store') }}" class="space-y-3">
                    @csrf
                    <input type="hidden" name="_method" id="gexp-method" value="POST">
                    <input type="hidden" name="from_global" value="1">
                    <input type="hidden" name="save_and_new" id="gexp-save-new" value="0">

                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label for="ge-date" class="block text-xs font-semibold text-[#052659] dark:text-[#C1E8FF] mb-1">Tanggal</label>
                            <input id="ge-date" name="expense_date" type="date" required value="{{ now()->toDateString() }}" class="w-full rounded-xl px-2.5 py-2 bg-white/90 dark:bg-[#021024]/80 text-sm">
                        </div>
                        <div>
                            <label for="ge-amount" class="block text-xs font-semibold text-[#052659] dark:text-[#C1E8FF] mb-1">Nominal (Rp)</label>
                            <input id="ge-amount" name="amount" type="text" inputmode="numeric" required data-rupiah-input placeholder="1.500.000" class="w-full rounded-xl px-2.5 py-2 num font-bold bg-white/90 dark:bg-[#021024]/80 text-sm">
                        </div>
                    </div>
                    <div>
                        <label for="ge-name" class="block text-xs font-semibold text-[#052659] dark:text-[#C1E8FF] mb-1">Nama Pengeluaran</label>
                        <input id="ge-name" name="name" type="text" required maxlength="255" placeholder="Contoh: Bayar Listrik Kantor" class="w-full rounded-xl px-3 py-2 bg-white/90 dark:bg-[#021024]/80 text-sm">
                    </div>
                    <div>
                        <label for="ge-cat" class="block text-xs font-semibold text-[#052659] dark:text-[#C1E8FF] mb-1">Kategori Anggaran</label>
                        <select id="ge-cat" name="category_id" required class="w-full rounded-xl px-3 py-2 bg-white/90 dark:bg-[#021024]/80 text-sm">
                            <option value="">-- Pilih Kategori --</option>
                            @foreach ($globalCategories ?? [] as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }} ({{ $cat->type }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-slate-200/70 dark:border-white/10">
                        <button type="button" id="gexp-btn-delete-trigger" onclick="submitGlobalExpenseDelete()" class="hidden min-h-[42px] px-3.5 rounded-xl border border-rose-300 dark:border-rose-800 text-rose-700 dark:text-rose-300 hover:bg-rose-50 dark:hover:bg-rose-950/50 text-xs font-bold">
                            Hapus
                        </button>
                        <div class="flex flex-wrap items-center gap-2 ml-auto">
                            <button type="button" onclick="document.getElementById('global-expense-dialog').close()" class="min-h-[42px] px-3.5 rounded-xl border border-slate-300 dark:border-white/20 text-xs font-bold">Batal</button>
                            <button type="submit" id="gexp-btn-savenew" onclick="document.getElementById('gexp-save-new').value='1'" class="btn-rn-glass min-h-[42px] px-3.5 rounded-xl text-xs font-bold">
                                Simpan & Isi Baru
                            </button>
                            <button type="submit" onclick="document.getElementById('gexp-save-new').value='0'" class="btn-rn-primary min-h-[42px] px-4 rounded-xl text-xs font-bold">
                                Simpan
                            </button>
                        </div>
                    </div>
                </form>

                {{-- Separate non-nested DELETE form for safe CSRF deletion --}}
                <form id="gexp-delete-form" method="POST" action="" class="hidden">
                    @csrf
                    @method('DELETE')
                </form>
            </div>
        </div>
    </dialog>

    <script>
        const gcBankFields = ['saldo_tripay', 'saldo_bsi', 'saldo_bca', 'saldo_mandiri', 'saldo_bri', 'saldo_emoney'];

        function toggleMobileSidebar(open) {
            const sb = document.getElementById('app-sidebar');
            const bd = document.getElementById('mobile-sidebar-backdrop');
            if (!sb || !bd) return;
            sb.classList.toggle('-translate-x-full', !open);
            bd.classList.toggle('hidden', !open);
        }

        function toggleNotifPanel() {
            const panel = document.getElementById('notif-panel');
            const btn = document.getElementById('notif-bell-btn');
            if (!panel || !btn) return;
            const isHidden = panel.classList.toggle('hidden');
            btn.setAttribute('aria-expanded', String(!isHidden));
        }

        function recalcGlobalCashLive() {
            let total = 0;
            gcBankFields.forEach(f => { total += window.parseRupiah(document.getElementById('gc-' + f)?.value); });
            const billing = window.parseRupiah(document.getElementById('gc-billing')?.value);
            const diff = total - billing;
            document.getElementById('gc-live-total').textContent = window.formatRupiah(total);
            const el = document.getElementById('gc-live-diff');
            el.textContent = window.formatRupiah(diff);
            el.className = 'text-lg font-extrabold num mt-0.5 ' + (diff >= 0 ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-700 dark:text-rose-400');
        }

        async function fetchGlobalCashByDate(date) {
            if (!date) return;
            const notice = document.getElementById('gc-existing-notice');
            try {
                const res = await fetch(`{{ url('/admin/cash/by-date') }}/${encodeURIComponent(date)}`, { headers: { 'Accept': 'application/json' } });
                if (!res.ok) return;
                const json = await res.json();
                if (json.found && json.report) {
                    notice.classList.remove('hidden');
                    gcBankFields.forEach(f => { document.getElementById('gc-' + f).value = window.formatRupiah(json.report[f] || 0, false); });
                    document.getElementById('gc-billing').value = window.formatRupiah(json.report.billing_income || 0, false);
                    document.getElementById('gc-manual').value = window.formatRupiah(json.report.manual_income || 0, false);
                    recalcGlobalCashLive();
                } else {
                    notice.classList.add('hidden');
                }
            } catch (e) {}
        }

        window.openGlobalCashDialog = function (report = null, presetDate = null) {
            const dlg = document.getElementById('global-cash-dialog');
            const notice = document.getElementById('gc-existing-notice');
            if (report) {
                document.getElementById('gcash-title').textContent = 'Ubah Laporan Kas (' + report.report_date + ')';
                document.getElementById('gc-date').value = report.report_date;
                gcBankFields.forEach(f => { document.getElementById('gc-' + f).value = window.formatRupiah(report[f] || 0, false); });
                document.getElementById('gc-billing').value = window.formatRupiah(report.billing_income || 0, false);
                document.getElementById('gc-manual').value = window.formatRupiah(report.manual_income || 0, false);
                notice.classList.remove('hidden');
                recalcGlobalCashLive();
            } else {
                document.getElementById('gcash-title').textContent = 'Catat Kas Harian';
                if (presetDate) document.getElementById('gc-date').value = presetDate;
                gcBankFields.forEach(f => { document.getElementById('gc-' + f).value = ''; });
                document.getElementById('gc-billing').value = '';
                document.getElementById('gc-manual').value = '';
                notice.classList.add('hidden');
                recalcGlobalCashLive();
                if (!presetDate) fetchGlobalCashByDate(document.getElementById('gc-date').value);
            }
            dlg.showModal();
            document.getElementById('gc-saldo_tripay').focus();
        };

        window.openGlobalExpenseDialog = function (exp = null, presetDate = null, presetCategoryId = null) {
            const dlg = document.getElementById('global-expense-dialog');
            const form = document.getElementById('gexp-form');
            const delBtn = document.getElementById('gexp-btn-delete-trigger');
            const delForm = document.getElementById('gexp-delete-form');

            if (exp) {
                form.action = `{{ url('/admin/expenses') }}/${exp.id}`;
                delForm.action = `{{ url('/admin/expenses') }}/${exp.id}`;
                delForm.dataset.expName = exp.name || 'pengeluaran ini';
                document.getElementById('gexp-method').value = 'PUT';
                document.getElementById('gexp-title').textContent = 'Ubah / Hapus Pengeluaran';
                document.getElementById('gexp-btn-savenew').classList.add('hidden');
                delBtn.classList.remove('hidden');
                document.getElementById('ge-date').value = exp.expense_date;
                document.getElementById('ge-name').value = exp.name;
                document.getElementById('ge-cat').value = exp.category_id;
                document.getElementById('ge-amount').value = window.formatRupiah(exp.amount, false);
            } else {
                form.action = @js(route('admin.expenses.store'));
                delForm.action = '';
                document.getElementById('gexp-method').value = 'POST';
                document.getElementById('gexp-title').textContent = 'Catat Pengeluaran';
                document.getElementById('gexp-btn-savenew').classList.remove('hidden');
                delBtn.classList.add('hidden');
                if (presetDate) document.getElementById('ge-date').value = presetDate;
                document.getElementById('ge-name').value = '';
                document.getElementById('ge-cat').value = presetCategoryId || '';
                document.getElementById('ge-amount').value = '';
            }
            dlg.showModal();
            document.getElementById('ge-name').focus();
        };

        window.submitGlobalExpenseDelete = function () {
            const delForm = document.getElementById('gexp-delete-form');
            if (!delForm || !delForm.action) return;
            const name = delForm.dataset.expName || 'pengeluaran ini';
            if (confirm(`Hapus pengeluaran "${name}"?`)) {
                delForm.submit();
            }
        };

        document.addEventListener('click', (e) => {
            const panel = document.getElementById('notif-panel');
            const btn = document.getElementById('notif-bell-btn');
            if (panel && btn && !panel.classList.contains('hidden') && !panel.contains(e.target) && !btn.contains(e.target)) {
                panel.classList.add('hidden');
                btn.setAttribute('aria-expanded', 'false');
            }
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') toggleMobileSidebar(false);
            if (e.metaKey || e.ctrlKey || e.altKey) return;
            const tag = (e.target.tagName || '').toLowerCase();
            if (['input', 'textarea', 'select'].includes(tag) || e.target.isContentEditable) return;
            if (document.querySelector('dialog[open]')) return;

            if (e.key.toLowerCase() === 'k') {
                e.preventDefault();
                window.openGlobalCashDialog();
            } else if (e.key.toLowerCase() === 'e') {
                e.preventDefault();
                window.openGlobalExpenseDialog();
            }
        });

        document.addEventListener('DOMContentLoaded', () => {
            // Instant visual feedback on internal nav clicks (fallback if page not prerendered yet)
            const bar = document.getElementById('rn-nav-progress');
            document.querySelectorAll('a[href]').forEach(link => {
                link.addEventListener('click', (e) => {
                    if (e.metaKey || e.ctrlKey || e.shiftKey || link.target === '_blank') return;
                    if (!link.href.startsWith(window.location.origin) || link.href.includes('/backup')) return;
                    if (bar) {
                        bar.style.opacity = '1';
                        bar.style.width = '70%';
                    }
                });
            });

            @if (session('reopen_cash_modal_date'))
                window.openGlobalCashDialog(null, @js(session('reopen_cash_modal_date')));
            @endif
            @if (session('reopen_expense_modal_date'))
                window.openGlobalExpenseDialog(null, @js(session('reopen_expense_modal_date')));
            @endif
        });
    </script>
    @stack('scripts')
    <script src="/js/a2hs-popover.js?v=1"
        data-app-name="Budgeting RinoNet"
        data-app-desc="Buka 1 ketuk langsung dari Layar Utama HP."
        data-icon="/favicon/favicon-96x96.png?v=1"
        data-sw="/sw.js"></script>
</body>
</html>
