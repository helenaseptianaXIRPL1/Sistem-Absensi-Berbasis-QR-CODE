@include('Karyawan.sidebar')

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Kehadiran - WORKY</title>
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <!-- Google Fonts: Plus Jakarta Sans -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- html5-qrcode untuk scan QR -->
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
    <!-- css custom -->
    <link rel="stylesheet" href="{{ asset('css-karyawan/kehadiran.css') }}">
</head>
<body>
<div class="employee-dashboard">
   @yield('sidebar')

    <!-- MAIN CONTENT -->
    <div class="main-content">
        <div class="top-bar">
            <div style="display: flex; align-items: center;">
                <button class="mobile-menu-toggle" id="mobileMenuToggle">
                    <i class="fas fa-bars"></i>
                </button>
                <div class="page-title">
                    <h3>Kehadiran</h3>
                </div>
            </div>
            <div class="profile-info">
                <div class="profile-name">
                    <div class="name" id="empName">{{ auth()->user()->username ?? 'Karyawan' }}</div>
                    <div class="role">{{ auth()->user()->role === 'magang' ? 'Magang' : 'Karyawan' }}</div>
                </div>
                <div class="avatar" id="empAvatar">{{ strtoupper(mb_substr(auth()->user()->username ?? 'K', 0, 2, 'UTF-8')) }}</div>
            </div>
        </div>

<!-- Total Ringkasan Tahunan -->
<div class="total-ringkasan" id="totalRingkasan"></div>

<!-- Gaji per 2 Minggu (Bi-Weekly) -->
<div class="biweekly-container" id="biweeklyContainer"></div>

<!-- Calendar Navigation -->
<div class="calendar-nav">
    <div class="month-control">
        <button id="prevMonthBtn"><i class="fas fa-chevron-left"></i></button>
        <span class="current-month" id="currentMonthDisplay">Maret 2025</span>
        <button id="nextMonthBtn"><i class="fas fa-chevron-right"></i></button>
    </div>
    <div class="legend">
        <div class="legend-item"><div class="legend-color" style="background:#10b981;"></div><span>Hadir</span></div>
        <div class="legend-item"><div class="legend-color" style="background:#f59e0b;"></div><span>Terlambat</span></div>
        <div class="legend-item"><div class="legend-color" style="background:#fbbf24;"></div><span>Sakit</span></div>
        <div class="legend-item"><div class="legend-color" style="background:#3b82f6;"></div><span>Izin</span></div>
        <div class="legend-item"><div class="legend-color" style="background:#ef4444;"></div><span>Alpha</span></div>
        <div class="legend-item"><div class="legend-color" style="background:#8b5cf6;"></div><span>½ Hari</span></div>
        <div class="legend-item"><div class="legend-color" style="background:#94a3b8;"></div><span>Libur</span></div>
        <div class="legend-item"><div class="legend-color" style="background:#0891b2;"></div><span>Lembur</span></div>
    </div>
</div>

<!-- Calendar -->
<div class="calendar-container">
    <div class="calendar-grid" id="calendarGrid"></div>
</div>

<div class="request-banner">
    <div style="display: flex; align-items: center; gap: 12px;">
        <i class="fas fa-clock" style="color:#f59e0b;"></i>
        <span>Pengajuan menunggu konfirmasi:</span>
        <span class="pending-badge" id="pendingCount">0</span>
    </div>
    <button class="btn-request" id="viewRequestsBtn">
        <i class="fas fa-paper-plane"></i> Lihat Riwayat Pengajuan
    </button>
</div>
</div>
</div>

<!-- FLOATING SCAN BUTTON -->
<button class="floating-scan-btn" id="floatingScanBtn">
    <i class="fas fa-qrcode"></i>
</button>

<!-- MODAL SCANNER -->
<div class="scanner-modal" id="scannerModal">
    <div class="scanner-content">
        <div class="scanner-header">
            <h3><i class="fas fa-camera"></i> Scan QR Code</h3>
            <button class="close-modal" id="closeScannerModalBtn">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="scanner-box">
            <div id="modalReader"></div>
            <div id="modalScannerMessage" class="scanner-message">
                <i class="fas fa-info-circle"></i> Arahkan kamera ke QR code
            </div>
        </div>
    </div>
</div>

<!-- Modal -->
<div class="modal" id="dayModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="modalDateTitle"></h3>
            <button class="modal-close" id="closeDayModalBtn"><i class="fas fa-times"></i></button>
        </div>
        <div id="modalBody"></div>
    </div>
</div>

<div class="modal" id="requestsModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-history"></i> Riwayat Pengajuan</h3>
            <button class="modal-close" id="closeRequestsModalBtn"><i class="fas fa-times"></i></button>
        </div>
        <div id="requestsList" style="max-height: 400px; overflow-y: auto;"></div>
        <button class="btn-submit" id="newRequestBtn" style="margin-top: 20px; background:#3b82f6;">
            <i class="fas fa-plus"></i> Ajukan Baru
        </button>
    </div>
</div>

<div class="toast-container" id="toastContainer"></div>

</body>

<script>
    // Data karyawan dari server
    window.serverEmployee = {
        name: @json($user->username),
        role: @json($karyawan?->jabatan?->nama_jabatan ?? ucfirst($user->role)),
        gajiPokok: @json($gajiPokok ?? 0),
    };

    // Data absensi dari database (1 tahun)
    window.serverAttendance = @json($absensiData);
    window.serverYear = @json($year);

    window.serverToday = @json($todayData);

    // Data lembur dari database
    window.serverLembur = @json($lemburData);

    // Data pengaturan jadwal mingguan
    window.serverJadwal = @json($pengaturanJadwal);
    window.serverEksepsi = @json($eksepsiData);
</script>
<script src="{{ asset('js-karyawan/kehadiran.js') }}"></script>

