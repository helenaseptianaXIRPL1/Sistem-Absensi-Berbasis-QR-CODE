@include('HRD.sidebar')

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Manajemen Lembur - Worky Absensi</title>
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="{{ asset('css-hrd/lembur.css') }}">
    <style>
        .table-wrapper table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        .table-wrapper th {
            background: #f8f9fa;
            padding: 12px 8px;
            text-align: left;
            font-weight: 600;
            border-bottom: 2px solid #dee2e6;
            white-space: nowrap;
        }
        .table-wrapper td {
            padding: 12px 8px;
            border-bottom: 1px solid #dee2e6;
            vertical-align: middle;
        }
        .table-wrapper tr:hover {
            background-color: #f8f9fa;
        }
        .action-buttons {
            white-space: nowrap;
        }
        .btn-sm {
            padding: 4px 8px;
            margin: 0 2px;
            font-size: 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        .btn-approve {
            background: #28a745;
            color: white;
        }
        .btn-reject {
            background: #dc3545;
            color: white;
        }
        .badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 500;
        }
        .badge-pending {
            background: #fff3cd;
            color: #856404;
        }
        .badge-approved {
            background: #d4edda;
            color: #155724;
        }
        .badge-rejected {
            background: #f8d7da;
            color: #721c24;
        }
        .badge-overtime {
            background: #e3f2fd;
            color: #1565c0;
        }
        .tabs a {
            text-decoration: none;
            color: inherit;
        }
        .tabs a:hover {
            text-decoration: none;
        }
    </style>
