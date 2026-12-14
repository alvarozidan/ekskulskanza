@extends('layouts.app')

@section('title', $judul)

@section('content')
    <x-page-header :title="$judul" />

    <div class="rounded-xl bg-white p-5 ring-1 ring-slate-200">
        <h2 class="mb-3 text-sm font-medium text-slate-600">Ekskul yang dapat Anda akses</h2>

        @forelse ($ekskulSaya as $ekskul)
            <div class="border-t border-slate-100 py-2 text-sm first:border-t-0">
                <span class="font-mono text-slate-500">{{ $ekskul->kode_ekskul }}</span>
                <span class="ml-2">{{ $ekskul->nama_ekskul }}</span>
            </div>
        @empty
            <p class="text-sm text-slate-500">Belum ada ekstrakurikuler yang terhubung dengan akun ini.</p>
        @endforelse
    </div>
@endsection
