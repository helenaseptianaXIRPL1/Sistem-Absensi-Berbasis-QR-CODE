// ========== NOTIFIKASI (localStorage) ==========
    const WORKY_NOTIF_KEY = 'worky_notifications_v1';

    function safeJsonParse(str, fallback) {
        try { return JSON.parse(str); } catch { return fallback; }
    }

    function loadNotifications() {
        const raw = localStorage.getItem(WORKY_NOTIF_KEY);
        const list = safeJsonParse(raw || '[]', []);
        return Array.isArray(list) ? list : [];
    }

    function saveNotifications(list) {
        localStorage.setItem(WORKY_NOTIF_KEY, JSON.stringify(list));
    }

    function addNotification({ title, message, level = 'info', meta = {} }) {
        const list = loadNotifications();
        const item = {
            id: Date.now() + Math.floor(Math.random() * 1000),
            title,
            message,
            level,
            meta,
            createdAt: new Date().toISOString(),
            read: false
        };
        list.unshift(item);
        saveNotifications(list.slice(0, 100));
        return item;
    }

    function showToast({ title, message, level = 'info', timeoutMs = 4500 }) {
        const container = document.getElementById('toastContainer');
        if (!container) return;

        const iconByLevel = {
            success: 'fa-check-circle',
            warning: 'fa-clock',
            danger: 'fa-exclamation-triangle',
            info: 'fa-info-circle'
        };
        const icon = iconByLevel[level] || iconByLevel.info;

        const toast = document.createElement('div');
        toast.className = `toast ${level === 'info' ? '' : level}`.trim();
        toast.innerHTML = `
            <div class="toast-inner">
                <div class="toast-icon"><i class="fas ${icon}"></i></div>
                <div style="flex:1;">
                    <div class="toast-title">${title || 'Informasi'}</div>
                    <div class="toast-msg">${message || ''}</div>
                </div>
            </div>
            <div class="toast-actions">
                <button class="toast-close" type="button">Tutup</button>
            </div>
        `;

        const closeBtn = toast.querySelector('.toast-close');
        const remove = () => {
            toast.classList.remove('show');
            setTimeout(() => toast.remove(), 200);
        };
        closeBtn?.addEventListener('click', remove);

        container.appendChild(toast);
        requestAnimationFrame(() => toast.classList.add('show'));
        if (timeoutMs > 0) setTimeout(remove, timeoutMs);
    }

    // Wait for DOM to be ready
    document.addEventListener('DOMContentLoaded', function() {
        console.log("DOM loaded, initializing scanner...");

        // Check if Html5Qrcode library is loaded
        console.log("Html5Qrcode available:", typeof Html5Qrcode !== 'undefined');

        let modalHtml5Qr = null;
        let currentScanTypeModal = "in";
        const todayStatus = { hasCheckedIn: false };
        const modal = document.getElementById("scannerModal");
        const floatingBtn = document.getElementById("floatingScanBtn");
        const closeModalBtn = document.getElementById("closeModalBtn");

        console.log("DOM Elements - modal:", modal, "floatingBtn:", floatingBtn, "closeModalBtn:", closeModalBtn);

    async function performAttendance(type, qrData) {
        const token = document.querySelector('meta[name="csrf-token"]')?.content;
        if (!token) {
            showToast({ title: "Sesi tidak aman", message: "CSRF token hilang. Muat ulang halaman.", level: "danger" });
            return false;
        }
        try {
            const res = await fetch("/karyawan/scan-absensi", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    Accept: "application/json",
                    "X-CSRF-TOKEN": token,
                    "X-Requested-With": "XMLHttpRequest",
                },
                body: JSON.stringify({ type, raw: String(qrData || "") }),
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) {
                const msg =
                    data.message ||
                    (data.errors && Object.values(data.errors).flat().join(" ")) ||
                    `Gagal (${res.status})`;
                showToast({ title: "Scan gagal", message: msg, level: "danger", timeoutMs: 5500 });
                return false;
            }
            if (type === "in") {
                todayStatus.hasCheckedIn = true;
            }
            showToast({
                title: "Absen masuk",
                message: data.message || "Tersimpan.",
                level: "success",
            });
            setTimeout(() => window.location.reload(), 1500);
            return true;
        } catch (e) {
            showToast({
                title: "Jaringan error",
                message: String(e && e.message ? e.message : e),
                level: "danger",
            });
            return false;
        }
    }

    function stopModalScanner() {
        if (modalHtml5Qr) {
            modalHtml5Qr.stop().then(() => {
                console.log("Scanner stopped");
            }).catch(err => console.log("Stop error", err));
            modalHtml5Qr = null;
        }
    }

    function closeModal() {
        stopModalScanner();
        modal.classList.remove("active");
        // reset message
        const messageDiv = document.getElementById("modalScannerMessage");
        messageDiv.innerHTML = `<i class="fas fa-info-circle"></i> Arahkan kamera ke QR code`;
        // bersihkan reader container
        const readerDiv = document.getElementById("modalReader");
        readerDiv.innerHTML = "";
    }

    function openScanner(type) {
        console.log("Opening scanner for type:", type);
        currentScanTypeModal = type;

        if (!modal) {
            console.error("Modal not found!");
            return;
        }

        // Check browser compatibility
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            console.error("Browser tidak mendukung camera API");
            const messageDiv = document.getElementById("modalScannerMessage");
            messageDiv.innerHTML = `<i class="fas fa-exclamation-triangle"></i> Browser tidak mendukung camera API.<br>
                Gunakan Chrome, Firefox, Safari, atau Edge versi terbaru.`;
            modal.classList.add("active");
            return;
        }

        // Check HTTPS requirement
        if (location.protocol !== 'https:' && location.hostname !== 'localhost' && location.hostname !== '127.0.0.1') {
            console.error("Camera API requires HTTPS");
            const messageDiv = document.getElementById("modalScannerMessage");
            messageDiv.innerHTML = `<i class="fas fa-exclamation-triangle"></i> Camera API membutuhkan HTTPS.<br>
                Gunakan https:// atau akses via localhost.`;
            modal.classList.add("active");
            return;
        }

        modal.classList.add("active");
        console.log("Modal opened");

        const messageDiv = document.getElementById("modalScannerMessage");
        const readerDiv = document.getElementById("modalReader");
        readerDiv.innerHTML = "";

        setTimeout(() => {
            console.log("Starting camera access...");
            messageDiv.innerHTML = `<i class="fas fa-spinner fa-spin"></i> Mengakses kamera...`;

            // Debug browser info
            console.log("Browser info:", {
                userAgent: navigator.userAgent,
                platform: navigator.platform,
                isSecureContext: window.isSecureContext,
                protocol: location.protocol,
                hostname: location.hostname
            });

            // Check media devices
            if (!navigator.mediaDevices) {
                console.error("mediaDevices not available");
                messageDiv.innerHTML = `<i class="fas fa-exclamation-triangle"></i> Browser tidak support camera API`;
                showFileInput();
                return;
            }

            // Try direct camera access first
            navigator.mediaDevices.getUserMedia({
                video: {
                    facingMode: "environment",
                    width: { ideal: 640 },
                    height: { ideal: 480 }
                }
            })
            .then(stream => {
                console.log("Camera access successful!");
                messageDiv.innerHTML = `<i class="fas fa-check-circle" style="color:#10b981;"></i> Kamera berhasil diakses! Memulai scanner...`;

                // Stop the stream immediately (we just wanted to test access)
                stream.getTracks().forEach(track => track.stop());

                // Now try Html5Qrcode
                setTimeout(() => {
                    try {
                        modalHtml5Qr = new Html5Qrcode("modalReader");
                        messageDiv.innerHTML = `<i class="fas fa-spinner fa-spin"></i> Scanner aktif. Arahkan kamera ke QR code...`;
                        console.log("Html5Qrcode created, starting scanner...");

                        modalHtml5Qr.start(
                            { facingMode: "environment" },
                            { fps: 10, qrbox: { width: 280, height: 280 } },
                            (decoded) => {
                                console.log("QR scanned successfully:", decoded);
                                console.log("QR length:", decoded.length);
                                console.log("QR first 50 chars:", decoded.substring(0, 50));
                                stopModalScanner();
                                messageDiv.innerHTML = `<i class="fas fa-check-circle" style="color:#10b981;"></i> QR terbaca!`;
                                closeModal();
                                performAttendance(currentScanTypeModal, decoded);
                            },
                            (err) => {
                                // Log scanning errors for debugging
                                console.log("Scanner error (ignored):", err);
                            }
                        ).catch(err => {
                            console.error("Html5Qrcode start failed:", err);
                            messageDiv.innerHTML = `<i class="fas fa-exclamation-triangle"></i> Scanner gagal: ${err}`;
                            showFileInput();
                        });
                    } catch (err) {
                        console.error("Html5Qrcode creation failed:", err);
                        messageDiv.innerHTML = `<i class="fas fa-exclamation-triangle"></i> Error: ${err}`;
                        showFileInput();
                    }
                }, 500);
            })
            .catch(err => {
                console.error("Camera access failed:", err);
                messageDiv.innerHTML = `<i class="fas fa-exclamation-triangle"></i> Camera access failed: ${err.message}`;
                showFileInput();
            });

        }, 100);
    }

    function openScannerForCheckin() {
        openScanner("in");
    }

    function showFileInput() {
        const readerDiv = document.getElementById("modalReader");
        const messageDiv = document.getElementById("modalScannerMessage");

        messageDiv.innerHTML = `<i class="fas fa-upload"></i> Kamera tidak tersedia. Gunakan file upload:`;

        readerDiv.innerHTML = `
            <div style="text-align: center; padding: 20px;">
                <div style="margin-bottom: 15px;">
                    <button onclick="retryCamera()"
                            style="padding: 8px 16px; background: #10b981; color: white; border: none; border-radius: 6px; cursor: pointer; margin-right: 10px;">
                        <i class="fas fa-redo"></i> Coba Lagi Kamera
                    </button>
                    <button onclick="checkCameraInfo()"
                            style="padding: 8px 16px; background: #6366f1; color: white; border: none; border-radius: 6px; cursor: pointer;">
                        <i class="fas fa-info-circle"></i> Info Kamera
                    </button>
                </div>
                <input type="file" id="qrFileInput" accept="image/*" style="display: none;">
                <button onclick="document.getElementById('qrFileInput').click()"
                        style="padding: 12px 24px; background: #2563eb; color: white; border: none; border-radius: 8px; cursor: pointer; font-size: 16px;">
                    <i class="fas fa-camera"></i> Pilih File QR Code
                </button>
                <div id="filePreview" style="margin-top: 15px; max-width: 280px; max-height: 280px; display: none;">
                    <img id="previewImage" style="max-width: 100%; max-height: 100%; border-radius: 8px;">
                </div>
            </div>
        `;

        document.getElementById('qrFileInput').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('previewImage').src = e.target.result;
                    document.getElementById('filePreview').style.display = 'block';

                    // Scan QR from image
                    setTimeout(() => {
                        scanFromFile(e.target.result);
                    }, 500);
                };
                reader.readAsDataURL(file);
            }
        });
    }

    function scanFromFile(imageData) {
        console.log("Scanning QR from file...");
        const messageDiv = document.getElementById("modalScannerMessage");

        try {
            const html5QrCode = new Html5Qrcode("modalReader");
            html5QrCode.scanFile(imageData, true)
                .then(decodedText => {
                    console.log("QR scanned from file:", decodedText);
                    stopModalScanner();
                    messageDiv.innerHTML = `<i class="fas fa-check-circle" style="color:#10b981;"></i> QR terbaca dari file!`;
                    closeModal();
                    performAttendance(currentScanTypeModal, decodedText);
                })
                .catch(err => {
                    console.error("Failed to scan from file:", err);
                    messageDiv.innerHTML = `<i class="fas fa-exclamation-triangle"></i> Tidak dapat membaca QR dari file. Pastikan gambar jelas dan mengandung QR code yang valid.`;
                });
        } catch (err) {
            console.error("Error scanning from file:", err);
            messageDiv.innerHTML = `<i class="fas fa-exclamation-triangle"></i> Error: ${err}`;
        }
    }

    function retryCamera() {
        console.log("Retrying camera...");
        const readerDiv = document.getElementById("modalReader");
        readerDiv.innerHTML = "";
        openScanner(currentScanTypeModal);
    }

    function checkCameraInfo() {
        console.log("Checking camera info...");
        const messageDiv = document.getElementById("modalScannerMessage");

        let info = `
            <div style="text-align: left; font-size: 12px; padding: 10px; background: #f3f4f6; border-radius: 6px;">
                <strong>Browser Info:</strong><br>
                User Agent: ${navigator.userAgent.substring(0, 50)}...<br>
                Platform: ${navigator.platform}<br>
                Secure Context: ${window.isSecureContext}<br>
                Protocol: ${location.protocol}<br>
                Hostname: ${location.hostname}<br><br>
                <strong>Camera Support:</strong><br>
                MediaDevices: ${navigator.mediaDevices ? '✓' : '✗'}<br>
                GetUserMedia: ${navigator.mediaDevices?.getUserMedia ? '✓' : '✗'}<br><br>
                <strong>Troubleshooting:</strong><br>
                1. Pastikan menggunakan Chrome/Firefox/Edge terbaru<br>
                2. Pastikan kamera tidak digunakan aplikasi lain<br>
                3. Pastikan permission kamera diizinkan<br>
                4. Coba reload halaman dan coba lagi<br>
                5. Gunakan file upload jika kamera tetap gagal
            </div>
        `;

        messageDiv.innerHTML = `<i class="fas fa-info-circle"></i> Informasi Kamera:`;
        const readerDiv = document.getElementById("modalReader");
        readerDiv.innerHTML = `<div style="padding: 10px;">${info}</div>`;
    }

    // Event untuk floating button
    console.log("Floating button found:", floatingBtn);
    if (floatingBtn) {
        floatingBtn.addEventListener("click", () => {
            console.log("Floating button clicked!");
            if (!todayStatus.hasCheckedIn) {
                openScannerForCheckin();
            } else {
                alert("Anda sudah absen masuk hari ini.");
            }
        });
    } else {
        console.error("Floating button not found!");
    }

    // Event untuk tombol silang - PASTIKAN BERFUNGSI
    if (closeModalBtn) {
        closeModalBtn.addEventListener("click", (e) => {
            e.preventDefault();
            e.stopPropagation();
            closeModal();
        });
    }

    // Klik overlay untuk menutup
    if (modal) {
        modal.addEventListener("click", (e) => {
            if (e.target === modal) {
                closeModal();
            }
        });
    }
    const sidebar = document.getElementById('sidebar');
    const toggleBtn = document.getElementById('sidebarToggleBtn');
    const toggleIcon = document.getElementById('toggleIcon');
    let isExpanded = false;
    toggleBtn.addEventListener('click', () => {
        isExpanded = !isExpanded;
        if(isExpanded) {
            sidebar.classList.add('expanded');
            toggleIcon.classList.remove('fa-chevron-right');
            toggleIcon.classList.add('fa-chevron-left');
        } else {
            sidebar.classList.remove('expanded');
            toggleIcon.classList.remove('fa-chevron-left');
            toggleIcon.classList.add('fa-chevron-right');
        }
    });

    const mobileToggle = document.getElementById('mobileMenuToggle');
    const overlay = document.getElementById('sidebarOverlay');
    mobileToggle.addEventListener('click', () => {
        sidebar.classList.add('mobile-open');
        overlay.classList.add('active');
    });
    overlay.addEventListener('click', () => {
        sidebar.classList.remove('mobile-open');
        overlay.classList.remove('active');
    });
    window.addEventListener('resize', () => {
        if(window.innerWidth > 768) {
            sidebar.classList.remove('mobile-open');
            overlay.classList.remove('active');
        }
    });

    // ========== DATA DARI SERVER ==========
    const serverEmp = window.serverEmployee || {};
    const currentEmployee = {
        name: serverEmp.name || "Karyawan",
        avatar: serverEmp.name
            ? serverEmp.name.split(" ").map(w => w[0]).join("").substring(0, 2).toUpperCase()
            : "K",
        totalGajiHadir: serverEmp.totalGajiHadir || 0,
        gajiPerHari: serverEmp.gajiPerHari || 0,
        totalHadir: serverEmp.totalHadir || 0
    };
    document.getElementById("empName").innerText = currentEmployee.name;
    document.getElementById("empAvatar").innerText = currentEmployee.avatar;

    const GAJI_PER_HARI = currentEmployee.gajiPerHari || 0;

    let allAttendanceData = {};
    let submissions = [];
    let currentYear = window.serverYear || new Date().getFullYear();
    let currentMonth = new Date().getMonth();

    // Buat struktur kosong untuk semua bulan
    function generateAllMonthsData() {
        const allData = {};
        for (let month = 0; month < 12; month++) {
            const daysInMonth = new Date(currentYear, month + 1, 0).getDate();
            const records = {};
            for (let day = 1; day <= daysInMonth; day++) {
                records[day] = { status: '', keterangan: '', gajiDiterima: 0 };
            }
            allData[month] = records;
        }
        return allData;
    }

    function loadAttendanceFromServer() {
        allAttendanceData = generateAllMonthsData();
        const serverRecords = window.serverAttendance || [];

        serverRecords.forEach(rec => {
            const [y, m, d] = rec.tanggal.split('-').map(Number);
            if (y !== currentYear) return;
            const monthIdx = m - 1;
            const day = d;

            if (!allAttendanceData[monthIdx] || !allAttendanceData[monthIdx][day]) return;

            const dbStatus = (rec.status || '').toLowerCase();
            let status = '';

            if (dbStatus === 'hadir') status = 'Hadir';
            else if (dbStatus === 'sakit' && rec.approval_status === 'approved') status = 'Sakit';
            else if (dbStatus === 'izin' && rec.approval_status === 'approved') status = 'Izin';
            else if (dbStatus === 'alpha') status = 'Alpha';
            // Catatan: izin/sakit yang masih "pending" ATAU sudah "rejected" SENGAJA
            // tidak ditandai di kalender (status tetap kosong / seperti hari biasa).
            // Karyawan/magang tetap dianggap wajib masuk kerja normal sampai
            // pengajuannya benar-benar disetujui HRD. Info "Menunggu"/"Ditolak"
            // tetap bisa dilihat lewat daftar Riwayat Pengajuan (lihat loadSubmissions()).

            const waktuMasuk = rec.waktu_masuk ? String(rec.waktu_masuk).slice(0, 5) : '-';

            let gajiDiterima = 0;
            if (status === 'Hadir') gajiDiterima = GAJI_PER_HARI;

            allAttendanceData[monthIdx][day] = {
                status: status,
                keterangan: rec.alasan || `Masuk: ${waktuMasuk}`,
                gajiDiterima: gajiDiterima,
            };
        });
    }

    // Setup today's scan status from server
    const serverToday = window.serverToday;
    if (serverToday) {
        if (serverToday.waktu_masuk) todayStatus.hasCheckedIn = true;
    }

    function loadSubmissions() {
        submissions = [];
        const serverRecords = window.serverAttendance || [];

        serverRecords.forEach(rec => {
            const dbStatus = (rec.status || '').toLowerCase();
            if (dbStatus === 'izin' || dbStatus === 'sakit') {
                const formattedDate = new Date(rec.tanggal).toLocaleDateString('id-ID', { day:'2-digit', month:'long', year:'numeric' });

                let reqStatus = rec.approval_status || 'pending';

                submissions.push({
                    id: rec.tanggal,
                    isoDate: rec.tanggal,
                    date: formattedDate,
                    type: dbStatus === 'izin' ? 'Izin' : 'Sakit',
                    reason: rec.alasan || '-',
                    status: reqStatus,
                });
            }
        });

        const lemburRecords = window.serverLembur || [];
        lemburRecords.forEach(rec => {
            const formattedDate = new Date(rec.tanggal).toLocaleDateString('id-ID', { day:'2-digit', month:'long', year:'numeric' });
            submissions.push({
                id: 'lembur_' + rec.tanggal,
                isoDate: rec.tanggal,
                date: formattedDate,
                type: 'Lembur',
                reason: `Durasi: ${rec.durasi} jam | ${rec.alasan || '-'}`,
                status: rec.status,
            });
        });
    }

    function saveSubmissions() {
        // No longer needed, handled by server
    }

    function applySubmissionsToAll() {
        // No longer needed, loadAttendanceFromServer handles it
    }

    function loadAttendance() {
        loadAttendanceFromServer();
    }

    // Hitung gaji untuk periode tertentu (mulai tanggal, sampai tanggal)
    function calculateSalaryForPeriod(startDay, endDay, month) {
        const records = allAttendanceData[month];
        if (!records) return 0;
        let total = 0;
        for (let day = startDay; day <= endDay; day++) {
            if (records[day] && records[day].gajiDiterima) {
                total += records[day].gajiDiterima;
            }
        }
        return total;
    }

    // ========== GAJI MINGGUAN (reset tiap Senin) ==========
    function getWeeksOfMonth(year, month) {
        // Kembalikan array minggu: [{label, startDate, endDate, days:[]}]
        const daysInMonth = new Date(year, month + 1, 0).getDate();
        const weeks = [];
        let weekDays = [];
        let weekNum = 1;

        for (let day = 1; day <= daysInMonth; day++) {
            const date = new Date(year, month, day);
            const dow = date.getDay(); // 0=Min, 1=Sen ... 6=Sab

            weekDays.push(day);

            // Tutup minggu di hari Sabtu atau hari terakhir bulan
            if (dow === 6 || day === daysInMonth) {
                const startDay = weekDays[0];
                const endDay   = weekDays[weekDays.length - 1];
                weeks.push({
                    label: `Minggu ke-${weekNum}`,
                    startDay,
                    endDay,
                    days: [...weekDays],
                });
                weekDays = [];
                weekNum++;
            }
        }
        return weeks;
    }

    function updateBiWeeklySalary() {
        const monthNames = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
        const records    = allAttendanceData[currentMonth] || {};
        const weeks      = getWeeksOfMonth(currentYear, currentMonth);

        // Tentukan minggu saat ini (untuk highlight)
        const today     = new Date();
        const todayYear = today.getFullYear();
        const todayMon  = today.getMonth();
        const todayDay  = today.getDate();
        const isCurrentMonth = (todayYear === currentYear && todayMon === currentMonth);

        // Ambil hanya minggu yang sedang aktif (minggu ini), fallback minggu terakhir
        const activeWeek = weeks.find(w => isCurrentMonth && todayDay >= w.startDay && todayDay <= w.endDay)
                        || weeks[weeks.length - 1];

        let totalHadir = 0;
        let totalGaji  = 0;
        activeWeek.days.forEach(day => {
            const rec = records[day];
            if (!rec) return;
            if (rec.status === 'Hadir' || rec.status === 'Terlambat') totalHadir++;
            totalGaji += rec.gajiDiterima || 0;
        });

        document.getElementById('biweeklyContainer').innerHTML = `
            <div class="biweekly-card">
                <div class="biweekly-header">
                    <i class="fas fa-calendar-week"></i>
                    <div>
                        <h3>${activeWeek.label}</h3>
                        <p>${activeWeek.startDay} - ${activeWeek.endDay} ${monthNames[currentMonth]} ${currentYear}</p>
                    </div>
                </div>
                <div class="biweekly-amount">Rp ${totalGaji.toLocaleString('id-ID')}</div>
                <div class="biweekly-detail">
                    <span>✅ Hadir: ${totalHadir} hari</span>
                    <span>💰 Akumulasi gaji minggu ini</span>
                </div>
            </div>`;
    }

    // Total semua gaji setahun
    function calculateTotalAllMonths() {
        let totalGaji = 0;
        let totalHadir = 0;
        let totalSakit = 0;
        let totalIzin = 0;
        let totalAlpha = 0;
        let totalTerlambat = 0;

        for (let month = 0; month < 12; month++) {
            const records = allAttendanceData[month];
            if (!records) continue;
            for (const day in records) {
                const rec = records[day];
                if (rec.status === 'Libur') continue;
                totalGaji += rec.gajiDiterima;
                if (rec.status === 'Hadir') totalHadir++;
                else if (rec.status === 'Terlambat') { totalHadir++; totalTerlambat++; }
                else if (rec.status === 'Sakit') totalSakit++;
                else if (rec.status === 'Izin') totalIzin++;
                else if (rec.status === 'Alpha') totalAlpha++;
            }
        }
        return { totalGaji, totalHadir, totalSakit, totalIzin, totalAlpha, totalTerlambat };
    }

    function updateTotalRingkasan() {
        const total = calculateTotalAllMonths();
        document.getElementById('totalRingkasan').innerHTML = `

            <div class="total-card">
                <div class="total-info">
                    <h4>✅ Total Hadir</h4>
                    <div class="total-number">${total.totalHadir} hari</div>
                </div>
                <div class="total-icon"><i class="fas fa-user-check"></i></div>
            </div>
            <div class="total-card">
                <div class="total-info">
                    <h4>📊 TIDAK HADIR</h4>
                    <div class="total-number">${total.totalSakit + total.totalIzin + total.totalAlpha} hari</div>
                    <span class="total-sub">Sakit:${total.totalSakit} &nbsp; Izin:${total.totalIzin} &nbsp; Alpha:${total.totalAlpha}</span>
                </div>
                <div class="total-icon"><i class="fas fa-chart-simple"></i></div>
            </div>
        `;
    }

    function renderCalendar() {
        const firstDay = new Date(currentYear, currentMonth, 1).getDay();
        const daysInMonth = new Date(currentYear, currentMonth + 1, 0).getDate();
        const monthNames = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        document.getElementById('currentMonthDisplay').innerText = `${monthNames[currentMonth]} ${currentYear}`;

        const records = allAttendanceData[currentMonth] || {};
        const grid = document.getElementById('calendarGrid');
        grid.innerHTML = '';

        const weekdays = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        weekdays.forEach(day => {
            const div = document.createElement('div');
            div.className = 'calendar-weekday';
            div.innerText = day;
            grid.appendChild(div);
        });

        for (let i = 0; i < firstDay; i++) {
            const empty = document.createElement('div');
            empty.className = 'calendar-cell';
            empty.style.visibility = 'hidden';
            grid.appendChild(empty);
        }

        for (let day = 1; day <= daysInMonth; day++) {
            const rec = records[day] || { status: '', keterangan: '', gajiDiterima: 0 };
            const date = new Date(currentYear, currentMonth, day);
            const dateStr = `${currentYear}-${String(currentMonth+1).padStart(2,'0')}-${String(day).padStart(2,'0')}`;
            const dayOfWeek = date.getDay();

            let isLibur = false;

            const eksepsi = window.serverEksepsi ? window.serverEksepsi[dateStr] : null;
            if (eksepsi) {
                if (eksepsi.status_hari === 'libur') isLibur = true;
            } else {
                const jadwal = window.serverJadwal ? window.serverJadwal[dayOfWeek] : null;
                isLibur = jadwal ? jadwal.is_libur : (dayOfWeek === 0 || dayOfWeek === 6);
            }

            const cell = document.createElement('div');
            cell.className = 'calendar-cell';

            let statusClass = '';
            let statusText = '';

            switch(rec.status) {
                case 'Hadir': statusClass = 'cell-hadir'; statusText = 'Hadir'; break;
                case 'Terlambat': statusClass = 'cell-terlambat'; statusText = 'Terlambat'; break;
                case 'Sakit': statusClass = 'cell-sakit'; statusText = 'Sakit'; break;
                case 'Izin': statusClass = 'cell-izin'; statusText = 'Izin'; break;
                case 'Alpha': statusClass = 'cell-alpha'; statusText = 'Alpha'; break;
                case 'Pending': statusClass = 'cell-pending'; statusText = '⏳ Pending'; break;
                case 'Ditolak': statusClass = 'cell-ditolak'; statusText = '❌ Ditolak'; break;
            }
            if (statusClass) cell.classList.add(statusClass);

            // Mark libur if no status recorded
            if (isLibur && !rec.status) {
                cell.classList.add('cell-libur');
                statusText = 'Libur';
            }

            // Check for lembur submission on this date
            const isoDate = `${currentYear}-${String(currentMonth+1).padStart(2,'0')}-${String(day).padStart(2,'0')}`;
            const lemburSub = submissions.find(s => s.isoDate === isoDate && s.type === 'Lembur');
            const pendingIzinSakit = submissions.find(s => s.isoDate === isoDate && (s.type === 'Izin' || s.type === 'Sakit') && s.status === 'pending');
            const hasPending = (lemburSub && lemburSub.status === 'pending') || pendingIzinSakit;

            let lemburBadge = '';
            if (lemburSub) {
                if (lemburSub.status === 'pending') {
                    cell.classList.add('cell-lembur-pending');
                    lemburBadge = `<div class="cell-badge">⏳ Lembur</div>`;
                } else if (lemburSub.status === 'disetujui') {
                    cell.classList.add('cell-lembur-approved');
                    lemburBadge = `<div class="cell-badge">✅ Lembur</div>`;
                } else {
                    cell.classList.add('cell-lembur-rejected');
                    lemburBadge = `<div class="cell-badge">❌ Lembur</div>`;
                }
            }

            cell.innerHTML = `
                <div class="cell-number">${day}${hasPending ? '<span class="cell-pending-dot" title="Ada pengajuan pending"></span>' : ''}</div>
                ${statusText ? `<div class="cell-badge">${statusText}</div>` : ''}
                ${lemburBadge}
            `;
            cell.onclick = () => openDayModal(day, rec, isLibur);
            grid.appendChild(cell);
        }
        updatePendingCount();
        updateBiWeeklySalary();
    }

    function openDayModal(day, record, isLibur) {
        const modal = document.getElementById('dayModal');
        const modalTitle = document.getElementById('modalDateTitle');
        const modalBody = document.getElementById('modalBody');
        const monthNames = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        modalTitle.innerText = `${day} ${monthNames[currentMonth]} ${currentYear}`;

        const isoDate = `${currentYear}-${String(currentMonth+1).padStart(2,'0')}-${String(day).padStart(2,'0')}`;
        const existingRequest = submissions.find(s => s.isoDate === isoDate && s.type !== 'Lembur');
        const canRequestIzin = !isLibur && !existingRequest && record.status !== 'Hadir';
        const statusLabel = record.status || 'Belum diinput';
        const keteranganLabel = record.status ? (record.keterangan || '-') : '-';

        modalBody.innerHTML = `
            <div class="info-card">
                <div class="info-row"><span>📅 Status</span><strong>${statusLabel}</strong></div>
                <div class="info-row"><span>📝 Keterangan</span><span>${keteranganLabel}</span></div>
                <div class="info-row"><span>💰 Gaji</span><strong>${record.gajiDiterima > 0 ? 'Rp ' + record.gajiDiterima.toLocaleString('id-ID') : '-'}</strong></div>
            </div>
            ${existingRequest ? `
                <div style="background:#f1f5f9; border-radius:16px; padding:12px; text-align:center; margin-bottom:16px;">
                    <i class="fas fa-clock"></i> Pengajuan ${existingRequest.type} -
                    ${existingRequest.status === 'pending' ? '⏳ Menunggu HRD' : (existingRequest.status === 'approved' || existingRequest.status === 'disetujui' ? '✅ Disetujui' : '❌ Ditolak')}
                </div>
            ` : ''}
            ${canRequestIzin ? `
                <div style="background:#f0f9ff; border-radius:16px; padding:12px; margin-bottom:16px;">
                    <h4 style="margin:0 0 10px 0; font-size:14px; color:#0369a1;">Pengajuan Izin / Sakit</h4>
                    <div class="form-group">
                        <label>Jenis Pengajuan</label>
                        <select id="reqType" style="width:100%; padding:8px; border-radius:8px; border:1px solid #d1d5db;">
                            <option value="Sakit">🏥 Sakit</option>
                            <option value="Izin">📋 Izin</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Alasan</label>
                        <textarea id="reqReason" rows="2" placeholder="Masukkan alasan..." style="width:100%; padding:8px; border-radius:8px; border:1px solid #d1d5db;"></textarea>
                    </div>
                    <div class="form-group" style="margin-top:8px;">
                        <label>File / Foto Bukti <span style="color:#dc2626;">*wajib</span></label>
                        <input type="file" id="reqBukti" accept=".jpg,.jpeg,.png,.pdf" style="width:100%; padding:8px; border-radius:8px; border:1px solid #d1d5db; background:white;">
                        <small style="color:#64748b; font-size:11px;">Format JPG/PNG/PDF, maks 5MB (contoh: surat dokter / foto kondisi).</small>
                    </div>
                    <button class="btn-submit" id="submitRequestBtn" style="background:#3b82f6; width:100%; margin-top:8px;">Ajukan Permohonan</button>
                </div>
            ` : ''}
        `;

        if (canRequestIzin) {
            setTimeout(() => {
                const btn = document.getElementById('submitRequestBtn');
                if (btn) btn.onclick = () => submitRequest(isoDate, day);
            }, 100);
        }
        modal.classList.add('active');
    }

    function submitRequest(isoDate, day) {
        const type = document.getElementById('reqType').value;
        const reason = document.getElementById('reqReason').value.trim();
        const buktiInput = document.getElementById('reqBukti');
        const buktiFile = buktiInput?.files?.[0];

        if (!reason) { alert('Masukkan alasan'); return; }
        if (!buktiFile) { alert('Wajib melampirkan file/foto bukti'); return; }

        const existing = submissions.find(s => s.isoDate === isoDate);
        if (existing) { alert('Sudah ada pengajuan untuk tanggal ini'); return; }

        const btn = document.getElementById('submitRequestBtn');
        const oldText = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mengirim...';
        btn.disabled = true;

        const token = document.querySelector('meta[name="csrf-token"]')?.content;

        const formData = new FormData();
        formData.append('tanggal', isoDate);
        formData.append('jenis', type);
        formData.append('alasan', reason);
        formData.append('bukti', buktiFile);

        fetch('/karyawan/pengajuan-izin', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': token,
                Accept: 'application/json'
                // Jangan set Content-Type manual — biarkan browser yang
                // menentukan boundary multipart/form-data secara otomatis.
            },
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            btn.innerHTML = oldText;
            btn.disabled = false;

            if (data.success) {
                document.getElementById('dayModal').classList.remove('active');
                showToast({
                    title: 'Berhasil dikirim',
                    message: `Pengajuan ${type} sedang menunggu konfirmasi HRD.`,
                    level: 'success'
                });
                setTimeout(() => window.location.reload(), 1500); // Reload to fetch fresh data
            } else {
                alert(data.message || 'Gagal mengirim pengajuan');
            }
        })
        .catch(err => {
            btn.innerHTML = oldText;
            btn.disabled = false;
            console.error(err);
            alert('Kesalahan jaringan saat mengirim pengajuan');
        });
    }

    function updatePendingCount() {
        const pending = submissions.filter(s => s.status === 'pending').length;
        document.getElementById('pendingCount').innerText = pending;
    }

    function showRequestsModal() {
        const modal = document.getElementById('requestsModal');
        const listDiv = document.getElementById('requestsList');
        if (submissions.length === 0) {
            listDiv.innerHTML = '<div style="text-align:center; padding:20px;">Belum ada pengajuan</div>';
        } else {
            listDiv.innerHTML = submissions.slice().reverse().map(sub => `
                <div style="padding:14px; border-bottom:1px solid #e2e8f0;">
                    <div style="display:flex; justify-content:space-between; flex-wrap:wrap;">
                        <strong>${sub.date}</strong>
                        <span style="background:#e2e8f0; padding:4px 12px; border-radius:40px; font-size:0.7rem;">${sub.type}</span>
                    </div>
                    <p style="font-size:0.75rem; margin-top:6px;">${sub.reason}</p>
                    <div style="margin-top:8px;">
                        ${sub.status === 'pending' ? '<span style="color:#f59e0b;">⏳ Menunggu Konfirmasi</span>' :
                          (sub.status === 'disetujui' ? '<span style="color:#10b981;">✅ Disetujui</span>' : '<span style="color:#ef4444;">❌ Ditolak</span>')}
                    </div>
                </div>
            `).join('');
        }
        modal.classList.add('active');
    }

    // Event Listeners
    document.getElementById('prevMonthBtn').onclick = () => {
        if (currentMonth === 0) { currentMonth = 11; currentYear--; loadAttendance(); }
        else currentMonth--;
        renderCalendar();
        updateTotalRingkasan();
    };
    document.getElementById('nextMonthBtn').onclick = () => {
        if (currentMonth === 11) { currentMonth = 0; currentYear++; loadAttendance(); }
        else currentMonth++;
        renderCalendar();
        updateTotalRingkasan();
    };
    document.getElementById('closeDayModalBtn').onclick = () => document.getElementById('dayModal').classList.remove('active');
    document.getElementById('closeRequestsModalBtn').onclick = () => document.getElementById('requestsModal').classList.remove('active');
    document.getElementById('viewRequestsBtn').onclick = showRequestsModal;
    document.getElementById('newRequestBtn').onclick = () => {
        document.getElementById('requestsModal').classList.remove('active');
        alert('Silakan klik pada tanggal yang ingin diajukan di kalender (kecuali hari libur/hadir)');
    };
    window.onclick = (e) => { if (e.target.classList.contains('modal')) e.target.classList.remove('active'); };

    // Init
    loadSubmissions();
    loadAttendance();
    updateTotalRingkasan();
    renderCalendar();

    }); // End DOMContentLoaded
