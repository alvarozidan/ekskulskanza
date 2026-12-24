@extends('layouts.app')

@section('title', $judul)

@section('content')
    @php
        $maks = max(1, collect($grafik)->max(fn ($g) => max($g['hadir'], $g['tidak'])));
        $total = array_sum($absensi);
        $warna = ['Hadir' => '#142B55', 'Sakit' => '#2457C5', 'Izin' => '#F4C430', 'Alpa' => '#DC2626'];

        // Potongan lingkaran untuk conic-gradient.
        $posisi = 0;
        $potongan = [];
        foreach ($absensi as $nama => $jumlah) {
            $sampai = $posisi + ($total ? $jumlah / $total * 100 : 0);
            $potongan[] = "{$warna[$nama]} {$posisi}% {$sampai}%";
            $posisi = $sampai;
        }
        $lingkaran = $total ? 'conic-gradient('.implode(', ', $potongan).')' : '#E8EDF5';

        $ekskulPertama = $ekskulList->first();
    @endphp

    <div class="space-y-4">
        {{-- Ringkasan utama --}}
        <div @class(['grid grid-cols-2 gap-3', 'lg:grid-cols-5' => count($kartu) === 5, 'lg:grid-cols-4' => count($kartu) === 4])>
            @foreach ($kartu as $k)
                <div class="flex items-center gap-3 rounded-xl bg-white p-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-canvas text-royal">
                        <x-icon :name="$k['icon']" />
                    </span>
                    <div class="min-w-0">
                        <div class="text-xs leading-tight text-slate-500">{{ $k['label'] }}</div>
                        <div class="text-xl font-bold tabular-nums text-navy">{{ $k['angka'] }}</div>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Grafik kehadiran menggunakan seluruh lebar konten --}}
        <section class="rounded-xl bg-white p-4 sm:p-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-bold text-navy">Kehadiran per bulan</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Perbandingan jumlah kehadiran dan ketidakhadiran.</p>
                </div>
                <div class="flex items-center gap-4 text-xs text-slate-500">
                    <span class="flex items-center gap-1.5"><i class="h-2 w-2 rounded-full bg-navy"></i>Hadir</span>
                    <span class="flex items-center gap-1.5"><i class="h-2 w-2 rounded-full bg-gold"></i>Tidak hadir</span>
                </div>
            </div>

            @if ($total)
                <div class="mt-5 flex h-52 items-end gap-2 sm:gap-4">
                    @foreach ($grafik as $g)
                        <div class="flex h-full min-w-0 flex-1 flex-col items-center gap-2">
                            <div class="flex w-full flex-1 items-end justify-center gap-1 border-b border-slate-200"
                                 role="img" aria-label="{{ $g['label'] }}: {{ $g['hadir'] }} hadir, {{ $g['tidak'] }} tidak hadir">
                                <div class="w-3 max-w-[35%] rounded-t-md bg-navy sm:w-5" style="height: {{ $g['hadir'] / $maks * 100 }}%" title="{{ $g['hadir'] }} hadir"></div>
                                <div class="w-3 max-w-[35%] rounded-t-md bg-gold sm:w-5" style="height: {{ $g['tidak'] / $maks * 100 }}%" title="{{ $g['tidak'] }} tidak hadir"></div>
                            </div>
                            <span class="text-xs text-slate-500">{{ $g['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="py-14 text-center text-sm text-slate-500">
                    Belum ada absensi pada periode ini. Grafik muncul setelah absensi diisi.
                </p>
            @endif
        </section>

        {{-- Aktivitas dan ringkasan absensi --}}
        <div class="grid gap-4 xl:grid-cols-[minmax(0,1.65fr)_minmax(17rem,1fr)]">
            <section class="min-w-0 rounded-xl bg-white p-4 sm:p-5">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="font-bold text-navy">Pertemuan terbaru</h2>
                    <span class="text-xs text-slate-400">Aktivitas terkini</span>
                </div>
                <div class="mt-2 overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="text-left text-xs text-slate-400">
                            <tr>
                                <th class="py-2 pr-3 font-medium">Tanggal</th>
                                <th class="py-2 pr-3 font-medium">Ekskul</th>
                                <th class="py-2 pr-3 font-medium">Materi</th>
                                <th class="py-2 text-right font-medium">Hadir</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($terbaru as $s)
                                <tr>
                                    <td class="whitespace-nowrap py-3 pr-3">
                                        <a href="{{ route('attendance.edit', $s) }}" class="font-medium text-royal hover:underline">
                                            {{ $s->tanggal->format('d-m-Y') }}
                                        </a>
                                    </td>
                                    <td class="whitespace-nowrap py-3 pr-3">{{ $s->extracurricular->nama_ekskul }}</td>
                                    <td class="max-w-40 truncate py-3 pr-3 text-slate-500">{{ $s->materi_kegiatan ?: '-' }}</td>
                                    <td class="whitespace-nowrap py-3 text-right tabular-nums">
                                        {{ $s->h + $s->s + $s->i + $s->a ? $s->h.' / '.($s->h + $s->s + $s->i + $s->a) : 'Belum diisi' }}
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="py-10 text-center text-slate-500">Belum ada pertemuan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="rounded-xl bg-white p-4 sm:p-5">
                <h2 class="font-bold text-navy">Ringkasan absensi</h2>
                <div class="mt-4 flex items-center gap-5">
                    <div class="flex h-28 w-28 shrink-0 items-center justify-center rounded-full" style="background: {{ $lingkaran }}">
                        <div class="flex h-20 w-20 items-center justify-center rounded-full bg-white text-xl font-bold text-navy">
                            {{ $persenHadir === null ? '-' : $persenHadir.'%' }}
                        </div>
                    </div>
                    <dl class="grid min-w-0 flex-1 grid-cols-2 gap-x-3 gap-y-3 text-sm">
                        @foreach ($absensi as $nama => $jumlah)
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5">
                                    <i class="h-2 w-2 shrink-0 rounded-full" style="background: {{ $warna[$nama] }}"></i>
                                    <dt class="truncate text-slate-500">{{ $nama }}</dt>
                                </div>
                                <dd class="pl-3.5 font-semibold tabular-nums text-navy">{{ $jumlah }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
            </section>
        </div>

        {{-- Aksi cepat --}}
        <section class="flex flex-col gap-3 rounded-xl bg-navy p-4 text-white sm:flex-row sm:items-center sm:justify-between sm:p-5">
            <div>
                <h2 class="font-bold">{{ auth()->user()->isAdmin() ? 'Tambahkan data siswa' : 'Lihat rekap kegiatan' }}</h2>
                <p class="mt-1 text-sm text-blue-100">
                    {{ auth()->user()->isAdmin() ? 'Import data siswa, kelas, dan ekstrakurikuler sekaligus dari Excel.' : 'Unduh laporan kegiatan ekstrakurikuler dalam format Excel atau PDF.' }}
                </p>
            </div>
            @if (auth()->user()->isAdmin())
                <a href="{{ route('admin.students.import.form') }}" class="inline-flex shrink-0 items-center justify-center rounded-lg bg-gold px-4 py-2.5 text-sm font-semibold text-navy hover:brightness-95">Import siswa</a>
            @elseif ($ekskulPertama)
                <a href="{{ route('reports.index', $ekskulPertama) }}" class="inline-flex shrink-0 items-center justify-center rounded-lg bg-gold px-4 py-2.5 text-sm font-semibold text-navy hover:brightness-95">Lihat laporan</a>
            @endif
        </section>
    </div>
@endsection
