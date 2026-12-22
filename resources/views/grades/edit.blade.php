@extends('layouts.app')

@section('title', 'Nilai ' . $ekskul->nama_ekskul)

@section('content')
    <x-page-header title="Penilaian Akhir"
                   :subtitle="$ekskul->nama_ekskul.' · '.($periode?->label() ?? '(belum ada periode)')">
        <x-button :href="route('extracurriculars.show', $ekskul)" variant="secondary">Kembali</x-button>
    </x-page-header>

    @if ($terkunci && $periode)
        <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            Periode {{ $periode->label() }} terkunci. Nilai hanya dapat dilihat.
        </div>
    @endif

    @error('nilai')
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $message }}</div>
    @enderror

    <div class="overflow-hidden rounded-xl bg-white ring-1 ring-slate-200">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-4 py-3">
            <h2 class="text-sm font-semibold text-blue-950">Daftar anggota ({{ $anggota->count() }})</h2>

            <form method="GET" action="{{ route('grades.edit', $ekskul) }}" class="flex gap-2">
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

        @if ($periode)
            <form method="POST" action="{{ route('grades.update', $ekskul) }}">
                @csrf
                @method('PUT')
                <input type="hidden" name="periode_id" value="{{ $periode->id }}">

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-4 py-3">No</th>
                                <th class="px-4 py-3">Nama siswa</th>
                                <th class="px-4 py-3">Kelas</th>
                                <th class="px-4 py-3">Predikat</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($anggota as $m)
                                <tr>
                                    <td class="px-4 py-3 text-slate-500">{{ $loop->iteration }}</td>
                                    <td class="whitespace-nowrap px-4 py-3">
                                        <span class="font-medium text-slate-800">{{ $m->student->nama_siswa }}</span>
                                        @if ($m->status_keanggotaan === \App\Enums\StatusKeanggotaan::Keluar)
                                            <x-badge class="ml-1">Keluar</x-badge>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">{{ $m->student->classHistories->first()?->kelas ?? '-' }}</td>
                                    <td class="px-4 py-3">
                                        @php $dipilih = old("nilai.{$m->id}.predikat", $m->predikat?->value); @endphp
                                        <select name="nilai[{{ $m->id }}][predikat]" @disabled($terkunci)
                                                class="w-48 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm focus:border-blue-950 focus:outline-none focus:ring-1 focus:ring-blue-950 disabled:bg-slate-50">
                                            <option value="">Belum dinilai</option>
                                            @foreach (\App\Enums\Predikat::cases() as $p)
                                                <option value="{{ $p->value }}" @selected($dipilih === $p->value)>
                                                    {{ $p->label() }}
                                                </option>
                                            @endforeach
                                        </select>
                                        @error("nilai.{$m->id}.predikat")
                                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                        @enderror
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-10 text-center text-slate-500">
                                        Belum ada anggota aktif pada ekskul dan periode ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if (! $terkunci && $anggota->isNotEmpty())
                    <div class="flex items-center justify-between gap-3 border-t border-slate-200 px-4 py-3">
                        <p class="text-xs text-slate-500">Pilih "Belum dinilai" jika siswa belum diberi predikat.</p>
                        <x-button type="submit">Simpan nilai</x-button>
                    </div>
                @endif
            </form>
        @else
            <p class="px-4 py-10 text-center text-sm text-slate-500">Belum ada periode akademik.</p>
        @endif
    </div>
@endsection
