@extends('layouts.app')

@section('title', $ekskul->nama_ekskul)

@section('content')
    <x-page-header :title="$ekskul->nama_ekskul" :subtitle="'Kode: '.$ekskul->kode_ekskul">
        <x-button :href="route('extracurriculars.index')" variant="secondary">Kembali</x-button>
        @can('update', $ekskul)
            <x-button :href="route('extracurriculars.edit', $ekskul)" variant="secondary">Edit</x-button>
        @endcan
        @can('delete', $ekskul)
            <form method="POST" action="{{ route('extracurriculars.destroy', $ekskul) }}"
                  data-confirm="Hapus ekstrakurikuler {{ $ekskul->nama_ekskul }}? Tindakan ini tidak dapat dibatalkan.">
                @csrf
                @method('DELETE')
                <x-button type="submit" variant="danger">Hapus</x-button>
            </form>
        @endcan
    </x-page-header>

    @unless ($ekskul->pembina->isAktif())
        <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            Akun pembina ({{ $ekskul->pembina->nama }}) sedang nonaktif. Ekskul ini perlu pembina baru.
        </div>
    @endunless

    <div class="mb-4 grid gap-4 sm:grid-cols-3">
        <div class="rounded-xl bg-white p-4 ring-1 ring-slate-200">
            <div class="text-xs text-slate-500">Pembina</div>
            <div class="mt-1 font-medium text-slate-800">{{ $ekskul->pembina->nama }}</div>
            <div class="mt-1 text-xs text-slate-500">
                Pengurus: {{ $ekskul->pengurus->pluck('nama')->join(', ') ?: '-' }}
            </div>
        </div>
        <div class="rounded-xl bg-white p-4 ring-1 ring-slate-200">
            <div class="text-xs text-slate-500">Anggota aktif</div>
            <div class="mt-1 text-2xl font-semibold text-blue-950">{{ $jumlahAnggotaAktif }}</div>
        </div>
        <div class="rounded-xl bg-white p-4 ring-1 ring-slate-200">
            <div class="text-xs text-slate-500">Pertemuan</div>
            <div class="mt-1 text-2xl font-semibold text-blue-950">{{ $jumlahPertemuan }}</div>
        </div>
    </div>

    <div class="overflow-hidden rounded-xl bg-white ring-1 ring-slate-200">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-4 py-3">
            <h2 class="text-sm font-semibold text-blue-950">Daftar anggota</h2>

            <form method="GET" action="{{ route('extracurriculars.show', $ekskul) }}" class="flex gap-2">
                <select name="periode" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm">
                    @foreach ($daftarPeriode as $p)
                        <option value="{{ $p->id }}" @selected($periode?->id === $p->id)>
                            {{ $p->label() }}{{ $p->is_active ? ' (aktif)' : '' }}
                        </option>
                    @endforeach
                </select>
                <x-button type="submit" variant="secondary" size="sm">Tampilkan</x-button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">No</th>
                        <th class="px-4 py-3">NISN</th>
                        <th class="px-4 py-3">Nama siswa</th>
                        <th class="px-4 py-3">L/P</th>
                        <th class="px-4 py-3">Kelas</th>
                        <th class="px-4 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($anggota ?? [] as $m)
                        <tr>
                            <td class="px-4 py-3 text-slate-500">{{ $anggota->firstItem() + $loop->index }}</td>
                            <td class="whitespace-nowrap px-4 py-3 font-mono text-slate-600">{{ $m->student->nisn }}</td>
                            <td class="whitespace-nowrap px-4 py-3 font-medium text-slate-800">{{ $m->student->nama_siswa }}</td>
                            <td class="px-4 py-3">{{ $m->student->jenis_kelamin->value }}</td>
                            <td class="px-4 py-3">{{ $m->student->classHistories->first()?->kelas ?? '-' }}</td>
                            <td class="px-4 py-3">
                                @if ($m->status_keanggotaan === \App\Enums\StatusKeanggotaan::Aktif)
                                    <x-badge variant="success">Aktif</x-badge>
                                @else
                                    <x-badge>Keluar</x-badge>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-slate-500">
                                Belum ada anggota pada periode ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($anggota && $anggota->hasPages())
            <div class="border-t border-slate-200 px-4 py-3">{{ $anggota->links() }}</div>
        @endif
    </div>
@endsection
