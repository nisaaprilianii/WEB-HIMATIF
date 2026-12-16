<x-layouts.admin :title="'Tulis Berita Acara'">
    <x-admin.page-header title="Tulis Berita Acara" :subtitle="$rapat->judul . ' · ' . $rapat->tanggal->locale('id')->translatedFormat('d F Y')"
        :back="route('admin.berita-acara.index')" />

    <x-admin.card title="Isi Berita Acara" class="max-w-4xl"
        subtitle="Simpan sebagai draft dulu bila belum selesai. Setelah dikirim, berita acara terkunci dan terbaca seluruh pengurus.">
        <form method="POST" action="{{ route('admin.berita-acara.update', $rapat) }}" class="space-y-5">
            @csrf
            @method('PUT')

            <x-form.textarea name="pembahasan" label="Pembahasan" rows="10" :value="$ba->pembahasan"
                hint="Ringkas jalannya rapat: apa saja yang dibahas dan disampaikan. Wajib diisi sebelum dikirim." />
            <x-form.textarea name="keputusan" label="Keputusan" rows="5" :value="$ba->keputusan"
                hint="Hal-hal yang diputuskan dalam rapat (opsional)." />
            <x-form.textarea name="tindak_lanjut" label="Tindak lanjut" rows="5" :value="$ba->tindak_lanjut"
                hint="Siapa mengerjakan apa dan kapan tenggatnya (opsional)." />

            <div class="flex flex-col gap-3 sm:flex-row">
                <x-ui.button type="submit" name="aksi" value="draft" variant="outline"
                    class="sm:flex-1">Simpan Draft</x-ui.button>
                <x-ui.button type="submit" name="aksi" value="kirim" class="sm:flex-1"
                    onclick="return confirm(@js('Setelah dikirim, berita acara terbaca seluruh pengurus dan terkunci. Kirim sekarang?'))">
                    Simpan &amp; Kirim</x-ui.button>
            </div>
        </form>
    </x-admin.card>
</x-layouts.admin>