<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laporan Kehadiran</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            margin: 20px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        th {
            background-color: #f2f2f2;
            font-weight: bold;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
        }
        .badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 10px;
            font-weight: bold;
        }
        .badge-hadir {
            background-color: #28a745;
            color: white;
        }
        .badge-terlambat {
            background-color: #ffc107;
            color: #856404;
        }
        .badge-alpha {
            background-color: #6c757d;
            color: white;
        }
        .badge-izin {
            background-color: #3b82f6;
            color: white;
        }
        .badge-sakit {
            background-color: #6366f1;
            color: white;
        }
        .badge-pending {
            background-color: #f59e0b;
            color: white;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>LAPORAN KEHADIRAN SCAN QR</h1>
        <p>Periode: {{ $startDate ?? 'Semua' }} - {{ $endDate ?? 'Semua' }}</p>
        <p>Tanggal Cetak: {{ date('d-m-Y H:i:s') }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Nama</th>
                <th>Departemen</th>
                <th>Tanggal</th>
                <th>Jam Scan</th>
                <th>Status</th>
                <th>Keterangan</th>
                <th>QR Code</th>
                <th>Jadwal QR</th>
                <th>File Bukti</th>
            </tr>
        </thead>
        <tbody>
            @forelse($data as $item)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $item->username ?? '-' }}</td>
                    <td>{{ $item->nama_departemen ?? '-' }}</td>
                    <td>{{ \Carbon\Carbon::parse($item->tanggal)->format('d-m-Y') }}</td>
                    <td>{{ $item->waktu_masuk ?? '-' }}</td>
                    <td>
                        @if($item->status === 'hadir')
                            <span class="badge badge-hadir">Hadir</span>
                        @elseif($item->status === 'terlambat')
                            <span class="badge badge-terlambat">Terlambat</span>
                        @elseif($item->status === 'izin' || $item->status === 'sakit')
                            @if($item->approval_status === 'rejected')
                                <span class="badge badge-alpha">Ditolak</span>
                            @else
                                <span class="badge {{ $item->status === 'izin' ? 'badge-izin' : 'badge-sakit' }}">{{ ucfirst($item->status) }}</span>
                                @if($item->approval_status !== 'approved')
                                    <span class="badge badge-pending">Menunggu</span>
                                @endif
                            @endif
                        @else
                            <span class="badge badge-alpha">Tidak Hadir</span>
                        @endif
                    </td>
                    <td>{{ $item->alasan ?? $item->ket ?? '-' }}</td>
                    <td>{{ $item->qr_nama ?? '-' }}</td>
                    <td>{{ $item->qr_tanggal ? $item->qr_tanggal . ' ' . ($item->qr_start_time ?? '') . '-' . ($item->qr_end_time ?? '') : '-' }}</td>
                    <td>{{ $item->file_bukti ? 'Ada' : 'Tidak' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" style="text-align: center;">Tidak ada data kehadiran</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div style="margin-top: 30px; text-align: center;">
        <p>Total Data: {{ $data->count() }} record</p>
    </div>
</body>
</html>