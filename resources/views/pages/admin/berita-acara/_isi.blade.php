<div class="ba-judul" style="margin-top: 10pt;">{{ $d['judul'] }}</div>
<div class="ba-judul">{{ $d['subjudul'] }}</div>

<table class="ba-jdl"><tr><td class="no">I.</td><td>Nama Kegiatan</td></tr></table>
<div class="ba-isi">Kegiatan ini merupakan {{ $d['nama_kegiatan'] }}</div>

<table class="ba-jdl"><tr><td class="no">II.</td><td>Perihal Kegiatan</td></tr></table>
<div class="ba-isi">{!! nl2br(e($d['perihal'] ?: '-')) !!}</div>

<table class="ba-jdl"><tr><td class="no">III.</td><td>Tempat dan Tanggal</td></tr></table>
<div class="ba-isi">
    <table class="ba-kv">
        <tr><td class="k">Tempat</td><td>: {{ $d['tempat'] }}</td></tr>
        <tr><td class="k">Tanggal</td><td>: {{ $d['tanggal'] }}</td></tr>
    </table>
</div>

<table class="ba-jdl"><tr><td class="no">IV.</td><td>Waktu</td></tr></table>
<div class="ba-isi">Dilaksanakan pada {{ $d['waktu'] }}</div>

<table class="ba-jdl"><tr><td class="no">V.</td><td>Peserta Kegiatan</td></tr></table>
<div class="ba-isi">
    @if (count($d['peserta']) === 0)
        -
    @else
        @php($separuh = (int) ceil(count($d['peserta']) / 2))
        <table class="ba-peserta">
            <tr>
                <td>
                    @foreach (array_slice($d['peserta'], 0, $separuh, true) as $i => $nama)
                        <div>{{ $i + 1 }}. {{ $nama }}</div>
                    @endforeach
                </td>
                <td>
                    @foreach (array_slice($d['peserta'], $separuh, null, true) as $i => $nama)
                        <div>{{ $i + 1 }}. {{ $nama }}</div>
                    @endforeach
                </td>
            </tr>
        </table>
    @endif
</div>

<table class="ba-jdl"><tr><td class="no">VI.</td><td>Hasil Kegiatan</td></tr></table>
<div class="ba-isi ba-hasil">
    {{-- {!! !!} aman: HTML sudah dibersihkan HtmlBersih (saat disimpan dan sekali lagi saat disusun). --}}
    {!! $d['hasil'] !== '' ? $d['hasil'] : '<p>-</p>' !!}
</div>

<table class="ba-jdl"><tr><td class="no">VII.</td><td>Dokumentasi</td></tr></table>
<div class="ba-isi">
    @forelse ($d['dokumentasi'] as $foto)
        <div class="ba-foto">
            <img src="{{ $foto['src'] }}" alt="Dokumentasi rapat"
                style="width: {{ $foto['lebar_cm'] }}cm; height: {{ $foto['tinggi_cm'] }}cm;">
            @if ($foto['keterangan'])
                <div class="cap">{{ $foto['keterangan'] }}</div>
            @endif
        </div>
    @empty
        -
    @endforelse
</div>