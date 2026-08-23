@include('Karyawan.sidebar')
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Notifikasi - WORKY</title>
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <!-- Google Fonts: Plus Jakarta Sans -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- link css custom --!>
    <link rel="stylesheet" href="{{ asset('css-karyawan/notif.css') }}">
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
                    <h3>Notifikasi</h3>
                    <p id="notifSubTitle">Ringkasan update terbaru untukmu</p>
                </div>
            </div>
            <div class="profile-info">
                <div class="profile-name">
                    <div class="name">{{ auth()->user()->username }}</div>
                    <div class="role">{{ ucfirst(auth()->user()->role) }} - {{ auth()->user()->role === 'magang' ? (auth()->user()->magang->departemen->nama_departemen ?? '-') : (auth()->user()->karyawan->departemen->nama_departemen ?? '-') }}</div>
                </div>
                @php
                    $initials = collect(explode(' ', $user->username))->map(fn($w) => mb_strtoupper(mb_substr($w, 0, 1)))->take(2)->implode('');
                @endphp
                <div class="avatar" id="empAvatar">{{ $initials }}</div>
            </div>
        </div>

        <div class="welcome-banner" style="margin-bottom:14px;">
            <div class="welcome-text">
                <h1>Update terbaru untukmu</h1>
                <p>Lihat status pengajuan, pengumuman, dan info penting lainnya.</p>
            </div>
            <div class="date-badge" id="currentDate"></div>
        </div>

        <div class="stats-row" id="notifStatsRow" style="margin-bottom:18px;"></div>

        <div class="history-section">
            <div class="history-header">
                <div class="section-title" style="margin-bottom:0;">
                    <i class="fas fa-bell"></i> Kotak Masuk
                </div>
            </div>

            <div class="notif-toolbar">
                <div class="pill-tabs" role="tablist" aria-label="Filter notifikasi">
                    <button class="pill active" id="tabAll" data-filter="all" type="button">Semua</button>
                    <button class="pill" id="tabUnread" data-filter="unread" type="button">Belum dibaca</button>
                    <button class="pill" id="tabRequests" data-filter="requests" type="button">Pengajuan</button>
                </div>
                <div class="notif-actions">
                    <button class="btn" id="markAllReadBtn" type="button"><i class="fas fa-check-double"></i> Tandai semua dibaca</button>
                    <button class="btn danger" id="clearAllBtn" type="button"><i class="fas fa-trash"></i> Hapus semua</button>
                </div>
            </div>

            <div class="notif-summary" id="notifSummary"></div>
            <div class="notif-list" id="notifList"></div>
        </div>

        <div class="toast" id="toast" role="status" aria-live="polite">
            <div class="toast-title" id="toastTitle">Info</div>
            <div class="toast-desc" id="toastDesc">—</div>
        </div>

        <footer>© 2025 QR Absensi System • Notifikasi tersimpan di perangkat (localStorage)</footer>
    </div>
</div>




<script>
    // Data karyawan dari server
    window.serverEmployee = {
        name: @json($user->username),
        role: @json($karyawan?->jabatan?->nama_jabatan ?? ucfirst($user->role)),
    };

    // Data absensi dari database untuk notifikasi
    window.serverAttendance = @json($absensiData);

    // Data lembur dari database untuk notifikasi
    window.serverLembur = @json($lemburData);
</script>
<script src="{{ asset('js-karyawan/notif.js') }}"></script>
</body>
</html>