</head>
<body>
<div class="dashboard-container">
    @yield('sidebar')

    <div class="main-content">
        <div class="top-bar">
            <div class="page-title">
                <h1>Manajemen Lembur (Overtime)</h1>
                <p>Kelola pengajuan lembur karyawan per shift</p>
            </div>
            <div class="admin-info">
                <div class="admin-name"><div class="name">Admin Utama</div><div class="role">Administrator</div></div>
                <div class="admin-avatar"><span>A</span></div>
            </div>
        </div>

        <!-- Statistik -->
        <div class="stats-grid">
            @php
            $totalPengajuan = $lembur->count();
            $totalPending = $lembur->where('status', 'pending')->count();
            $totalApproved = $lembur->where('status', 'disetujui')->count();
            $totalDitolak = $lembur->where('status', 'ditolak')->count();
            $totalHours = $lembur->sum('durasi');
        @endphp
        <div class="stat-card">
            <div class="stat-info"><h3>{{ $totalPengajuan }}</h3><p>Total Pengajuan</p></div>
            <div class="stat-icon" style="background:#eef6ff"><i class="fas fa-file-alt" style="color:#2563eb"></i></div>
        </div>
        <div class="stat-card">
            <div class="stat-info"><h3>{{ $totalPending }}</h3><p>Menunggu Persetujuan</p></div>
            <div class="stat-icon" style="background:#fef3c7"><i class="fas fa-clock" style="color:#d97706"></i></div>
        </div>
        <div class="stat-card">
            <div class="stat-info"><h3>{{ $totalApproved }}</h3><p>Disetujui</p></div>
            <div class="stat-icon" style="background:#d1fae5"><i class="fas fa-check-circle" style="color:#065f46"></i></div>
        </div>
        <div class="stat-card">
            <div class="stat-info"><h3>{{ $totalDitolak }}</h3><p>Ditolak</p></div>
            <div class="stat-icon" style="background:#e0e7ff"><i class="fas fa-hourglass-half" style="color:#3730a3"></i></div>
        </div>
        </div>

        <!-- Filter Bar -->
        <form method="GET" action="{{ route('hrd.lembur') }}" class="filter-bar">
            <div class="filter-group">
                <label><i class="fas fa-calendar"></i> Tanggal Lembur</label>
                <input type="date" name="tanggal" value="{{ request()->get('tanggal') }}">
            </div>
            <div class="filter-group">
                <label><i class="fas fa-briefcase"></i> Shift</label>
                <select name="shift">
                    <option value="all" {{ request()->get('shift') == 'all' ? 'selected' : '' }}>Semua Shift</option>
                    <option value="Pagi" {{ request()->get('shift') == 'Pagi' ? 'selected' : '' }}>Shift Pagi (08:00 - 16:00)</option>
                    <option value="Siang" {{ request()->get('shift') == 'Siang' ? 'selected' : '' }}>Shift Siang (14:00 - 22:00)</option>
                    <option value="Malam" {{ request()->get('shift') == 'Malam' ? 'selected' : '' }}>Shift Malam (22:00 - 06:00)</option>
                </select>
            </div>
            <div class="filter-group">
                <label><i class="fas fa-search"></i> Cari Karyawan</label>
                <input type="text" name="search" value="{{ request()->get('search') }}" placeholder="Nama atau NIK...">
            </div>
            <button type="submit" class="btn-reset"><i class="fas fa-search"></i> Filter</button>
            <a href="{{ route('hrd.lembur') }}" class="btn-reset"><i class="fas fa-undo-alt"></i> Reset</a>
        </form>

        <!-- Tabel Pengajuan Lembur -->
        <div class="content-card">
            <div class="card-header">
                <h2><i class="fas fa-clock"></i> Daftar Pengajuan Lembur</h2>
                <div class="tabs">
                    <a href="{{ route('hrd.lembur') }}" class="tab-btn {{ !request()->get('status') || request()->get('status') == 'all' ? 'active' : '' }}">Semua</a>
                    <a href="{{ route('hrd.lembur', ['status' => 'pending']) }}" class="tab-btn {{ request()->get('status') == 'pending' ? 'active' : '' }}">Menunggu</a>
                    <a href="{{ route('hrd.lembur', ['status' => 'disetujui']) }}" class="tab-btn {{ request()->get('status') == 'disetujui' ? 'active' : '' }}">Disetujui</a>
                    <a href="{{ route('hrd.lembur', ['status' => 'ditolak']) }}" class="tab-btn {{ request()->get('status') == 'ditolak' ? 'active' : '' }}">Ditolak</a>
                </div>
                <div class="export-buttons">
                    <a href="{{ route('hrd.lembur.export.excel') }}?{{ request()->getQueryString() }}" class="btn-export" style="background: #107c41; color: white; padding: 8px 16px; border-radius: 4px; text-decoration: none; margin-left: 10px;">
                        <i class="fas fa-file-excel"></i> Export Excel
                    </a>
                    <a href="{{ route('hrd.lembur.export.pdf') }}?{{ request()->getQueryString() }}" class="btn-export" style="background: #dc3545; color: white; padding: 8px 16px; border-radius: 4px; text-decoration: none; margin-left: 5px;">
                        <i class="fas fa-file-pdf"></i> Export PDF
                    </a>
                </div>
            </div>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Nama Pegawai</th>
                            <th>Departemen</th>
                            <th>Shift</th>
                            <th>Jam Mulai</th>
                            <th>Jam Selesai</th>
                            <th>Durasi</th>
                            <th>Alasan</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="overtimeTableBody">
                        @forelse($lembur as $item)
                            <tr>
                                <td>{{ $item['tanggal'] }}</td>
                                <td><strong>{{ $item['nama'] }}</strong></td>
                                <td>{{ $item['departemen'] }}</td>
                                <td><span class="badge badge-overtime">{{ $item['shift'] }}</span></td>
                                <td>{{ $item['jamMulai'] }}</td>
                                <td>{{ $item['jamSelesai'] }}</td>
                                <td>{{ $item['durasi'] }} jam</td>
                                <td>{{ $item['alasan'] ?? '-' }}</td>
                                <td>
                                    @if($item['status'] === 'pending')
                                        <span class="badge badge-pending"><i class="fas fa-hourglass-half"></i> Menunggu</span>
                                    @elseif($item['status'] === 'disetujui')
                                        <span class="badge badge-approved"><i class="fas fa-check-circle"></i> Disetujui</span>
                                    @else
                                        <span class="badge badge-rejected"><i class="fas fa-ban"></i> Ditolak</span>
                                    @endif
                                </td>
                                <td class="action-buttons">
                                    @if($item['status'] === 'pending')
                                        <button class="btn-sm btn-approve" onclick="approveOvertime({{ $item['id'] }})"><i class="fas fa-check"></i> Setujui</button>
                                        <button class="btn-sm btn-reject" onclick="rejectOvertime({{ $item['id'] }})"><i class="fas fa-times"></i> Tolak</button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="10" style="text-align:center; padding:40px;">Tidak ada pengajuan lembur</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Detail -->
