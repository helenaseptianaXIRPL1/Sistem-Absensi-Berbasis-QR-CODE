@include('Karyawan.sidebar')

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Pengajuan Lembur - Worky Absensi</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link rel="stylesheet" href="{{ asset('css-karyawan/pengajuan-lembur.css') }}">
</head>
<body>
<div class="dashboard-container">
    @yield('sidebar')

    <div class="main-content">
        <div class="top-bar">
            <div class="page-title">
                <h1>Pengajuan Lembur (Overtime)</h1>
                <p>Ajukan lembur dan lihat status pengajuan Anda</p>
            </div>
            <div class="user-info">
                <div class="user-name">
                    <div class="name">{{ auth()->user()->username }}</div>
                    <div class="role">Karyawan - {{ auth()->user()->karyawan->departemen->nama_departemen ?? '-' }}</div>
                </div>
                <div class="user-avatar">
                    {{ collect(explode(' ', auth()->user()->username))->map(fn($w) => strtoupper($w[0]))->take(2)->join('') }}
                </div>
            </div>
        </div>

        {{-- Alert placeholder --}}
        <div id="alertContainer"></div>

        <div class="request-grid">
            {{-- Form Pengajuan Lembur --}}
            <div class="form-card">
                <h2><i class="fas fa-pen-alt"></i> Form Pengajuan Lembur</h2>
                <form id="overtimeForm">
                    @csrf
                    <div class="form-group">
                        <label><i class="fas fa-calendar"></i> Tanggal Lembur *</label>
                        <input type="date" id="tanggal" required>
                    </div>

                    <div class="time-group">
                        <div class="form-group">
                            <label><i class="fas fa-hourglass-start"></i> Jam Mulai *</label>
                            <input type="time" id="jamMulai" required>
                        </div>

                        <div class="form-group">
                            <label><i class="fas fa-hourglass-end"></i> Jam Selesai *</label>
                            <input type="time" id="jamSelesai" required>
                        </div>
                    </div>

                    <div class="duration-preview" id="durationPreview" style="display:none;">
                        <i class="fas fa-clock"></i> Durasi: <strong id="durationText">-</strong>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-info-circle"></i> Alasan Lembur *</label>
                        <textarea id="alasan" rows="3" placeholder="Contoh: Penyelesaian project deadline, meeting dengan client, maintenance sistem..." required></textarea>
                    </div>

                    <button type="submit" class="btn-submit" id="btnSubmit">
                        <i class="fas fa-paper-plane"></i> Ajukan Lembur
                    </button>
                </form>
            </div>

            {{-- Riwayat Pengajuan --}}
            <div class="history-card">
                <h2><i class="fas fa-history"></i> Riwayat Pengajuan Lembur</h2>
                <div class="filter-history">
                    <select id="filterStatusRiwayat">
                        <option value="all">Semua Status</option>
                        <option value="pending">Menunggu</option>
                        <option value="disetujui">Disetujui</option>
                        <option value="ditolak">Ditolak</option>
                    </select>
                    <input type="text" id="searchRiwayat" placeholder="Cari berdasarkan alasan...">
                    <button type="button" class="btn-refresh" id="btnRefresh" title="Refresh Data">
                        <i class="fas fa-sync-alt"></i>
                    </button>
                </div>
                <div class="history-list" id="historyList">
                    <div class="loading-state">
                        <i class="fas fa-spinner fa-spin" style="font-size: 32px; margin-bottom: 12px;"></i>
                        <p>Memuat riwayat...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Pass user data ke JS --}}
<script>
    window.WORKY_USER = {
        id: {{ auth()->id() }},
        nama: "{{ auth()->user()->username }}",
        departemen: "{{ auth()->user()->karyawan->departemen->nama_departemen ?? '-' }}"
    };
    window.WORKY_ROUTES = {
        lemburIndex: "{{ route('karyawan.api.lembur.index') }}",
        lemburStore: "{{ route('karyawan.api.lembur.store') }}"
    };
    window.CSRF_TOKEN = "{{ csrf_token() }}";
    
</script><script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="{{ asset('js-karyawan/pengajuan-lembur.js') }}"></script>
</body>
</html>