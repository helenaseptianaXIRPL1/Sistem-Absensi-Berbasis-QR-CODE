// ======================= DATA =======================
const karyawanData = [
    { id: 1, nik: "K001", nama: "Budi Santoso", departemen: "IT" },
    { id: 2, nik: "K002", nama: "Siti Rahayu", departemen: "HRD" },
    { id: 3, nik: "K003", nama: "Ahmad Wijaya", departemen: "Operasional" },
    { id: 4, nik: "K004", nama: "Dewi Lestari", departemen: "Finance" },
    { id: 5, nik: "K005", nama: "Rizky Pratama", departemen: "Marketing" },
    { id: 6, nik: "K006", nama: "Linda Susanti", departemen: "IT" },
    { id: 7, nik: "K007", nama: "Andre Saputra", departemen: "Operasional" },
];

let attendanceToday = [
    {
        karyawanId: 1,
        nama: "Budi Santoso",
        status: "hadir",
        scanTime: "08:15:23",
    },
    {
        karyawanId: 2,
        nama: "Siti Rahayu",
        status: "terlambat",
        scanTime: "08:47:10",
    },
    {
        karyawanId: 3,
        nama: "Ahmad Wijaya",
        status: "hadir",
        scanTime: "07:58:02",
    },
    {
        karyawanId: 4,
        nama: "Dewi Lestari",
        status: "tidak hadir",
        scanTime: null,
    },
    {
        karyawanId: 5,
        nama: "Rizky Pratama",
        status: "terlambat",
        scanTime: "09:30:45",
    },
    {
        karyawanId: 6,
        nama: "Linda Susanti",
        status: "hadir",
        scanTime: "08:05:30",
    },
    {
        karyawanId: 7,
        nama: "Andre Saputra",
        status: "tidak hadir",
        scanTime: null,
    },
];

let leaveRequests = [
    {
        id: 1,
        karyawanId: 4,
        nama: "Dewi Lestari",
        jenis: "sakit",
        tanggal: "2025-01-20",
        status: "pending",
    },
    {
        id: 2,
        karyawanId: 7,
        nama: "Andre Saputra",
        jenis: "izin",
        tanggal: "2025-01-20",
        status: "pending",
    },
];

const weeklyData = {
    labels: ["Sen", "Sel", "Rab", "Kam", "Jum", "Sab", "Min"],
    hadir: [18, 20, 19, 21, 20, 15, 12],
    terlambat: [3, 2, 4, 2, 3, 5, 4],
    tidakHadir: [2, 1, 2, 1, 2, 4, 6],
};

// LIVE QR CONFIG
let liveQRCode = null;
let countdownInterval = null;
let currentStartTime = null;
let currentEndTime = null;

function getCurrentSchedule() {
    const now = new Date();
    const todayStr = now.toISOString().split("T")[0];
    const startHour = 8,
        startMinute = 0;
    const endHour = 17,
        endMinute = 0;
    const startDateTime = new Date(
        now.getFullYear(),
        now.getMonth(),
        now.getDate(),
        startHour,
        startMinute,
        0,
    );
    const endDateTime = new Date(
        now.getFullYear(),
        now.getMonth(),
        now.getDate(),
        endHour,
        endMinute,
        0,
    );
    return { startDateTime, endDateTime, todayStr, startHour, endHour };
}

function generateLiveQR() {
    const qr = window.qrAktif;
    console.log('qrAktif:', qr);
    const qrDiv = document.getElementById("liveQrcode");
    const statusBadge = document.getElementById("qrStatusBadge");

    qrDiv.innerHTML = "";

    if (!qr) {
        // ... kode tidak hadir tetap sama
        return;
    }

    liveQRCode = new QRCode(qrDiv, {
        text: qr.kode_qr ?? qr.token ?? String(qr.id),
        width: 180,
        height: 180,
        colorDark: "#000000",
        colorLight: "#ffffff",
        correctLevel: QRCode.CorrectLevel.H,
    });

    // Ambil tanggal bersih (YYYY-MM-DD)
    const tanggalOnly = qr.tanggal
        ? qr.tanggal.toString().slice(0, 10)
        : new Date().toISOString().slice(0, 10);

    document.getElementById("qrDate").textContent = tanggalOnly;
    document.getElementById("qrSchedule").textContent =
        `${qr.start_time ?? "-"} – ${qr.end_time ?? "-"}`; // ← pakai start_time/end_time
    document.getElementById("qrSession").textContent = qr.keterangan || "Absensi Reguler";

    statusBadge.innerHTML = '<i class="fas fa-check-circle"></i> Aktif';
    statusBadge.className = 'qr-badge active';

    // Countdown pakai end_time
    if (qr.end_time) {
        const tanggalOnly = qr.tanggal.toString().slice(0, 10);
        const endDateTime = new Date(`${tanggalOnly}T${qr.end_time}`);
        console.log('tanggal:', tanggalOnly);        // ← tambah ini
        console.log('end_time:', qr.end_time);       // ← tambah ini
        console.log('endDateTime:', endDateTime);     // ← tambah ini
        console.log('isValid:', !isNaN(endDateTime)); // ← tambah ini
        startCountdown(endDateTime, 'active');
    }
}

