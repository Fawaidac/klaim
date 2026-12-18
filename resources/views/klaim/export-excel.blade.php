<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $judul }}</title>
    <style>
        table {
            border-collapse: collapse;
            width: 100%;
        }
        th, td {
            border: 1px solid #cbd5e1;
            padding: 6px 8px;
            font-size: 12px;
        }
        th {
            background-color: #f1f5f9;
            font-weight: bold;
            text-align: left;
        }
    </style>
</head>
<body>
    <div style="text-align: center; font-weight: bold; font-size: 14px; margin-bottom: 10px;">
        {{ $judul }}
    </div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Jenis</th>
                <th>Tanggal SEP</th>
                <th>Tanggal KRS</th>
                <th>NO Rujukan</th>
                <th>NO SEP</th>
                <th>No BPJS</th>
                <th>Pasien</th>
                <th>Tempat Layanan</th>
                <th>Kelas</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $index => $row)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $row->jenis }}</td>
                    <td>{{ $row->tgl_sep }}</td>
                    <td>{{ $row->tgl_krs }}</td>
                    <td>'{{ $row->no_rujukan }}</td>
                    <td>'{{ $row->no_sep }}</td>
                    <td>'{{ $row->no_kartu }}</td>
                    <td>{{ $row->nama_pasien }}</td>
                    <td>{{ $row->unit }}</td>
                    <td>{{ $row->kelas }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" style="text-align: center;">Tidak ada data untuk periode dan filter yang dipilih.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
