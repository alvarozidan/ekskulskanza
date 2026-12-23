<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') | {{ config('app.name') }}</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-slate-100 text-slate-800 antialiased">
    <div class="min-h-screen lg:flex">

        {{-- Lapisan gelap di belakang sidebar (hanya di layar kecil) --}}
        <div id="sidebar-overlay" class="fixed inset-0 z-30 hidden bg-slate-900/50 lg:hidden"></div>

        {{-- Sidebar --}}
        <aside id="sidebar"
            class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col bg-blue-950 text-blue-100 transition-transform duration-200 lg:static lg:translate-x-0">
            <div class="px-5 py-5 text-base font-semibold text-white">{{ config('app.name') }}</div>

            <nav class="flex-1 space-y-1 overflow-y-auto px-3 pb-4">
                <x-nav-link :href="route('dashboard')" :active="request()->routeIs('*.dashboard')">
                    Dashboard
                </x-nav-link>

              <x-nav-link :href="route('extracurriculars.index')"
                        :active="request()->routeIs('extracurriculars.*')">
                {{ auth()->user()->isAdmin() ? 'Ekstrakurikuler' : 'Ekstrakurikuler Saya' }}
                 </x-nav-link>

                @if (auth()->user()->isAdmin())
                    <p class="px-3 pb-1 pt-4 text-xs font-semibold uppercase tracking-wide text-blue-300/70">Master Data
                    </p>
                    <x-nav-link :href="route('admin.academic-years.index')" :active="request()->routeIs('admin.academic-years.*')">
                        Tahun Ajaran
                    </x-nav-link>
                    <x-nav-link :href="route('admin.students.index')" :active="request()->routeIs('admin.students.*')">
                        Siswa
                    </x-nav-link>
                    <x-nav-link :href="route('admin.users.index')" :active="request()->routeIs('admin.users.*')">
                        Pengguna
                    </x-nav-link>
                @endif
                <x-nav-link :href="route('password.edit')" :active="request()->routeIs('password.*')">
                    Ganti Password
                </x-nav-link>
            </nav>
        </aside>

        <div class="flex min-h-screen min-w-0 flex-1 flex-col">
            {{-- Topbar --}}
            <header
                class="sticky top-0 z-20 flex items-center justify-between gap-3 border-b border-slate-200 bg-white px-4 py-3">
                <div class="flex items-center gap-3">
                    <button id="sidebar-toggle" type="button" aria-label="Buka menu"
                        class="rounded-lg p-2 text-slate-600 hover:bg-slate-100 lg:hidden">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <div class="text-sm">
                        <span class="text-slate-500">Periode aktif:</span>
                        <span class="font-medium text-blue-950">
                            {{ $periodeAktif?->label() ?? 'Belum ada' }}
                        </span>
                    </div>
                </div>

                <div class="flex items-center gap-3 text-sm">
                    <div class="hidden text-right sm:block">
                        <div class="font-medium text-slate-800">{{ auth()->user()->nama }}</div>
                        <div class="text-xs text-slate-500">{{ auth()->user()->role->label() }}</div>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <x-button type="submit" variant="secondary" size="sm">Keluar</x-button>
                    </form>
                </div>
            </header>

            <main class="flex-1 p-4 lg:p-6">
                @if (session('success'))
                    <div
                        class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                        {{ session('success') }}
                    </div>
                @endif
                @if (session('error'))
                    <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                        {{ session('error') }}
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>
</body>

</html>
