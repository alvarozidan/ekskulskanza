<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
        }

        .kop {
            text-align: center;
            border-bottom: 2px solid #000;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }

        .kop h2,
        .kop h3 {
            margin: 2px 0;
        }

        table.data {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        table.data th,
        table.data td {
            border: 1px solid #555;
            padding: 4px 6px;
        }

        table.data th {
            background: #e5e7eb;
        }

        .ttd {
            margin-top: 30px;
            margin-left: 65%;
            page-break-inside: avoid;
        }
    </style>
</head>

<body>
    <div class="kop">
        <h2>{{ config('app.name') }}</h2>
        <h3>{{ $judul }}</h3>
    </div>

    <div>Ekstrakurikuler: {{ $ekskul->nama_ekskul }} ({{ $ekskul->kode_ekskul }})</div>
    <div>Periode: {{ $periode->label() }}</div>

    <table class="data">
        <thead>
            <tr>
                @foreach ($data['kolom'] as $kolom)
                    <th>{{ $kolom }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($data['baris'] as $baris)
                <tr>
                    @foreach ($baris as $isi)
                        <td>{{ $isi }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($data['kolom']) }}">Belum ada data.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @if (!empty($data['dokumentasi']))
        <h3>Dokumentasi Kegiatan</h3>
        @foreach ($data['dokumentasi'] as $d)
            <div style="page-break-inside: avoid; margin-bottom: 10px;">
                <div><strong>{{ $d['judul'] }}</strong></div>
                @foreach ($d['foto'] as $src)
                    <img src="{{ $src }}" style="max-width: 210px; max-height: 180px; margin-right: 6px;">
                @endforeach
            </div>
        @endforeach
    @endif

    <div class="ttd">
        <div>{{ now()->format('d-m-Y') }}</div>
        <div>Pembina,</div>
        <br><br><br>
        <div><u>{{ $ekskul->pembina->nama }}</u></div>
    </div>
</body>

</html>
