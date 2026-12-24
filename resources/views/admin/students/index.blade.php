@extends('layouts.app')

@section('title', 'Siswa')

@section('content')
    <x-page-header title="Siswa" :subtitle="'Kelas ditampilkan untuk periode ' .
        ($periode?->label() ?? '(belum ada periode aktif)') .
        '. Siswa tidak dihapus, cukup ubah statusnya.'">
        <x-button :href="route('admin.students.import.form')" variant="secondary">Import Excel</x-button>
        <x-button :href="route('admin.students.create')">Tambah siswa</x-button>
    </x-page-header>

    {{-- Pencarian dan filter --}}
    <form method="GET" action="{{ route('admin.students.index') }}" data-live-search
          class="mb-4 grid gap-3 rounded-xl bg-white p-4 ring-1 ring-slate-200 sm:grid-cols-2 lg:grid-cols-5">
        <div class="relative sm:col-span-2">
            {{-- Ikon kaca pembesar --}}
            <svg class="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-royal" viewBox="0 0 24 24"
                 fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                <path d="M11 18a7 7 0 100-14 7 7 0 000 14zM20 20l-4-4" />
            </svg>
            <input type="search" name="q" value="{{ $kataKunci }}" placeholder="Cari NISN atau nama siswa"
                   aria-label="Cari di daftar siswa" autocomplete="off"
                   class="w-full rounded-lg border-2 border-slate-300 bg-white py-2 pl-10 pr-3 text-sm placeholder:text-slate-500 focus:border-royal focus:outline-none focus:ring-2 focus:ring-royal/30">
        </div>

        <select name="kelas" aria-label="Filter kelas" class="rounded-lg border-2 border-slate-300 bg-white px-3 py-2 text-sm">
            <option value="">Semua kelas</option>
            @foreach ($kelasOptions as $k)
                <option value="{{ $k }}" @selected($filterKelas === $k)>{{ $k }}</option>
            @endforeach
        </select>

        <select name="status" aria-label="Filter status" class="rounded-lg border-2 border-slate-300 bg-white px-3 py-2 text-sm">
            <option value="">Semua status</option>
            @foreach (\App\Enums\StatusSiswa::cases() as $s)
                <option value="{{ $s->value }}" @selected($filterStatus === $s->value)>{{ ucfirst($s->value) }}</option>
            @endforeach
        </select>

        <x-button :href="route('admin.students.index')" variant="secondary">Reset</x-button>
    </form>

    <div id="hasil" class="overflow-hidden rounded-xl bg-white ring-1 ring-slate-200">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">NISN</th>
                        <th class="px-4 py-3">Nama siswa</th>
                        <th class="px-4 py-3">L/P</th>
                        <th class="px-4 py-3">Kelas</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($students as $siswa)
                        <tr data-saran="{{ $siswa->nama_siswa }} ({{ $siswa->nisn }})" data-url="{{ route('admin.students.edit', $siswa) }}">
                            <td class="whitespace-nowrap px-4 py-3 font-mono text-slate-600">{{ $siswa->nisn }}</td>
                            <td class="whitespace-nowrap px-4 py-3 font-medium text-slate-800">{{ $siswa->nama_siswa }}</td>
                            <td class="px-4 py-3">{{ $siswa->jenis_kelamin->value }}</td>
                            <td class="px-4 py-3">{{ $siswa->classHistories->first()?->kelas ?? '-' }}</td>
                            <td class="whitespace-nowrap px-4 py-3">
                                @if ($siswa->status_aktif === \App\Enums\StatusSiswa::Aktif)
                                    <x-badge variant="success">Aktif</x-badge>
                                @else
                                    <x-badge variant="warning">{{ ucfirst($siswa->status_aktif->value) }}</x-badge>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                <x-button :href="route('admin.students.edit', $siswa)" variant="secondary" size="sm">Edit</x-button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-slate-500">
                                Tidak ada siswa yang cocok. Klik "Tambah siswa" untuk memulai.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($students->hasPages())
            <div class="border-t border-slate-200 px-4 py-3">{{ $students->links() }}</div>
        @endif
    </div>
@endsection
