@php($baru = !$mahasiswa->exists)

<x-layouts.admin :title="$baru ? 'Tambah Mahasiswa' : 'Edit ' . $mahasiswa->nama">
    <x-admin.page-header :title="$baru ? 'Tambah Mahasiswa' : 'Edit Mahasiswa'" :subtitle="$baru ? null : $mahasiswa->nim . ' · ' . $mahasiswa->nama" :back="route('admin.mahasiswa.index')" />

    <x-admin.card class="max-w-3xl">
        <form method="POST" class="space-y-5"
            action="{{ $baru ? route('admin.mahasiswa.store') : route('admin.mahasiswa.update', $mahasiswa) }}">
            @csrf
            @unless ($baru)
                @method('PUT')
            @endunless

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <x-form.input name="nim" label="NIM" :value="$mahasiswa->nim" inputmode="numeric" required />
                <x-form.input name="nama" label="Nama lengkap" :value="$mahasiswa->nama" required />
                <x-form.input type="number" name="angkatan" label="Angkatan" :value="$mahasiswa->angkatan" min="2000"
                    :max="date('Y') + 1" required />
                <x-form.input name="kelas" label="Kelas" :value="$mahasiswa->kelas" placeholder="TIF RP 24A" />
                <x-form.input type="email" name="email" label="Email" :value="$mahasiswa->email" />
                <x-form.input type="tel" name="whatsapp" label="WhatsApp" :value="$mahasiswa->whatsapp"
                    placeholder="081234567890" />
                <x-form.select name="status" label="Status" :options="App\Enums\StatusMahasiswa::options()" :value="$mahasiswa->status?->value" required />
            </div>

            @if ($mahasiswa->user)
                <p class="rounded-xl bg-emerald-50 p-4 text-sm text-emerald-800">
                    Mahasiswa ini sudah memiliki akun ({{ $mahasiswa->user->email }}). Mengubah status ke
                    <strong>Nonaktif</strong> tidak otomatis menonaktifkan akunnya; atur di menu Pengguna.
                </p>
            @endif

            <x-ui.button type="submit">{{ $baru ? 'Simpan' : 'Simpan Perubahan' }}</x-ui.button>
        </form>
    </x-admin.card>
</x-layouts.admin>
