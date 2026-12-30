<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('title', config('app.name', 'Beasiswa Checker'))</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;700&family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-canvas text-slate-900">
        @php
            $user = auth()->user();
            $isAdmin = $user?->role === 'admin';
            $menuItems = [
                ['label' => 'Dashboard', 'route' => 'dashboard', 'match' => 'dashboard'],
                ['label' => 'Katalog Beasiswa', 'route' => 'scholarships.index', 'match' => 'scholarships.*'],
                ['label' => 'Bookmark', 'route' => 'bookmarks.index', 'match' => 'bookmarks.*'],
                ['label' => 'Profil Akademik', 'route' => 'profile.academic.edit', 'match' => 'profile.academic.*'],
                ['label' => 'Portal Instansi', 'route' => 'portals.index', 'match' => 'portals.*'],
            ];
            $adminItems = [
                ['label' => 'Kelola Beasiswa', 'route' => 'admin.scholarships.index', 'match' => 'admin.scholarships.*'],
                ['label' => 'Kelola & Scraper', 'route' => 'admin.scraper.index', 'match' => 'admin.scraper.*'],
            ];
            $searchAction = Route::has('scholarships.index') ? route('scholarships.index') : url('/scholarships');
            $academicUrl = Route::has('profile.academic.edit')
                ? route('profile.academic.edit')
                : (Route::has('profile.edit') ? route('profile.edit') : '#');
            $accountUrl = Route::has('profile.edit') ? route('profile.edit') : '#';
        @endphp

        <div x-data="{ sidebarOpen: false }" class="min-h-screen flex">
            <!-- Mobile Sidebar Backdrop -->
            <div
                x-show="sidebarOpen"
                x-cloak
                @click="sidebarOpen = false"
                class="fixed inset-0 z-30 bg-slate-900/50 lg:hidden"
                aria-hidden="true"
            ></div>

            <!-- Left Sidebar -->
            <aside
                :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
                class="fixed inset-y-0 left-0 z-40 w-64 bg-navy text-white flex flex-col transition-transform duration-200 ease-in-out lg:translate-x-0 lg:static lg:inset-auto lg:shrink-0"
                aria-label="Navigasi utama"
            >
                <div class="h-16 px-6 flex items-center justify-between border-b border-white/10">
                    <a href="{{ Route::has('dashboard') ? route('dashboard') : url('/') }}" class="font-display text-lg font-bold tracking-tight text-white">
                        Beasiswa Checker
                    </a>
                    <button
                        type="button"
                        @click="sidebarOpen = false"
                        class="lg:hidden p-1.5 rounded-lg text-white/80 hover:text-white hover:bg-white/10"
                        aria-label="Tutup menu"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <nav class="flex-1 overflow-y-auto px-4 py-6 space-y-6">
                    <div>
                        <p class="px-3 mb-2 text-xs font-semibold uppercase tracking-wider text-white/60">
                            Menu utama
                        </p>
                        <ul class="space-y-1">
                            @foreach ($menuItems as $item)
                                @php
                                    $exists = Route::has($item['route']);
                                    $isActive = request()->routeIs($item['match']);
                                @endphp
                                <li>
                                    <a
                                        href="{{ $exists ? route($item['route']) : '#' }}"
                                        class="flex items-center px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ $isActive ? 'bg-accent text-white' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                                    >
                                        {{ $item['label'] }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    @if ($isAdmin)
                        <div>
                            <p class="px-3 mb-2 text-xs font-semibold uppercase tracking-wider text-white/60">
                                Administrasi
                            </p>
                            <ul class="space-y-1">
                                @foreach ($adminItems as $item)
                                    @php
                                        $exists = Route::has($item['route']);
                                        $isActive = request()->routeIs($item['match']);
                                    @endphp
                                    <li>
                                        <a
                                            href="{{ $exists ? route($item['route']) : '#' }}"
                                            class="flex items-center px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ $isActive ? 'bg-accent text-white' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                                        >
                                            {{ $item['label'] }}
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </nav>
            </aside>

            <!-- Main Column -->
            <div class="flex-1 flex flex-col min-w-0">
                <!-- Topbar -->
                <header class="sticky top-0 z-20 h-16 bg-white border-b border-slate-200 px-4 sm:px-6 flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3 flex-1 min-w-0 max-w-lg">
                        <button
                            type="button"
                            @click="sidebarOpen = true"
                            class="lg:hidden p-2 rounded-lg text-slate-600 hover:text-slate-900 hover:bg-slate-100"
                            aria-label="Buka menu"
                        >
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                            </svg>
                        </button>

                        <form method="GET" action="{{ $searchAction }}" class="flex-1 min-w-0" role="search">
                            <label for="global-search" class="sr-only">Cari beasiswa</label>
                            <div class="relative">
                                <svg class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" />
                                </svg>
                                <input
                                    id="global-search"
                                    type="search"
                                    name="q"
                                    value="{{ request('q') }}"
                                    placeholder="Cari beasiswa, penyelenggara, atau negara..."
                                    class="w-full h-10 pl-9 pr-3 rounded-lg border-slate-200 bg-canvas text-sm text-slate-900 placeholder:text-slate-500 focus:border-accent focus:ring-accent"
                                >
                            </div>
                        </form>
                    </div>

                    @auth
                        <div x-data="{ open: false }" @click.outside="open = false" class="relative shrink-0">
                            <button
                                type="button"
                                @click="open = !open"
                                :aria-expanded="open.toString()"
                                class="inline-flex items-center gap-2.5 h-10 px-3 rounded-full border border-slate-200 bg-white hover:bg-accent-soft hover:border-accent/30 text-sm font-medium text-slate-800 transition-colors"
                            >
                                <span class="w-7 h-7 rounded-full {{ $isAdmin ? 'bg-navy text-white' : 'bg-accent-soft text-accent' }} inline-flex items-center justify-center shrink-0">
                                    @if ($isAdmin)
                                        <!-- Admin cap icon -->
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3l8 4v5c0 4.5-3.2 8.2-8 9-4.8-.8-8-4.5-8-9V7l8-4z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4" />
                                        </svg>
                                    @else
                                        <!-- Graduation cap icon -->
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 10.6V16c0 1.7 2.7 3 6 3s6-1.3 6-3v-5.4" />
                                        </svg>
                                    @endif
                                </span>
                                <span class="max-w-[140px] truncate">{{ $user->name }}</span>
                                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>

                            <div
                                x-show="open"
                                x-cloak
                                x-transition
                                class="absolute right-0 mt-2 w-64 rounded-xl bg-white border border-slate-200 shadow-lg py-2 z-50"
                            >
                                <div class="px-4 py-2.5 border-b border-slate-100">
                                    <p class="text-sm font-semibold text-slate-900 truncate">{{ $user->name }}</p>
                                    <p class="text-xs text-slate-500 truncate">{{ $user->email }}</p>
                                    <span class="inline-flex mt-1.5 px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $isAdmin ? 'bg-navy text-white' : 'bg-accent-soft text-accent' }}">
                                        {{ $isAdmin ? 'Admin' : 'Mahasiswa' }}
                                    </span>
                                </div>

                                <div class="py-1">
                                    <a href="{{ $academicUrl }}" class="block px-4 py-2 text-sm text-slate-700 hover:bg-canvas hover:text-accent">
                                        Profil Akademik
                                    </a>
                                    <a href="{{ $accountUrl }}" class="block px-4 py-2 text-sm text-slate-700 hover:bg-canvas hover:text-accent">
                                        Pengaturan Akun
                                    </a>
                                </div>

                                <div class="border-t border-slate-100 pt-1">
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit" class="w-full text-left px-4 py-2 text-sm font-medium text-red-600 hover:bg-red-50">
                                            Keluar
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endauth
                </header>

                <!-- Page Body -->
                <main id="main-content" class="flex-1 p-4 sm:p-6 lg:p-8">
                    @if (session('status'))
                        <div class="mb-6 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status">
                            {{ session('status') }}
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800" role="alert">
                            {{ session('error') }}
                        </div>
                    @endif

                    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
                        @hasSection('right-rail')
                            <div class="xl:col-span-8 min-w-0">
                                @isset($header)
                                    <div class="mb-6">{{ $header }}</div>
                                @endisset
                                @yield('content')
                                {{ $slot ?? '' }}
                            </div>
                            <aside class="xl:col-span-4 min-w-0">
                                @yield('right-rail')
                            </aside>
                        @else
                            <div class="xl:col-span-12 min-w-0">
                                @isset($header)
                                    <div class="mb-6">{{ $header }}</div>
                                @endisset
                                @yield('content')
                                {{ $slot ?? '' }}
                            </div>
                        @endif
                    </div>
                </main>
            </div>
        </div>

        @stack('scripts')
    </body>
</html>
