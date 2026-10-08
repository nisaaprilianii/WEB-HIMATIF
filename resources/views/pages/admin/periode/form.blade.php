@php
    use App\Enums\Jabatan;

    $baru = !$periode->exists;
    $misiAwal = old('misi', $periode->misi ?? []) ?: [''];

    // Pencarian di arsip (struktur manual) untuk mengisi kotak yang sudah tersimpan.
    $cari = fn(Jabatan $j, $dept = null, $divisi = null) => $arsip->first(
        fn($a) => $a->jabatan === $j && $a->departemen_id == $dept && $a->divisi_id == $divisi,
    );
    $staff = fn($dept, $divisi = null) => $arsip->filter(
        fn($a) => $a->jabatan === Jabatan::Staff && $a->departemen_id == $dept && $a->divisi_id == $divisi,
    );
    // Kunci input: "a{id}" untuk baris tersimpan, nama slot untuk kotak yang masih kosong.
    $kunci = fn($orang, string $slot) => $orang ? 'a' . $orang->id : $slot;
@endphp

<x-layouts.admin :title="$baru ? 'Tambah Data Sejarah' : 'Edit Sejarah ' . $periode->nama">
    <div class="mb-8 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div class="flex items-start gap-4">
            <a href="{{ route('admin.periode.index') }}" aria-label="Kembali"
                class="flex size-11 shrink-0 items-center justify-center rounded-full border border-stone-300 text-stone-600 transition-colors hover:border-brand-800 hover:text-brand-800">
                <x-ui.icon name="arrow-left" class="size-5" />
            </a>
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-stone-900 sm:text-3xl">
                    {{ $baru ? 'Tambah Data Sejarah' : 'Edit Data Sejarah' }}</h1>
                <p class="mt-1 text-sm text-stone-600">Tambahkan informasi sejarah kepengurusan dan rekam jejak HIMATIF.
                </p>
            </div>
        </div>
        <div class="flex shrink-0 gap-2">
            <x-ui.button :href="route('admin.periode.index')" variant="outline" icon="x">Batal</x-ui.button>
            <x-ui.button type="submit" form="form-periode" icon="save">Simpan Data</x-ui.button>
        </div>
    </div>

    <form id="form-periode" method="POST" enctype="multipart/form-data"
        action="{{ $baru ? route('admin.periode.store') : route('admin.periode.update', $periode) }}"
        class="space-y-10 rounded-2xl border border-stone-200 bg-white p-5 shadow-sm sm:p-8">
        @csrf
        @unless ($baru)
            @method('PUT')
        @endunless

        {{-- 1. Informasi periode --}}
        <section class="space-y-5">
            <h2 class="flex items-center gap-2 text-lg font-bold text-brand-800"><x-ui.icon name="calendar"
                    class="size-5" /> Informasi Periode</h2>
            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                <x-form.input name="nama" label="Periode" placeholder="Contoh: 2025 - 2026" :value="$periode->nama"
                    required hint='Format: "2025 - 2026".' />
                <x-form.input name="judul" label="Judul Sejarah" placeholder="Contoh: Kabinet Sinergi Mahakarya"
                    :value="$periode->judul" maxlength="150" />
                <x-form.input type="date" name="tanggal_mulai" label="Tanggal mulai" :value="$periode->tanggal_mulai?->format('Y-m-d')" required />
                <x-form.input type="date" name="tanggal_selesai" label="Tanggal selesai" :value="$periode->tanggal_selesai?->format('Y-m-d')"
                    required />
            </div>
            <x-form.textarea name="sejarah" label="Deskripsi" rows="4" :value="$periode->sejarah" maxlength="5000"
                placeholder="Masukkan deskripsi rangkuman periode kepengurusan ini..." />
            <x-form.image name="banner" label="Banner (opsional)" :current="$periode->bannerUrl()"
                hint="Latar kartu periode di halaman Sejarah. JPG/PNG/WEBP, maks 2 MB, rasio lebar ±5:1." />
        </section>

        {{-- 2. Visi & misi --}}
        <section class="border-t border-stone-100 pt-8">
            <h2 class="mb-5 flex items-center gap-2 text-lg font-bold text-brand-800"><x-ui.icon name="check-circle"
                    class="size-5" /> Visi &amp; Misi</h2>
            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <x-form.textarea name="visi" label="Visi" rows="9" :value="$periode->visi" maxlength="2000"
                    placeholder="Tulis visi HIMATIF pada periode ini..." />

                <div x-data="{ misi: @js(array_values($misiAwal)) }">
                    <p class="mb-1.5 block text-sm font-semibold text-stone-900">Misi</p>
                    <ol class="space-y-2.5">
                        <template x-for="(poin, i) in misi" :key="i">
                            <li class="flex items-center gap-2.5">
                                <span
                                    class="flex size-7 shrink-0 items-center justify-center rounded-full bg-brand-100 text-xs font-bold text-brand-800"
                                    x-text="i + 1"></span>
                                <input type="text" name="misi[]" x-model="misi[i]" maxlength="500"
                                    placeholder="Masukkan poin misi..." class="form-control py-2">
                                <button type="button" x-on:click="misi.splice(i, 1)" x-show="misi.length > 1"
                                    class="text-stone-400 hover:text-red-600" aria-label="Hapus poin">
                                    <x-ui.icon name="x" class="size-4" />
                                </button>
                            </li>
                        </template>
                    </ol>
                    <button type="button" x-on:click="misi.push('')"
                        class="mt-3 inline-flex items-center gap-1.5 rounded-lg bg-brand-100 px-3 py-1.5 text-xs font-semibold text-brand-800 hover:bg-brand-200">
                        <x-ui.icon name="plus" class="size-4" /> Tambah Misi
                    </button>
                    @error('misi.*')
                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </section>

        {{-- 3. Struktur --}}
        <section class="border-t border-stone-100 pt-8">
            <div class="mb-5 flex flex-wrap items-center justify-between gap-2">
                <h2 class="flex items-center gap-2 text-lg font-bold text-brand-800"><x-ui.icon name="users"
                        class="size-5" /> Struktur Kepengurusan</h2>
                <x-ui.badge>{{ $pakaiDataBph ? 'Dari Data BPH' : 'Input manual (arsip)' }}</x-ui.badge>
            </div>

            @if ($pakaiDataBph)
                {{-- Periode dengan Data BPH: struktur TIDAK diketik di sini. --}}
                <div
                    class="flex flex-col items-start gap-4 rounded-xl border border-blue-200 bg-blue-50 p-5 text-sm text-blue-900 sm:flex-row sm:items-center sm:justify-between">
                    <p>Periode ini punya <strong>{{ $jumlahBph }} pengurus</strong> di Data BPH. Struktur di halaman
                        Sejarah otomatis diambil dari sana,
                        jadi perubahan nama, jabatan, atau foto dilakukan di menu Data BPH.</p>
                    <x-ui.button :href="route('admin.bph.index', ['periode' => $periode->id])" variant="outline" size="sm" icon="users" class="shrink-0">Buka
                        Data BPH</x-ui.button>
                </div>
            @else
                <p class="mb-6 rounded-xl border border-stone-200 bg-stone-50 p-4 text-sm text-stone-700">
                    Isi bagian ini untuk <strong>periode lama</strong> yang pengurusnya tidak tercatat di Data BPH.
                    Semua kolom opsional; kotak yang namanya kosong tidak disimpan.
                    Untuk periode berjalan, cukup isi <a href="{{ route('admin.bph.index') }}"
                        class="font-semibold text-brand-700 underline">Data BPH</a> —
                    begitu periode punya Data BPH, isian di sini diabaikan.
                </p>

                {{-- Top Man --}}
                <div class="mb-8">
                    <div class="mb-3 flex items-center justify-between">
                        <h3 class="text-base font-bold text-stone-900">Top Man (BPH Inti)</h3>
                        <x-ui.badge>4 Posisi Kunci</x-ui.badge>
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        @foreach (collect(Jabatan::cases())->filter->isInti() as $jabatan)
                            @php($orang = $cari($jabatan))
                            <x-admin.arsip-orang :kunci="$kunci($orang, $jabatan->value)" :jabatan="$jabatan" :label="$jabatan->label()"
                                :orang="$orang" class="bg-stone-50" />
                        @endforeach
                    </div>
                </div>

                {{-- Departemen & divisi --}}
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <h3 class="text-base font-bold text-stone-900">Departemen &amp; Divisi</h3>
                        <p class="text-xs text-stone-500">Mengikuti daftar Departemen saat ini</p>
                    </div>

                    @foreach ($departemens as $dept)
                        <details class="group rounded-xl border border-brand-200 bg-brand-50/50"
                            @if ($loop->first) open @endif>
                            <summary
                                class="flex cursor-pointer list-none items-center justify-between gap-3 rounded-xl bg-brand-100 px-4 py-3 text-sm font-bold text-brand-800">
                                <span>{{ $dept->kode }} - {{ $dept->nama }}</span>
                                <x-ui.icon name="chevron-down"
                                    class="size-4 transition-transform group-open:rotate-180" />
                            </summary>

                            <div class="space-y-6 p-4">
                                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                    @foreach ([Jabatan::KepalaDepartemen, Jabatan::SekretarisDepartemen] as $jabatan)
                                        @php($orang = $cari($jabatan, $dept->id))
                                        <x-admin.arsip-orang :kunci="$kunci($orang, $jabatan->value . '-' . $dept->id)" :jabatan="$jabatan" :label="$jabatan->label()"
                                            :departemen="$dept->id" :orang="$orang" />
                                    @endforeach
                                </div>

                                {{-- Per divisi: Kadiv + staff; lalu staff departemen tanpa divisi --}}
                                @foreach ([...$dept->divisis->all(), null] as $divisi)
                                    @if ($divisi || $dept->divisis->isEmpty() || $staff($dept->id)->isNotEmpty())
                                        <div x-data="{ baru: [] }">
                                            <p class="mb-2 flex items-center gap-2 text-sm font-bold text-stone-900">
                                                <span class="size-2 rounded-full bg-brand-800"></span>
                                                {{ $divisi?->nama ?? 'Staff Departemen' }}
                                            </p>
                                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                                                @if ($divisi)
                                                    @php($orang = $cari(Jabatan::KepalaDivisi, $dept->id, $divisi->id))
                                                    <x-admin.arsip-orang :kunci="$kunci($orang, 'kadiv-' . $divisi->id)" :jabatan="Jabatan::KepalaDivisi"
                                                        label="Kepala Divisi" :departemen="$dept->id" :divisi="$divisi->id"
                                                        :orang="$orang" />
                                                @endif
                                                @foreach ($staff($dept->id, $divisi?->id) as $orang)
                                                    <x-admin.arsip-orang :kunci="'a' . $orang->id" :jabatan="Jabatan::Staff"
                                                        label="Staff" :departemen="$dept->id" :divisi="$divisi?->id"
                                                        :orang="$orang" hapus />
                                                @endforeach
                                                <template x-for="k in baru" :key="k">
                                                    <x-admin.arsip-orang kunci="k" dinamis hapus
                                                        :jabatan="Jabatan::Staff" label="Staff" :departemen="$dept->id"
                                                        :divisi="$divisi?->id" />
                                                </template>
                                            </div>
                                            <div class="mt-3 text-right">
                                                <button type="button" x-on:click="baru.push('baru-' + Date.now())"
                                                    class="inline-flex items-center gap-1.5 rounded-lg bg-brand-800 px-3 py-1.5 text-xs font-semibold text-white hover:bg-brand-900">
                                                    <x-ui.icon name="plus" class="size-4" /> Tambah Staff
                                                </button>
                                            </div>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        </details>
                    @endforeach

                    @if ($departemens->isEmpty())
                        <p class="rounded-xl bg-stone-50 p-4 text-sm text-stone-500">Belum ada departemen. Tambahkan di
                            menu Departemen.</p>
                    @endif
                </div>
            @endif
        </section>
    </form>
</x-layouts.admin>
