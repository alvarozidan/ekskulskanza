<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    <title>@yield('title', 'Dashboard') | {{ config('app.name') }}</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-canvas font-sans text-slate-800 antialiased">
    <div @class([
        'min-h-screen lg:flex lg:gap-3 lg:p-3',
        'pb-20 lg:pb-3' => !auth()->user()->isAdmin(),
    ])>
        <div id="sidebar-overlay" class="fixed inset-0 z-30 hidden bg-navy/60 lg:hidden"></div>

        <aside id="sidebar"
            class="fixed inset-y-0 left-0 z-40 flex w-60 -translate-x-full flex-col overflow-y-auto bg-navy p-3 transition-transform duration-200 lg:visible lg:sticky lg:top-3 lg:h-[calc(100vh-1.5rem)] lg:shrink-0 lg:translate-x-0 lg:rounded-xl">
            <div class="flex items-center gap-2 border-b border-white/15 px-2 pb-4 pt-2">
                <img src="{{ asset('images/logo-smk.png') }}" alt=""
                    class="h-12 w-12 shrink-0 rounded-lg bg-white p-0.5">
                <div class="min-w-0">
                    <div class="font-bold text-white">{{ config('app.name') }}</div>
                    <div class="text-xs text-blue-100">{{ config('app.sekolah') }}</div>
                </div>
            </div>

            <nav class="mt-4 space-y-1">
                <x-nav-link :href="route('dashboard')" :active="request()->routeIs('*.dashboard')" icon="dashboard">
                    Dashboard
                </x-nav-link>
                <x-nav-link :href="route('extracurriculars.index')" :active="request()->routeIs(
                    'extracurriculars.*',
                    'sessions.*',
                    'attendance.*',
                    'photos.*',
                    'grades.*',
                    'reports.*',
                )" icon="ekskul">
                    {{ auth()->user()->isAdmin() ? 'Ekstrakurikuler' : 'Ekskul' }}
                </x-nav-link>

                @if (auth()->user()->isAdmin())
                    <x-nav-link :href="route('admin.students.index')" :active="request()->routeIs('admin.students.*')" icon="siswa">
                        Siswa
                    </x-nav-link>
                    <x-nav-link :href="route('admin.users.index')" :active="request()->routeIs('admin.users.*')" icon="pengguna">
                        Pengguna
                    </x-nav-link>
                    <x-nav-link :href="route('admin.academic-years.index')" :active="request()->routeIs('admin.academic-years.*')" icon="kalender">
                        Tahun ajaran
                    </x-nav-link>
                @endif
            </nav>

            <div class="mt-auto space-y-1 pt-6">
                <x-nav-link :href="route('password.edit')" :active="request()->routeIs('password.*')" icon="kunci">
                    Ganti password
                </x-nav-link>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                        class="flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-sm text-blue-100 hover:bg-white/10 hover:text-white">
                        <x-icon name="keluar" /> Keluar
                    </button>
                </form>
            </div>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col gap-3 p-3 lg:p-0">
            <header class="flex flex-wrap items-center gap-3 rounded-xl bg-white px-4 py-3">
                @if (auth()->user()->isAdmin())
                    <button id="sidebar-toggle" type="button" aria-label="Buka menu"
                        class="rounded-lg p-2 text-navy hover:bg-canvas lg:hidden">
                        <x-icon name="menu" />
                    </button>
                @endif

                @unless (auth()->user()->isAdmin())
                    <img src="{{ asset('images/logo-smk.png') }}" alt="{{ config('app.sekolah') }}"
                        class="h-9 w-9 shrink-0 lg:hidden">
                @endunless
                <div class="mr-auto">
                    {{-- Halaman lain sudah punya judul sendiri di x-page-header. --}}
                    @if (request()->routeIs('*.dashboard'))
                        <h1 class="text-lg font-bold text-navy">@yield('title')</h1>
                    @endif
                    <div class="text-xs text-slate-500">Periode aktif: {{ $periodeAktif?->label() ?? 'belum ada' }}
                    </div>
                </div>

                <form method="GET" action="{{ route('students.search') }}" data-saran-siswa role="search"
                    class="relative order-last w-full md:order-none md:w-72">
                    <input type="search" name="q" placeholder="Cari nama atau NISN siswa" aria-label="Cari siswa"
                        minlength="2" autocomplete="off"
                        class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-royal focus:outline-none focus:ring-1 focus:ring-royal">
                    <div id="saran-siswa" role="listbox" aria-label="Hasil pencarian siswa" hidden
                        class="absolute inset-x-0 top-full z-20 mt-1 max-h-72 overflow-y-auto rounded-lg border border-slate-200 bg-white p-1 text-sm shadow-lg">
                    </div>
                </form>

                <div class="flex items-center gap-2">
                    <div class="hidden text-right sm:block">
                        <div class="text-sm font-semibold">{{ auth()->user()->nama }}</div>
                        <div class="text-xs text-slate-500">{{ auth()->user()->role->label() }}</div>
                    </div>
                    <span
                        class="flex h-9 w-9 items-center justify-center rounded-full bg-navy text-sm font-bold text-gold">
                        {{ mb_strtoupper(mb_substr(auth()->user()->nama, 0, 1)) }}
                    </span>
                </div>
            </header>

            <main class="flex-1">
                @if (session('success'))
                    <div
                        class="mb-3 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                        {{ session('success') }}
                    </div>
                @endif
                @if (session('error'))
                    <div class="mb-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                        {{ session('error') }}
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    @unless (auth()->user()->isAdmin())
        @php
            $item = 'flex flex-1 flex-col items-center gap-1 py-2 text-xs';
            $diDashboard = request()->routeIs('*.dashboard');
            $diAkun = request()->routeIs('password.*');
            $diEkskul = !$diDashboard && !$diAkun;
        @endphp

        <nav aria-label="Menu utama"
            class="fixed inset-x-0 bottom-0 z-30 flex border-t border-slate-200 bg-white lg:hidden">
            <a href="{{ route('dashboard') }}" @class([
                $item,
                'font-semibold text-royal' => $diDashboard,
                'text-slate-500' => !$diDashboard,
            ])>
                <x-icon name="dashboard" /> Dashboard
            </a>
            <a href="{{ route('extracurriculars.index') }}" @class([
                $item,
                'font-semibold text-royal' => $diEkskul,
                'text-slate-500' => !$diEkskul,
            ])>
                <x-icon name="ekskul" /> Ekskul
            </a>
            <button type="button" popovertarget="menu-akun" @class([
                $item,
                'font-semibold text-royal' => $diAkun,
                'text-slate-500' => !$diAkun,
            ])>
                <x-icon name="siswa" /> Akun
            </button>
        </nav>

        <div id="menu-akun" popover
            class="inset-auto bottom-20 right-3 m-0 w-52 rounded-xl border border-slate-200 bg-white p-2 text-sm shadow-xl">
            <a href="{{ route('password.edit') }}" class="flex items-center gap-3 rounded-lg px-3 py-2.5 hover:bg-canvas">
                <x-icon name="kunci" /> Ganti password
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                    class="flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-red-600 hover:bg-red-50">
                    <x-icon name="keluar" /> Keluar
                </button>
            </form>
        </div>
    @endunless
</body>

</html>
