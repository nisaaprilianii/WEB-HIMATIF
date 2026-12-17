<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>{{ $d['judul'] }} {{ $d['subjudul'] }}</title>
    @include('pages.admin.berita-acara._gaya')
    <style>
        /* Margin atas disediakan untuk kop yang diulang di setiap halaman. */
        @page { margin: 4.7cm 2.4cm 2.2cm 2.4cm; }
        body { margin: 0; }
        #kop { position: fixed; top: -4.2cm; left: 0; right: 0; }
        .ba-foto { page-break-inside: avoid; }
    </style>
</head>

<body class="ba">
    <div id="kop">
        @include('pages.admin.berita-acara._kop', ['d' => $d])
    </div>
    @include('pages.admin.berita-acara._isi', ['d' => $d])
</body>

</html>