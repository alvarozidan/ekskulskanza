@extends('layouts.app')

@section('title', 'Detail Siswa')

@section('content')
    <x-page-header title="{{ $student->nama_siswa }}" subtitle="Informasi siswa · {{ $periode->label() }}">
        @foreach ($keanggotaan as $membership)
            <x-button :href="route('extracurriculars.show', $membership->extracurricular)" variant="secondary">
                Kembali ke {{ $membership->extracurricular->nama_ekskul }}
            </x-button>
        @endforeach
    </x-page-header>

    <div class="grid gap-4 lg:grid-cols-3">
        <section class="rounded-xl bg-white p-5 ring-1 ring-slate-200 lg:col-span-2">
            <h2 class="text-sm font-semibold text-blue-950">Identitas siswa</h2>
            <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <dt class="text-xs text-slate-500">Nama lengkap</dt>
                    <dd class="mt-1 font-medium text-slate-800">{{ $student->nama_siswa }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">NISN</dt>
                    <dd class="mt-1 font-mono font-medium text-slate-800">{{ $student->nisn }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Jenis kelamin</dt>
                    <dd class="mt-1 font-medium text-slate-800">{{ $student->jenis_kelamin->label() }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Kelas</dt>
                    <dd class="mt-1 font-medium text-slate-800">{{ $student->classHistories->first()?->kelas ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Status siswa</dt>
                    <dd class="mt-1 font-medium capitalize text-slate-800">{{ $student->status_aktif->value }}</dd>
                </div>
            </dl>
        </section>

        <section class="rounded-xl bg-white p-5 ring-1 ring-slate-200">
            <h2 class="text-sm font-semibold text-blue-950">Ekstrakurikuler</h2>
            <div class="mt-3 space-y-3">
                @foreach ($keanggotaan as $membership)
                    <div class="rounded-lg bg-slate-50 p-3">
                        <div class="font-medium text-slate-800">{{ $membership->extracurricular->nama_ekskul }}</div>
                        <div class="mt-1 text-xs text-slate-500">Kode: {{ $membership->extracurricular->kode_ekskul }}</div>
                        <div class="mt-2"><x-badge variant="success">Anggota aktif</x-badge></div>
                    </div>
                @endforeach
            </div>
        </section>
    </div>

    <p class="mt-4 text-xs text-slate-500">Halaman ini hanya menampilkan informasi. Perubahan data siswa hanya dapat dilakukan oleh admin.</p>
@endsection
