@include('HRD.sidebar')

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HOME - SISTEM PRESENSI PESERTA MAGANG</title>
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- QR Code Library -->
    <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

    <!-- Custom CSS -->
    <link rel="stylesheet" href="{{ asset('css-hrd/home.css') }}">

    <style>

    </style>
</head>
<body>
<div class="dashboard-container">
  <!-- Sidebar -->

  @yield('sidebar')

    <div class="main-content">

        <div class="top-bar">
            <div class="page-title">
                <div class="page-title-header">
                    <h1>Home</h1>
                    <div class="admin-avatar admin-avatar--mobile">
                        <span>{{ strtoupper(substr(auth()->user()->username ?? 'A', 0, 1)) }}</span>
                    </div>
                </div>
                <p><span id="currentDateTime"></span></p>
            </div>
            <div class="admin-info">
                <div class="admin-name">
                    <div class="name">{{ auth()->user()->username ?? 'Admin' }}</div>
                    <div class="role">{{ auth()->user()->role ?? 'Admin' }}</div>
                </div>
                <div class="admin-avatar"><span>{{ strtoupper(substr(auth()->user()->username ?? 'A', 0, 1)) }}</span></div>
            </div>
        </div>

        <div class="stats-grid">
            <div class="stat-card"><div class="stat-info"><h3 id="totalMagang">{{ $totalMagang }}</h3><p>Total Magang</p></div><div class="stat-icon" style="background:#eef6ff"><i class="fas fa-users" style="color:#2563eb"></i></div></div>
            <div class="stat-card"><div class="stat-info"><h3 id="hadirHariIni">{{ $hadir }}</h3><p>Hadir Hari Ini</p></div><div class="stat-icon" style="background:#d1fae5"><i class="fas fa-check-circle" style="color:#065f46"></i></div></div>
            <div class="stat-card"><div class="stat-info"><h3 id="terlambatHariIni">{{ $terlambat }}</h3><p>Terlambat</p></div><div class="stat-icon" style="background:#fed7aa"><i class="fas fa-clock" style="color:#9a3412"></i></div></div>
            <div class="stat-card"><div class="stat-info"><h3 id="pendingIzin">0</h3><p>Pending Izin</p></div><div class="stat-icon" style="background:#fef3c7"><i class="fas fa-file-medical" style="color:#d97706"></i></div></div>
        </div>

        <!-- LIVE QR + AKTIVITAS TERBARU -->
        <div class="qr-activity-row">
            <div class="live-qr-card">
                <div class="qr-header">
                    <div class="qr-title">
                        <i class="fas fa-qrcode"></i>
                        <div><h3>QR Code Aktif Saat Ini</h3><p>Scan untuk absensi - Berlaku sesuai jadwal</p></div>
                    </div>
                    <div id="qrStatusBadge" class="qr-badge"><i class="fas fa-check-circle"></i> Aktif</div>
                </div>
                <div class="qr-content">
                    <div class="qr-display">
                        <div id="liveQrcode"></div>
                        <div class="qr-actions">
                            <button class="btn-qr" onclick="downloadLiveQR()"><i class="fas fa-download"></i> Download</button>
                            <button class="btn-qr" onclick="refreshLiveQR()"><i class="fas fa-sync-alt"></i> Refresh</button>
                        </div>
                    </div>
                    <div class="qr-info-panel">
                        <div class="qr-schedule">
                            <div class="qr-schedule-item"><span class="qr-label"><i class="fas fa-calendar"></i> Tanggal</span><span class="qr-value" id="qrDate">-</span></div>
                            <div class="qr-schedule-item"><span class="qr-label"><i class="fas fa-clock"></i> Jadwal Aktif</span><span class="qr-value" id="qrSchedule">-</span></div>
                            <div class="qr-schedule-item"><span class="qr-label"><i class="fas fa-tag"></i> Sesi</span><span class="qr-value" id="qrSession">Absensi Reguler</span></div>
                        </div>
                        <div class="qr-countdown">
                            <div style="font-size:12px; margin-bottom:8px;"><i class="fas fa-hourglass-half"></i> Sisa waktu berlaku</div>
                            <div><span class="countdown-number" id="qrCountdown">--:--:--</span></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="activity-card">
                <h3><i class="fas fa-bell"></i> Aktivitas Terbaru</h3>
                <ul class="activity-list" id="activityList"></ul>
            </div>
        </div>


        <!-- AI ASSISTANT -->
        {{--  <div class="ai-card">
            <div class="ai-header">
                <div class="ai-avatar"><i class="fas fa-robot"></i><div class="ai-status"></div></div>
                <div class="ai-info"><h3>Worky AI Assistant <span style="font-size:11px; background:#10b98120; padding:2px 8px; border-radius:20px;">Online</span></h3><p>Analisis real-time & rekomendasi</p></div>
            </div>
            <div class="ai-message">
                <div class="ai-message-text"><i class="fas fa-brain"></i><span id="aiMessageContent">Menganalisis data kehadiran...</span></div>
                <div id="aiTypingIndicator" class="ai-typing" style="display:none;"><span></span><span></span><span></span></div>
            </div>
            <div class="ai-suggestions">
                <div class="ai-chip" onclick="askAI('rekap')">📊 Rekap Hari Ini</div>
                <div class="ai-chip" onclick="askAI('rekomendasi')">💡 Rekomendasi</div>
                <div class="ai-chip" onclick="askAI('peringatan')">⚠️ Peringatan</div>
                <div class="ai-chip" onclick="askAI('prediksi')">🔮 Prediksi</div>
            </div>
        </div>  --}}
        <!-- TABEL SCAN HARI INI -->
