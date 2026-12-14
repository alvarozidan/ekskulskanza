@extends('layouts.app')

@section('title', 'Edit Ekstrakurikuler')

@section('content')
    <x-page-header title="Edit Ekstrakurikuler" :subtitle="$ekskul->nama_ekskul" />

    <div class="max-w-lg rounded-xl bg-white p-5 ring-1 ring-slate-200">
        @include('extracurriculars._form', [
            'action' => route('extracurriculars.update', $ekskul),
            'ekskul' => $ekskul,
        ])
    </div>
@endsection
