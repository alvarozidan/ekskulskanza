@php
    $isEdit = isset($pengguna);
    $diriSendiri = $editDiriSendiri ?? false;

    $roleOptions = collect(\App\Enums\Role::cases())
        ->mapWithKeys(fn ($r) => [$r->value => $r->label()])->all();
    $statusOptions = collect(\App\Enums\StatusAkun::cases())
        ->mapWithKeys(fn ($s) => [$s->value => ucfirst($s->value)])->all();
@endphp

<form method="POST" action="{{ $action }}" class="space-y-4" autocomplete="off">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <x-form.input name="nama" label="Nama lengkap" :value="$pengguna->nama ?? null" required />

    <x-form.input name="username" label="Username" :value="$pengguna->username ?? null"
                  hint="Huruf kecil, angka, titik, atau garis bawah. Minimal 4 karakter."
                  autocomplete="off" required />

    <x-form.select name="role" label="Role" :options="$roleOptions"
                   :value="$isEdit ? $pengguna->role->value : null"
                   :disabled="$diriSendiri" required />

    <div id="ekskul-field">
        <x-form.select name="extracurricular_id" label="Ekstrakurikuler (khusus pengurus)"
                       :options="$ekskulOptions"
                       :value="$pengguna->extracurricular_id ?? null" />
    </div>

    <x-form.select name="status_akun" label="Status akun" :options="$statusOptions"
                   :value="$isEdit ? $pengguna->status_akun->value : 'aktif'"
                   :disabled="$diriSendiri" required />

    @if ($diriSendiri)
        <p class="text-xs text-slate-500">Anda tidak dapat mengubah role atau status akun Anda sendiri.</p>
    @endif

    <x-form.input name="password" type="password" label="Kata sandi"
                  :hint="$isEdit ? 'Kosongkan jika tidak ingin mengubah kata sandi.' : 'Minimal 8 karakter.'"
                  autocomplete="new-password" :required="! $isEdit" />

    <x-form.input name="password_confirmation" type="password" label="Ulangi kata sandi"
                  autocomplete="new-password" :required="! $isEdit" />

    <div class="flex gap-2 pt-2">
        <x-button type="submit">Simpan</x-button>
        <x-button :href="route('admin.users.index')" variant="secondary">Batal</x-button>
    </div>
</form>