<div class="content-card" style="margin-top:24px; background:white; border-radius:28px; padding:24px; border:1px solid #eef2f8; margin-bottom:24px;">
    <h3 style="font-size:16px; font-weight:800; margin-bottom:16px; display:flex; align-items:center; gap:10px; border-left:4px solid #3b82f6; padding-left:12px;">
        <i class="fas fa-list-check"></i> Data Scan Hari Ini
        <span style="font-size:12px; background:#eef6ff; color:#2563eb; padding:2px 10px; border-radius:20px; font-weight:700;">
            {{ count($scanHariIni) }} orang
        </span>
    </h3>
    <div style="overflow-x:auto;">
        <table style="width:100%; border-collapse:collapse; font-size:13px;">
            <thead>
                <tr style="background:#f9fafb;">
                    <th style="padding:12px 14px; text-align:left; font-weight:700; color:#374151;">No</th>
                    <th style="padding:12px 14px; text-align:left; font-weight:700; color:#374151;">Nama</th>
                    <th style="padding:12px 14px; text-align:left; font-weight:700; color:#374151;">Departemen</th>
                    <th style="padding:12px 14px; text-align:left; font-weight:700; color:#374151;">Jam Masuk</th>
                    <th style="padding:12px 14px; text-align:left; font-weight:700; color:#374151;">Status</th>
                    <th style="padding:12px 14px; text-align:left; font-weight:700; color:#374151;">Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($scanHariIni->take(4) as $i => $s)
                <tr style="border-bottom:1px solid #f1f5f9;">
                    <td style="padding:12px 14px; color:#64748b;">{{ $i + 1 }}</td>
                    <td style="padding:12px 14px; font-weight:600;">{{ $s['nama'] }}</td>
                    <td style="padding:12px 14px; color:#64748b;">{{ $s['departemen'] }}</td>
                    <td style="padding:12px 14px; font-family:monospace;">
                        {!! $s['waktu_masuk'] ?? '<span style="color:#9ca3af">Belum scan</span>' !!}
                    </td>
                    <td style="padding:12px 14px;">
                        {{-- Logika status disamakan persis dengan halaman Laporan Scan --}}
                        @if($s['status'] === 'hadir')
                            <span style="background:#d1fae5; color:#065f46; padding:3px 10px; border-radius:20px; font-size:12px; font-weight:700;">✓ Hadir</span>
                        @elseif($s['status'] === 'terlambat')
                            <span style="background:#fed7aa; color:#9a3412; padding:3px 10px; border-radius:20px; font-size:12px; font-weight:700;">⏰ Terlambat</span>
                        @elseif($s['status'] === 'izin' || $s['status'] === 'sakit')
                            @if($s['approval_status'] === 'rejected')
                                <span style="background:#fee2e2; color:#991b1b; padding:3px 10px; border-radius:20px; font-size:12px; font-weight:700;">✗ Ditolak</span>
                            @else
                                @if($s['status'] === 'izin')
                                    <span style="background:#dbeafe; color:#1e40af; padding:3px 10px; border-radius:20px; font-size:12px; font-weight:700;">Izin</span>
                                @else
                                    <span style="background:#e0e7ff; color:#3730a3; padding:3px 10px; border-radius:20px; font-size:12px; font-weight:700;">Sakit</span>
                                @endif
                                @if($s['approval_status'] !== 'approved')
                                    <br><span style="background:#fef3c7; color:#92400e; padding:2px 8px; border-radius:20px; font-size:11px; font-weight:700; margin-top:4px; display:inline-block;">⏳ Menunggu</span>
                                @endif
                            @endif
                        @else
                            <span style="background:#fee2e2; color:#991b1b; padding:3px 10px; border-radius:20px; font-size:12px; font-weight:700;">✗ Tidak Hadir</span>
                        @endif
                    </td>
                    <td style="padding:12px 14px; color:#64748b;">{{ $s['ket'] }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" style="padding:40px; text-align:center; color:#94a3b8;">Belum ada yang scan hari ini</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if(count($scanHariIni) > 4)
        <div style="text-align:center; margin-top:16px;">
            <a href="{{ route('hrd.laporan') }}" style="display:inline-flex; align-items:center; gap:8px; font-size:13px; font-weight:700; color:#2563eb; text-decoration:none;">
                Lihat Selengkapnya di Laporan Scan <i class="fas fa-arrow-right"></i>
            </a>
        </div>
    @endif
</div>

        <div class="charts-row">
            <div class="chart-card"><h3><i class="fas fa-chart-pie"></i> Status Kehadiran (Hari Ini)</h3><div class="chart-container"><canvas id="attendanceChart"></canvas></div></div>
            <div class="chart-card"><h3><i class="fas fa-chart-line"></i> Tren Kehadiran (7 Hari)</h3><div class="chart-container"><canvas id="trendChart"></canvas></div></div>
        </div>

        <div class="bottom-grid">
            <div class="quick-card"><h3 style="margin-bottom: 10px; margin-top: 10px;"><i class="fas fa-bolt"></i> Akses Cepat</h3>
                <div class="quick-buttons">
                    <button class="quick-btn" onclick="window.location.href='{{ route('hrd.data-karyawan') }}'"><i class="fas fa-user-plus"></i> Tambah Karyawan</button>
                    <button class="quick-btn" onclick="window.location.href='{{ route('hrd.generate-qr') }}'"><i class="fas fa-qrcode"></i> Generate QR</button>
                    <button class="quick-btn" onclick="window.location.href='{{ route('hrd.laporan') }}'"><i class="fas fa-chart-line"></i> Laporan</button></div>
    </div>
</div>

 <script>
    window.qrAktif = @json($qrAktif);
    window.scanHariIni = @json($scanHariIni);
    window.statsData = {
        totalMagang   : {{ $totalMagang }},
        hadir         : {{ $hadir }},
        terlambat     : {{ $terlambat }},
    };
</script>
<script src="{{ asset('js-hrd/home.js') }}"></script>
</body>
</html>
