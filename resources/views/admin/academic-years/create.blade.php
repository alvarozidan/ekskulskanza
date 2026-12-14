@extends('layouts.app')

@section('title', 'Tambah Periode')

@section('content')
    <x-page-header title="Tambah Periode" />

    <div class="max-w-lg rounded-xl bg-white p-5 ring-1 ring-slate-200">
        @include('admin.academic-years._form', ['action' => route('admin.academic-years.store')])
    </div>
@endsection
