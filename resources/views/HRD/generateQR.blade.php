@include('HRD.sidebar')

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Generate QR Absensi - Worky (Jadwal & Dinamis)</title>
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- QR Code Library -->
    <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
    <!-- html2canvas -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <!-- jsPDF -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <!-- Custom CSS -->
    <link rel="stylesheet" href="{{ asset('css-hrd/generate.css') }}">
</head>
<body>
<div class="dashboard-container">
    @yield('sidebar')

    <div class="main-content">
        <div class="top-bar">
            <div class="page-title"><h1>Generate QR Code Absensi</h1><p>Buat QR global dengan jadwal berlaku (jam & tanggal)</p></div>
            <div class="admin-info"><div class="admin-name"><div class="name">{{ auth()->user()->username ?? 'Admin' }}</div><div class="role">{{ auth()->user()->role }}</div></div><div class="admin-avatar"><span>{{ strtoupper(substr(auth()->user()->username ?? 'A', 0, 1)) }}</span></div></div>
        </div>

        <div class="qr-grid">
            <!-- Kiri: Konfigurasi -->
            <div class="card">
                <div class="card-title"><i class="fas fa-sliders-h"></i> Konfigurasi Jadwal QR</div>

                {{--  <div class="qr-type-toggle">
                    <button class="qr-type-btn" id="staticBtn" onclick="setQRType('static')"><i class="fas fa-lock"></i> Statis (Tetap)</button>
                    <button class="qr-type-btn" id="dynamicBtn" onclick="setQRType('dynamic')"><i class="fas fa-sync-alt"></i> Dinamis (TOTP 30dt)</button>
                </div>  --}}

                <div class="form-group" style="margin-top: 50px;">
                    <label><i class="fas fa-calendar-alt"></i> Tanggal Berlaku</label>
                    <input type="date" id="validDate" value="">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-tag"></i> Keterangan / Sesi (opsional)</label>
                    <input type="text" id="sessionNote" placeholder="Contoh: Shift Pagi, Meeting, dsb">
                </div>

                <div class="time-group">
                    <div class="form-group">
                        <label><i class="fas fa-hourglass-start"></i> Mulai Jam</label>
                        <input type="text" class="time-24-input" id="startTime" value="08:00" placeholder="08:00"
                            maxlength="5" inputmode="numeric" autocomplete="off"
                            title="Format 24 jam, contoh 08:00 atau 17:30">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-hourglass-end"></i> Selesai Jam</label>
                        <input type="text" class="time-24-input" id="endTime" value="17:00" placeholder="17:00"
                            maxlength="5" inputmode="numeric" autocomplete="off"
                            title="Format 24 jam, contoh 08:00 atau 17:30">
                    </div>
                </div>


                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 5px; font-weight: bold;">Latitude:</label>
                    <input type="text" id="latitude" name="latitude" value="-6.493824578955157"
                           style="width: 100%; padding: 8px; border: 1px solid #ccc; font-size: 14px;">
                </div>

                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 5px; font-weight: bold;">Longitude:</label>
                    <input type="text" id="longitude" name="longitude" value="106.86214638482521"
                           style="width: 100%; padding: 8px; border: 1px solid #ccc; font-size: 14px;">
                </div>

                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 5px; font-weight: bold;">Radius (meter):</label>
                    <input type="number" id="radiusMeter" name="radiusMeter" value="50" min="10" max="1000"
                           style="width: 100%; padding: 8px; border: 1px solid #ccc; font-size: 14px;">
                </div>
{{--
                <button class="btn btn-secondary" onclick="testInputs()" style="width:100%; margin-top: 10px; margin-bottom: 10px;">
                    <i class="fas fa-bug"></i> Test Input Values
                </button>  --}}

                <button class="btn btn-primary" onclick="generateQR()" style="width:100%; margin-top: 10px;">
                    <i class="fas fa-qrcode"></i> Generate QR Code
                </button>

                <div class="info-badge" style="margin-top: 20px; width:100%; justify-content:center">
                    <i class="fas fa-clock"></i> QR akan aktif hanya pada rentang jam & tanggal yang ditentukan
                </div>
            </div>

            <!-- Kanan: Preview QR -->
            <div class="card">
                <div class="card-title"><i class="fas fa-qrcode"></i> QR Code Preview</div>
                <div class="qr-container">
                    <div id="qrcode" style="width: 100%; min-height: 450px; display: flex; justify-content: center; align-items: center; overflow: visible; padding: 20px;">
                        <div style="padding:40px;color:#94a3b8;text-align:center"><i class="fas fa-qrcode" style="font-size:64px;margin-bottom:10px;display:block"></i>Belum ada QR<br>Silakan generate</div>
                    </div>
                    <div class="qr-info">
                        <div id="qrStatus"></div>
                        <div id="qrDetail"></div>
                        <div id="timerDisplay" style="margin-top: 12px;"></div>
                        <div id="scheduleDisplay" style="margin-top: 8px; font-size:12px; color:#64748b;"></div>
                    </div>
                    <div class="btn-group">
                        <button class="btn btn-secondary" onclick="downloadQR()"><i class="fas fa-download"></i> Download QR</button>
                        <button class="btn btn-primary" onclick="printQR()"><i class="fas fa-print"></i> Print QR</button>
                        <button class="btn btn-danger-outline" onclick="clearQR()"><i class="fas fa-trash-alt"></i> Hapus</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Riwayat QR (belum aktif / aktif / kadaluarsa) -->
        <div class="card qr-history-card-wrap" style="margin-top: 24px;">
            <div class="qr-history-header">
                <div class="card-title qr-history-title"><i class="fas fa-history"></i> Riwayat QR Code</div>
                <button type="button" class="btn btn-secondary qr-history-refresh" onclick="loadQrHistoryWithImages()">
                    <i class="fas fa-sync-alt"></i> Muat ulang
                </button>
            </div>
            <p class="qr-history-hint">Status: <strong>Belum aktif</strong> sebelum jam mulai, <strong>Aktif</strong> di antara jam mulai–selesai, <strong>Kadaluarsa</strong> setelah jam selesai (sesuai timezone server). Tabel memperbarui status otomatis setiap detik tanpa reload halaman.</p>
            <div class="qr-history-summary" id="historySummary">
                <span><i class="fas fa-hourglass-start"></i> Belum aktif: <strong id="historyCountUpcoming">0</strong></span>
                <span><i class="fas fa-check-circle"></i> Aktif: <strong id="historyCountActive">0</strong></span>
                <span><i class="fas fa-ban"></i> Kadaluarsa: <strong id="historyCountExpired">0</strong></span>
            </div>
            <div class="qr-history-table-wrap">
                <table class="qr-history-table">
                    <thead>
                        <tr>
                            <th scope="col">#</th>
                            <th scope="col">Nama</th>
                            <th scope="col">Tanggal</th>
                            <th scope="col">Jam</th>
                            <th scope="col" class="qr-history-th-qr">QR</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="qr-history-th-action">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="historyTableBody"></tbody>
                </table>
            </div>
            <div class="pagination-wrapper" id="historyPaginationWrapper"></div>
        </div>
    </div>
</div>

<script src="{{ asset('js-hrd/generate-fixed.js') }}"></script>
</body>
</html>