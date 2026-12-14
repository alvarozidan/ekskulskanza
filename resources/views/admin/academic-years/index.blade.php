@extends('layouts.app')

@section('title', 'Tahun Ajaran')

@section('content')
    <x-page-header title="Tahun Ajaran dan Semester"
                   subtitle="Hanya satu periode yang boleh aktif. Periode terkunci tidak dapat diubah.">
        <x-button :href="route('admin.academic-years.create')">Tambah periode</x-button>
    </x-page-header>

    <div class="overflow-hidden rounded-xl bg-white ring-1 ring-slate-200">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Tahun ajaran</th>
                        <th class="px-4 py-3">Semester</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($periodeList as $periode)
                        <tr>
                            <td class="whitespace-nowrap px-4 py-3 font-medium text-slate-800">{{ $periode->tahun_ajaran }}</td>
                            <td class="whitespace-nowrap px-4 py-3">{{ $periode->semester->value }}</td>
                            <td class="whitespace-nowrap px-4 py-3">
                                <div class="flex gap-1.5">
                                    @if ($periode->is_active)
                                        <x-badge variant="success">Aktif</x-badge>
                                    @endif
                                    @if ($periode->is_locked)
                                        <x-badge variant="warning">Terkunci</x-badge>
                                    @endif
                                    @if (! $periode->is_active && ! $periode->is_locked)
                                        <x-badge>Nonaktif</x-badge>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap justify-end gap-1.5">
                                    @if (! $periode->is_active && ! $periode->is_locked)
                                        <form method="POST" action="{{ route('admin.academic-years.activate', $periode) }}"
                                              data-confirm="Jadikan {{ $periode->label() }} sebagai periode aktif? Periode aktif sebelumnya akan dinonaktifkan.">
                                            @csrf
                                            <x-button type="submit" variant="secondary" size="sm">Aktifkan</x-button>
                                        </form>
                                    @endif

                                    @if ($periode->is_locked)
                                        <form method="POST" action="{{ route('admin.academic-years.unlock', $periode) }}"
                                              data-confirm="Buka kunci {{ $periode->label() }}? Data pada periode ini dapat diubah kembali.">
                                            @csrf
                                            <x-button type="submit" variant="secondary" size="sm">Buka kunci</x-button>
                                        </form>
                                    @elseif (! $periode->is_active)
                                        <form method="POST" action="{{ route('admin.academic-years.lock', $periode) }}"
                                              data-confirm="Kunci {{ $periode->label() }}? Nilai dan data pada periode ini tidak dapat diubah sampai kunci dibuka.">
                                            @csrf
                                            <x-button type="submit" variant="secondary" size="sm">Kunci</x-button>
                                        </form>
                                    @endif

                                    @if (! $periode->is_locked)
                                        <x-button :href="route('admin.academic-years.edit', $periode)" variant="secondary" size="sm">Edit</x-button>
                                    @endif

                                    @if (! $periode->is_active && ! $periode->is_locked)
                                        <form method="POST" action="{{ route('admin.academic-years.destroy', $periode) }}"
                                              data-confirm="Hapus {{ $periode->label() }}? Tindakan ini tidak dapat dibatalkan.">
                                            @csrf
                                            @method('DELETE')
                                            <x-button type="submit" variant="danger" size="sm">Hapus</x-button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-10 text-center text-slate-500">
                                Belum ada periode. Klik "Tambah periode" untuk memulai.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($periodeList->hasPages())
            <div class="border-t border-slate-200 px-4 py-3">{{ $periodeList->links() }}</div>
        @endif
    </div>
@endsection
