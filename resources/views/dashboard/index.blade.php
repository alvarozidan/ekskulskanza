@extends('layouts.app')

@section('title', $judul)

@section('content')
    <x-page-header :title="$judul"
                   :subtitle="'Periode '.($periode?->label() ?? '(belum ada periode aktif)')" />

    @if ($ringkasan)
        <div class="mb-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($ringkasan as $label => $angka)
                <div class="rounded-xl bg-white p-4 ring-1 ring-slate-200">
                    <div class="text-xs text-slate-500">{{ $label }}</div>
                    <div class="mt-1 text-2xl font-semibold text-blue-950">{{ $angka }}</div>
                </div>
            @endforeach
        </div>
    @endif

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($ekskulSaya as $ekskul)
            <a href="{{ route('extracurriculars.show', $ekskul) }}"
               class="rounded-xl bg-white p-4 ring-1 ring-slate-200 hover:ring-blue-950">
                <div class="font-medium text-slate-800">{{ $ekskul->nama_ekskul }}</div>
                <div class="mt-2 text-sm text-slate-600">
                    {{ $ekskul->anggota_count }} anggota · {{ $ekskul->pertemuan_count }} pertemuan
                </div>
                <div class="mt-1 text-xs text-slate-500">
                    Pertemuan terakhir:
                    {{ $ekskul->pertemuan_terakhir ? \Illuminate\Support\Carbon::parse($ekskul->pertemuan_terakhir)->format('d-m-Y') : '-' }}
                </div>
            </a>
        @empty
            <p class="text-sm text-slate-500">Belum ada ekstrakurikuler yang terhubung dengan akun ini.</p>
        @endforelse
    </div>
@endsection
