@extends('layouts.app')

@section('title', (auth()->user()->isPembina() ? 'Jurnal Kegiatan ' : 'Pertemuan ') . $ekskul->nama_ekskul)

@section('content')
    <x-page-header :title="auth()->user()->isPembina() ? 'Jurnal Kegiatan' : 'Pertemuan'" :subtitle="$ekskul->nama_ekskul . ' · ' . ($periode?->label() ?? '(belum ada periode)')">
        <x-button :href="route('extracurriculars.show', $ekskul)" variant="secondary">Kembali</x-button>
        @can('create', [\App\Models\EkskulSession::class, $ekskul])
            <x-button :href="route('sessions.create', $ekskul)">Tambah pertemuan</x-button>
        @endcan
    </x-page-header>

    <div class="overflow-hidden rounded-xl bg-white ring-1 ring-slate-200">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-4 py-3">
            <div class="flex items-center gap-2">
                <h2 class="text-sm font-semibold text-blue-950">{{ auth()->user()->isPembina() ? 'Riwayat jurnal kegiatan' : 'Riwayat pertemuan' }}</h2>
                @if ($periode?->is_locked)
                    <x-badge variant="warning">Periode terkunci</x-badge>
                @endif
            </div>

            <form method="GET" action="{{ route('sessions.index', $ekskul) }}" class="flex gap-2">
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
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Sesi</th>
                        <th class="px-4 py-3">Materi kegiatan</th>
                        <th class="px-4 py-3">Dibuat oleh</th>
                        <th class="px-4 py-3">Absensi</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($sessions ?? [] as $sesi)
                        <tr>
                            <td class="whitespace-nowrap px-4 py-3 font-medium text-slate-800">
                                {{ $sesi->tanggal->format('d-m-Y') }}
                            </td>
                            <td class="px-4 py-3">{{ $sesi->sesi_ke }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $sesi->materi_kegiatan ?: '-' }}</td>
                            <td class="whitespace-nowrap px-4 py-3">{{ $sesi->creator->nama }}</td>
                            <td class="whitespace-nowrap px-4 py-3">
                                @if ($sesi->attendances_count > 0)
                                    <x-badge variant="success">{{ $sesi->attendances_count }} tercatat</x-badge>
                                @else
                                    <x-badge>Belum diisi</x-badge>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex justify-end gap-1.5">
                                    <x-button :href="route('sessions.show', $sesi)" size="sm">Detail jurnal</x-button>
                                    @can('kelolaAbsensi', $sesi)
                                        <x-button :href="route('attendance.edit', $sesi)" variant="secondary" size="sm">Absensi</x-button>
                                        <x-button :href="route('photos.index', $sesi)" variant="secondary" size="sm">Foto</x-button>
                                    @endcan
                                    @if (!$periode->is_locked)
                                        @can('update', $sesi)
                                            <x-button :href="route('sessions.edit', $sesi)" variant="secondary" size="sm">Edit</x-button>
                                        @endcan
                                        @can('delete', $sesi)
                                            <form method="POST" action="{{ route('sessions.destroy', $sesi) }}"
                                                data-confirm="Hapus pertemuan {{ $sesi->tanggal->format('d-m-Y') }} sesi {{ $sesi->sesi_ke }}? Tindakan ini tidak dapat dibatalkan.">
                                                @csrf
                                                @method('DELETE')
                                                <x-button type="submit" variant="danger" size="sm">Hapus</x-button>
                                            </form>
                                        @endcan
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-slate-500">
                                {{ auth()->user()->isPembina() ? 'Belum ada jurnal kegiatan pada periode ini.' : 'Belum ada pertemuan pada periode ini.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($sessions && $sessions->hasPages())
            <div class="border-t border-slate-200 px-4 py-3">{{ $sessions->links() }}</div>
        @endif
    </div>
@endsection
