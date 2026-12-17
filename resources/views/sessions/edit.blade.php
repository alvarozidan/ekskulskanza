@extends('layouts.app')

@section('title', 'Edit Pertemuan')

@section('content')
    <x-page-header title="Edit pertemuan"
                   :subtitle="$sesi->extracurricular->nama_ekskul.' · '.$sesi->academicYear->label()" />

    <div class="max-w-lg rounded-xl bg-white p-5 ring-1 ring-slate-200">
        @include('sessions._form', [
            'action' => route('sessions.update', $sesi),
            'batal' => route('sessions.index', ['extracurricular' => $sesi->extracurricular_id, 'periode' => $sesi->academic_year_id]),
        ])
    </div>
@endsection
