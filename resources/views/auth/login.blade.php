@extends('layouts.guest')

@section('title', 'Masuk')

@section('content')
<div class="w-full max-w-sm rounded-xl bg-white p-8 shadow-sm ring-1 ring-slate-200">
    <div class="mb-6 text-center">
        <h1 class="text-xl font-semibold text-blue-950">Ekstrakurikuler Sekolah</h1>
        <p class="mt-1 text-sm text-slate-500">Masuk untuk melanjutkan</p>
    </div>

    <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
        @csrf

        <div>
            <label for="username" class="mb-1 block text-sm font-medium text-slate-700">Username</label>
            <input id="username" name="username" type="text" value="{{ old('username') }}"
                   required autofocus autocomplete="username"
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-950 focus:outline-none focus:ring-1 focus:ring-blue-950">
            @error('username')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="mb-1 block text-sm font-medium text-slate-700">Kata sandi</label>
            <input id="password" name="password" type="password"
                   required autocomplete="current-password"
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-950 focus:outline-none focus:ring-1 focus:ring-blue-950">
            @error('password')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit"
                class="w-full rounded-lg bg-blue-950 px-4 py-2 text-sm font-medium text-white hover:bg-blue-900">
            Masuk
        </button>
    </form>
</div>
@endsection
