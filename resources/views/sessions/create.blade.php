@extends('layouts.app')

@section('title', 'Tambah Pertemuan')

@section('content')
    <x-page-header title="Tambah pertemuan" :subtitle="$ekskul->nama_ekskul.' · '.$periode->label()" />

    <div class="max-w-lg rounded-xl bg-white p-5 ring-1 ring-slate-200">
        @include('sessions._form', [
            'action' => route('sessions.store', $ekskul),
            'batal' => route('sessions.index', $ekskul),
        ])
    </div>
@endsection
