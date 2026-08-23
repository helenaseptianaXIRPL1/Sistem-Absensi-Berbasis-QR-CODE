<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Slip Gaji</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 13px;
            color: #1e293b;
            margin: 30px;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 16px;
            margin-bottom: 24px;
        }
        .header h1 {
            margin: 0 0 4px 0;
            font-size: 20px;
            letter-spacing: 1px;
        }
        .header p {
            margin: 0;
            color: #64748b;
            font-size: 12px;
        }
        .info-table {
            width: 100%;
            margin-bottom: 24px;
        }
        .info-table td {
            padding: 4px 0;
            vertical-align: top;
        }
        .info-table .label {
            width: 140px;
            color: #64748b;
            font-weight: bold;
        }
        table.rincian {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        table.rincian th, table.rincian td {
            border: 1px solid #cbd5e1;
            padding: 10px 12px;
            text-align: left;
        }
        table.rincian th {
            background: #f1f5f9;
            font-size: 12px;
            text-transform: uppercase;
        }
        .text-right { text-align: right; }
        .total-row td {
            font-weight: bold;
            font-size: 15px;
            background: #f8fafc;
        }
        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
        }
        .status-dibayar { background: #d1fae5; color: #065f46; }
        .status-belum { background: #fef3c7; color: #92400e; }
        .footer {
            margin-top: 40px;
            display: flex;
            justify-content: space-between;
            font-size: 12px;
            color: #64748b;
        }
        .signature {
            text-align: center;
            width: 200px;
        }
        .signature .line {
            margin-top: 60px;
            border-top: 1px solid #1e293b;
            padding-top: 6px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>SLIP GAJI MAGANG</h1>
        <p>Worky Absensi System &mdash; Dicetak pada {{ date('d F Y H:i') }}</p>
    </div>

    <table class="info-table">
        <tr>
            <td class="label">Nama</td>
            <td>: {{ $p->user->username ?? '-' }}</td>
            <td class="label">Departemen</td>
            <td>: {{ $p->magang->departemen->nama_departemen ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Periode</td>
            <td>: {{ $p->periode_mulai->format('d F Y') }} s/d {{ $p->periode_selesai->format('d F Y') }}</td>
            <td class="label">Status</td>
            <td>:
                @if($p->status === 'dibayar')
                    <span class="status-badge status-dibayar">Dibayar{{ $p->dibayar_pada ? ' - '.$p->dibayar_pada->format('d M Y H:i') : '' }}</span>
                @else
                    <span class="status-badge status-belum">Belum Dibayar</span>
                @endif
            </td>
        </tr>
    </table>

    <table class="rincian">
        <thead>
            <tr>
                <th>Komponen</th>
                <th class="text-right">Jumlah</th>
                <th class="text-right">Nominal</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Gaji Pokok (per hari hadir)</td>
                <td class="text-right">{{ $p->jumlah_hadir }} hari x Rp {{ number_format($p->gaji_pokok_per_hari, 0, ',', '.') }}</td>
                <td class="text-right">Rp {{ number_format($p->jumlah_hadir * $p->gaji_pokok_per_hari, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td>Tidak Hadir (Alpha)</td>
                <td class="text-right">{{ $p->jumlah_alpha }} hari</td>
                <td class="text-right">-</td>
            </tr>
            <tr>
                <td>Izin/Sakit</td>
                <td class="text-right">{{ $p->jumlah_izin_sakit }} hari</td>
                <td class="text-right">-</td>
            </tr>
            <tr>
                <td>Tunjangan Lembur</td>
                <td class="text-right">{{ number_format($p->jam_lembur, 1) }} jam x Rp 10.000</td>
                <td class="text-right">Rp {{ number_format($p->total_lembur, 0, ',', '.') }}</td>
            </tr>
            <tr class="total-row">
                <td colspan="2">TOTAL GAJI</td>
                <td class="text-right">Rp {{ number_format($p->total_gaji, 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    {{--  <div class="footer">
        <div class="signature">
            <div>Pegawai</div>
            <div class="line">{{ $p->user->username ?? '-' }}</div>
        </div>
        <div class="signature">
            <div>Mengetahui, HRD</div>
            <div class="line">{{ $p->dibayarOleh->username ?? '&nbsp;' }}</div>
        </div>
    </div>  --}}
</body>
</html>
