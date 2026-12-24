@extends('layouts.app')

@section('title', 'Ekstrakurikuler')

@section('content')
    <x-page-header title="Ekstrakurikuler"
                   :subtitle="'Statistik periode '.($periode?->label() ?? '(belum ada periode aktif)')">
        @can('create', \App\Models\Extracurricular::class)
            <x-button :href="route('extracurriculars.create')">Tambah ekskul</x-button>
        @endcan
    </x-page-header>

    <form method="GET" action="{{ route('extracurriculars.index') }}"
          class="mb-4 flex flex-wrap gap-2 rounded-xl bg-white p-4 ring-1 ring-slate-200" data-live-search>
        <input type="text" name="q" value="{{ $kataKunci }}" placeholder="Cari kode atau nama ekskul"
               class="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-950 focus:outline-none focus:ring-1 focus:ring-blue-950">
        <x-button type="submit">Cari</x-button>
        <x-button :href="route('extracurriculars.index')" variant="secondary">Reset</x-button>
    </form>

    <div id="hasil" class="overflow-hidden rounded-xl bg-white ring-1 ring-slate-200">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Kode</th>
                        <th class="px-4 py-3">Nama</th>
                        <th class="px-4 py-3">Pembina</th>
                        <th class="px-4 py-3 text-right">Anggota aktif</th>
                        <th class="px-4 py-3 text-right">Pertemuan</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($ekskulList as $ekskul)
                        <tr>
                            <td class="whitespace-nowrap px-4 py-3 font-mono text-slate-600">{{ $ekskul->kode_ekskul }}</td>
                            <td class="whitespace-nowrap px-4 py-3 font-medium text-slate-800">{{ $ekskul->nama_ekskul }}</td>
                            <td class="whitespace-nowrap px-4 py-3">
                                {{ $ekskul->pembina->nama }}
                                @unless ($ekskul->pembina->isAktif())
                                    <x-badge variant="warning" class="ml-1">Pembina nonaktif</x-badge>
                                @endunless
                            </td>
                            <td class="px-4 py-3 text-right">{{ $ekskul->anggota_count }}</td>
                            <td class="px-4 py-3 text-right">{{ $ekskul->pertemuan_count }}</td>
                            <td class="px-4 py-3">
                                <div class="flex justify-end gap-1.5">
                                    <x-button :href="route('extracurriculars.show', $ekskul)" variant="secondary" size="sm">Detail</x-button>
                                    @can('update', $ekskul)
                                        <x-button :href="route('extracurriculars.edit', $ekskul)" variant="secondary" size="sm">Edit</x-button>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-slate-500">
                                @if (auth()->user()->isAdmin())
                                    Belum ada ekstrakurikuler yang cocok. Klik "Tambah ekskul" untuk memulai.
                                @else
                                    Belum ada ekstrakurikuler yang terhubung dengan akun Anda. Hubungi admin sekolah.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($ekskulList->hasPages())
            <div class="border-t border-slate-200 px-4 py-3">{{ $ekskulList->links() }}</div>
        @endif
    </div>
@endsection
