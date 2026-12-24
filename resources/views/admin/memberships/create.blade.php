@extends('layouts.app')

@section('title', 'Tambah Anggota')

@section('content')
    <x-page-header title="Tambah anggota" :subtitle="$ekskul->nama_ekskul.' · '.$periode->label()">
        <x-button :href="route('extracurriculars.show', [$ekskul, 'periode' => $periode->id])" variant="secondary">Kembali</x-button>
    </x-page-header>

    {{-- Form pencarian (GET) --}}
    <form method="GET" action="{{ route('admin.memberships.create', $ekskul) }}" data-live-search
          class="mb-4 flex flex-wrap gap-2 rounded-xl bg-white p-4 ring-1 ring-slate-200">
        <input type="hidden" name="periode" value="{{ $periode->id }}">
        <input type="text" name="q" value="{{ $kataKunci }}" placeholder="Cari NISN atau nama siswa" autocomplete="off"
               class="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-950 focus:outline-none focus:ring-1 focus:ring-blue-950">
        <x-button type="submit">Cari</x-button>
    </form>

    @error('student_ids')
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $message }}</div>
    @enderror

    {{-- Form simpan (POST). id="hasil" = bagian yang diganti saat mengetik --}}
    <form id="hasil" method="POST" action="{{ route('admin.memberships.store', $ekskul) }}"
          class="overflow-hidden rounded-xl bg-white ring-1 ring-slate-200">
        @csrf
        <input type="hidden" name="periode_id" value="{{ $periode->id }}">

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="w-10 px-4 py-3">
                            <input type="checkbox" data-check-all="student_ids[]" aria-label="Pilih semua di halaman ini">
                        </th>
                        <th class="px-4 py-3">NISN</th>
                        <th class="px-4 py-3">Nama siswa</th>
                        <th class="px-4 py-3">L/P</th>
                        <th class="px-4 py-3">Kelas</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($students as $siswa)
                        <tr>
                            <td class="px-4 py-3">
                                <input type="checkbox" name="student_ids[]" value="{{ $siswa->id }}">
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 font-mono text-slate-600">{{ $siswa->nisn }}</td>
                            <td class="whitespace-nowrap px-4 py-3 font-medium text-slate-800">{{ $siswa->nama_siswa }}</td>
                            <td class="px-4 py-3">{{ $siswa->jenis_kelamin->value }}</td>
                            <td class="px-4 py-3">{{ $siswa->classHistories->first()?->kelas ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-slate-500">
                                Tidak ada siswa aktif yang bisa ditambahkan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 px-4 py-3">
            <p class="text-xs text-slate-500">
                Centang hanya berlaku untuk hasil yang tampil. Simpan dulu sebelum pindah halaman atau mencari nama lain.
            </p>
            <x-button type="submit">Tambahkan yang dipilih</x-button>
        </div>

        @if ($students->hasPages())
            <div class="border-t border-slate-200 px-4 py-3">{{ $students->links() }}</div>
        @endif
    </form>
@endsection
