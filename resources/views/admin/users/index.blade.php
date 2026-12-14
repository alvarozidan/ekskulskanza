@extends('layouts.app')

@section('title', 'Pengguna')

@section('content')
    <x-page-header title="Pengguna" subtitle="Akun admin, pembina, dan pengurus. Akun tidak dihapus, cukup dinonaktifkan.">
        <x-button :href="route('admin.users.create')">Tambah pengguna</x-button>
    </x-page-header>

    {{-- Filter --}}
    <form method="GET" action="{{ route('admin.users.index') }}"
          class="mb-4 grid gap-3 rounded-xl bg-white p-4 ring-1 ring-slate-200 sm:grid-cols-2 lg:grid-cols-5">
        <input type="text" name="q" value="{{ $kataKunci }}" placeholder="Cari nama atau username"
               class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-950 focus:outline-none focus:ring-1 focus:ring-blue-950 lg:col-span-2">

        <select name="role" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            <option value="">Semua role</option>
            @foreach (\App\Enums\Role::cases() as $r)
                <option value="{{ $r->value }}" @selected($filterRole === $r->value)>{{ $r->label() }}</option>
            @endforeach
        </select>

        <select name="status" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            <option value="">Semua status</option>
            @foreach (\App\Enums\StatusAkun::cases() as $s)
                <option value="{{ $s->value }}" @selected($filterStatus === $s->value)>{{ ucfirst($s->value) }}</option>
            @endforeach
        </select>

        <div class="flex gap-2">
            <x-button type="submit">Cari</x-button>
            <x-button :href="route('admin.users.index')" variant="secondary">Reset</x-button>
        </div>
    </form>

    <div class="overflow-hidden rounded-xl bg-white ring-1 ring-slate-200">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Nama</th>
                        <th class="px-4 py-3">Username</th>
                        <th class="px-4 py-3">Role</th>
                        <th class="px-4 py-3">Ekstrakurikuler</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($users as $pengguna)
                        <tr>
                            <td class="whitespace-nowrap px-4 py-3 font-medium text-slate-800">{{ $pengguna->nama }}</td>
                            <td class="whitespace-nowrap px-4 py-3 font-mono text-slate-600">{{ $pengguna->username }}</td>
                            <td class="whitespace-nowrap px-4 py-3">{{ $pengguna->role->label() }}</td>
                            <td class="px-4 py-3 text-slate-600">
                                @if ($pengguna->isPengurus())
                                    {{ $pengguna->extracurricular?->nama_ekskul ?? '-' }}
                                @elseif ($pengguna->isPembina())
                                    {{ $pengguna->ekskulDibina->pluck('nama_ekskul')->join(', ') ?: '-' }}
                                @else
                                    -
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">
                                @if ($pengguna->isAktif())
                                    <x-badge variant="success">Aktif</x-badge>
                                @else
                                    <x-badge variant="warning">Nonaktif</x-badge>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                <x-button :href="route('admin.users.edit', $pengguna)" variant="secondary" size="sm">Edit</x-button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-slate-500">
                                Tidak ada pengguna yang cocok dengan pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="border-t border-slate-200 px-4 py-3">{{ $users->links() }}</div>
        @endif
    </div>
@endsection
