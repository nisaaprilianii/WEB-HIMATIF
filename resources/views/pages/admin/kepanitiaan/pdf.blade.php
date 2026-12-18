<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>{{ $d['judul'] }} - {{ $d['proker'] }}</title>
    @include('pages.admin.kepanitiaan._gaya')
    <style>
        @page { margin: 2.4cm 2.4cm 2.2cm 2.4cm; }
        body { margin: 0; }
        .kp .divisi, .kp h2 { page-break-after: avoid; }
        .kp tr { page-break-inside: avoid; }
    </style>
</head>

<body>
    @include('pages.admin.kepanitiaan._isi', ['d' => $d])
</body>

</html>