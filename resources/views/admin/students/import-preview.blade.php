@extends('layouts.app')

@section('title', 'Pratinjau Import')

@section('content')
    @php $jumlah = collect($hasil)->countBy('status'); @endphp

    <x-page-header title="Pratinjau Import"
                   :subtitle="'Baru: '.$jumlah->get('Baru', 0).' · Diperbarui: '.$jumlah->get('Diperbarui', 0).' · Tidak berubah: '.$jumlah->get('Tidak berubah', 0).' · Error: '.$jumlah->get('Error', 0)">
        <x-button :href="route('admin.students.import.form')" variant="secondary">Batal</x-button>
        @if ($jumlah->get('Baru', 0) + $jumlah->get('Diperbarui', 0) > 0)
            <form method="POST" action="{{ route('admin.students.import.store') }}">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <x-button type="submit">Konfirmasi import</x-button>
            </form>
        @endif
    </x-page-header>

    <div class="overflow-x-auto rounded-xl bg-white ring-1 ring-slate-200">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                <tr>
                    @foreach (['Baris', 'NISN', 'Nama', 'L/P', 'Kelas', 'Ekskul ditambah', 'Status', 'Keterangan'] as $judul)
                        <th class="px-4 py-3">{{ $judul }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($hasil as $h)
                    <tr @class(['bg-red-50' => $h['status'] === 'Error'])>
                        <td class="px-4 py-2">{{ implode(', ', $h['baris']) }}</td>
                        <td class="px-4 py-2 font-mono">{{ $h['nisn'] }}</td>
                        <td class="whitespace-nowrap px-4 py-2">{{ $h['nama_siswa'] }}</td>
                        <td class="px-4 py-2">{{ $h['jenis_kelamin'] }}</td>
                        <td class="px-4 py-2">{{ $h['kelas'] ?: '-' }}</td>
                        <td class="px-4 py-2">{{ implode(', ', $h['ekskul_baru']) ?: '-' }}</td>
                        <td class="whitespace-nowrap px-4 py-2 font-medium">{{ $h['status'] }}</td>
                        <td class="px-4 py-2 text-slate-600">{{ implode(' ', $h['error']) ?: $h['catatan'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
