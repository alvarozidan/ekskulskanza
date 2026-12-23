@extends('layouts.app')

@section('title', 'Ganti Password')

@section('content')
    <x-page-header title="Ganti Password" />

    <div class="max-w-lg rounded-xl bg-white p-5 ring-1 ring-slate-200">
        <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
            @csrf
            @method('PUT')

            <x-form.input name="current_password" type="password" label="Kata sandi lama"
                          autocomplete="current-password" required />
            <x-form.input name="password" type="password" label="Kata sandi baru"
                          hint="Minimal 8 karakter." autocomplete="new-password" required />
            <x-form.input name="password_confirmation" type="password" label="Ulangi kata sandi baru"
                          autocomplete="new-password" required />

            <x-button type="submit">Simpan</x-button>
        </form>
    </div>
@endsection
