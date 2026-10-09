@php
    use App\Enums\StatusAspirasi;

    $lihatIdentitas = auth()->user()->can('lihat-identitas-aspirasi');
    $statusAwal = old('status', $aspirasi->status->value);
@endphp

<x-layouts.admin title="Detail Aspirasi">
    <div class="mb-8 flex flex-col justify-between gap-4 border-b border-stone-100 pb-6 sm:flex-row sm:items-center">
        <div class="flex items-start gap-4">
            <a href="{{ route('admin.aspirasi.index') }}" aria-label="Kembali"
                class="flex size-11 shrink-0 items-center justify-center rounded-full border border-stone-300 text-stone-600 transition-colors hover:border-brand-800 hover:text-brand-800">
                <x-ui.icon name="arrow-left" class="size-5" />
            </a>
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-stone-900 sm:text-3xl">Detail Aspirasi</h1>
                <p class="mt-1 text-sm text-stone-600">Baca aspirasi, tentukan statusnya, lalu beri tanggapan untuk
                    pengirim.</p>
            </div>
        </div>
        <form method="POST" action="{{ route('admin.aspirasi.destroy', $aspirasi) }}"
            onsubmit="return confirm(@js('Hapus aspirasi: ' . $aspirasi->judul . '? Pengirim tidak akan bisa melihatnya lagi.'))">
            @csrf @method('DELETE')
            <x-ui.button type="submit" variant="outline" icon="trash"
                class="border-red-300 text-red-700 hover:bg-red-50">Hapus</x-ui.button>
        </form>
    </div>

    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[1fr_24rem]">
        {{-- Isi aspirasi --}}
        <div class="space-y-6">
            <article class="rounded-2xl border border-stone-200 bg-white p-6 shadow-sm sm:p-8">
                <div class="mb-4 flex flex-wrap items-center gap-3">
                    <x-ui.badge dot :variant="$aspirasi->status->badge()">{{ $aspirasi->status->label() }}</x-ui.badge>
                    <span
                        class="rounded-md bg-brand-100 px-2.5 py-0.5 text-xs font-semibold text-brand-800">{{ $aspirasi->jenisLabel() }}</span>
                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-stone-500">
                        <x-ui.icon name="calendar" class="size-4" />
                        {{ $aspirasi->created_at->translatedFormat('l, d F Y · H.i') }}
                    </span>
                </div>
                <h2 class="mb-4 text-xl font-bold text-stone-900 sm:text-2xl">{{ $aspirasi->judul }}</h2>
                {{-- whitespace-pre-line: baris baru dari mahasiswa tetap tampil, tanpa mengizinkan HTML. --}}
                <p class="text-sm leading-relaxed whitespace-pre-line text-stone-700">{{ $aspirasi->isi }}</p>
            </article>

            @if ($aspirasi->tanggapan)
                <section class="rounded-2xl border border-emerald-200 bg-emerald-50 p-6">
                    <h3 class="mb-2 flex items-center gap-2 text-sm font-bold text-emerald-800">
                        <x-ui.icon name="check-circle" class="size-5" /> Tanggapan yang terlihat oleh pengirim
                    </h3>
                    <p class="text-sm leading-relaxed whitespace-pre-line text-stone-800">{{ $aspirasi->tanggapan }}</p>
                    <p class="mt-3 text-xs text-stone-500">
                        oleh {{ $aspirasi->penanggap?->name ?? 'akun yang sudah dihapus' }} ·
                        {{ $aspirasi->ditanggapi_at->translatedFormat('d F Y, H.i') }}
                    </p>
                </section>
            @endif
        </div>

        <div class="space-y-6 xl:sticky xl:top-5">
            <x-admin.card title="Pengirim">
                @if ($lihatIdentitas)
                    <dl class="space-y-3 text-sm">
                        @foreach (['Nama' => $aspirasi->nama, 'NIM' => $aspirasi->nim, 'Kelas' => $aspirasi->kelas, 'Email akun' => $aspirasi->user?->email] as $label => $isi)
                            <div class="flex justify-between gap-4">
                                <dt class="text-stone-500">{{ $label }}</dt>
                                <dd class="text-right font-medium text-stone-900">{{ filled($isi) ? $isi : '–' }}</dd>
                            </div>
                        @endforeach
                    </dl>
                    @unless ($aspirasi->user_id)
                        <p class="mt-4 rounded-xl bg-stone-50 p-3 text-xs text-stone-500">Akun pengirim sudah dihapus.
                            Identitas di atas adalah salinan saat aspirasi dikirim.</p>
                    @endunless
                @else
                    <p class="flex items-start gap-3 text-sm text-stone-600">
                        <x-ui.icon name="lock-closed" class="mt-0.5 size-5 text-stone-400" />
                        Identitas pengirim dirahasiakan dan hanya bisa dilihat admin.
                    </p>
                @endif
            </x-admin.card>

            <x-admin.card title="Tindak Lanjut"
                subtitle="Status & tanggapan langsung terlihat oleh pengirim di Profil Saya.">
                <form method="POST" action="{{ route('admin.aspirasi.update', $aspirasi) }}" class="space-y-5"
                    x-data="{ status: @js($statusAwal) }">
                    @csrf @method('PUT')

                    <fieldset>
                        <legend class="mb-2 block text-sm font-semibold text-stone-900">Status <span
                                class="text-brand-500">*</span></legend>
                        <div class="grid grid-cols-2 gap-2">
                            @foreach (StatusAspirasi::cases() as $status)
                                <label class="cursor-pointer">
                                    <input type="radio" name="status" value="{{ $status->value }}" x-model="status"
                                        class="peer sr-only" @checked($statusAwal === $status->value)>
                                    <span
                                        class="block rounded-xl border border-stone-300 px-3 py-2 text-center text-sm font-semibold text-stone-700 transition-colors peer-checked:border-brand-800 peer-checked:bg-brand-800 peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500">
                                        {{ $status->label() }}
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        @error('status')
                            <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </fieldset>

                    <x-form.select name="departemen_id" label="Disposisi ke Departemen" :value="$aspirasi->departemen_id"
                        :options="['' => '— Belum didisposisikan —'] + $departemens->all()" hint="Opsional. Departemen yang menindaklanjuti aspirasi ini." />

                    <div>
                        <x-form.textarea name="tanggapan" label="Tanggapan untuk Pengirim" rows="5"
                            maxlength="5000" :value="$aspirasi->tanggapan"
                            placeholder="Contoh: Terima kasih, usulan ini sudah kami sampaikan ke Prodi dan akan dibahas pada rapat berikutnya." />
                        <p class="mt-1 text-xs text-stone-500" x-show="['selesai', 'ditolak'].includes(status)" x-cloak>
                            Wajib diisi untuk status Selesai / Ditolak.
                        </p>
                    </div>

                    <x-ui.button type="submit" icon="save" class="w-full">Simpan Tindak Lanjut</x-ui.button>
                </form>
            </x-admin.card>
        </div>
    </div>
</x-layouts.admin>
