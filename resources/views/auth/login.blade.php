@extends('layouts.guest')

@section('title', 'Masuk')

@section('content')
    <div class="grid w-full max-w-4xl overflow-hidden rounded-2xl bg-white shadow-xl md:grid-cols-2">
        {{-- Panel identitas --}}
        <div class="flex flex-col justify-between gap-8 bg-navy p-8 text-white md:p-10">
            <div class="flex items-center gap-3">
                <img src="{{ asset('images/logo-smk.png') }}" alt="Logo sekolah" class="h-16 w-16 rounded-xl bg-white p-1">
                <div>
                    <div class="text-lg font-bold">{{ config('app.sekolah') }}</div>
                    <div class="text-sm text-blue-100">{{ config('app.name') }}</div>
                </div>
            </div>

            <div>
                <h2 class="text-3xl font-bold leading-tight">
                    Kelola ekskul sekolah <span class="text-gold">di satu tempat.</span>
                </h2>
                <p class="mt-3 text-sm text-blue-100">Data anggota, pertemuan, absensi, dan penilaian akhir.</p>
            </div>

            <ul class="hidden space-y-3 text-sm text-blue-100 md:block">
                @foreach (['Absensi tercatat rapi', 'Rekap siap diunduh', 'Pantau Kegiatan Ekstra'] as $fitur)
                    <li class="flex items-center gap-2">
                        <span class="h-2 w-2 rounded-full bg-gold"></span>{{ $fitur }}
                    </li>
                @endforeach
            </ul>
        </div>

        {{-- Form masuk --}}
        <div class="flex flex-col justify-center p-8 md:p-10">
            <h1 class="text-2xl font-bold text-navy">Selamat datang</h1>
            <p class="mt-1 text-sm text-slate-500">Masuk untuk melanjutkan.</p>

            <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-4">
                @csrf

                <div>
                    <label for="username" class="mb-1 block text-sm font-medium text-slate-700">Username</label>
                    <div class="relative">
                        <x-icon name="siswa"
                            class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-royal" />
                        <input id="username" name="username" type="text" value="{{ old('username') }}" required
                            autofocus autocomplete="username" placeholder="Masukkan username"
                            class="w-full rounded-lg border border-slate-300 py-3 pl-11 pr-3 text-sm focus:border-royal focus:outline-none focus:ring-2 focus:ring-royal/30">
                    </div>
                    @error('username')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="mb-1 block text-sm font-medium text-slate-700">Kata sandi</label>
                    <div class="relative">
                        <x-icon name="kunci"
                            class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-royal" />
                        <input id="password" name="password" type="password" required autocomplete="current-password"
                            placeholder="Masukkan kata sandi"
                            class="w-full rounded-lg border border-slate-300 py-3 pl-11 pr-3 text-sm focus:border-royal focus:outline-none focus:ring-2 focus:ring-royal/30">
                    </div>
                    @error('password')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit"
                    class="w-full rounded-lg bg-royal px-4 py-3 text-sm font-semibold text-white transition-colors hover:bg-navy">
                    Masuk
                </button>
            </form>
        </div>
    </div>
@endsection
