<form method="POST" action="{{ $action }}" class="space-y-4" autocomplete="off">
    @csrf
    @isset($ekskul)
        @method('PUT')
    @endisset

    <x-form.input name="kode_ekskul" label="Kode ekskul" :value="$ekskul->kode_ekskul ?? null"
                  placeholder="PRM"
                  hint="Huruf besar/angka, unik. Kode dipakai sebagai acuan saat import Excel, jadi hindari mengubahnya setelah dipakai."
                  required />

    <x-form.input name="nama_ekskul" label="Nama ekstrakurikuler" :value="$ekskul->nama_ekskul ?? null" required />

    <x-form.select name="pembina_id" label="Pembina" :options="$pembinaOptions"
                   :value="$ekskul->pembina_id ?? null"
                   placeholder="Pilih pembina..." required />

    <div class="flex gap-2 pt-2">
        <x-button type="submit">Simpan</x-button>
        <x-button :href="route('extracurriculars.index')" variant="secondary">Batal</x-button>
    </div>
</form>
