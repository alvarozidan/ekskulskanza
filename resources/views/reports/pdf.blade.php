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

        .judul-dok {
            margin: 18px 0 8px;
            font-size: 13px;
        }

        table.dok {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            margin-bottom: 14px;
            page-break-inside: avoid;
        }

        table.dok th {
            border: 1px solid #555;
            background: #e5e7eb;
            padding: 5px 8px;
            text-align: left;
        }

        table.dok td {
            border: 1px solid #555;
            height: 180px;
            padding: 6px;
            text-align: center;
            vertical-align: middle;
        }

        table.dok img {
            max-width: 200px;
            max-height: 170px;
        }
    </style>
</head>

<body>
    <div class="kop">
        <table style="width: 100%;">
            <tr>
                <td style="width: 75px;">
                    <img src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('images/logo-smk.png'))) }}"
                        style="width: 70px;">
                </td>
                <td style="text-align: center;">
                    <h2>{{ config('app.sekolah') }}</h2>
                    <h3>{{ $judul }}</h3>
                </td>
                <td style="width: 75px;"></td>
            </tr>
        </table>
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
                    @foreach ($baris as $index => $isi)
                        <td>
                            @if (($data['kolom'][$index] ?? '') === 'Kehadiran' && is_numeric($isi))
                                {{ number_format($isi * 100, 2, ',', '.') }}%
                            @else
                                {{ $isi ?? '-' }}
                            @endif
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($data['kolom']) }}">
                        Belum ada data.
                    </td>
                </tr>
            @endforelse
        </tbody>

    </table>

    @if (!empty($data['dokumentasi']))
        <h3 class="judul-dok">Dokumentasi Kegiatan</h3>

        @foreach ($data['dokumentasi'] as $d)
            @php $foto = array_values($d['foto']); @endphp
            <table class="dok">
                <tr>
                    <th colspan="3">{{ $d['judul'] }}</th>
                </tr>
                <tr>
                    {{-- Selalu 3 kotak, supaya lebarnya seragam --}}
                    @for ($i = 0; $i < 3; $i++)
                        <td>
                            @isset($foto[$i])
                                <img src="{{ $foto[$i] }}" alt="Foto kegiatan">
                            @endisset
                        </td>
                    @endfor
                </tr>
            </table>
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
