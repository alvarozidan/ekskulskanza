@extends('layouts.app')

@section('title', 'Edit Siswa')

@section('content')
    <x-page-header title="Edit Siswa" :subtitle="$siswa->nama_siswa" />

    <div class="grid gap-4 lg:grid-cols-2">
        <div class="rounded-xl bg-white p-5 ring-1 ring-slate-200">
            @include('admin.students._form', [
                'action' => route('admin.students.update', $siswa),
            ])
        </div>

        <div class="h-fit overflow-hidden rounded-xl bg-white ring-1 ring-slate-200">
            <div class="border-b border-slate-200 px-4 py-3">
                <h2 class="text-sm font-semibold text-blue-950">Riwayat kelas</h2>
            </div>
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Periode</th>
                        <th class="px-4 py-3">Kelas</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($siswa->classHistories->sortByDesc('academic_year_id') as $riwayat)
                        <tr>
                            <td class="px-4 py-3">{{ $riwayat->academicYear->label() }}</td>
                            <td class="px-4 py-3 font-medium text-slate-800">{{ $riwayat->kelas }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="2" class="px-4 py-8 text-center text-slate-500">Belum ada riwayat kelas.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
