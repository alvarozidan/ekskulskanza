@extends('layouts.app')

@section('title', 'Laporan '.$ekskul->nama_ekskul)

@section('content')
    <x-page-header title="Laporan" :subtitle="$ekskul->nama_ekskul">
        <x-button :href="route('extracurriculars.show', $ekskul)" variant="secondary">Kembali</x-button>
    </x-page-header>

    <div class="max-w-lg rounded-xl bg-white p-5 ring-1 ring-slate-200">
        <form method="GET" action="{{ route('reports.download', $ekskul) }}" class="space-y-4">
            <x-form.select name="periode" label="Periode" :options="$periodeOptions"
                           :value="$periodeAktifId" required />

            <x-form.select name="jenis" label="Jenis laporan" :options="$jenisOptions" required />

            <div class="flex gap-2 pt-2">
                <x-button type="submit" name="format" value="excel">Download Excel</x-button>
                <x-button type="submit" name="format" value="pdf" variant="secondary">Download PDF</x-button>
            </div>
        </form>
    </div>
@endsection
