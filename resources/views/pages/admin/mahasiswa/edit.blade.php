@php
    use App\Enums\UserRole;
    use App\Enums\UserStatus;

    $diriSendiri = $pengguna->is(auth()->user());
    $pilihan = fn(string $enum) => collect($enum::cases())->mapWithKeys(fn($c) => [$c->value => $c->label()])->all();
@endphp

<x-layouts.admin :title="'Atur ' . $pengguna->name">
    <x-admin.page-header :title="'Atur Akun ' . $pengguna->name" :subtitle="$pengguna->email" :back="route('admin.pengguna.index')" />

    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[1fr_22rem]">
        <x-admin.card title="Hak Akses & Status">
            <form method="POST" action="{{ route('admin.pengguna.update', $pengguna) }}" class="space-y-5">
                @csrf @method('PUT')

                @if ($diriSendiri)
                    <p class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                        Ini akun Anda sendiri. Role dan status tidak bisa diubah agar sistem tidak kehilangan admin.
                    </p>
                    <input type="hidden" name="role" value="{{ $pengguna->role->value }}">
                    <input type="hidden" name="status" value="{{ $pengguna->status->value }}">
                @else
                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <x-form.select name="role" label="Role" :options="$pilihan(UserRole::class)" :value="$pengguna->role->value" required
                            hint="Pengurus bisa membuka dashboard; menunya bertambah di F4." />
                        <x-form.select name="status" label="Status" :options="$pilihan(UserStatus::class)" :value="$pengguna->status->value" required
                            hint="Nonaktif = tidak bisa login dan langsung dikeluarkan." />
                    </div>
                @endif

                <div class="border-t border-stone-100 pt-5">
                    <p class="mb-3 text-sm font-semibold text-stone-900">Reset password <span
                            class="font-normal text-stone-500">(opsional, untuk akun yang lupa password)</span></p>
                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <x-form.password name="password" label="Password baru" autocomplete="new-password" />
                        <x-form.password name="password_confirmation" label="Konfirmasi password"
                            autocomplete="new-password" />
                    </div>
                </div>

                <x-ui.button type="submit" icon="save">Simpan</x-ui.button>
            </form>
        </x-admin.card>

        <x-admin.card title="Data Mahasiswa">
            @if ($pengguna->mahasiswa)
                @php($keterangan = $pengguna->mahasiswa->keterangan())
                <dl class="space-y-3 text-sm">
                    <div>
                        <dt class="text-xs font-semibold text-stone-500">NIM</dt>
                        <dd class="font-medium text-stone-900">{{ $pengguna->mahasiswa->nim }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold text-stone-500">Keterangan</dt>
                        <dd><x-ui.badge dot :variant="$keterangan['badge']">{{ $keterangan['label'] }}</x-ui.badge></dd>
                    </div>
                </dl>
                <x-ui.button :href="route('admin.mahasiswa.show', $pengguna->mahasiswa)" variant="outline" size="sm" icon="eye" class="mt-5">Buka Data
                    Mahasiswa</x-ui.button>
            @else
                <p class="text-sm text-stone-500">Akun ini tidak terhubung ke Data Mahasiswa.</p>
            @endif
        </x-admin.card>
    </div>
</x-layouts.admin>
