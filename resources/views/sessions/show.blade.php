@extends('layouts.app')

@section('title', 'Detail Jurnal')

@section('content')
    <x-page-header title="Detail Jurnal Kegiatan" :subtitle="$sesi->extracurricular->nama_ekskul .
        ' · ' .
        $sesi->tanggal->format('d-m-Y') .
        ' · Sesi ' .
        $sesi->sesi_ke">
        <x-button :href="route('sessions.index', [
            'extracurricular' => $sesi->extracurricular_id,
            'periode' => $sesi->academic_year_id,
        ])" variant="secondary">Kembali ke pertemuan</x-button>
        @can('kelolaAbsensi', $sesi)
            <x-button :href="route('attendance.edit', $sesi)" variant="secondary">Kelola absensi</x-button>
        @endcan
    </x-page-header>

    <div class="mb-4 grid gap-4 md:grid-cols-3">
        <section class="rounded-xl bg-white p-4 ring-1 ring-slate-200 md:col-span-2">
            <div class="text-xs font-medium uppercase tracking-wide text-slate-500">Materi kegiatan</div>
            <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-800">
                {{ $sesi->materi_kegiatan ?: 'Belum ada materi kegiatan yang dicatat.' }}</p>
        </section>
        <section class="rounded-xl bg-white p-4 ring-1 ring-slate-200">
            <div class="text-xs font-medium uppercase tracking-wide text-slate-500">Informasi pertemuan</div>
            <dl class="mt-3 space-y-2 text-sm">
                <div class="flex justify-between gap-3">
                    <dt class="text-slate-500">Periode</dt>
                    <dd class="text-right font-medium text-slate-800">{{ $sesi->academicYear->label() }}</dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-slate-500">Tanggal</dt>
                    <dd class="font-medium text-slate-800">{{ $sesi->tanggal->format('d-m-Y') }}</dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-slate-500">Sesi</dt>
                    <dd class="font-medium text-slate-800">{{ $sesi->sesi_ke }}</dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="text-slate-500">Diinput oleh</dt>
                    <dd class="text-right font-medium text-slate-800">{{ $sesi->creator?->nama ?? '-' }}</dd>
                </div>
            </dl>
        </section>
    </div>

    {{-- Rekapitulasi kehadiran --}}
    <section class="mb-4 overflow-hidden rounded-xl bg-white ring-1 ring-slate-200" id="attendance-summary">

        <div class="border-b border-slate-200 px-4 py-3">
            <h2 class="text-sm font-semibold text-blue-950">
                Rekapitulasi kehadiran
            </h2>
            <p class="mt-1 text-xs text-slate-500">
                {{ $anggota->count() }} anggota dalam daftar pertemuan.
                Klik status untuk melihat rincian.
            </p>
        </div>

        <div class="grid grid-cols-2 gap-px bg-slate-200 sm:grid-cols-4">
            @foreach ([['H', 'Hadir', 'success'], ['S', 'Sakit', 'warning'], ['I', 'Izin', 'info'], ['A', 'Alpa', 'danger']] as [$kode, $label, $variant])
                <button type="button" data-attendance-filter="{{ $kode }}" aria-expanded="false"
                    class="bg-white p-4 text-left transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-blue-500">

                    <div class="text-xs font-medium text-slate-500">
                        {{ $label }}
                    </div>

                    <div class="mt-1 text-2xl font-semibold tracking-tight text-blue-950">
                        {{ $rekap->get($kode, 0) }}
                    </div>

                    <div class="mt-2 text-xs text-blue-600">
                        Lihat anggota →
                    </div>
                </button>
            @endforeach
        </div>
    </section>

    {{-- Rincian kehadiran (awalnya disembunyikan) --}}
    <section id="attendance-detail" class="mb-4 hidden overflow-hidden rounded-xl bg-white ring-1 ring-slate-200">

        <div class="flex items-center justify-between gap-3 border-b border-slate-200 px-4 py-3">
            <div>
                <h2 id="attendance-detail-title" class="text-sm font-semibold text-blue-950">
                    Rincian kehadiran
                </h2>
                <p id="attendance-detail-count" class="mt-1 text-xs text-slate-500">
                </p>
            </div>

            <button type="button" id="close-attendance-detail"
                class="rounded-lg px-3 py-2 text-xs font-medium text-slate-600 hover:bg-slate-100">
                Tutup ✕
            </button>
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

                <tbody id="attendance-detail-body" class="divide-y divide-slate-100">

                    @foreach ($anggota as $m)
                        @php($catatan = $absensi->get($m->id))

                        <tr data-attendance-status="{{ $catatan?->status->value ?? 'B' }}" class="attendance-row">

                            <td class="px-4 py-3 text-slate-500">
                                {{ $loop->iteration }}
                            </td>

                            <td class="whitespace-nowrap px-4 py-3 font-medium text-slate-800">
                                {{ $m->student->nama_siswa }}
                            </td>

                            <td class="px-4 py-3 text-slate-600">
                                {{ $m->student->classHistories->first()?->kelas ?? '-' }}
                            </td>

                            <td class="px-4 py-3">
                                @if ($catatan)
                                    @php($status = $catatan->status)

                                    <x-badge :variant="match ($status->value) {
                                        'H' => 'success',
                                        'S' => 'warning',
                                        'I' => 'info',
                                        default => 'danger',
                                    }">
                                        {{ $status->label() }}
                                    </x-badge>
                                @else
                                    <x-badge>Belum diisi</x-badge>
                                @endif
                            </td>

                            <td class="px-4 py-3 text-slate-600">
                                {{ $catatan?->catatan ?: '-' }}
                            </td>
                        </tr>
                    @endforeach

                    <tr id="attendance-empty" class="hidden">
                        <td colspan="5" class="px-4 py-8 text-center text-slate-500">
                            Tidak ada anggota dengan status ini.
                        </td>
                    </tr>

                </tbody>
            </table>
        </div>
    </section>

    <section class="overflow-hidden rounded-xl bg-white ring-1 ring-slate-200">
        <div class="flex items-center justify-between gap-3 border-b border-slate-200 px-4 py-3">
            <div>
                <h2 class="text-sm font-semibold text-blue-950">Dokumentasi kegiatan</h2>
                <p class="mt-1 text-xs text-slate-500">Foto yang diunggah oleh pengurus</p>
            </div>
            @can('kelolaAbsensi', $sesi)
                <x-button :href="route('photos.index', $sesi)" variant="secondary" size="sm">Kelola foto</x-button>
            @endcan
        </div>
        <div class="p-4">
            @if ($sesi->photos->isNotEmpty())
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($sesi->photos as $foto)
                        <a href="{{ route('photos.show', [$sesi, $foto]) }}" target="_blank"
                            class="group block overflow-hidden rounded-lg bg-slate-100 ring-1 ring-slate-200">
                            <img src="{{ route('photos.show', [$sesi, $foto]) }}"
                                alt="Dokumentasi {{ $sesi->extracurricular->nama_ekskul }}"
                                class="h-52 w-full object-cover transition duration-200 group-hover:scale-[1.02]">
                        </a>
                    @endforeach
                </div>
            @else
                <p class="py-6 text-center text-sm text-slate-500">Belum ada dokumentasi untuk pertemuan ini.</p>
            @endif
        </div>
    </section>
