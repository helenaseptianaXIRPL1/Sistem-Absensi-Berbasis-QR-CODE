<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Jadwal Shift</title>
    <style>
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 11px;
            color: #1e293b;
            margin: 24px;
        }

        .header {
            text-align: center;
            margin-bottom: 24px;
        }

        .header h1 {
            font-size: 18px;
            margin: 0 0 6px;
        }

        .header p {
            margin: 2px 0;
            color: #64748b;
        }

        .filter-info {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            padding: 10px 12px;
            margin-bottom: 16px;
            border-radius: 6px;
        }

        .filter-info p {
            margin: 3px 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            border: 1px solid #cbd5e1;
            padding: 8px;
            text-align: left;
            vertical-align: top;
        }

        th {
            background: #f1f5f9;
            font-weight: bold;
        }

        .footer {
            margin-top: 24px;
            text-align: center;
            color: #64748b;
            font-size: 10px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>LAPORAN JADWAL SHIFT</h1>
        <p>Worky Absensi System</p>
        <p>Tanggal Cetak: {{ $exportedAt->format('d F Y H:i:s') }}</p>
    </div>

    @if ($search || $shiftFilter)
        <div class="filter-info">
            <p><strong>Filter:</strong></p>
            @if ($search)
                <p>Pencarian: {{ $search }}</p>
            @endif
            @if ($shiftFilter)
                <p>Shift: {{ $shiftFilter }}</p>
            @endif
        </div>
    @endif

    <table>
        <thead>
            <tr>
                <th width="4%">No</th>
                <th width="16%">Nama Shift</th>
                <th width="12%">Jam Mulai</th>
                <th width="12%">Jam Selesai</th>
                <th width="14%">Durasi</th>
                <th width="10%">Jumlah</th>
                <th width="32%">Magang Aktif</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $index => $row)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $row['nama_shift'] }}</td>
                    <td>{{ $row['jam_masuk'] }}</td>
                    <td>{{ $row['jam_keluar'] }}</td>
                    <td>{{ $row['durasi'] }}</td>
                    <td>{{ $row['jumlah_magang'] }}</td>
                    <td>{{ $row['daftar_magang'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" style="text-align:center;">Tidak ada data shift.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Dokumen ini digenerate otomatis dari sistem absensi Worky.
    </div>
</body>
</html>
