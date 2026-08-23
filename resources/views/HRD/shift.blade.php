@include('HRD.sidebar')

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Manajemen Shift | Worky</title>
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #f0f4f9;
            color: #1e293b;
            overflow-x: hidden;
            min-height: 100vh;
        }

        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }

        .main-content {
            flex: 1;
            margin-left: 280px;
            padding: 20px 30px;
            min-width: 0;
        }

        .top-bar {
            background: white;
            border-radius: 24px;
            padding: 14px 28px;
            margin-bottom: 28px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border: 1px solid #e2e8f0;
            flex-wrap: wrap;
            gap: 12px;
        }

        .page-title h1 {
            font-size: 1.3rem;
            color: #0f172a;
            font-weight: 800;
        }

        .page-title p,
        .page-title .subtitle {
            color: #64748b;
            font-size: 0.75rem;
        }

        .admin-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .admin-name .name {
            font-weight: 800;
        }

        .admin-name .role {
            font-size: 12px;
            color: #3b82f6;
            font-weight: 700;
        }

        .admin-avatar {
            width: 46px;
            height: 46px;
            background: linear-gradient(145deg, #2563eb, #1e40af);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 900;
        }

        /* ========== SHIFT CONTENT ========== */
        .shift-content {
            max-width: 1200px;
        }

        /* Header Section */
        .shift-header-section {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            flex-wrap: wrap;
            gap: 16px;
            margin-top: 40px;
            margin-bottom: 24px;
        }

        .shift-header-left .shift-title {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .shift-header-left .shift-title h2 {
            font-size: 22px;
            font-weight: 700;
        }

        .shift-header-left .shift-title .badge-info {
            background: #dbeafe;
            color: #1d4ed8;
            padding: 2px 12px;
            border-radius: 40px;
            font-size: 12px;
            font-weight: 600;
        }

        .shift-header-left p {
            font-size: 14px;
            color: #5b6e8c;
            margin-top: 4px;
        }

        .shift-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .btn {
            border: none;
            padding: 10px 20px;
            border-radius: 40px;
            font-weight: 600;
            font-size: 13px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            transition: all 0.2s;
            font-family: inherit;
            text-decoration: none;
        }

        .btn-primary {
            background: #0f172a;
            color: white;
        }
        .btn-primary:hover {
            background: #1e293b;
            transform: translateY(-1px);
        }

        .btn-outline {
            background: transparent;
            border: 1.5px solid #e2e8f0;
            color: #1e293b;
        }
        .btn-outline:hover {
            border-color: #3b82f6;
            color: #3b82f6;
        }

        .btn-success {
            background: #059669;
            color: white;
        }
        .btn-success:hover {
            background: #047857;
        }

        .btn-warning {
            background: #f59e0b;
            color: white;
        }
        .btn-warning:hover {
            background: #d97706;
        }

        .btn-danger {
            background: #dc2626;
            color: white;
        }
        .btn-danger:hover {
            background: #b91c1c;
        }

        .btn-sm {
            padding: 6px 14px;
            font-size: 12px;
        }

        /* ========== INFORMASI SHIFT AKTIF ========== */
        .info-card {
            background: white;
            border-radius: 20px;
            padding: 24px 28px;
            border: 1px solid #e9eef3;
            margin-bottom: 28px;
        }

        .info-card-title {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 16px;
        }

        .info-card-title h3 {
            font-size: 16px;
            font-weight: 700;
            color: #0f172a;
        }

        .info-card-title .badge-count {
            background: #d1fae5;
            color: #059669;
            padding: 2px 12px;
            border-radius: 40px;
            font-size: 12px;
            font-weight: 600;
        }

        .shift-active-list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 14px;
        }

        .shift-active-item {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 12px 16px;
            background: #f8fafc;
            border-radius: 14px;
            border: 1px solid #eef2ff;
            transition: all 0.2s;
        }

        .shift-active-item:hover {
            background: #eff6ff;
            border-color: #3b82f6;
        }

        .shift-active-item .shift-icon {
            width: 38px;
            height: 38px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            background: #dbeafe;
            color: #2563eb;
        }

        .shift-active-item .shift-icon.morning {
            background: #dbeafe;
            color: #2563eb;
        }

        .shift-active-item .shift-icon.afternoon {
            background: #fef3c7;
            color: #d97706;
        }

        .shift-active-item .shift-icon.night {
            background: #e0e7ff;
            color: #4338ca;
        }

        .shift-active-item .shift-icon.flexible {
            background: #ede9fe;
            color: #7c3aed;
        }

        .shift-active-item .shift-info .shift-name {
            font-weight: 600;
            font-size: 14px;
            color: #0f172a;
        }

        .shift-active-item .shift-info .shift-time {
            font-size: 12px;
            color: #5b6e8c;
        }

        .shift-active-item .shift-employees {
            margin-left: auto;
            display: flex;
            align-items: center;
            gap: 4px;
            font-size: 12px;
            color: #5b6e8c;
        }

        .shift-active-item .shift-employees .emp-count {
            background: #e2e8f0;
            padding: 2px 10px;
            border-radius: 40px;
            font-weight: 600;
            font-size: 11px;
            color: #1e293b;
        }

        .shift-active-item .shift-actions-inline {
            position: relative;
            margin-left: 8px;
        }

        .shift-active-item .btn-icon-sm {
            width: 28px;
            height: 28px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            background: #fff;
            color: #5b6e8c;
            cursor: pointer;
            font-size: 13px;
            transition: all 0.15s;
        }

        .shift-active-item .btn-icon-sm:hover {
            background: #eff6ff;
            border-color: #3b82f6;
            color: #2563eb;
        }

        .shift-dropdown-menu {
            display: none;
            position: absolute;
            top: calc(100% + 6px);
            right: 0;
            min-width: 140px;
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.12);
            padding: 6px;
            z-index: 20;
        }

        .shift-dropdown-menu.open {
            display: block;
        }

        .shift-dropdown-menu button {
            display: flex;
            align-items: center;
            gap: 8px;
            width: 100%;
            border: none;
            background: none;
            padding: 8px 10px;
            border-radius: 7px;
            font-size: 13px;
            color: #1e293b;
            cursor: pointer;
            text-align: left;
        }

        .shift-dropdown-menu button:hover {
            background: #f1f5f9;
        }

        .shift-dropdown-menu button.text-danger {
            color: #dc2626;
        }

        .shift-dropdown-menu button.text-danger:hover {
            background: #fef2f2;
        }

        /* ========== TOOLBAR ========== */
        .toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 20px;
        }

        .toolbar-left {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            align-items: center;
        }

        .toolbar-right {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            align-items: center;
        }

        .search-box {
            display: flex;
            align-items: center;
            background: white;
            border-radius: 40px;
            padding: 6px 16px;
            border: 1px solid #e2e8f0;
            gap: 10px;
        }

        .search-box input {
            border: none;
            background: transparent;
            padding: 8px 0;
            width: 180px;
            font-size: 13px;
            outline: none;
        }

        .search-box i {
            color: #94a3b8;
        }

        .filter-group {
            display: flex;
            gap: 8px;
            align-items: center;
        }

        .filter-group select {
            padding: 8px 14px;
            border-radius: 40px;
            border: 1px solid #e2e8f0;
            background: white;
            font-size: 13px;
            outline: none;
            font-family: inherit;
            color: #1e293b;
        }

        /* ========== TABLE ========== */
        .table-card {
    background: white;
    border-radius: 28px;
    border: 1px solid #e9eef3;
    padding: 25px;
}

        .table-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 20px;
        flex-wrap: wrap;
        gap: 10px;
    }

