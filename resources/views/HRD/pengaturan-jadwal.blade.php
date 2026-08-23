@include('HRD.sidebar')

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Pengaturan Jadwal - Worky</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css-hrd/pengaturan-jadwal.css') }}">
</head>
<body>
<div class="dashboard-container">
   @yield('sidebar')

    <div class="main-content">
        <div class="top-bar">
            <div class="page-title">
                <h1>Pengaturan Jadwal</h1>
                <p>Atur hari libur mingguan, jam kerja, batas terlambat, dan setengah hari</p>
            </div>
            <div class="admin-info">
                <div class="admin-name">
                    <div class="name">Admin Utama</div>
                    <div class="role">Administrator</div>
                </div>
                <div class="admin-avatar"><span>A</span></div>
            </div>
        </div>

        <!-- Info Banner -->
        <div class="info-banner">
            <div class="info-banner-icon"><i class="fas fa-info-circle"></i></div>
            <div class="info-banner-text">
                <strong>Pengaturan ini akan berlaku secara global.</strong>
                Semua karyawan akan mengikuti jadwal yang diatur di halaman ini. Sistem akan otomatis menandai keterlambatan dan setengah hari berdasarkan pengaturan ini.
            </div>
        </div>

        <!-- Schedule Table -->
        <div class="schedule-card">
            <div class="schedule-header">
                <h2><i class="fas fa-calendar-alt"></i> Jadwal Mingguan Default</h2>
                <div class="schedule-actions">
                    <button class="btn-reset" id="resetBtn"><i class="fas fa-undo"></i> Reset Default</button>
                    <button class="btn-save" id="saveBtn"><i class="fas fa-save"></i> Simpan Mingguan</button>
                </div>
            </div>

            <div class="table-wrapper">
                <table class="schedule-table" id="scheduleTable">
                    <thead>
                        <tr>
                            <th>Hari</th>
                            <th>Status Hari</th>
                            <th>Jam Masuk</th>
                            <th>Jam Pulang</th>
                            <th>Batas Terlambat</th>
                        </tr>
                    </thead>
                    <tbody id="scheduleBody">
                        <!-- Diisi oleh JS -->
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Exceptions Calendar (Eksepsi) -->
        <div class="schedule-card" style="margin-top: 30px;">
            <div class="schedule-header">
                <h2><i class="fas fa-calendar-day"></i> Kalender Khusus (Pengecualian)</h2>
                <button class="btn-primary" id="addEksepsiBtn"><i class="fas fa-plus"></i> Tambah Hari Khusus</button>
            </div>
            
            <div class="info-banner" style="background:#eff6ff; border-color:#bfdbfe; color:#1e40af; margin-bottom: 20px;">
                <div class="info-banner-icon"><i class="fas fa-info-circle"></i></div>
                <div class="info-banner-text">
                    Gunakan fitur ini untuk menentukan status khusus pada tanggal tertentu (misalnya: Tanggal Merah menjadi Libur, atau hari Sabtu tertentu menjadi Setengah Hari). Aturan di sini akan mengabaikan Jadwal Mingguan.
                </div>
            </div>

            <div class="table-wrapper">
                <table class="schedule-table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Status Hari</th>
                            <th>Keterangan</th>
                            <th style="text-align:right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="eksepsiBody">
                        <!-- Diisi oleh JS -->
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Legend -->
        <div class="legend-card">
            <h3><i class="fas fa-lightbulb"></i> Keterangan</h3>
            <div class="legend-grid">
                <div class="legend-item">
                    <div class="legend-dot" style="background:#10b981;"></div>
                    <span><strong>Kerja Penuh:</strong> Karyawan absensi normal, gaji dihitung penuh.</span>
                </div>
                <div class="legend-item">
                    <div class="legend-dot" style="background:#f59e0b;"></div>
                    <span><strong>Setengah Hari:</strong> Berlaku untuk semua karyawan di hari tersebut, gaji dihitung setengah (50%).</span>
                </div>
                <div class="legend-item">
                    <div class="legend-dot" style="background:#ef4444;"></div>
                    <span><strong>Hari Libur:</strong> Karyawan tidak perlu absensi, tidak ada potongan absen.</span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Eksepsi -->
<div class="modal" id="eksepsiModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-calendar-plus"></i> Tambah Hari Khusus</h3>
            <button class="btn-close" id="closeEksepsiModal"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body">
            <div class="form-group">
                <label>Tanggal</label>
                <input type="date" id="eksepsiTanggal" class="form-control">
            </div>
            <div class="form-group">
                <label>Status Hari</label>
                <select id="eksepsiStatus" class="form-control">
                    <option value="libur">🔴 Libur</option>
                    <option value="setengah_hari">🟡 Setengah Hari</option>
                    <option value="kerja">🟢 Kerja Penuh</option>
                </select>
            </div>
            <div class="form-group">
                <label>Keterangan (Opsional)</label>
                <input type="text" id="eksepsiKeterangan" class="form-control" placeholder="Contoh: Libur Nasional Idul Fitri">
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn-secondary" id="cancelEksepsiBtn">Batal</button>
            <button class="btn-primary" id="saveEksepsiBtn">Simpan</button>
        </div>
    </div>
</div>

<div class="toast-container" id="toastContainer"></div>

<script>
    window.serverJadwal = @json($jadwal);
</script>
<script src="{{ asset('js-hrd/pengaturan-jadwal.js') }}"></script>
</body>
</html>