<div id="detailModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-file-alt"></i> Detail Pengajuan Lembur</h3>
            <span class="close-modal" onclick="closeDetailModal()">&times;</span>
        </div>
        <div class="modal-body" id="modalBody">
            <!-- Isi dari JS -->
        </div>
    </div>
</div>

<script>
    // ======================= DATA PENGAJUAN LEMBUR =======================

    // API Configuration
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const lemburApiBase = window.lemburApiUrl || '/admin/lembur-api';
    let overtimeRequests = [];
    let currentDetailId = null;
    let currentStatusFilter = "all";

    
    // Approve Overtime (API Call)
    async function approveOvertime(id) {
        try {
            const response = await api(`${lemburApiBase}/${id}/approve`, { method: 'POST' });
            showAlert(response.message || 'Pengajuan lembur disetujui', 'success');
            await loadOvertimeData(); // Reload data
        } catch (error) {
            showAlert('Gagal menyetujui lembur: ' + error.message, 'error');
        }
    }

    // Reject Overtime (API Call)
    async function rejectOvertime(id) {
        try {
            const response = await api(`${lemburApiBase}/${id}/reject`, { method: 'POST' });
            showAlert(response.message || 'Pengajuan lembur ditolak', 'warning');
            await loadOvertimeData(); // Reload data
        } catch (error) {
            showAlert('Gagal menolak lembur: ' + error.message, 'error');
        }
    }

    // Helper Functions
    function getTodayDate() {
        const today = new Date();
        return today.toISOString().split('T')[0];
    }

    document.getElementById('filterDate').value = getTodayDate();

    // Render Tabel - Data sudah di-render di PHP, ini hanya untuk filter
    function renderOvertimeTable() {
        console.log('Filtering table with data:', overtimeRequests);
        
        const filterDate = document.getElementById('filterDate').value;
        const filterShift = document.getElementById('filterShift').value;
        const filterStatus = currentStatusFilter !== "all" ? currentStatusFilter : document.getElementById('filterStatus').value;
        const searchTerm = document.getElementById('searchInput').value.toLowerCase();

        let filtered = [...overtimeRequests];
        console.log('Before filtering:', filtered.length, 'items');

        if(filterDate) {
            filtered = filtered.filter(ot => ot.tanggal === filterDate);
        }
        if(filterShift !== "all") {
            filtered = filtered.filter(ot => ot.shift === filterShift);
        }
        if(filterStatus !== "all") {
            filtered = filtered.filter(ot => ot.status === filterStatus);
        }
        if(searchTerm) {
            filtered = filtered.filter(ot => ot.nama.toLowerCase().includes(searchTerm) || ot.departemen.toLowerCase().includes(searchTerm));
        }

        console.log('After filtering:', filtered.length, 'items');

        const tbody = document.getElementById('overtimeTableBody');
        if(!tbody) {
            console.error('Table body element not found!');
            return;
        }
        
        // Hide/show rows berdasarkan filter
        const rows = tbody.querySelectorAll('tr');
        rows.forEach((row, index) => {
            if (index < filtered.length) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
        
        console.log('Table filter applied');
    }

    function getStatusBadge(status) {
        if(status === 'pending') return '<span class="badge badge-pending"><i class="fas fa-hourglass-half"></i> Menunggu</span>';
        if(status === 'disetujui') return '<span class="badge badge-approved"><i class="fas fa-check-circle"></i> Disetujui</span>';
        return '<span class="badge badge-rejected"><i class="fas fa-ban"></i> Ditolak</span>';
    }

    function updateStats() {
        const total = overtimeRequests.length;
        const pending = overtimeRequests.filter(ot => ot.status === 'pending').length;
        const approved = overtimeRequests.filter(ot => ot.status === 'disetujui').length;
        const totalHours = overtimeRequests.reduce((sum, ot) => sum + ot.durasi, 0);

        document.getElementById('totalPengajuan').innerText = total;
        document.getElementById('totalPending').innerText = pending;
        document.getElementById('totalApproved').innerText = approved;
        document.getElementById('totalHours').innerText = totalHours;
    }

    // Filter by tab
    function filterByStatusTab(status, element) {
        currentStatusFilter = status;
        console.log('Filtering by status:', status);
        
        // Update active tab style
        const tabs = document.querySelectorAll('.tab-btn');
        tabs.forEach(tab => tab.classList.remove('active'));
        if (element) {
            element.classList.add('active');
        }
        
        // Gunakan fungsi filter gabungan
        applyFilters();
    }

    function resetFilters() {
        document.getElementById('filterDate').value = getTodayDate();
        document.getElementById('filterShift').value = 'all';
        document.getElementById('searchInput').value = '';
        currentStatusFilter = 'all';
        // Reset tab active
        const tabs = document.querySelectorAll('.tab-btn');
        tabs.forEach(tab => tab.classList.remove('active'));
        tabs[0].classList.add('active');
        
        // Gunakan fungsi filter gabungan
        applyFilters();
    }

    // Approve Overtime
    async function approveOvertime(id) {
        try {
            console.log('Approving overtime ID:', id);
            
            const response = await fetch(`/admin/lembur-api/${id}/approve`, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    'Content-Type': 'application/json'
                },
                credentials: 'same-origin'
            });
            
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }
            
            const result = await response.json();
            console.log('Approve response:', result);
            
            showAlert('Pengajuan lembur disetujui', 'success');
            
            // Reload halaman untuk melihat perubahan
            setTimeout(() => {
                location.reload();
            }, 1000);
            
        } catch (error) {
            console.error('Error approving overtime:', error);
            showAlert('Gagal menyetujui lembur: ' + error.message, 'error');
        }
    }

    // Reject Overtime
    async function rejectOvertime(id) {
        try {
            console.log('Rejecting overtime ID:', id);
            
            const response = await fetch(`/admin/lembur-api/${id}/reject`, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    'Content-Type': 'application/json'
                },
                credentials: 'same-origin'
            });
            
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }
            
            const result = await response.json();
            console.log('Reject response:', result);
            
            showAlert('Pengajuan lembur ditolak', 'warning');
            
            // Reload halaman untuk melihat perubahan
            setTimeout(() => {
                location.reload();
            }, 1000);
            
        } catch (error) {
            console.error('Error rejecting overtime:', error);
            showAlert('Gagal menolak lembur: ' + error.message, 'error');
        }
    }

    // Show Detail Modal
    function showDetail(id) {
        const request = overtimeRequests.find(ot => ot.id === id);
        if(!request) return;
        currentDetailId = id;

        const modalBody = document.getElementById('modalBody');
        modalBody.innerHTML = `
            <div class="detail-row">
                <div class="detail-label">NIK</div>
                <div class="detail-value">${request.nik}</div>
            </div>
            <div class="detail-row">
                <div class="detail-label">Nama Karyawan</div>
                <div class="detail-value">${request.nama}</div>
            </div>
            <div class="detail-row">
                <div class="detail-label">Departemen</div>
                <div class="detail-value">${request.departemen}</div>
            </div>
            <div class="detail-row">
                <div class="detail-label">Tanggal Lembur</div>
                <div class="detail-value">${request.tanggal}</div>
            </div>
            <div class="detail-row">
                <div class="detail-label">Shift</div>
                <div class="detail-value"><span class="badge badge-overtime">${request.shift}</span></div>
            </div>
            <div class="detail-row">
                <div class="detail-label">Jam Lembur</div>
                <div class="detail-value">${request.jamMulai} - ${request.jamSelesai} (${request.durasi} jam)</div>
            </div>
            <div class="detail-row">
                <div class="detail-label">Alasan Lembur</div>
                <div class="detail-value">${request.alasan}</div>
            </div>
            <div class="detail-row">
                <div class="detail-label">Status</div>
                <div class="detail-value">${getStatusBadge(request.status)}</div>
            </div>
            <div class="detail-row">
                <div class="detail-label">Diajukan Pada</div>
                <div class="detail-value">${request.diajukanPada}</div>
            </div>
            ${request.status === 'pending' ? `
                <div class="modal-actions">
                    <button class="btn-sm btn-approve" onclick="approveOvertimeFromModal(${request.id})"><i class="fas fa-check"></i> Setujui Lembur</button>
                    <button class="btn-sm btn-reject" onclick="rejectOvertimeFromModal(${request.id})"><i class="fas fa-times"></i> Tolak Lembur</button>
                </div>
            ` : ''}
        `;
        document.getElementById('detailModal').style.display = 'flex';
    }

    function approveOvertimeFromModal(id) {
        approveOvertime(id);
        closeDetailModal();
    }

    function rejectOvertimeFromModal(id) {
        rejectOvertime(id);
        closeDetailModal();
    }

    function closeDetailModal() {
        document.getElementById('detailModal').style.display = 'none';
        currentDetailId = null;
    }

    // Alert Notification
    function showAlert(message, type) {
        const alertDiv = document.createElement('div');
        alertDiv.className = `alert alert-${type}`;
        alertDiv.innerHTML = `<i class="fas ${type === 'success' ? 'fa-check-circle' : type === 'error' ? 'fa-exclamation-circle' : 'fa-info-circle'}"></i> ${message}`;
        document.body.appendChild(alertDiv);
        setTimeout(() => {
            alertDiv.remove();
        }, 3000);
    }

    function showLogoutMessage() {
        showAlert('Logout berhasil! Terima kasih telah menggunakan Worky Absensi', 'success');
        setTimeout(() => {
            // Simulasi redirect ke halaman login
            alert('Redirect ke halaman login...');
        }, 1000);
    }

    // Event Listeners
    document.getElementById('filterDate').addEventListener('change', renderOvertimeTable);
    document.getElementById('filterShift').addEventListener('change', renderOvertimeTable);
    document.getElementById('filterStatus').addEventListener('change', () => {
        currentStatusFilter = 'all';
        const tabs = document.querySelectorAll('.tab-btn');
        tabs.forEach(tab => tab.classList.remove('active'));
        tabs[0].classList.add('active');
        renderOvertimeTable();
    });
    document.getElementById('searchInput').addEventListener('keyup', renderOvertimeTable);

    // Close modal on outside click
    window.onclick = function(event) {
        const modal = document.getElementById('detailModal');
        if (event.target === modal) {
            closeDetailModal();
        }
    }

    // API URL Configuration
    window.lemburApiUrl = "/admin/lembur-api";

    // Initialize page
    document.addEventListener('DOMContentLoaded', function() {
        console.log('=== PAGE INITIALIZED ===');
        
        // Gunakan data PHP yang sudah di-load
        overtimeRequests = @json($lembur);
        console.log('Data loaded from PHP:', overtimeRequests);
        updateStats();
        
        console.log('Table already rendered by PHP, data count:', overtimeRequests.length);
        
        // Test filter elements
        const dateFilter = document.getElementById('filterDate');
        const shiftFilter = document.getElementById('filterShift');
        const searchFilter = document.getElementById('searchInput');
        
        console.log('Filter elements found:', {
            dateFilter: !!dateFilter,
            shiftFilter: !!shiftFilter,
            searchFilter: !!searchFilter
        });
        
        // Tambahkan event listener dengan cara yang lebih sederhana
        if (dateFilter) {
            dateFilter.onchange = function() {
                console.log('Date filter changed to:', this.value);
                applyFilters();
            };
        }
        
        if (shiftFilter) {
            shiftFilter.onchange = function() {
                console.log('Shift filter changed to:', this.value);
                applyFilters();
            };
        }
        
        if (searchFilter) {
            searchFilter.onkeyup = function() {
                console.log('Search filter changed to:', this.value);
                applyFilters();
            };
        }
        
        // Test event listener binding
        console.log('Event listeners bound:', {
            dateFilter: !!dateFilter && !!dateFilter.onchange,
            shiftFilter: !!shiftFilter && !!shiftFilter.onchange,
            searchFilter: !!searchFilter && !!searchFilter.onkeyup
        });
    });
    
    // Fungsi filter gabungan yang lebih sederhana
    function applyFilters() {
        console.log('=== APPLYING FILTERS ===');
        
        const filterDate = document.getElementById('filterDate').value;
        const filterShift = document.getElementById('filterShift').value;
        const searchTerm = document.getElementById('searchInput').value.toLowerCase();
        
        console.log('Filter values:', { filterDate, filterShift, searchTerm });
        console.log('Current status filter:', currentStatusFilter);
        
        const tbody = document.getElementById('overtimeTableBody');
        if (!tbody) {
            console.error('Table body not found!');
            return;
        }
        
        const rows = tbody.querySelectorAll('tr');
        console.log('Total rows found:', rows.length);
        
        let visibleCount = 0;
        
        rows.forEach((row, index) => {
            const cells = row.querySelectorAll('td');
            if (cells.length === 0) return;
            
            // Ambil data dari kolom
            const tanggal = cells[0] ? cells[0].textContent.trim() : '';
            const nama = cells[1] ? cells[1].textContent.trim().toLowerCase() : '';
            const departemen = cells[2] ? cells[2].textContent.trim() : '';
            const shift = cells[3] ? cells[3].textContent.trim().toLowerCase() : '';
            const jamMulai = cells[4] ? cells[4].textContent.trim() : '';
            const jamSelesai = cells[5] ? cells[5].textContent.trim() : '';
            const durasi = cells[6] ? cells[6].textContent.trim() : '';
            const alasan = cells[7] ? cells[7].textContent.trim() : '';
            const status = cells[8] ? cells[8].textContent.trim().toLowerCase() : '';
            
            console.log(`Row ${index} data:`, { tanggal, nama, shift, status });
            
            // Filter logic
            let show = true;
            
            // Status filter
            if (currentStatusFilter !== 'all') {
                if (currentStatusFilter === 'pending' && !status.includes('menunggu')) show = false;
                if (currentStatusFilter === 'disetujui' && !status.includes('disetujui')) show = false;
                if (currentStatusFilter === 'ditolak' && !status.includes('ditolak')) show = false;
            }
            
            // Date filter
            if (show && filterDate && tanggal !== filterDate) show = false;
            
            // Shift filter
            if (show && filterShift !== 'all' && shift !== filterShift.toLowerCase()) show = false;
            
            // Name search
            if (show && searchTerm && !nama.includes(searchTerm)) show = false;
            
            row.style.display = show ? '' : 'none';
            if (show) visibleCount++;
            
            console.log(`Row ${index}: Show=${show}, Reasons: Status=${currentStatusFilter}, Date=${filterDate}, Shift=${filterShift}, Search=${searchTerm}`);
        });
        
        console.log(`=== FILTER COMPLETE: ${visibleCount} rows visible ===`);
    }
    
    // Test functions for debugging
    function testFilter(type) {
        console.log('=== TESTING FILTER ===', type);
        
        const tbody = document.getElementById('overtimeTableBody');
        const rows = tbody.querySelectorAll('tr');
        
        console.log('Total rows:', rows.length);
        
        rows.forEach((row, index) => {
            const cells = row.querySelectorAll('td');
            if (cells.length === 0) return;
            
            const nama = cells[1] ? cells[1].textContent.trim() : '';
            const shift = cells[3] ? cells[3].textContent.trim() : '';
            const tanggal = cells[0] ? cells[0].textContent.trim() : '';
            
            console.log(`Row ${index}: Nama="${nama}", Shift="${shift}", Tanggal="${tanggal}"`);
            
            let show = false;
            if (type === 'siti' && nama.toLowerCase().includes('siti')) {
                show = true;
            } else if (type === 'pagi' && shift.toLowerCase().includes('pagi')) {
                show = true;
            }
            
            row.style.display = show ? '' : 'none';
            console.log(`Row ${index}: Show=${show}`);
        });
    }
    
    function showAllRows() {
        console.log('=== SHOWING ALL ROWS ===');
        const tbody = document.getElementById('overtimeTableBody');
        const rows = tbody.querySelectorAll('tr');
        rows.forEach(row => row.style.display = '');
        console.log('All rows shown');
    }
</script>
</body>
</html>
