@extends('layouts.app')

@section('title', 'Dashboard Admin')

@section('content')
    <div class="space-y-4">
        <div class="grid items-start gap-3 md:grid-cols-3">
            <div class="rounded-xl bg-white p-4">
                <div class="text-xs text-slate-500">Siswa aktif</div>
                <div class="mt-1 text-2xl font-bold tabular-nums text-navy">{{ $jumlahSiswa }}</div>
            </div>

            <div class="rounded-xl bg-white p-4">
                <div class="text-xs text-slate-500">Siswa sudah ikut ekskul</div>
                <div class="mt-1 text-2xl font-bold tabular-nums text-navy">{{ $siswaIkutEkskul }}</div>
            </div>

                        {{-- Kotak pemicu pop-up --}}
            <button type="button" popovertarget="popup-peringatan" class="cursor-pointer rounded-xl bg-white p-4 text-left">
                <span class="block text-xs text-slate-500">Perlu ditindak (klik untuk detail)</span>
                <span @class(['mt-1 block text-2xl font-bold tabular-nums', 'text-amber-600' => $peringatan, 'text-navy' => ! $peringatan])>
                    {{ count($peringatan) }}
                </span>
            </button>

            {{-- Isi pop-up, tersembunyi sampai kotak di atas diklik --}}
            <div id="popup-peringatan" popover
                 class="m-auto max-h-[80vh] w-[min(28rem,calc(100%-2rem))] overflow-y-auto rounded-xl bg-white p-5 text-slate-800 shadow-xl backdrop:bg-black/50">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="font-bold text-navy">Perlu ditindak</h2>
                    <x-button popovertarget="popup-peringatan" popovertargetaction="hide" variant="secondary" size="sm">Tutup</x-button>
                </div>
                <ul class="mt-3 divide-y divide-slate-100 text-sm">
                    @forelse ($peringatan as $p)
                        <li class="py-2">
                            <a href="{{ route('extracurriculars.show', $p['ekskul']) }}" class="font-semibold text-royal hover:underline">{{ $p['ekskul']->nama_ekskul }}</a>:
                            {{ $p['pesan'] }}
                        </li>
                    @empty
                        <li class="py-2 text-slate-500">Tidak ada yang perlu ditindak.</li>
                    @endforelse
                </ul>
            </div>
        </div>
        {{-- Data ekstrakurikuler --}}
        <section class="rounded-xl bg-white p-4 sm:p-5">
            <div class="flex items-center justify-between gap-3">
                <h2 class="font-bold text-navy">Data ekstrakurikuler ({{ $ekskulList->count() }})</h2>
                <x-button :href="route('extracurriculars.create')" size="sm">Tambah ekskul</x-button>
            </div>
            <div class="mt-3 overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="text-left text-xs text-slate-500">
                        <tr>
                            <th class="py-2 pr-3 font-medium">Kode</th>
                            <th class="py-2 pr-3 font-medium">Ekstrakurikuler</th>
                            <th class="py-2 pr-3 text-right font-medium">Anggota aktif</th>
                            <th class="py-2 text-right font-medium">Pertemuan</th>
                            <th class="py-2 pl-3 text-right font-medium">Pertemuan terakhir</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($ekskulList as $ekskul)
                            <tr>
                                <td class="py-3 pr-3 text-slate-500">{{ $ekskul->kode_ekskul }}</td>
                                <td class="py-3 pr-3">
                                    <a href="{{ route('extracurriculars.show', $ekskul) }}"
                                        class="font-medium text-royal hover:underline">
                                        {{ $ekskul->nama_ekskul }}
                                    </a>
                                </td>
                                <td class="py-3 pr-3 text-right tabular-nums">{{ $ekskul->anggota_count }}</td>
                                <td class="py-3 text-right tabular-nums">{{ $ekskul->pertemuan_count }}</td>
                                <td class="whitespace-nowrap py-3 pl-3 text-right tabular-nums">
                                    {{ $ekskul->pertemuan_terakhir ? \Illuminate\Support\Carbon::parse($ekskul->pertemuan_terakhir)->format('d-m-Y') : 'Belum ada' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-10 text-center text-slate-500">Belum ada ekstrakurikuler.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <div class="grid gap-4 xl:grid-cols-2">
            {{-- Pembina dan ekskul yang diampu --}}
            <section class="min-w-0 rounded-xl bg-white p-4 sm:p-5">
                <h2 class="font-bold text-navy">Pembina ({{ $pembinaList->count() }})</h2>
                <ul class="mt-2 divide-y divide-slate-100 text-sm">
                    @forelse ($pembinaList as $pembina)
                        <li class="py-3">
                            <a href="{{ route('admin.users.edit', $pembina) }}"
                                class="font-medium text-royal hover:underline">{{ $pembina->nama }}</a>
                            @unless ($pembina->isAktif())
                                <x-badge variant="warning">Nonaktif</x-badge>
                            @endunless
                            <div class="mt-1 text-slate-500">
                                {{ $pembina->ekskulDibina->sortBy('nama_ekskul')->pluck('nama_ekskul')->join(', ') ?: 'Belum mengampu ekskul' }}
                            </div>
                        </li>
                    @empty
                        <li class="py-10 text-center text-slate-500">Belum ada pembina. Tambahkan lewat menu Pengguna.</li>
                    @endforelse
                </ul>
            </section>

            {{-- Pengurus dan ekskul tugasnya --}}
            <section class="min-w-0 rounded-xl bg-white p-4 sm:p-5">
                <h2 class="font-bold text-navy">Pengurus ({{ $pengurusList->count() }})</h2>
                <ul class="mt-2 divide-y divide-slate-100 text-sm">
                    @forelse ($pengurusList as $pengurus)
                        <li class="py-3">
                            <a href="{{ route('admin.users.edit', $pengurus) }}"
                                class="font-medium text-royal hover:underline">{{ $pengurus->nama }}</a>
                            @unless ($pengurus->isAktif())
                                <x-badge variant="warning">Nonaktif</x-badge>
                            @endunless
                            <div class="mt-1 text-slate-500">
                                {{ $pengurus->extracurricular?->nama_ekskul ?? 'Belum ditugaskan' }}</div>
                        </li>
                    @empty
                        <li class="py-10 text-center text-slate-500">Belum ada pengurus. Tambahkan lewat menu Pengguna.</li>
                    @endforelse
                </ul>
            </section>
        </div>
    </div>
@endsection
