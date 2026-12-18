<div class="kp">
    <p class="judul">{{ $d['judul'] }}</p>

    <table class="bar">
        <tbody>
            @foreach ($d['baris'] as $r)
                <tr>
                    <td class="l">{{ $r['label'] }}</td>
                    <td class="c">:</td>
                    <td>
                        @if ($r['nomor'])
                            <table class="li">
                                <tbody>
                                    @foreach ($r['isi'] as $teks)
                                        <tr><td class="n">{{ $loop->iteration }}.</td><td>{{ $teks }}</td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @else
                            {{ $r['isi'][0] }}
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <p class="total">Total panitia pelaksana: {{ $d['total'] }} orang</p>

    @if ($d['jobdesk'])
        <h2>Deskripsi Pekerjaan</h2>
        @foreach ($d['jobdesk'] as $divisi)
            <p class="divisi">{{ $divisi['nama'] }}</p>
            <ol>
                @foreach ($divisi['poin'] as $tugas)
                    <li>{{ $tugas }}</li>
                @endforeach
            </ol>
        @endforeach
    @endif
</div>