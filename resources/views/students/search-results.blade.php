@forelse ($students as $siswa)
    <div
        data-saran="{{ $siswa->nama_siswa }} ({{ $siswa->nisn }}) · {{ $siswa->classHistories->first()?->kelas ?? 'Kelas -' }}"
        data-url="{{ $user->isAdmin() ? route('admin.students.edit', $siswa) : route('students.show', $siswa) }}">
    </div>
@empty
    {{-- Panel pencarian akan menampilkan pesan kosong dari JavaScript. --}}
@endforelse
