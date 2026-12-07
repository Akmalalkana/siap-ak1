<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="{{ asset('img/logo.png') }}">
    <title>@yield('title', 'Dashboard') — SIAP-AK1</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
        <script src="{{ asset('js/pickers.js') }}"></script>
        <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
        <style>[x-cloak]{display:none!important;} body{font-family:'Plus Jakarta Sans',ui-sans-serif,system-ui,sans-serif;}</style>
    @endif
    @stack('head')
</head>
<body class="h-full antialiased text-slate-800" x-data="{ sidebarOpen: false, setupOpen: {{ request()->routeIs('kabupaten.*', 'kecamatan.*', 'desa.*', 'kelurahan.*', 'jurusan.*', 'pejabat.*') ? 'true' : 'false' }}, userMenuOpen: false }">
    <div class="min-h-full flex">
        {{-- Mobile Sidebar Backdrop --}}
        <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false" class="fixed inset-0 z-40 bg-slate-900/50 backdrop-blur-xs lg:hidden"></div>

        {{-- Sidebar --}}
        <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
               class="fixed inset-y-0 left-0 z-50 w-68 bg-slate-900 text-slate-200 transition-transform duration-200 ease-out flex flex-col lg:static lg:inset-auto shrink-0">
            {{-- Brand --}}
            <div class="h-16 px-5 flex items-center gap-3 border-b border-slate-800 bg-slate-950/50">
                <img src="{{ asset('img/logo.png') }}" alt="SIAP-AK1" class="h-9 w-9 object-contain shrink-0">
                <div class="min-w-0">
                    <div class="text-sm font-extrabold tracking-wide text-white leading-tight">SIAP-AK1</div>
                    <div class="text-[11px] text-slate-400 truncate">Disnakertrans Kotabaru</div>
                </div>
            </div>

            {{-- Navigation --}}
            <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-1 text-sm">
                <div class="px-3 pb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-500">Menu Utama</div>

                <a href="{{ route('dashboard') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium transition {{ request()->routeIs('dashboard') ? 'bg-blue-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                    <span>Beranda</span>
                </a>

                <a href="{{ route('pekerja.index') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium transition {{ request()->routeIs('pekerja.*') ? 'bg-blue-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"/></svg>
                    <span>Data Pencari Kerja</span>
                </a>

                <a href="{{ route('laporan.index') }}"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium transition {{ request()->routeIs('laporan.*') ? 'bg-blue-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span>Laporan & Rekap</span>
                </a>

                {{-- Setup Wilayah Dropdown --}}
                <div>
                    <button type="button" @click="setupOpen = !setupOpen"
                            class="w-full flex items-center justify-between gap-3 px-3 py-2.5 rounded-lg font-medium transition text-slate-300 hover:bg-slate-800 hover:text-white">
                        <span class="flex items-center gap-3">
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            <span>Setup Wilayah & Pejabat</span>
                        </span>
                        <svg :class="setupOpen ? 'rotate-90' : ''" class="w-4 h-4 transition-transform" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                    </button>
                    <div x-show="setupOpen" x-cloak class="mt-1 ml-4 pl-3 border-l border-slate-700/80 space-y-1">
                        @foreach ([
                            ['route' => 'kabupaten.index', 'label' => 'Kabupaten'],
                            ['route' => 'kecamatan.index', 'label' => 'Kecamatan'],
                            ['route' => 'desa.index', 'label' => 'Desa'],
                            ['route' => 'kelurahan.index', 'label' => 'Kelurahan'],
                            ['route' => 'jurusan.index', 'label' => 'Jurusan'],
                            ['route' => 'pejabat.index', 'label' => 'Pejabat'],
                        ] as $item)
                            <a href="{{ route($item['route']) }}"
                               class="block px-3 py-2 rounded-lg text-sm transition {{ request()->routeIs($item['route']) ? 'bg-slate-800 text-blue-400 font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                                {{ $item['label'] }}
                            </a>
                        @endforeach
                    </div>
                </div>

                @if (auth()->user()->isAdmin())
                    <div class="pt-4 px-3 pb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-500">Administrator</div>

                    <a href="{{ route('users.index') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium transition {{ request()->routeIs('users.*') ? 'bg-blue-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                        <span>Kelola User</span>
                    </a>

                    <a href="{{ route('backup.index') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium transition {{ request()->routeIs('backup.*') ? 'bg-blue-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"/></svg>
                        <span>Backup Database</span>
                    </a>
                @endif
            </nav>

            {{-- Footer Sidebar --}}
            <div class="p-3 border-t border-slate-800 text-xs text-slate-400">
                <div class="flex items-center justify-between px-2">
                    <span>SIAP-AK1</span>
                    <span class="inline-flex items-center gap-1.5 text-emerald-400 font-semibold">
                        <span class="h-2 w-2 rounded-full bg-emerald-400"></span> Online
                    </span>
                </div>
            </div>
        </aside>

        {{-- Main Content --}}
        <div class="flex-1 flex flex-col min-w-0">
            {{-- Top Navbar --}}
            <header class="h-16 bg-white border-b border-slate-200 px-4 sm:px-6 flex items-center justify-between sticky top-0 z-30">
                <div class="flex items-center gap-3">
                    <button type="button" @click="sidebarOpen = true" class="lg:hidden p-2 rounded-lg text-slate-600 hover:bg-slate-100">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    <div>
                        <h1 class="text-base sm:text-lg font-bold text-slate-900 leading-tight">@yield('page_title', 'Beranda')</h1>
                        @hasSection('page_subtitle')
                            <p class="text-xs text-slate-500 hidden sm:block">@yield('page_subtitle')</p>
                        @endif
                    </div>
                </div>

                {{-- User Dropdown --}}
                <div class="relative">
                    <button type="button" @click="userMenuOpen = !userMenuOpen" @click.away="userMenuOpen = false"
                            class="flex items-center gap-2.5 px-3 py-1.5 rounded-xl hover:bg-slate-100 transition">
                        <div class="h-8 w-8 rounded-full bg-blue-600 text-white flex items-center justify-center font-bold text-xs">
                            {{ strtoupper(substr(auth()->user()->nama, 0, 2)) }}
                        </div>
                        <div class="hidden sm:block text-left">
                            <div class="text-xs font-bold text-slate-800 leading-tight">{{ auth()->user()->nama }}</div>
                            <div class="text-[11px] text-slate-500">{{ auth()->user()->roleLabel() }}</div>
                        </div>
                        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                    </button>

                    <div x-show="userMenuOpen" x-cloak x-transition
                         class="absolute right-0 mt-2 w-60 rounded-xl bg-white shadow-lg ring-1 ring-slate-200 py-2 z-50">
                        <div class="px-4 py-2 border-b border-slate-100">
                            <div class="text-sm font-bold text-slate-900">{{ auth()->user()->nama }}</div>
                            <div class="text-xs text-slate-500">{{ auth()->user()->jabatan ?? auth()->user()->roleLabel() }}</div>
                        </div>
                        <a href="{{ route('profile.password.edit') }}" class="flex items-center gap-2.5 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">
                            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg>
                            Ganti Password
                        </a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="w-full flex items-center gap-2.5 px-4 py-2 text-sm text-rose-600 hover:bg-rose-50 text-left">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                                Logout
                            </button>
                        </form>
                    </div>
                </div>
            </header>

            {{-- Flash Messages --}}
            <main class="flex-1 p-4 sm:p-6">
                @if (session('status'))
                    <div x-data="{ show: true }" x-show="show" class="mb-4 rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800 flex items-center justify-between">
                        <span>{{ session('status') }}</span>
                        <button type="button" @click="show = false" class="text-emerald-600 hover:text-emerald-900 font-bold">&times;</button>
                    </div>
                @endif

                @if (session('error'))
                    <div x-data="{ show: true }" x-show="show" class="mb-4 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-800 flex items-center justify-between">
                        <span>{{ session('error') }}</span>
                        <button type="button" @click="show = false" class="text-rose-600 hover:text-rose-900 font-bold">&times;</button>
                    </div>
                @endif

                @yield('content')
            </main>

            <footer class="border-t border-slate-200 bg-white px-6 py-3.5 text-xs text-slate-500 flex flex-col sm:flex-row items-center justify-between gap-2">
                <span>&copy; {{ date('Y') }} <strong>Disnakertrans Kabupaten Kotabaru</strong>. All rights reserved.</span>
                <span>SIAP-AK1 &mdash; Sistem Aplikasi Pelayanan Kartu AK/I</span>
            </footer>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
