<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scan QR Code - Worky Absensi</title>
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
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .scan-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            padding: 40px;
            max-width: 500px;
            width: 100%;
            text-align: center;
        }

        .logo {
            margin-bottom: 30px;
        }

        .logo h1 {
            color: #667eea;
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .logo p {
            color: #666;
            font-size: 14px;
        }

        .scan-area {
            margin: 30px 0;
        }

        .camera-container {
            position: relative;
            width: 100%;
            max-width: 300px;
            margin: 0 auto;
            border-radius: 15px;
            overflow: hidden;
            border: 3px solid #667eea;
        }

        #video {
            width: 100%;
            height: 300px;
            object-fit: cover;
            border-radius: 12px;
        }

        .scan-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            pointer-events: none;
        }

        .scan-frame {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 200px;
            height: 200px;
            border: 2px solid #667eea;
            border-radius: 10px;
        }

        .scan-corners {
            position: absolute;
            width: 20px;
            height: 20px;
            border: 3px solid #667eea;
        }

        .corner-tl {
            top: -3px;
            left: -3px;
            border-right: none;
            border-bottom: none;
        }

        .corner-tr {
            top: -3px;
            right: -3px;
            border-left: none;
            border-bottom: none;
        }

        .corner-bl {
            bottom: -3px;
            left: -3px;
            border-right: none;
            border-top: none;
        }

        .corner-br {
            bottom: -3px;
            right: -3px;
            border-left: none;
            border-top: none;
        }

        .scan-line {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 2px;
            background: linear-gradient(90deg, transparent, #667eea, transparent);
            animation: scan 2s linear infinite;
        }

        @keyframes scan {
            0% { top: 0; }
            50% { top: 100%; }
            100% { top: 0; }
        }

        .manual-input {
            margin: 20px 0;
        }

        .manual-input h3 {
            color: #333;
            margin-bottom: 15px;
            font-size: 16px;
        }

        .input-group {
            display: flex;
            gap: 10px;
            margin-bottom: 15px;
        }

        .input-group input {
            flex: 1;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.3s;
        }

        .input-group input:focus {
            outline: none;
            border-color: #667eea;
        }

        .btn {
            background: #667eea;
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            width: 100%;
        }

        .btn:hover {
            background: #5a6fd8;
            transform: translateY(-2px);
        }

        .btn:disabled {
            background: #ccc;
            cursor: not-allowed;
            transform: none;
        }

        .location-info {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
            font-size: 12px;
            color: #666;
        }

        .location-info i {
            color: #667eea;
            margin-right: 5px;
        }

        .status {
            margin: 20px 0;
            padding: 15px;
            border-radius: 8px;
            font-weight: 500;
        }

        .status.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .status.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .status.info {
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }

        .loading {
            display: none;
            text-align: center;
            margin: 20px 0;
        }

        .loading.active {
            display: block;
        }

        .spinner {
            border: 3px solid #f3f3f3;
            border-top: 3px solid #667eea;
            border-radius: 50%;
            width: 30px;
            height: 30px;
            animation: spin 1s linear infinite;
            margin: 0 auto 10px;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .back-btn {
            position: absolute;
            top: 20px;
            left: 20px;
            background: rgba(255, 255, 255, 0.9);
            border: none;
            padding: 10px 15px;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            color: #667eea;
            font-weight: 600;
            transition: all 0.3s;
        }

        .back-btn:hover {
            background: white;
            transform: translateY(-2px);
        }

        @media (max-width: 600px) {
            .scan-container {
                padding: 20px;
                margin: 10px;
            }

            .logo h1 {
                font-size: 24px;
            }

            #video {
                height: 200px;
            }

            .scan-frame {
                width: 150px;
                height: 150px;
            }
        }
    </style>
</head>
<body>
    <a href="/admin/home-hrd" class="back-btn">
        <i class="fas fa-arrow-left"></i> Kembali
    </a>

    <div class="scan-container">
        <div class="logo">
            <h1><i class="fas fa-qrcode"></i> Worky</h1>
            <p>Scan QR Code Absensi</p>
        </div>

        <div class="scan-area">
            <div class="camera-container">
                <video id="video" playsinline></video>
                <div class="scan-overlay">
                    <div class="scan-frame">
                        <div class="scan-corners corner-tl"></div>
                        <div class="scan-corners corner-tr"></div>
                        <div class="scan-corners corner-bl"></div>
                        <div class="scan-corners corner-br"></div>
                        <div class="scan-line"></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="location-info">
            <i class="fas fa-map-marker-alt"></i>
            <span id="locationStatus">Mendapatkan lokasi Anda...</span>
        </div>

        <div class="manual-input">
            <h3><i class="fas fa-keyboard"></i> Input Manual QR Code</h3>
            <div class="input-group">
                <input type="text" id="manualToken" placeholder="Masukkan token QR code">
                <input type="number" id="manualLat" placeholder="Latitude" step="0.000001">
                <input type="number" id="manualLng" placeholder="Longitude" step="0.000001">
            </div>
            <button class="btn" onclick="validateManualQR()">
                <i class="fas fa-check"></i> Validasi QR Code
            </button>
        </div>

        <div id="status" class="status" style="display: none;"></div>

        <div id="loading" class="loading">
            <div class="spinner"></div>
            <p>Memvalidasi QR Code...</p>
        </div>
    </div>

    <!-- QR Code Scanner Library -->
    <script src="https://unpkg.com/@zxing/library@latest/umd/index.min.js"></script>
    <!-- QR Code Scanner Library -->
    <script src="https://unpkg.com/@zxing/browser@latest/umd/index.min.js"></script>

    <script>
        let codeReader = null;
        let currentLocation = null;
        let videoStream = null;

        // Initialize camera and QR scanner
        async function initScanner() {
            try {
                // Get user location
                await getUserLocation();
                
                // Initialize camera
                const video = document.getElementById('video');
                videoStream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: 'environment' }
                });
                video.srcObject = videoStream;
                await video.play();

                // Initialize QR code reader
                codeReader = new ZXing.BrowserMultiFormatReader();
                
                // Start scanning
                scanQRCode();
            } catch (err) {
                console.error('Error initializing scanner:', err);
                showStatus('error', 'Gagal mengakses kamera. Pastikan izin kamera diberikan.');
            }
        }

        // Get user location
        async function getUserLocation() {
            return new Promise((resolve, reject) => {
                if (!navigator.geolocation) {
                    reject('Geolocation tidak didukung');
                    return;
                }

                navigator.geolocation.getCurrentPosition(
                    (position) => {
                        currentLocation = {
                            latitude: position.coords.latitude,
                            longitude: position.coords.longitude
                        };
                        document.getElementById('locationStatus').textContent = 
                            `Lokasi: ${currentLocation.latitude.toFixed(6)}, ${currentLocation.longitude.toFixed(6)}`;
                        resolve(currentLocation);
                    },
                    (error) => {
                        console.error('Location error:', error);
                        document.getElementById('locationStatus').textContent = 
                            'Lokasi tidak dapat diakses. Gunakan input manual.';
                        reject(error);
                    },
                    {
                        enableHighAccuracy: true,
                        timeout: 10000,
                        maximumAge: 0
                    }
                );
            });
        }

        // Scan QR Code continuously
        async function scanQRCode() {
            const video = document.getElementById('video');
            
            try {
                const result = await codeReader.decodeOnceFromVideoDevice(video);
                if (result) {
                    await validateQR(result.text);
                }
            } catch (err) {
                // Continue scanning
            }
            
            // Continue scanning
            requestAnimationFrame(scanQRCode);
        }

        // Validate QR Code
        async function validateQR(token, manualLat = null, manualLng = null) {
            showLoading(true);
            
            const lat = manualLat || currentLocation?.latitude;
            const lng = manualLng || currentLocation?.longitude;

            if (!lat || !lng) {
                showStatus('error', 'Lokasi tidak tersedia. Gunakan input manual.');
                showLoading(false);
                return;
            }

            try {
                const response = await fetch('/admin/validate-qr', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({
                        token: token,
                        user_latitude: lat,
                        user_longitude: lng
                    })
                });

                const data = await response.json();

                if (data.success) {
                    let message = data.message + '<br><strong>Info QR:</strong> ' + 
                        data.qr_info.nama + ' - ' + data.qr_info.scan_time + '<br>' +
                        data.qr_info.location + ' (' + data.qr_info.distance + ')';
                    
                    // Add absensi info if available
                    if (data.absensi && data.absensi.id_absensi) {
                        message += '<br><strong>Absensi Tersimpan:</strong><br>';
                        message += 'ID: ' + data.absensi.id_absensi + '<br>';
                        message += 'Waktu Masuk: ' + data.absensi.waktu_masuk + '<br>';
                        message += 'Status: ' + data.absensi.status;
                    }
                    
                    showStatus('success', message);
                    
                    // Stop camera after successful scan
                    if (videoStream) {
                        videoStream.getTracks().forEach(track => track.stop());
                    }
                    
                    // Auto redirect after 3 seconds
                    setTimeout(() => {
                        window.location.href = '/admin/home-hrd';
                    }, 3000);
                } else {
                    showStatus('error', data.message);
                }
            } catch (err) {
                console.error('Validation error:', err);
                showStatus('error', 'Terjadi kesalahan saat memvalidasi QR Code.');
            } finally {
                showLoading(false);
            }
        }

        // Manual QR validation
        async function validateManualQR() {
            const token = document.getElementById('manualToken').value.trim();
            const lat = parseFloat(document.getElementById('manualLat').value);
            const lng = parseFloat(document.getElementById('manualLng').value);

            if (!token || !lat || !lng) {
                showStatus('error', 'Semua field harus diisi: token, latitude, dan longitude.');
                return;
            }

            await validateQR(token, lat, lng);
        }

        // Show status message
        function showStatus(type, message) {
            const statusEl = document.getElementById('status');
            statusEl.className = `status ${type}`;
            statusEl.innerHTML = message;
            statusEl.style.display = 'block';
            
            // Auto hide after 5 seconds for success messages
            if (type === 'success') {
                setTimeout(() => {
                    statusEl.style.display = 'none';
                }, 5000);
            }
        }

        // Show/hide loading
        function showLoading(show) {
            const loadingEl = document.getElementById('loading');
            loadingEl.className = show ? 'loading active' : 'loading';
        }

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', initScanner);
    </script>
</body>
</html>