@endsection


<script>
document.addEventListener('DOMContentLoaded', function () {
    const filterButtons = document.querySelectorAll('[data-attendance-filter]');
    const detailSection = document.getElementById('attendance-detail');
    const detailTitle = document.getElementById('attendance-detail-title');
    const detailCount = document.getElementById('attendance-detail-count');
    const closeButton = document.getElementById('close-attendance-detail');
    const rows = document.querySelectorAll('.attendance-row');
    const emptyMessage = document.getElementById('attendance-empty');

    const labels = {
        H: 'Hadir',
        S: 'Sakit',
        I: 'Izin',
        A: 'Alpa'
    };

    let activeStatus = null;

    function closeDetail() {
        detailSection.classList.add('hidden');
        activeStatus = null;

        filterButtons.forEach(button => {
            button.setAttribute('aria-expanded', 'false');
            button.classList.remove('bg-blue-50');
        });
    }

    filterButtons.forEach(button => {
        button.addEventListener('click', function () {
            const status = this.dataset.attendanceFilter;

            // Jika status yang sama diklik, tutup rincian
            if (activeStatus === status) {
                closeDetail();
                return;
            }

            activeStatus = status;

            // Update tampilan tombol
            filterButtons.forEach(item => {
                item.setAttribute('aria-expanded', 'false');
                item.classList.remove('bg-blue-50');
            });

            this.setAttribute('aria-expanded', 'true');
            this.classList.add('bg-blue-50');

            // Filter anggota berdasarkan status
            let total = 0;

            rows.forEach(row => {
                const match = row.dataset.attendanceStatus === status;

                row.classList.toggle('hidden', !match);

                if (match) total++;
            });

            // Tampilkan informasi
            detailTitle.textContent = 'Anggota ' + labels[status];
            detailCount.textContent = total + ' anggota ditemukan';

            emptyMessage.classList.toggle('hidden', total > 0);

            detailSection.classList.remove('hidden');
        });
    });

    closeButton.addEventListener('click', closeDetail);
});
</script>
