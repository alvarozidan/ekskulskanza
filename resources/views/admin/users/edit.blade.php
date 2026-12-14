@extends('layouts.app')

@section('title', 'Edit Pengguna')

@section('content')
    <x-page-header title="Edit Pengguna" :subtitle="$pengguna->nama" />

    <div class="max-w-lg rounded-xl bg-white p-5 ring-1 ring-slate-200">
        @include('admin.users._form', [
            'action' => route('admin.users.update', $pengguna),
            'pengguna' => $pengguna,
        ])
    </div>
@endsection
