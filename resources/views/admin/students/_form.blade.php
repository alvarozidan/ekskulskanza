@php
    $isEdit = isset($siswa);

    $jkOptions = collect(\App\Enums\JenisKelamin::cases())
        ->mapWithKeys(fn ($j) => [$j->value => $j->label()])->all();
    $statusOptions = collect(\App\Enums\StatusSiswa::cases())
        ->mapWithKeys(fn ($s) => [$s->value => ucfirst($s->value)])->all();
@endphp

<form method="POST" action="{{ $action }}" class="space-y-4" autocomplete="off">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <x-form.input name="nisn" label="NISN" :value="$siswa->nisn ?? null"
                  hint="10 digit angka. NISN dipakai sebagai acuan import Excel, jadi hindari mengubahnya setelah dipakai."
                  maxlength="10" inputmode="numeric" required />

    <x-form.input name="nama_siswa" label="Nama siswa" :value="$siswa->nama_siswa ?? null" required />

    <x-form.select name="jenis_kelamin" label="Jenis kelamin" :options="$jkOptions"
                   :value="$isEdit ? $siswa->jenis_kelamin->value : null" required />

    <x-form.select name="status_aktif" label="Status siswa" :options="$statusOptions"
                   :value="$isEdit ? $siswa->status_aktif->value : 'aktif'" required />

    <x-form.input name="kelas" label="Kelas (periode aktif)" :value="$kelasSaatIni ?? null"
                  placeholder="7A"
                  :hint="$periode
                      ? 'Disimpan untuk periode '.$periode->label().'. Kosongkan jika tidak ingin mengubah kelas.'
                      : 'Belum ada periode aktif, kelas tidak dapat disimpan.'" />

    <div class="flex gap-2 pt-2">
        <x-button type="submit">Simpan</x-button>
        <x-button :href="route('admin.students.index')" variant="secondary">Batal</x-button>
    </div>
</form>
