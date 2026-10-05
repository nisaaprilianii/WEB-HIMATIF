@php($hasil = session('hasil_impor'))

<x-layouts.admin title="Impor Mahasiswa">
    <x-admin.page-header title="Impor Data Mahasiswa"
        subtitle="Tambah atau perbarui banyak mahasiswa sekaligus dari file Excel (.xlsx) atau .csv."
        :back="route('admin.mahasiswa.index')" />

    @if ($hasil)
        <x-admin.card title="Hasil impor" class="mb-6">
            <div class="grid grid-cols-3 gap-3 text-center">
                <div class="rounded-xl bg-emerald-50 p-4">
                    <p class="text-2xl font-extrabold text-emerald-700">{{ $hasil['ditambah'] }}</p>
                    <p class="text-xs text-emerald-800">ditambahkan</p>
                </div>
                <div class="rounded-xl bg-blue-50 p-4">
                    <p class="text-2xl font-extrabold text-blue-700">{{ $hasil['diperbarui'] }}</p>
                    <p class="text-xs text-blue-800">diperbarui</p>
                </div>
                <div class="rounded-xl bg-red-50 p-4">
                    <p class="text-2xl font-extrabold text-red-700">{{ $hasil['dilewati'] }}</p>
                    <p class="text-xs text-red-800">dilewati</p>
                </div>
            </div>

            @if ($hasil['gagal'])
                <p class="mt-5 mb-2 text-sm font-semibold text-stone-900">Baris yang dilewati — perbaiki di file lalu
                    impor ulang (data yang sudah masuk aman, akan diperbarui):</p>
                <div class="max-h-72 overflow-y-auto rounded-xl border border-stone-200">
                    <table class="w-full text-left text-sm">
                        <thead class="sticky top-0 bg-stone-50 text-xs font-bold text-stone-500 uppercase">
                            <tr>
                                <th class="w-24 px-4 py-2">Baris</th>
                                <th class="px-4 py-2">Masalah</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            @foreach ($hasil['gagal'] as $gagal)
                                <tr>
                                    <td class="px-4 py-2 font-mono text-xs">{{ $gagal['baris'] }}</td>
                                    <td class="px-4 py-2 text-stone-700">{{ $gagal['pesan'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-admin.card>
    @endif

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
        <x-admin.card title="Unggah file">
            <form method="POST" action="{{ route('admin.mahasiswa.impor.store') }}" enctype="multipart/form-data"
                class="space-y-5">
                @csrf
                <x-form.field name="file" label="File .xlsx / .csv"
                    hint="Maks 5 MB, maks 5.000 baris. Hanya sheet pertama yang dibaca." required>
                    <input type="file" id="file" name="file" accept=".xlsx,.csv" required
                        @if ($errors->has('file')) aria-invalid="true" @endif
                        class="form-control file:mr-3 file:rounded-lg file:border-0 file:bg-brand-100 file:px-3 file:py-1 file:text-sm file:font-semibold file:text-brand-800">
                </x-form.field>
                <x-ui.button type="submit" icon="upload">Impor</x-ui.button>
            </form>
        </x-admin.card>

        <x-admin.card title="Format file">
            <ol class="list-decimal space-y-2 pl-5 text-sm text-stone-700">
                <li><a href="{{ route('admin.mahasiswa.template') }}"
                        class="font-semibold text-brand-700 underline">Unduh template Excel</a>, atau pakai file sendiri
                    dengan baris pertama berisi nama kolom.</li>
                <li>Kolom wajib: <strong>NIM</strong>, <strong>Nama</strong>, <strong>Angkatan</strong>. Opsional:
                    Kelas, Email, WhatsApp.</li>
                <li>Nama kolom fleksibel: "Nama Lengkap", "No WA", "Tahun Masuk" juga dikenali.</li>
                <li>Kolom Status/Keterangan <strong>diabaikan</strong>: "Anggota Aktif" hanya didapat lewat verifikasi
                    sertifikat PEKMAT.</li>
                <li><strong>NIM yang sudah ada akan diperbarui</strong>, bukan diduplikasi. Kolom yang tidak ada di file
                    tidak mengubah data lama.</li>
                <li>Nomor WA seperti <code>+62 812-3456-7890</code> otomatis dirapikan menjadi
                    <code>081234567890</code>.
                </li>
            </ol>
        </x-admin.card>
    </div>
</x-layouts.admin>
