@extends('layouts.app')

@section('title', 'Tambah Siswa')

@section('content')
    <x-page-header title="Tambah Siswa" />

    <div class="max-w-lg rounded-xl bg-white p-5 ring-1 ring-slate-200">
        @include('admin.students._form', ['action' => route('admin.students.store')])
    </div>
@endsection
