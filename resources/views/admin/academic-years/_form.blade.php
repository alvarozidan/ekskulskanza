@php
    $semesterOptions = collect(\App\Enums\Semester::cases())
        ->mapWithKeys(fn ($s) => [$s->value => $s->value])
        ->all();
@endphp

<form method="POST" action="{{ $action }}" class="space-y-4">
    @csrf
    @isset($periode)
        @method('PUT')
    @endisset

    <x-form.input name="tahun_ajaran" label="Tahun ajaran"
                  :value="$periode->tahun_ajaran ?? null"
                  placeholder="2026/2027"
                  hint="Format: tahun awal/tahun akhir, contoh 2026/2027."
                  required />

    <x-form.select name="semester" label="Semester"
                   :options="$semesterOptions"
                   :value="isset($periode) ? $periode->semester->value : null"
                   required />

    <div class="flex gap-2 pt-2">
        <x-button type="submit">Simpan</x-button>
        <x-button :href="route('admin.academic-years.index')" variant="secondary">Batal</x-button>
    </div>
</form>
