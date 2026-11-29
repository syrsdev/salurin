<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Penyaluran Bantuan</title>

    <style>
        @page {
            size: A4 landscape;
            margin: 25px;
        }

        body {
            font-family: Arial, sans-serif;
            font-size: 11px;
            color: #222;
        }

        .header {
            text-align: center;
            margin-bottom: 20px;
        }

        .header h2 {
            margin-bottom: 5px;
            text-transform: uppercase;
        }

        .info {
            margin-bottom: 15px;
            line-height: 1.6;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        th, td {
            border: 1px solid #333;
            padding: 7px;
            text-align: left;
        }

        th {
            background-color: #e5e7eb;
            text-align: center;
        }

        .center {
            text-align: center;
        }

        .right {
            text-align: right;
        }

        .total {
            margin-top: 15px;
            font-weight: bold;
        }

        .signature {
            width: 250px;
            margin-left: auto;
            margin-top: 35px;
            text-align: center;
            line-height: 1.5;
        }
    </style>
</head>

<body>

    <div class="header">
        <h2>Laporan Penyaluran Bantuan</h2>
        <p>
            {{ $wilayah->nama_wilayah ?? 'Wilayah Desa/Kelurahan' }}
        </p>
    </div>

    <div class="info">
        <strong>Periode:</strong>
        {{ $periode->nama_periode ?? '-' }}
        <br>

        <strong>Tanggal Mulai:</strong>
        {{ $periode->tgl_mulai
            ? \Carbon\Carbon::parse($periode->tgl_mulai)->format('d-m-Y')
            : '-' }}
        <br>

        <strong>Tanggal Selesai:</strong>
        {{ $periode->tgl_selesai
            ? \Carbon\Carbon::parse($periode->tgl_selesai)->format('d-m-Y')
            : '-' }}
        <br>

        <strong>Tanggal Cetak:</strong>
        {{ now()->format('d-m-Y') }}
    </div>

    <table>
        <thead>
            <tr>
                <th width="4%">No</th>
                <th width="19%">Nama Penerima</th>
                <th width="19%">Alamat</th>
                <th width="16%">Jenis Bantuan</th>
                <th width="14%">Nominal</th>
                <th width="14%">Tanggal Penyaluran</th>
                <th width="14%">Status</th>
            </tr>
        </thead>

        <tbody>
            @forelse ($penyalurans as $item)
                <tr>
                    <td class="center">{{ $loop->iteration }}</td>

                    <td>
                        {{ $item->penerima->nama_lengkap ?? '-' }}
                    </td>

                    <td>
                        {{ $item->penerima->alamat ?? '-' }}
                    </td>

                    <td>
                        {{ $item->jenisBantuan->nama_bantuan ?? '-' }}
                    </td>

                    <td class="right">
                        Rp {{ number_format(
                            (float) ($item->jenisBantuan->nominal ?? 0),
                            0,
                            ',',
                            '.'
                        ) }}
                    </td>

                    <td class="center">
                        {{ $item->tgl_penyaluran
                            ? \Carbon\Carbon::parse($item->tgl_penyaluran)->format('d-m-Y')
                            : '-' }}
                    </td>

                    <td class="center">
                        {{ ucfirst($item->status_penyaluran ?? '-') }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="center">
                        Tidak ada data penyaluran pada periode ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="total">
        Total Nominal:
        Rp {{ number_format(
            $penyalurans->sum(
                fn ($item) => (float) ($item->jenisBantuan->nominal ?? 0)
            ),
            0,
            ',',
            '.'
        ) }}
    </div>

    <div class="signature">
        <p>
            Kepala Desa/Kelurahan,
            <br>
            {{ $wilayah->nama_wilayah ?? '' }}
        </p>

        <br><br><br>

        <strong>
            {{ $kepalaDesa->name ?? '-' }}
        </strong>
    </div>

</body>
</html>
