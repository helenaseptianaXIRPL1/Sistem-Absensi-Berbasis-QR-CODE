@include('HRD.sidebar')

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>LAPORAN PRESENSI - SISTEM PRESENSI PESERTA MAGANG</title>
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="{{ asset('css-hrd/laporan.css') }}">
</head>
<body>
<div class="dashboard-container">
   @yield('sidebar')

    <div class="main-content">
        <div class="top-bar">
            <div class="page-title"><h1>Riwayat Kehadiran</h1><p>Riwayat scan kehadiran & manajemen permohonan izin/sakit</p></div>
            <div class="admin-info"><div class="admin-name"><div class="name">{{ auth()->user()->username ?? 'Admin' }}</div><div class="role">{{ auth()->user()->role }}</div></div><div class="admin-avatar"><span>{{ strtoupper(substr(auth()->user()->username ?? 'A', 0, 1)) }}</span></div></div>

        </div>

        <!-- Statistik Cepat -->
        <div class="stats-grid">
            <div class="stat-card"><div class="stat-info"><h3 id="totalHadir">0</h3><p>Hadir</p></div><div class="stat-icon" style="background:#d1fae5"><i class="fas fa-check-circle" style="color:#065f46"></i></div></div>
            <div class="stat-card"><div class="stat-info"><h3 id="totalTerlambat">0</h3><p>Terlambat</p></div><div class="stat-icon" style="background:#fed7aa"><i class="fas fa-clock" style="color:#9a3412"></i></div></div>
            <div class="stat-card"><div class="stat-info"><h3 id="totalTidakHadir">0</h3><p>Tidak Hadir</p></div><div class="stat-icon" style="background:#fee2e2"><i class="fas fa-user-slash" style="color:#991b1b"></i></div></div>
            <div class="stat-card"><div class="stat-info"><h3 id="totalPending">{{ collect($kehadiran)->whereIn('status', ['izin','sakit'])->where('approval_status', 'pending')->count() }}</h3><p>Pending Izin</p></div><div class="stat-icon" style="background:#fef3c7"><i class="fas fa-clock" style="color:#92400e"></i></div></div>
            <div class="stat-card"><div class="stat-info"><h3 id="totalIzin">0</h3><p>Izin</p></div><div class="stat-icon" style="background:#dbeafe"><i class="fas fa-file-alt" style="color:#1e40af"></i></div></div>
            <div class="stat-card"><div class="stat-info"><h3 id="totalSakit">0</h3><p>Sakit</p></div><div class="stat-icon" style="background:#e0e7ff"><i class="fas fa-notes-medical" style="color:#3730a3"></i></div></div>
        </div>

        <!-- Menu Utama: Riwayat Scan / Riwayat Permohonan -->
        {{--  <div class="main-tabs">
            <button class="main-tab-btn active" onclick="switchTab('scan')"><i class="fas fa-fingerprint"></i> Riwayat Scan</button>
            <button class="main-tab-btn" onclick="switchTab('leave')"><i class="fas fa-clipboard-list"></i> Riwayat Permohonan</button>
        </div>  --}}

        <!-- Section 1: Riwayat Scan -->
        <div id="scanSection" class="tab-section active-section">
            <div class="content-card">
                <div class="card-header">
                    <h2><i class="fas fa-qrcode"></i> Riwayat Kehadiran</h2>
                    <div class="filter-bar">
                        <select id="filterPeriod">
                            <option value="all">Semua Periode</option>
                            <option value="daily">Harian</option>
                            <option value="weekly">Mingguan</option>
                            <option value="monthly">Bulanan</option>
                            <option value="yearly">Tahunan</option>
                        </select>
                        <input type="date" id="filterDate" value="">
                        <select id="filterStatus">
                            <option value="all">Semua Status</option>
                            <option value="hadir">Hadir</option>
                            <option value="terlambat">Terlambat</option>
                            <option value="tidak hadir">Tidak Hadir</option>
                            <option value="izin">Izin</option>
                            <option value="sakit">Sakit</option>
                        </select>
                        <div class="search-box"><i class="fas fa-search"></i><input type="text" id="searchAttendance" placeholder="Cari nama/NIK..."></div>
                        <button class="btn-sm btn-success-sm" onclick="exportExcel()"><i class="fas fa-file-excel"></i> Export Excel</button>
                        <button class="btn-sm btn-danger-sm" onclick="exportPDF()"><i class="fas fa-file-pdf"></i> Export PDF</button>
                        <button class="btn-sm btn-secondary-sm" onclick="resetFilters()">Reset</button>
                    </div>
                </div>
                <div class="table-wrapper" style="overflow-x:auto">
                    <table>
                        <thead>
                            <tr>
                                <th>Nama</th>
                                <th>Departemen</th>
                                <th>Tanggal</th>
                                <th>Shift</th>
                                <th>Jam Scan</th>
                                <th>Status</th>
                                <th>Keterangan</th>
                                <th>File Bukti</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="attendanceTableBody">
                          @forelse($kehadiran as $k)
                            <tr id="kehadiran-row-{{ $k->id }}">
                                <td>{{ $k->username ?? '-' }}</td>
                                <td>{{ $k->nama_departemen ?? '-' }}</td>
                                <td>{{ \Carbon\Carbon::parse($k->tanggal)->format('d-m-Y') }}</td>
                                <td>{{ $k->shift ?? '-' }}</td>
                               <td>{!! $k->waktu_masuk ? substr($k->waktu_masuk, 0, 5) : '<span style="color:#9ca3af">Belum scan</span>' !!}</td>
                                <td id="status-{{ $k->id }}">
                                    @if($k->status === 'hadir')
                                        <span class="badge badge-hadir"><i class="fas fa-check-circle"></i> Hadir</span>
                                    @elseif($k->status === 'terlambat')
                                        <span class="badge badge-terlambat"><i class="fas fa-clock"></i> Terlambat</span>
                                    @elseif($k->status === 'izin' || $k->status === 'sakit')
                                        @if($k->approval_status === 'rejected')
                                            <span class="badge badge-alpha"><i class="fas fa-times-circle"></i> Ditolak</span>
                                        @else
                                            <span class="badge {{ $k->status === 'izin' ? 'badge-izin' : 'badge-sakit' }}">{{ ucfirst($k->status) }}</span>
                                            @if($k->approval_status !== 'approved')
                                                <br><span class="badge badge-pending" style="margin-top:4px"><i class="fas fa-clock"></i> Menunggu</span>
                                            @endif
                                        @endif
                                    @else
                                        <span class="badge badge-alpha"><i class="fas fa-times-circle"></i> Tidak Hadir</span>
                                        @if($k->approval_status === 'rejected')
                                            <br><span style="font-size:11px;color:#991b1b">(Pengajuan izin ditolak)</span>
                                        @endif
                                    @endif
                                </td>
                                <td>{{ $k->alasan ?? $k->ket ?? '-' }}</td>
                                <td>
                                    @if($k->file_bukti)
                                        <a href="/storage/{{ $k->file_bukti }}" target="_blank"><i class="fas fa-file"></i> Lihat</a>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td id="aksi-{{ $k->id }}">
                                    @if(($k->status === 'izin' || $k->status === 'sakit') && ($k->approval_status === 'pending' || !$k->approval_status))
                                        <button class="btn-sm btn-success-sm" onclick="prosesIzin({{ $k->id }}, 'approve')"><i class="fas fa-check"></i> Setujui</button>
                                        <button class="btn-sm btn-danger-sm" onclick="prosesIzin({{ $k->id }}, 'reject')"><i class="fas fa-times"></i> Tolak</button>
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" style="text-align:center;padding:40px">Tidak ada data kehadiran</td>
                            </tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="pagination-wrapper" id="paginationWrapper"></div>
            </div>
        </div>

    </div>
</div>

<script>
    window.kehadiranApiUrl = "{{ url('/kehadiran-api-debug') }}";
    // Data kehadiran dari server, dipakai oleh public/js-hrd/laporan.js
    window.kehadiranData = @json($kehadiran);
</script>
<script src="{{ asset('js-hrd/laporan.js') }}"></script>
</body>
</html>
