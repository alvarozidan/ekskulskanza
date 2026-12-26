@extends('layouts.app')

@section('title', 'Import Siswa')

@section('content')
    <x-page-header title="Import Siswa" subtitle="Siswa, kelas, dan ekskul sekaligus.">
        <x-button :href="route('admin.students.index')" variant="secondary">Kembali</x-button>
    </x-page-header>

    <div class="max-w-xl rounded-xl bg-white ring-1 ring-slate-200">
        {{-- Langkah 1 --}}
        <div class="border-b border-slate-100 p-5">
            <h2 class="font-bold text-navy">1. Siapkan file</h2>
            <p class="mt-1 text-sm text-slate-500">Isi data siswa memakai template resmi.</p>
            <a href="{{ route('admin.students.import.template') }}"
               class="mt-2 inline-block text-sm font-semibold text-royal underline">Download template</a>
        </div>

        {{-- Langkah 2 --}}
        <form method="POST" action="{{ route('admin.students.import.preview') }}" enctype="multipart/form-data">
            @csrf
            <div class="p-5">
                <h2 class="font-bold text-navy">2. Upload file</h2>
                <div class="mt-3 rounded-lg border-2 border-dashed border-slate-300 p-4">
                    <input type="file" name="file" accept=".xlsx,.csv" required aria-label="File data siswa"
                           class="block w-full text-sm">
                </div>
                <p class="mt-2 text-xs text-slate-500">Format .xlsx atau .csv, maksimal 2 MB dan 1.000 baris.</p>
                @error('file')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex justify-end border-t border-slate-100 px-5 py-4">
                <x-button type="submit">Lihat pratinjau</x-button>
            </div>
        </form>
    </div>
@endsection
