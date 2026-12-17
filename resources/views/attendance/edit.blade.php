@extends('layouts.app')

@section('title', 'Absensi')

@section('content')
    <x-page-header title="Absensi"
                   :subtitle="$sesi->extracurricular->nama_ekskul.' · '.$sesi->tanggal->format('d-m-Y').' · Sesi '.$sesi->sesi_ke">
        <x-button :href="route('sessions.index', ['extracurricular' => $sesi->extracurricular_id, 'periode' => $sesi->academic_year_id])"
                  variant="secondary">Kembali</x-button>
    </x-page-header>

    @if ($terkunci)
        <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            Periode {{ $sesi->academicYear->label() }} terkunci. Absensi hanya dapat dilihat.
        </div>
    @endif

    @if ($sesi->materi_kegiatan)
        <div class="mb-4 rounded-xl bg-white p-4 text-sm ring-1 ring-slate-200">
            <div class="text-xs text-slate-500">Materi kegiatan</div>
            <div class="mt-1 text-slate-800">{{ $sesi->materi_kegiatan }}</div>
        </div>
    @endif

    @error('absensi')
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $message }}</div>
    @enderror

    <form method="POST" action="{{ route('attendance.update', $sesi) }}"
          class="overflow-hidden rounded-xl bg-white ring-1 ring-slate-200">
        @csrf
        @method('PUT')

        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-4 py-3">
            <h2 class="text-sm font-semibold text-blue-950">Daftar anggota ({{ $anggota->count() }})</h2>
            @unless ($terkunci)
                <x-button type="button" variant="secondary" size="sm" data-set-all="H">Semua hadir</x-button>
            @endunless
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">No</th>
                        <th class="px-4 py-3">Nama siswa</th>
                        <th class="px-4 py-3">Kelas</th>
                        <th class="px-4 py-3">Kehadiran</th>
                        <th class="px-4 py-3">Catatan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($anggota as $m)
                        @php
                            $ada = $absensi->get($m->id);
                            // Periode terkunci: tampilkan apa adanya, jangan menampilkan "Hadir" palsu.
                            $nilai = old("absensi.{$m->id}.status", $ada?->status->value ?? ($terkunci ? null : 'H'));
                        @endphp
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
                                <div class="flex gap-1.5">
                                    @foreach (\App\Enums\StatusKehadiran::cases() as $st)
                                        <label title="{{ $st->label() }}"
                                               class="flex cursor-pointer items-center gap-1 rounded-lg px-2 py-1 text-xs ring-1 ring-slate-300 has-[:checked]:bg-blue-950 has-[:checked]:text-white has-[:checked]:ring-blue-950">
                                            <input type="radio" class="sr-only"
                                                   name="absensi[{{ $m->id }}][status]" value="{{ $st->value }}"
                                                   @checked($nilai === $st->value) @disabled($terkunci)>
                                            {{ $st->value }}
                                        </label>
                                    @endforeach
                                </div>
                                @error("absensi.{$m->id}.status")
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            </td>
                            <td class="px-4 py-3">
                                <input type="text" name="absensi[{{ $m->id }}][catatan]" maxlength="255"
                                       value="{{ old("absensi.{$m->id}.catatan", $ada?->catatan) }}"
                                       placeholder="Opsional, mis. sakit demam" @disabled($terkunci)
                                       class="w-full min-w-48 rounded-lg border border-slate-300 px-3 py-1.5 text-sm focus:border-blue-950 focus:outline-none focus:ring-1 focus:ring-blue-950 disabled:bg-slate-50">
                                @error("absensi.{$m->id}.catatan")
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-slate-500">
                                Belum ada anggota aktif pada ekskul dan periode ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if (! $terkunci && $anggota->isNotEmpty())
            <div class="flex items-center justify-between gap-3 border-t border-slate-200 px-4 py-3">
                <p class="text-xs text-slate-500">H = Hadir, S = Sakit, I = Izin, A = Alpa. Data baru tersimpan setelah tombol ditekan.</p>
                <x-button type="submit">Simpan absensi</x-button>
            </div>
        @endif
    </form>
@endsection
