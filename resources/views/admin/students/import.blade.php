@extends('layouts.app')

@section('title', 'Import Siswa')

@section('content')
    <x-page-header title="Import Siswa" subtitle="Siswa, kelas, dan ekskul sekaligus.">
        <x-button :href="route('admin.students.index')" variant="secondary">Kembali</x-button>
    </x-page-header>

    <div class="max-w-lg space-y-4 rounded-xl bg-white p-5 ring-1 ring-slate-200">
        <x-button :href="route('admin.students.import.template')" variant="secondary">Download template</x-button>

        <form method="POST" action="{{ route('admin.students.import.preview') }}"
              enctype="multipart/form-data" class="space-y-4">
            @csrf
            <input type="file" name="file" accept=".xlsx,.csv" required class="block w-full text-sm">
            @error('file')
                <p class="text-sm text-red-600">{{ $message }}</p>
            @enderror
            <x-button type="submit">Lihat pratinjau</x-button>
        </form>
    </div>
@endsection
