@include('Karyawan.sidebar')
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Home - WORKY</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>

    <link rel="stylesheet" href="{{ asset('css-karyawan/homek.css') }}">
</head>
<body>
<div class="employee-dashboard">
    <!-- SIDEBAR -->
    @yield('sidebar')

    <!-- MAIN CONTENT -->
    <div class="main-content">
        <div class="top-bar">
            <div style="display: flex; align-items: center;">
                <button class="mobile-menu-toggle" id="mobileMenuToggle">
                    <i class="fas fa-bars"></i>
                </button>
                <div class="page-title">
                    <h3>Home</h3>
                </div>
            </div>
            <div class="profile-info">
                <div class="profile-name">
                    <div class="name" id="empName">{{ $user->username }}</div>
                    <div class="role">{{ $karyawan?->jabatan?->nama_jabatan ?? ucfirst($user->role) }}</div>
                </div>
                @php
                    $initials = collect(explode(' ', $user->username))->map(fn($w) => mb_strtoupper(mb_substr($w, 0, 1)))->take(2)->implode('');
                @endphp
                <div class="avatar" id="empAvatar">{{ $initials }}</div>
            </div>
        </div>

        <div class="welcome-banner">
            <div class="welcome-text">
                <h1>Halo, <span id="welcomeName">{{ explode(' ', $user->username)[0] }}</span>! 👋</h1>
                <p>Klik tombol scan di pojok kanan bawah untuk absen cepat.</p>
            </div>
            <div class="date-badge" id="currentDate"></div>
        </div>

        <div class="status-card">
            <div class="section-title"><i class="fas fa-calendar-check"></i> Status Hari Ini</div>
            <div id="todayStatusContainer"></div>
        </div>

        <div class="profile-summary-card">
            <div class="section-title"><i class="fas fa-user-circle"></i> Informasi Profil User</div>
            <div id="profileSummaryContainer"></div>
        </div>

        <div class="notif-card">
            <div class="section-title"><i class="fas fa-bell"></i> Notifikasi Pengajuan</div>
            <div id="requestNotifContainer"></div>
        </div>

        <div class="stats-row" id="personalStats"></div>

        <div class="history-section">
            <div class="history-header">
                <div class="section-title" style="margin-bottom:0;"><i class="fas fa-history"></i> Riwayat Absensi Ringkas</div>
                <button id="refreshHistoryBtn" style="background:#f1f5f9; border:none; padding:8px 16px; border-radius:40px; cursor:pointer;"><i class="fas fa-sync-alt"></i> Refresh</button>
            </div>
            <div class="history-list">
                <div class="history-summary-grid" id="historySummary"></div>
                <div id="historyBody"></div>
            </div>
        </div>
        <footer>© 2025 QR Absensi System • Klik tombol + di pojok kanan bawah untuk scan QR</footer>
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
            <button class="close-modal" id="closeModalBtn">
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

<div class="toast" id="toast">
    <div class="toast-title" id="toastTitle">Info</div>
    <div class="toast-desc" id="toastDesc"></div>
</div>

<script>


    window.serverEmployee = {
        name: @json($user->username),
        role: @json($karyawan?->jabatan?->nama_jabatan ?? ucfirst($user->role)),
        division: @json($karyawan?->departemen?->nama_departemen ?? $magang?->departemen?->nama_departemen ?? '-'),
        phone: @json($karyawan?->nohp ?? $magang?->no_hp ?? '-'),
        nik: @json($karyawan?->nik ?? '-'),
        status: @json($karyawan?->status ?? ($magang ? 'Magang Aktif' : '-')),
        tglBergabung: @json($karyawan?->tgl_bergabung ?? $magang?->tanggal_mulai ?? '-'),
        tglSelesai: @json($magang?->tanggal_selesai ?? '-'),
        asalSekolah: @json($magang?->asal_sekolah ?? '-'),
        pembimbing: @json($magang?->pembimbing ?? '-'),
        isMagang: @json(!$karyawan && $magang !== null),
    };
    window.serverAttendance = @json($absensiData);
    window.serverToday = @json($todayData);
    window.serverTotalGaji = @json($totalGajiHadir);
    window.serverLembur = @json($lemburData);
</script>



<!-- sidebark.js harus sebelum homek.js -->
<script src="{{ asset('sidebark.js') }}"></script>
<script src="{{ asset('js-karyawan/homek.js') }}"></script>
</body>
</html>
