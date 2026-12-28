{{-- Bottom navigation floating + glassmorphism (khusus layar HP/tablet) --}}
@php
    $diDashboard = request()->routeIs('*.dashboard');
    $diAkun = request()->routeIs('password.*');
    $diEkskul = ! $diDashboard && ! $diAkun;

    $item = 'flex flex-1 flex-col items-center gap-1 rounded-xl py-2 text-xs transition-colors';
    // Active state: royal blue dengan highlight kaca yang halus.
    $aktif = 'bg-gradient-to-br from-royal/95 to-blue-700/90 font-semibold text-white shadow-lg shadow-blue-950/25 ring-1 ring-white/25';
    $pasif = 'text-slate-100/80 hover:bg-white/10 hover:text-white';

    // Frosted glass: tinted navy, transparan, blur kuat, dan highlight tipis.
    $kaca = 'border border-white/20 bg-gradient-to-br from-slate-800/75 via-slate-900/65 to-blue-950/75 shadow-[0_12px_40px_rgba(2,6,23,0.42)] ring-1 ring-white/10 backdrop-blur-2xl backdrop-saturate-150';
@endphp

<nav aria-label="Menu utama"
    class="fixed inset-x-4 bottom-[calc(env(safe-area-inset-bottom,0px)+0.75rem)] z-30 mx-auto flex max-w-md gap-1 rounded-2xl p-1.5 lg:hidden {{ $kaca }}">
    <a href="{{ route('dashboard') }}" @class([$item, $aktif => $diDashboard, $pasif => ! $diDashboard])>
        <x-icon name="dashboard" /> Dashboard
    </a>
    <a href="{{ route('extracurriculars.index') }}" @class([$item, $aktif => $diEkskul, $pasif => ! $diEkskul])>
        <x-icon name="ekskul" /> Ekskul
    </a>
    <button type="button" popovertarget="menu-akun" @class([$item, $aktif => $diAkun, $pasif => ! $diAkun])>
        <x-icon name="siswa" /> Akun
    </button>
</nav>

<div id="menu-akun" popover
    class="inset-auto bottom-[calc(env(safe-area-inset-bottom,0px)+6rem)] right-4 m-0 w-52 rounded-2xl p-2 text-sm text-slate-100 {{ $kaca }}">
    <a href="{{ route('password.edit') }}" class="flex items-center gap-3 rounded-lg px-3 py-2.5 transition-colors hover:bg-white/10">
        <x-icon name="kunci" /> Ganti password
    </a>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit"
            class="flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-red-300 transition-colors hover:bg-red-400/10 hover:text-red-200">
            <x-icon name="keluar" /> Keluar
        </button>
    </form>
</div>
