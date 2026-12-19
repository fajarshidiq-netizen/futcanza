<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $payload['judul'] ?? 'Laporan' }}</title>
    <style>
        @page {
            margin: 34px 36px 40px 36px;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 10px;
            line-height: 1.45;
            color: #1F2E2A;
        }

        .kop {
            background-color: #0B241E;
            color: #FFFFFF;
            padding: 18px 20px;
            border-radius: 8px;
        }

        .merek {
            font-size: 9px;
            font-weight: bold;
            letter-spacing: 2px;
            color: #8FE0C2;
        }

        .kop h1 {
            margin: 6px 0 8px 0;
            font-size: 22px;
            font-weight: bold;
            line-height: 1.15;
        }

        .kop .meta {
            font-size: 9px;
            color: #C9E4D9;
        }

        .kop .meta span {
            margin-right: 18px;
        }

        .seksi {
            margin-top: 18px;
        }

        .seksi h2 {
            margin: 0 0 6px 0;
            padding-bottom: 4px;
            border-bottom: 2px solid #0E7A5F;
            font-size: 13px;
            font-weight: bold;
            color: #0B241E;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        th, td {
            padding: 5px 7px;
            border-bottom: 0.5px solid #DCE7E1;
            text-align: left;
            vertical-align: top;
            word-wrap: break-word;
        }

        th {
            background-color: #0E7A5F;
            color: #FFFFFF;
            font-size: 9px;
            font-weight: bold;
        }

        tbody tr:nth-child(even) td {
            background-color: #F5F9F7;
        }

        td.kosong {
            padding: 12px 7px;
            text-align: center;
            color: #6B7C76;
            font-style: italic;
        }

        .catatan {
            margin-top: 16px;
            padding-top: 8px;
            border-top: 0.5px solid #C9D8D1;
            font-size: 8px;
            color: #6B7C76;
        }
    </style>
</head>
<body>
    <div class="kop">
        <div class="merek">FUTCANZA / TELAGA FUTSAL</div>
        <h1>{{ $payload['judul'] ?? 'Laporan' }}</h1>
        <div class="meta">
            <span>Periode: {{ $payload['periode'] ?? '-' }}</span>
            <span>Dibuat: {{ $payload['dibuat'] ?? '-' }}</span>
        </div>
    </div>

    @foreach ($payload['seksi'] ?? [] as $seksi)
        <div class="seksi">
            <h2>{{ $seksi['judul'] }}</h2>
            <table>
                <thead>
                    <tr>
                        @foreach ($seksi['kolom'] as $kolom)
                            <th>{{ $kolom }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($seksi['baris'] as $baris)
                        <tr>
                            @foreach (array_values($baris) as $sel)
                                <td>{{ $sel }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td class="kosong" colspan="{{ count($seksi['kolom']) }}">Tidak ada data pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endforeach

    <div class="catatan">
        Dokumen dibuat otomatis oleh Futcanza. Pendapatan dihitung dari pembayaran berstatus disetujui. Okupansi dihitung dari jam reservasi berstatus dikonfirmasi atau selesai dibagi jam operasional lapangan.
    </div>
</body>
</html>