function updateQRStatus() {
    const now = Date.now();
    const isActive = now >= currentStartTime && now <= currentEndTime;
    const badge = document.getElementById("qrStatusBadge");
    if (isActive) {
        badge.innerHTML =
            '<i class="fas fa-check-circle"></i> AKTIF - Silakan Scan';
        badge.className = "qr-badge";
    } else if (now < currentStartTime) {
        badge.innerHTML = '<i class="fas fa-clock"></i> Belum Aktif';
        badge.className = "qr-badge warning";
    } else {
        badge.innerHTML = '<i class="fas fa-ban"></i> Berakhir';
        badge.className = "qr-badge danger";
    }
}

function startCountdown(targetDateTime, type = 'active') {
    if (countdownInterval) {
        clearInterval(countdownInterval);
    }

    console.log('Starting countdown with target:', targetDateTime, 'type:', type);

    countdownInterval = setInterval(() => {
        const now = new Date();
        const diff = targetDateTime - now;

        console.log('Countdown diff:', diff, 'ms');

        if (diff <= 0) {
            document.getElementById("qrCountdown").textContent = "00:00:00";
            console.log('Countdown finished');
            clearInterval(countdownInterval);
            return;
        }

        // Calculate hours, minutes, seconds
        const totalSeconds = Math.floor(diff / 1000);
        const hours = Math.floor(totalSeconds / 3600);
        const minutes = Math.floor((totalSeconds % 3600) / 60);
        const seconds = totalSeconds % 60;

        // Format as HH:MM:SS
        const formattedTime = `${String(hours).padStart(2, '0')}:${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;

        let displayText = '';
        if (type === 'upcoming') {
            displayText = `${formattedTime} lagi`;
        } else if (type === 'nearest') {
            const days = Math.floor(diff / (1000 * 60 * 60 * 24));
            if (days > 0) {
                displayText = `${days} hari ${formattedTime}`;
            } else {
                displayText = `${formattedTime} lagi`;
            }
        } else {
            // For active QR, show countdown to end_time
            displayText = formattedTime;
        }

        const countdownElement = document.getElementById("qrCountdown");
        if (countdownElement) {
            countdownElement.textContent = displayText;
            console.log('Countdown updated:', displayText);
        } else {
            console.error('Countdown element not found!');
        }
    }, 1000); // Update every second
}

function refreshLiveQR() {
    generateLiveQR();
}

function downloadLiveQR() {
    const qrDiv = document.getElementById("liveQrcode");
    const canvas = qrDiv.querySelector("canvas");
    if (canvas) {
        const link = document.createElement("a");
        link.download = `worky_qr_${new Date().toISOString().slice(0, 19).replace(/:/g, "-")}.png`;
        link.href = canvas.toDataURL("image/png");
        link.click();
    } else {
        alert("QR belum siap");
    }
}

// AI FUNCTIONS
async function simulateAITyping(fullMessage) {
    const msgSpan = document.getElementById("aiMessageContent");
    const typingDiv = document.getElementById("aiTypingIndicator");
    typingDiv.style.display = "flex";
    msgSpan.innerHTML = "";
    await new Promise((resolve) => setTimeout(resolve, 500));
    for (let i = 0; i < fullMessage.length; i++) {
        msgSpan.innerHTML += fullMessage.charAt(i);
        await new Promise((resolve) => setTimeout(resolve, 20));
    }
    typingDiv.style.display = "none";
}

async function refreshAIAnalysis() {
    const hadir = attendanceToday.filter((a) => a.status === "hadir").length;
    const terlambat = attendanceToday.filter(
        (a) => a.status === "terlambat",
    ).length;
    const tidakHadir = attendanceToday.filter(
        (a) => a.status === "tidak hadir",
    ).length;
    const pending = leaveRequests.filter((l) => l.status === "pending").length;
    const total = karyawanData.length;
    const persen = Math.round((hadir / total) * 100);
    let msg = `📊 Dashboard: ${hadir} hadir (${persen}%), ${terlambat} terlambat, ${tidakHadir} tidak hadir. ${pending} izin pending. ${terlambat > 2 ? "⚠️ Tingkat keterlambatan tinggi!" : "Kehadiran cukup baik."}`;
    await simulateAITyping(msg);
}

async function askAI(type) {
    const hadir = attendanceToday.filter((a) => a.status === "hadir").length;
    const terlambat = attendanceToday.filter(
        (a) => a.status === "terlambat",
    ).length;
    const total = karyawanData.length;
    let response = "";
    if (type === "rekap")
        response = `📊 REKAP: Total ${total} karyawan, hadir ${hadir} (${Math.round((hadir / total) * 100)}%), terlambat ${terlambat}. QR aktif sampai jam 17:00.`;
    else if (type === "rekomendasi")
        response = `💡 REKOMENDASI: ${terlambat > 2 ? "Buat pengingat otomatis 15 menit sebelum jam masuk." : "Pertahankan konsistensi kehadiran."} Segera proses ${leaveRequests.filter((l) => l.status === "pending").length} izin pending.`;
    else if (type === "peringatan")
        response = `⚠️ PERINGATAN: ${terlambat > 0 ? `${terlambat} karyawan terlambat hari ini.` : "Tidak ada keterlambatan."} QR akan berakhir pukul 17:00.`;
    else
        response = `🔮 PREDIKSI: Berdasarkan tren, kehadiran besok diperkirakan ${Math.round(weeklyData.hadir.reduce((a, b) => a + b, 0) / 7)}-${Math.round(weeklyData.hadir.reduce((a, b) => a + b, 0) / 7) + 2} orang.`;
    await simulateAITyping(response);
}

// STATS & CHARTS
function updateStats() {
    const stats = window.statsData || {};
    const totalMagangEl = document.getElementById("totalMagang");
    const hadirEl = document.getElementById("hadirHariIni");
    const terlambatEl = document.getElementById("terlambatHariIni");
    const pendingEl = document.getElementById("pendingIzin");

    if (totalMagangEl) totalMagangEl.innerText = stats.totalMagang ?? 0;
    if (hadirEl) hadirEl.innerText = stats.hadir ?? 0;
    if (terlambatEl) terlambatEl.innerText = stats.terlambat ?? 0;
    if (pendingEl) pendingEl.innerText = 0; // belum ada data pending izin
}

function renderActivities() {
    const acts = [];
    const scans = window.scanHariIni ?? [];

    scans.forEach((a) => {
        if (a.waktu_masuk) {
            acts.push({
                icon: '<i class="fas fa-qrcode"></i>',
                title: `${a.nama} scan absensi`,
                time: `Hari ini, ${a.waktu_masuk}`,
            });
        }
    });

    const list = document.getElementById("activityList");
    if (acts.length === 0) {
        list.innerHTML = '<li><div class="activity-item"><div class="activity-icon"><i class="fas fa-check"></i></div><div>Belum ada aktivitas hari ini</div></div></li>';
    } else {
        list.innerHTML = acts.slice(0, 5).map((a) =>
            `<li><div class="activity-item"><div class="activity-icon" style="background:#eef6ff">${a.icon}</div><div class="activity-detail"><div class="activity-title">${a.title}</div><div class="activity-time">${a.time}</div></div></div></li>`
        ).join("");
    }
}

let attendanceChart, trendChart;
function initCharts() {
    const scans = window.scanHariIni ?? [];
    const hadir    = scans.filter((a) => a.status === "hadir").length;
    const terlambat = scans.filter((a) => a.status === "terlambat").length;
    const tidakHadir = scans.filter((a) => a.status === "alpha").length;
    const ctx1 = document.getElementById("attendanceChart").getContext("2d");
    if (attendanceChart) attendanceChart.destroy();
    attendanceChart = new Chart(ctx1, {
        type: "doughnut",
        data: {
            labels: ["Hadir", "Terlambat", "Tidak Hadir"],
            datasets: [
                {
                    data: [hadir, terlambat, tidakHadir],
                    backgroundColor: ["#10b981", "#f59e0b", "#ef4444"],
                    borderWidth: 0,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: { legend: { position: "bottom" } },
        },
    });

    const ctx2 = document.getElementById("trendChart").getContext("2d");
    if (trendChart) trendChart.destroy();
    trendChart = new Chart(ctx2, {
        type: "line",
        data: {
            labels: weeklyData.labels,
            datasets: [
                {
                    label: "Hadir",
                    data: weeklyData.hadir,
                    borderColor: "#10b981",
                    tension: 0.3,
                    fill: true,
                },
                {
                    label: "Terlambat",
                    data: weeklyData.terlambat,
                    borderColor: "#f59e0b",
                    tension: 0.3,
                },
                {
                    label: "Tidak Hadir",
                    data: weeklyData.tidakHadir,
                    borderColor: "#ef4444",
                    tension: 0.3,
                },
            ],
        },
        options: { responsive: true, maintainAspectRatio: true },
    });
}

function updateDateTime() {
    const now = new Date();
    document.getElementById("currentDateTime").innerHTML =
        now.toLocaleDateString("id-ID", {
            weekday: "long",
            year: "numeric",
            month: "long",
            day: "numeric",
            hour: "2-digit",
            minute: "2-digit",
        });
}

// Auto refresh QR code setiap 30 detik
setInterval(generateLiveQR, 30000);

generateLiveQR();
updateStats();
initCharts();
renderActivities();
updateDateTime();
refreshAIAnalysis();
setInterval(refreshAIAnalysis, 35000);

console.log(window.qrAktif)