</html>@include('Karyawan.sidebar')

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Kehadiran - WORKY</title>
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <!-- Google Fonts: Plus Jakarta Sans -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- html5-qrcode untuk scan QR -->
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
    <!-- css custom -->
    <link rel="stylesheet" href="{{ asset('css-karyawan/kehadiran.css') }}">
</head>
<body>
<div class="employee-dashboard">
   @yield('sidebar')

    <!-- MAIN CONTENT -->
    <div class="main-content">
        <div class="top-bar">
            <div style="display: flex; align-items: center;">
                <button class="mobile-menu-toggle" id="mobileMenuToggle">
                    <i class="fas fa-bars"></i>
                </button>
                <div class="page-title">
                    <h3>Kehadiran</h3>
                </div>
            </div>
            <div class="profile-info">
                <div class="profile-name">
                    <div class="name" id="empName">{{ auth()->user()->username ?? 'Karyawan' }}</div>
                    <div class="role">{{ auth()->user()->role === 'magang' ? 'Magang' : 'Karyawan' }}</div>
                </div>
                <div class="avatar" id="empAvatar">{{ strtoupper(mb_substr(auth()->user()->username ?? 'K', 0, 2, 'UTF-8')) }}</div>
            </div>
        </div>

<!-- Total Ringkasan Tahunan -->
<div class="total-ringkasan" id="totalRingkasan"></div>

<!-- Gaji per 2 Minggu (Bi-Weekly) -->
<div class="biweekly-container" id="biweeklyContainer"></div>

<!-- Calendar Navigation -->
<div class="calendar-nav">
    <div class="month-control">
        <button id="prevMonthBtn"><i class="fas fa-chevron-left"></i></button>
        <span class="current-month" id="currentMonthDisplay">Maret 2025</span>
        <button id="nextMonthBtn"><i class="fas fa-chevron-right"></i></button>
    </div>
    <div class="legend">
        <div class="legend-item"><div class="legend-color" style="background:#10b981;"></div><span>Hadir</span></div>
        <div class="legend-item"><div class="legend-color" style="background:#f59e0b;"></div><span>Terlambat</span></div>
        <div class="legend-item"><div class="legend-color" style="background:#fbbf24;"></div><span>Sakit</span></div>
        <div class="legend-item"><div class="legend-color" style="background:#3b82f6;"></div><span>Izin</span></div>
        <div class="legend-item"><div class="legend-color" style="background:#ef4444;"></div><span>Alpha</span></div>
        <div class="legend-item"><div class="legend-color" style="background:#8b5cf6;"></div><span>½ Hari</span></div>
        <div class="legend-item"><div class="legend-color" style="background:#94a3b8;"></div><span>Libur</span></div>
        <div class="legend-item"><div class="legend-color" style="background:#0891b2;"></div><span>Lembur</span></div>
    </div>
</div>

<!-- Calendar -->
<div class="calendar-container">
    <div class="calendar-grid" id="calendarGrid"></div>
</div>

<div class="request-banner">
    <div style="display: flex; align-items: center; gap: 12px;">
        <i class="fas fa-clock" style="color:#f59e0b;"></i>
        <span>Pengajuan menunggu konfirmasi:</span>
        <span class="pending-badge" id="pendingCount">0</span>
    </div>
    <button class="btn-request" id="viewRequestsBtn">
        <i class="fas fa-paper-plane"></i> Lihat Riwayat Pengajuan
    </button>
</div>
</div>
</div>

<!-- FLOATING SCAN BUTTON -->
<button class="floating-scan-btn" id="floatingScanBtn">
    <i class="fas fa-qrcode"></i>
</button>

<!-- MODAL SCANNER -->
<div class="scanner-modal" id="scannerModal">
    <div class="scanner-content">
        <div class="scanner-header">
            <h3><i class="fas fa-camera"></i> Scan QR Code</h3>
            <button class="close-modal" id="closeScannerModalBtn">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="scanner-box">
            <div id="modalReader"></div>
            <div id="modalScannerMessage" class="scanner-message">
                <i class="fas fa-info-circle"></i> Arahkan kamera ke QR code
            </div>
        </div>
    </div>
</div>

<!-- Modal -->
<div class="modal" id="dayModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="modalDateTitle"></h3>
            <button class="modal-close" id="closeDayModalBtn"><i class="fas fa-times"></i></button>
        </div>
        <div id="modalBody"></div>
    </div>
</div>

<div class="modal" id="requestsModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-history"></i> Riwayat Pengajuan</h3>
            <button class="modal-close" id="closeRequestsModalBtn"><i class="fas fa-times"></i></button>
        </div>
        <div id="requestsList" style="max-height: 400px; overflow-y: auto;"></div>
        <button class="btn-submit" id="newRequestBtn" style="margin-top: 20px; background:#3b82f6;">
            <i class="fas fa-plus"></i> Ajukan Baru
        </button>
    </div>
</div>

<div class="toast-container" id="toastContainer"></div>

</body>

<script>
    // Data karyawan dari server
    window.serverEmployee = {
        name: @json($user->username),
        role: @json($karyawan?->jabatan?->nama_jabatan ?? ucfirst($user->role)),
        gajiPokok: @json($gajiPokok ?? 0),
    };

    // Data absensi dari database (1 tahun)
    window.serverAttendance = @json($absensiData);
    window.serverYear = @json($year);

    window.serverToday = @json($todayData);

    // Data lembur dari database
    window.serverLembur = @json($lemburData);

    // Data pengaturan jadwal mingguan
    window.serverJadwal = @json($pengaturanJadwal);
    window.serverEksepsi = @json($eksepsiData);
</script>
<script src="{{ asset('js-karyawan/kehadiran.js') }}"></script>

</html>
