@php $isEdit = isset($sesi); @endphp

<form method="POST" action="{{ $action }}" class="space-y-4">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <x-form.input name="tanggal" type="date" label="Tanggal"
                  :value="$isEdit ? $sesi->tanggal->toDateString() : now()->toDateString()" required />

    <x-form.input name="sesi_ke" type="number" label="Sesi ke"
                  :value="$sesi->sesi_ke ?? 1" min="1" max="20"
                  hint="Isi 1 untuk pertemuan pertama pada tanggal tersebut. Naikkan jika ada lebih dari satu sesi dalam sehari."
                  required />

    <x-form.textarea name="materi_kegiatan" label="Materi kegiatan"
                     :value="$sesi->materi_kegiatan ?? null" />

    <div class="flex gap-2 pt-2">
        <x-button type="submit">Simpan</x-button>
        <x-button :href="$batal" variant="secondary">Batal</x-button>
    </div>
</form>
