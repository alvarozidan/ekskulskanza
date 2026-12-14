@extends('layouts.app')

@section('title', 'Tambah Ekstrakurikuler')

@section('content')
    <x-page-header title="Tambah Ekstrakurikuler" />

    <div class="max-w-lg rounded-xl bg-white p-5 ring-1 ring-slate-200">
        @include('extracurriculars._form', ['action' => route('extracurriculars.store')])
    </div>
@endsection
