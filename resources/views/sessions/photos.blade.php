@extends('layouts.app')

@section('title', 'Foto Kegiatan')

@section('content')
    <x-page-header title="Foto Kegiatan"
                   :subtitle="$sesi->extracurricular->nama_ekskul.' · '.$sesi->tanggal->format('d-m-Y').' · Sesi '.$sesi->sesi_ke">
        <x-button :href="route('sessions.index', ['extracurricular' => $sesi->extracurricular_id, 'periode' => $sesi->academic_year_id])"
                  variant="secondary">Kembali</x-button>
    </x-page-header>

    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $errors->first() }}</div>
    @endif

    @can('kelolaAbsensi', $sesi)
    @if (! $sesi->academicYear->is_locked && $sesi->photos->count() < 3)
        <form method="POST" action="{{ route('photos.store', $sesi) }}" enctype="multipart/form-data"
              class="mb-4 flex flex-wrap items-center gap-3 rounded-xl bg-white p-4 ring-1 ring-slate-200">
            @csrf
            <input type="file" name="foto[]" accept="image/jpeg,image/png" multiple required class="text-sm">
            <x-button type="submit">Upload</x-button>
            <span class="text-xs text-slate-500">Sisa {{ 3 - $sesi->photos->count() }} foto, maks. 5 MB per foto.</span>
        </form>
    @endif
    @endcan

    <div class="grid gap-4 sm:grid-cols-3">
        @forelse ($sesi->photos as $foto)
            <div class="rounded-xl bg-white p-3 ring-1 ring-slate-200">
                <a href="{{ route('photos.show', [$sesi, $foto]) }}" target="_blank">
                    <img src="{{ route('photos.show', [$sesi, $foto]) }}" alt="Foto kegiatan"
                         class="h-48 w-full rounded-lg object-cover">
                </a>
                @can('kelolaAbsensi', $sesi)
                    @unless ($sesi->academicYear->is_locked)
                        <form method="POST" action="{{ route('photos.destroy', [$sesi, $foto]) }}"
                              data-confirm="Hapus foto ini?" class="mt-2">
                            @csrf
                            @method('DELETE')
                            <x-button type="submit" variant="danger" size="sm">Hapus</x-button>
                        </form>
                    @endunless
                @endcan
            </div>
        @empty
            <p class="text-sm text-slate-500">Belum ada foto.</p>
        @endforelse
    </div>
@endsection
