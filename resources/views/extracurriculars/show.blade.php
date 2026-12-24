@extends('layouts.app')

@section('title', $ekskul->nama_ekskul)

@section('content')
    @php
        $bisaKelola = auth()->user()->isAdmin() && $periode && !$periode->is_locked;
    @endphp

    <x-page-header :title="$ekskul->nama_ekskul" :subtitle="'Kode: ' . $ekskul->kode_ekskul">
        <x-button :href="route('extracurriculars.index')" variant="secondary">Kembali</x-button>
        <x-button :href="route('sessions.index', $ekskul)" variant="secondary">{{ auth()->user()->isPembina() ? 'Jurnal Kegiatan' : 'Pertemuan' }}</x-button>
        @can('kelolaNilai', $ekskul)
            <x-button :href="route('grades.edit', $ekskul)" variant="secondary">Nilai</x-button>
        @endcan
        @can('unduhLaporan', $ekskul)
            <x-button :href="route('reports.index', $ekskul)" variant="secondary">Laporan</x-button>
        @endcan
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
            <div class="flex items-center gap-2">
                <h2 class="text-sm font-semibold text-blue-950">Daftar anggota</h2>
                @if ($periode?->is_locked)
                    <x-badge variant="warning">Periode terkunci</x-badge>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($bisaKelola)
                    <x-button :href="route('admin.memberships.create', [$ekskul, 'periode' => $periode->id])" size="sm">
                        Tambah anggota
                    </x-button>
                @endif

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
                        @if ($bisaKelola)
                            <th class="px-4 py-3 text-right">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($anggota ?? [] as $m)
                        <tr>
                            <td class="px-4 py-3 text-slate-500">{{ $anggota->firstItem() + $loop->index }}</td>
                            <td class="whitespace-nowrap px-4 py-3 font-mono text-slate-600">{{ $m->student->nisn }}</td>
                            <td class="whitespace-nowrap px-4 py-3 font-medium text-slate-800">
                                {{ $m->student->nama_siswa }}</td>
                            <td class="px-4 py-3">{{ $m->student->jenis_kelamin->value }}</td>
                            <td class="px-4 py-3">{{ $m->student->classHistories->first()?->kelas ?? '-' }}</td>
                            <td class="whitespace-nowrap px-4 py-3">
                                @if ($m->status_keanggotaan === \App\Enums\StatusKeanggotaan::Aktif)
                                    <x-badge variant="success">Aktif</x-badge>
                                @else
                                    <x-badge>Keluar</x-badge>
                                @endif
                            </td>
                            @if ($bisaKelola)
                                <td class="px-4 py-3 text-right">
                                    @if ($m->status_keanggotaan === \App\Enums\StatusKeanggotaan::Aktif)
                                        <form method="POST" action="{{ route('admin.memberships.leave', $m) }}"
                                            data-confirm="Keluarkan {{ $m->student->nama_siswa }} dari {{ $ekskul->nama_ekskul }}? Riwayat absensi dan nilai tetap tersimpan.">
                                            @csrf
                                            <x-button type="submit" variant="danger" size="sm">Keluarkan</x-button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('admin.memberships.reactivate', $m) }}">
                                            @csrf
                                            <x-button type="submit" variant="secondary" size="sm">Aktifkan</x-button>
                                        </form>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $bisaKelola ? 7 : 6 }}" class="px-4 py-10 text-center text-slate-500">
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
