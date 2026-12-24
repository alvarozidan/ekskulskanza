@extends('layouts.app')

@section('title', 'Pengguna')

@section('content')
    <x-page-header title="Pengguna" subtitle="Akun admin, pembina, dan pengurus. Akun tidak dihapus, cukup dinonaktifkan.">
        <x-button :href="route('admin.users.create')">Tambah pengguna</x-button>
    </x-page-header>

    {{-- Filter --}}
    <form method="GET" action="{{ route('admin.users.index') }}" data-live-search
        class="mb-4 grid gap-3 rounded-xl bg-white p-4 ring-1 ring-slate-200 sm:grid-cols-2 lg:grid-cols-5">
        <div class="relative sm:col-span-2">
            {{-- Ikon kaca pembesar --}}
            <svg class="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-royal" viewBox="0 0 24 24"
                fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                <path d="M11 18a7 7 0 100-14 7 7 0 000 14zM20 20l-4-4" />
            </svg>
            <input type="search" name="q" value="{{ $kataKunci }}" placeholder="Cari nama atau username"
                aria-label="Cari pengguna" autocomplete="off"
                class="w-full rounded-lg border-2 border-slate-300 bg-white py-2 pl-10 pr-3 text-sm placeholder:text-slate-500 focus:border-royal focus:outline-none focus:ring-2 focus:ring-royal/30">
        </div>

        <select name="role" aria-label="Filter role"
            class="rounded-lg border-2 border-slate-300 bg-white px-3 py-2 text-sm">
            <option value="">Semua role</option>
            @foreach (\App\Enums\Role::cases() as $r)
                <option value="{{ $r->value }}" @selected($filterRole === $r->value)>{{ $r->label() }}</option>
            @endforeach
        </select>

        <select name="status" aria-label="Filter status"
            class="rounded-lg border-2 border-slate-300 bg-white px-3 py-2 text-sm">
            <option value="">Semua status</option>
            @foreach (\App\Enums\StatusAkun::cases() as $s)
                <option value="{{ $s->value }}" @selected($filterStatus === $s->value)>{{ ucfirst($s->value) }}</option>
            @endforeach
        </select>

        <x-button :href="route('admin.users.index')" variant="secondary">Reset</x-button>
    </form>

    <div id="hasil" class="overflow-hidden rounded-xl bg-white ring-1 ring-slate-200">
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