.table-header h3 {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 16px;
    font-weight: 700;
    color: #0f172a;
}

        .table-wrapper {
            overflow-x: auto;
            padding: 0 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;

        }

        th {
            text-align: left;
            padding: 14px 16px;
            background: #f8fafd;
            font-weight: 600;
            color: #1e293b;
            border-bottom: 1px solid #e9eef3;
            font-size: 13px;
            white-space: nowrap;
        }

        td {
            padding: 14px 16px;
            border-bottom: 1px solid #f0f4fa;
            color: #1f2a44;
            vertical-align: middle;
        }

        tr:last-child td {
            border-bottom: none;
        }

        tr:hover td {
            background: #fafcff;
        }

        .status-badge {
            display: inline-block;
            padding: 4px 14px;
            border-radius: 40px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-badge.active {
            background: #d1fae5;
            color: #059669;
        }

        .status-badge.inactive {
            background: #fee2e2;
            color: #dc2626;
        }

        .status-badge.pending {
            background: #fef3c7;
            color: #b45309;
        }

        .status-badge.completed {
            background: #dbeafe;
            color: #1d4ed8;
        }

        .shift-time {
            font-weight: 600;
            color: #0f172a;
        }

        /* ========== EMPLOYEE LIST WITH NAMES ========== */
        .employee-list {
            display: flex;
            flex-wrap: wrap;
            gap: 4px 8px;
        }

        .employee-tag {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #f1f5f9;
            padding: 3px 10px 3px 8px;
            border-radius: 40px;
            font-size: 12px;
            font-weight: 500;
            color: #1e293b;
        }

        .employee-tag .emp-avatar-small {
            width: 22px;
            height: 22px;
            border-radius: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 9px;
            font-weight: 700;
            color: white;
            flex-shrink: 0;
        }

        .employee-tag .emp-avatar-small.color-1 {
            background: #3b82f6;
        }
        .employee-tag .emp-avatar-small.color-2 {
            background: #8b5cf6;
        }
        .employee-tag .emp-avatar-small.color-3 {
            background: #f59e0b;
        }
        .employee-tag .emp-avatar-small.color-4 {
            background: #06b6d4;
        }
        .employee-tag .emp-avatar-small.color-5 {
            background: #ef4444;
        }
        .employee-tag .emp-avatar-small.color-6 {
            background: #22c55e;
        }
        .employee-tag .emp-avatar-small.color-7 {
            background: #ec4899;
        }
        .employee-tag .emp-avatar-small.color-8 {
            background: #f97316;
        }
        .employee-tag .emp-avatar-small.color-9 {
            background: #14b8a6;
        }
        .employee-tag .emp-avatar-small.color-10 {
            background: #6366f1;
        }
        .employee-tag .emp-avatar-small.color-11 {
            background: #d946ef;
        }
        .employee-tag .emp-avatar-small.color-12 {
            background: #f43f5e;
        }

        .employee-tag .emp-name {
            font-size: 12px;
            color: #1e293b;
        }

        .employee-more {
            font-size: 12px;
            color: #5b6e8c;
            font-weight: 500;
        }

        .action-buttons {
            display: flex;
            gap: 6px;
        }

        .action-buttons .btn {
            padding: 4px 10px;
            font-size: 12px;
        }

        /* ========== PAGINATION ========== */
   .pagination {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 16px;
    flex-wrap: wrap;
    gap: 12px;
}

        .pagination .info {
            font-size: 13px;
            color: #5b6e8c;
        }

        .pagination .pages {
            display: flex;
            gap: 6px;
        }

        .pagination .pages button {
            width: 36px;
            height: 36px;
            border-radius: 30px;
            border: 1px solid #e2e8f0;
            background: white;
            cursor: pointer;
            font-weight: 600;
            transition: 0.2s;
        }

        .pagination .pages button.active {
            background: #0f172a;
            color: white;
            border-color: #0f172a;
        }

        .pagination .pages button:hover:not(.active) {
            border-color: #3b82f6;
            color: #3b82f6;
        }

        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
                padding: 16px;
            }

            .toolbar {
                flex-direction: column;
                align-items: stretch;
            }

            .toolbar-left {
                flex-direction: column;
                align-items: stretch;
            }

            .search-box input {
                width: 100%;
            }

            .shift-header-section {
                flex-direction: column;
                align-items: flex-start;
            }

            .shift-active-list {
                grid-template-columns: 1fr;
            }

            .employee-list {
                flex-direction: column;
                gap: 2px;
            }
        }

        /* Toast */
        .toast {
            position: fixed;
            bottom: 30px;
            right: 30px;
            background: #0f172a;
            color: white;
            padding: 14px 24px;
            border-radius: 16px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
            display: none;
            align-items: center;
            gap: 12px;
            z-index: 2000;
            animation: slideUp 0.3s ease;
        }

        .toast.show {
            display: flex;
        }

        .toast.success {
            border-left: 4px solid #22c55e;
        }
        .toast.error {
            border-left: 4px solid #ef4444;
        }

        @keyframes slideUp {
            from {
                transform: translateY(20px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.4);
            align-items: center;
            justify-content: center;
            z-index: 1500;
            backdrop-filter: blur(3px);
        }

        .modal.open {
            display: flex;
        }

        .modal-content {
            background: white;
            border-radius: 28px;
            max-width: 520px;
            width: 92%;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        }

        .modal-header {
            padding: 20px 28px;
            border-bottom: 1px solid #edf2f7;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: white;
            border-radius: 28px 28px 0 0;
        }

        .modal-header h3 {
            font-weight: 700;
            font-size: 20px;
        }

        .modal-close {
            background: none;
            border: none;
            font-size: 28px;
            cursor: pointer;
            color: #94a3b8;
        }

        .modal-close:hover {
            color: #1e293b;
        }

        .modal-body {
            padding: 24px 28px 32px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            font-weight: 600;
            display: block;
            margin-bottom: 6px;
            font-size: 13px;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 10px 14px;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            font-family: inherit;
            font-size: 14px;
            transition: 0.2s;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #3b82f6;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }

        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
            .modal-content {
                width: 95%;
            }
        }
    </style>
</head>
<body>

    <div class="dashboard-container">
        @yield('sidebar')

        <div class="main-content">
            <div class="top-bar">
                <div class="page-title">
                    <h1>Jadwal Shift</h1>
                    <p>Kelola shift dan jadwal anak magang</p>
                </div>
                <div class="admin-info">
                    <div class="admin-name">
                        <div class="name">{{ auth()->user()->username ?? 'Admin' }}</div>
                        <div class="role">{{ auth()->user()->role ?? 'HRD' }}</div>
                    </div>
                    <div class="admin-avatar">
                        <span>{{ strtoupper(substr(auth()->user()->username ?? 'A', 0, 1)) }}</span>
                    </div>
                </div>
            </div>

            <!-- Shift Content -->
            <div class="shift-content">
                <!-- Header -->
                <div class="shift-header-section " style="margin-bottom: 20">
                     <div class="shift-actions">
                        <button class="btn btn-primary" onclick="openModal()">
                            <i class="fas fa-plus"></i> Buat Shift
                        </button>
                    </div>
                    {{--  <div class="shift-header-left">
                        <div class="shift-title">
                            <h2><i class="fas fa-calendar-alt" style="color:#3b82f6; margin-right:8px;"></i> Shift</h2>
                            <span class="badge-info"><i class="fas fa-info-circle"></i> Informasi tentang Shift</span>
                        </div>
                        <p>Kelola jadwal shift kerja anak magang</p>
                    </div>  --}}

        </div>

                <!-- Informasi Shift Aktif -->
                <div class="info-card">
                    <div class="info-card-title">
                        <h3><i class="fas fa-clock" style="color:#3b82f6;"></i> Shift Aktif Saat Ini</h3>
                        <span class="badge-count"><i class="fas fa-circle" style="font-size:8px; color:#22c55e;"></i> {{ $shifts->count() }} Shift</span>
                    </div>
                    <div class="shift-active-list">
                        @forelse ($shifts as $index => $shift)
                            <div class="shift-active-item">
                                <div class="shift-icon {{ $index % 2 === 0 ? 'morning' : 'night' }}">
                                    <i class="fas {{ $index % 2 === 0 ? 'fa-sun' : 'fa-moon' }}"></i>
                                </div>
                                <div class="shift-info">
                                    <div class="shift-name">{{ $shift->nama_shift }}</div>
                                    <div class="shift-time">{{ \Carbon\Carbon::parse($shift->jam_masuk)->format('H:i') }} - {{ \Carbon\Carbon::parse($shift->jam_keluar)->format('H:i') }}</div>
                                </div>
                                <div class="shift-employees">
                                    <span class="emp-count">{{ $karyawanPerShift[$shift->id_shift]->count() }} orang</span>
                                </div>
                                <div class="shift-actions-inline">
                                    <button type="button" class="btn-icon-sm" title="Menu" onclick="toggleShiftMenu(event, {{ $shift->id_shift }})">
                                        <i class="fas fa-ellipsis-vertical"></i>
                                    </button>
                                    <div class="shift-dropdown-menu" id="shiftMenu-{{ $shift->id_shift }}">
                                        <button type="button"
                                            onclick="closeAllShiftMenus(); openEditModal({{ $shift->id_shift }}, {{ json_encode($shift->nama_shift) }}, '{{ \Carbon\Carbon::parse($shift->jam_masuk)->format('H:i') }}', '{{ \Carbon\Carbon::parse($shift->jam_keluar)->format('H:i') }}', {{ $shift->gaji_magang ?? 0 }})">
                                            <i class="fas fa-pen"></i> Ubah
                                        </button>
                                        <button type="button" class="text-danger"
                                            onclick="closeAllShiftMenus(); deleteShift({{ $shift->id_shift }}, {{ json_encode($shift->nama_shift) }})">
                                            <i class="fas fa-trash"></i> Hapus
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <p style="color:#5b6e8c; font-size:13px;">Belum ada data shift. Klik "Buat Shift" untuk menambahkan.</p>
                        @endforelse
                    </div>
                    @if ($shifts->count() !== 2)
                        <p style="color:#b45309; font-size:12px; margin-top:12px;">
                            <i class="fas fa-triangle-exclamation"></i>
                            Rotasi otomatis shift 1 &harr; shift 2 hanya berjalan kalau jumlah shift persis 2. Saat ini ada {{ $shifts->count() }}.
                        </p>
                    @endif
                </div>

                <!-- Toolbar -->
                <div class="toolbar">
                    <div class="toolbar-left">
                        <div class="search-box">
                            <i class="fas fa-search"></i>
                            <input type="text" placeholder="Cari shift..." id="searchInput" onkeyup="searchTable()">
                        </div>
                        <div class="filter-group">
                            <select id="filterShift" onchange="filterTable()">
                                <option value="">Semua Shift</option>
                                @foreach ($shifts as $shift)
                                    <option value="{{ strtolower($shift->nama_shift) }}">{{ $shift->nama_shift }}</option>
                                @endforeach
                            </select>
                        </div>
                </div>
                    <div class="toolbar-right">
                        <button type="button" class="btn btn-success btn-sm" onclick="exportShiftExcel()">
                            <i class="fas fa-file-excel"></i> Export Excel
                        </button>
                        <button type="button" class="btn btn-danger btn-sm" onclick="exportShiftPdf()">
                            <i class="fas fa-file-pdf"></i> Export PDF
                        </button>
                    </div>
                </div>

                <!-- Table Jadwal Shift dengan Nama Karyawan Lengkap -->
<div class="table-card">
    <div class="table-header">
        <h3><i class="fas fa-list"></i> Daftar Jadwal Shift</h3>
        <span class="badge-count"><i class="fas fa-circle" style="font-size:8px; color:#22c55e;"></i> {{ $shifts->count() }} Shift</span>
    </div>
    <p style="margin:-4px 0 16px; font-size:12.5px; color:#5b6e8c;">
        Berlaku minggu ini: <strong>{{ \Carbon\Carbon::parse($mingguMulai)->translatedFormat('d M Y') }} – {{ \Carbon\Carbon::parse($mingguSelesai)->translatedFormat('d M Y') }}</strong>
        (rotasi ganti tiap Senin)
    </p>
    <div class="table-wrapper">
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Nama Shift</th>
                <th>Tanggal</th>
                <th>Jam Mulai</th>
                <th>Jam Selesai</th>
                <th>Karyawan</th>
            </tr>
        </thead>
        <tbody id="tableBody">
            @forelse ($shifts as $index => $shift)
                @php $anggota = $karyawanPerShift[$shift->id_shift]; @endphp
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td><strong>{{ $shift->nama_shift }}</strong></td>
                    <td style="font-size:12.5px; color:#5b6e8c; white-space:nowrap;">
                        {{ \Carbon\Carbon::parse($mingguMulai)->translatedFormat('d M') }} – {{ \Carbon\Carbon::parse($mingguSelesai)->translatedFormat('d M Y') }}
                    </td>
                    <td><span class="shift-time">{{ \Carbon\Carbon::parse($shift->jam_masuk)->format('H:i') }}</span></td>
                    <td><span class="shift-time">{{ \Carbon\Carbon::parse($shift->jam_keluar)->format('H:i') }}</span></td>
                    <td>
                        <div class="employee-list">
                            @forelse ($anggota->take(3) as $i => $user)
                                <span class="employee-tag">
                                    <span class="emp-avatar-small color-{{ ($i % 12) + 1 }}">{{ strtoupper(substr($user->username, 0, 2)) }}</span>
                                    <span class="emp-name">{{ $user->username }}</span>
                                </span>
                            @empty
                                <span style="color:#94a3b8; font-size:12px;">Belum ada yang aktif di shift ini</span>
                            @endforelse
                            @if ($anggota->count() > 3)
                                <a href="#" class="employee-more"
                                   data-shift-name="{{ $shift->nama_shift }}"
                                   data-members="{{ $anggota->map(fn($u) => ['username' => $u->username])->toJson() }}">+{{ $anggota->count() - 3 }} lainnya</a>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" style="text-align:center; color:#5b6e8c;">Belum ada data shift.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
    </div>
</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal: Anggota Shift -->
    <div class="modal" id="anggotaShiftModal">
        <div class="modal-content" style="max-width:420px;">
            <div class="modal-header">
                <h3 id="anggotaShiftTitle">Anggota Shift</h3>
                <button class="modal-close" onclick="closeAnggotaShiftModal()">&times;</button>
            </div>
            <div class="modal-body">
                <div id="anggotaShiftList" class="employee-list" style="flex-direction:column; align-items:stretch; gap:8px;"></div>
            </div>
        </div>
    </div>

    <!-- Modal -->
    <div class="modal" id="shiftModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modalTitle">Tambah Shift Baru</h3>
                <button class="modal-close" onclick="closeModal()">&times;</button>
    </div>
            <div class="modal-body">
                <form id="shiftForm" action="{{ route('hrd.shift.store') }}" method="POST">
                    @csrf
                    <input type="hidden" name="_method" id="formMethod" value="POST">
                    <div class="form-group">
                        <label>Nama Shift <span style="color:#dc2626;">*</span></label>
                        <input type="text" name="nama_shift" id="shiftName" placeholder="Contoh: Shift 1" required>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Jam Mulai <span style="color:#dc2626;">*</span></label>
                            <input type="time" name="jam_masuk" id="startTime" required>
                        </div>
                        <div class="form-group">
                            <label>Jam Selesai <span style="color:#dc2626;">*</span></label>
                            <input type="time" name="jam_keluar" id="endTime" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Gaji Magang (per bulan)</label>
                        <input type="number" name="gaji_magang" id="gajiMagang" min="0" placeholder="Contoh: 750000">
                    </div>
                    <button type="submit" class="btn btn-primary" style="width:100%; justify-content:center; margin-top:8px;">
                        <i class="fas fa-save"></i> <span id="submitBtnLabel">Simpan Shift</span>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Form tersembunyi khusus buat hapus shift -->
    <form id="deleteShiftForm" method="POST" style="display:none;">
        @csrf
        @method('DELETE')
    </form>

    <!-- Toast -->
    <div class="toast" id="toast">
        <i class="fas fa-check-circle" style="color:#22c55e; font-size:18px;"></i>
        <span id="toastMessage">Berhasil!</span>
</div>

<script>
        // ========== DROPDOWN MENU (Ubah/Hapus per shift) ==========
        function closeAllShiftMenus() {
            document.querySelectorAll('.shift-dropdown-menu.open').forEach(m => m.classList.remove('open'));
        }

        function toggleShiftMenu(event, id) {
            event.stopPropagation();
            const menu = document.getElementById('shiftMenu-' + id);
            const isOpen = menu.classList.contains('open');
            closeAllShiftMenus();
            if (!isOpen) {
                menu.classList.add('open');
            }
        }

        document.addEventListener('click', closeAllShiftMenus);

        // ========== MODAL ==========
        const shiftStoreUrl = "{{ route('hrd.shift.store') }}";
        // URL template buat update, {{ '__ID__' }} nanti diganti id shift aslinya
        const shiftUpdateUrlTemplate = "{{ route('hrd.shift.update', ['shift' => '__ID__']) }}";
        const shiftDestroyUrlTemplate = "{{ route('hrd.shift.destroy', ['shift' => '__ID__']) }}";

        function openModal() {
            const form = document.getElementById('shiftForm');
            form.action = shiftStoreUrl;
            document.getElementById('formMethod').value = 'POST';
            document.getElementById('modalTitle').textContent = 'Tambah Shift Baru';
            document.getElementById('submitBtnLabel').textContent = 'Simpan Shift';
            form.reset();
            document.getElementById('shiftModal').classList.add('open');
        }

        function openEditModal(id, namaShift, jamMasuk, jamKeluar, gajiMagang) {
            const form = document.getElementById('shiftForm');
            form.action = shiftUpdateUrlTemplate.replace('__ID__', id);
            document.getElementById('formMethod').value = 'PUT';
            document.getElementById('modalTitle').textContent = 'Ubah Shift';
            document.getElementById('submitBtnLabel').textContent = 'Simpan Perubahan';

            document.getElementById('shiftName').value = namaShift;
            document.getElementById('startTime').value = jamMasuk;
            document.getElementById('endTime').value = jamKeluar;
            document.getElementById('gajiMagang').value = gajiMagang || '';

            document.getElementById('shiftModal').classList.add('open');
        }

        function deleteShift(id, namaShift) {
            if (!confirm(`Yakin mau hapus shift "${namaShift}"? Shift yang masih ada anak magang aktif di dalamnya tidak bisa dihapus.`)) {
                return;
            }
            const form = document.getElementById('deleteShiftForm');
            form.action = shiftDestroyUrlTemplate.replace('__ID__', id);
            form.submit();
        }

        function closeModal() {
            document.getElementById('shiftModal').classList.remove('open');
        }

        function closeAnggotaShiftModal() {
            document.getElementById('anggotaShiftModal').classList.remove('open');
        }

        document.getElementById('anggotaShiftModal')?.addEventListener('click', function(e) {
            if (e.target === this) {
                this.classList.remove('open');
            }
        });

        document.querySelectorAll('.employee-more').forEach(function(link) {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                const shiftName = this.dataset.shiftName || 'Shift';
                let members = [];
                try {
                    members = JSON.parse(this.dataset.members || '[]');
                } catch (err) {
                    members = [];
                }

                document.getElementById('anggotaShiftTitle').textContent = 'Anggota ' + shiftName;

                const listEl = document.getElementById('anggotaShiftList');
                listEl.innerHTML = members.map(function(u, i) {
                    const initials = (u.username || '?').substring(0, 2).toUpperCase();
                    return '<span class="employee-tag">'
                        + '<span class="emp-avatar-small color-' + ((i % 12) + 1) + '">' + initials + '</span>'
                        + '<span class="emp-name">' + u.username + '</span>'
                        + '</span>';
                }).join('');

                document.getElementById('anggotaShiftModal').classList.add('open');
            });
        });

        document.getElementById('shiftModal')?.addEventListener('click', function(e) {
            if (e.target === this) {
                this.classList.remove('open');
            }
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                document.querySelectorAll('.modal.open').forEach(m => m.classList.remove('open'));
            }
        });

        // ========== SEARCH & FILTER ==========
        function searchTable() {
            const input = document.getElementById('searchInput');
            const filter = input.value.toLowerCase();
            const rows = document.querySelectorAll('#tableBody tr');

            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(filter) ? '' : 'none';
            });
        }

        function filterTable() {
            const shift = document.getElementById('filterShift').value;
            const rows = document.querySelectorAll('#tableBody tr');

            rows.forEach(row => {
                const namaShiftCell = row.querySelector('strong');
                if (!namaShiftCell) return;
                const namaShift = namaShiftCell.textContent.toLowerCase();
                row.style.display = (!shift || namaShift === shift) ? '' : 'none';
            });
        }

        // ========== TOAST ==========
        let toastTimeout;

        function showToast(message, type = 'success') {
            const toast = document.getElementById('toast');
            const toastMessage = document.getElementById('toastMessage');
            const icon = toast.querySelector('i');

            toastMessage.textContent = message;

            if (type === 'success') {
                icon.className = 'fas fa-check-circle';
                icon.style.color = '#22c55e';
                toast.className = 'toast show success';
            } else if (type === 'error') {
                icon.className = 'fas fa-exclamation-circle';
                icon.style.color = '#ef4444';
                toast.className = 'toast show error';
            }

            clearTimeout(toastTimeout);
            toastTimeout = setTimeout(() => {
                toast.classList.remove('show');
            }, 3000);
        }

        @if (session('success'))
            document.addEventListener('DOMContentLoaded', () => showToast(@json(session('success')), 'success'));
        @endif
        @if (session('error'))
            document.addEventListener('DOMContentLoaded', () => showToast(@json(session('error')), 'error'));
        @endif

        // ========== EXPORT ==========
        function buildShiftExportUrl(baseUrl) {
            const params = new URLSearchParams();
            const search = document.getElementById('searchInput').value.trim();
            const shift = document.getElementById('filterShift').value;

            if (search) params.set('search', search);
            if (shift) params.set('shift', shift);

            const query = params.toString();
            return query ? `${baseUrl}?${query}` : baseUrl;
        }

        function exportShiftExcel() {
            window.open(buildShiftExportUrl("{{ route('hrd.shift.export.excel') }}"), '_blank');
        }

        function exportShiftPdf() {
            window.open(buildShiftExportUrl("{{ route('hrd.shift.export.pdf') }}"), '_blank');
        }
</script>
</body>
</html>
