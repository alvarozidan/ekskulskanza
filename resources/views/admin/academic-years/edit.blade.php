@extends('layouts.app')

@section('title', 'Edit Periode')

@section('content')
    <x-page-header title="Edit Periode" :subtitle="$periode->label()" />

    <div class="max-w-lg rounded-xl bg-white p-5 ring-1 ring-slate-200">
        @include('admin.academic-years._form', [
            'periode' => $periode,
            'action' => route('admin.academic-years.update', $periode),
        ])
    </div>
@endsection
