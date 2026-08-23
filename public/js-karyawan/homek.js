// ========== DATA KARYAWAN (dari server) ==========
const serverData = window.serverEmployee || {};
const currentEmployee = {
    name: serverData.name || "Karyawan",
    avatar: serverData.name
        ? serverData.name.split(" ").map(w => w[0]).join("").substring(0, 2).toUpperCase()
        : "K",
    phone: serverData.phone || "-",
    position: serverData.role || "Karyawan",
    division: serverData.division || "-",
    nik: serverData.nik || "-",
    status: serverData.status || "-",
    tglBergabung: serverData.tglBergabung || "-",
    tglSelesai: serverData.tglSelesai || "-",
    asalSekolah: serverData.asalSekolah || "-",
    pembimbing: serverData.pembimbing || "-",
    isMagang: serverData.isMagang || false,
};
document.getElementById("empName").innerText = currentEmployee.name;
document.getElementById("empAvatar").innerText = currentEmployee.avatar;
document.getElementById("welcomeName").innerText = currentEmployee.name.split(" ")[0];

// ========== DATA ABSENSI DARI DATABASE ==========
function buildHistoryFromServer() {
    const records = window.serverAttendance || [];
    return records.map(rec => {
        const d = new Date(rec.tanggal + "T00:00:00");
        const dateStr = d.toLocaleDateString("id-ID", { day: "2-digit", month: "short", year: "numeric" });
        const waktuMasuk = rec.waktu_masuk ? String(rec.waktu_masuk).slice(0, 5) : "-";
        let status = "Hadir";
        const dbStatus = (rec.status || "").toLowerCase();
        if (dbStatus === "alpha") status = "Alpha";
        else if (dbStatus === "izin") status = "Izin";
        else if (dbStatus === "sakit") status = "Sakit";
        else {
            if (rec.waktu_masuk) {
                const parts = rec.waktu_masuk.split(":");
                const h = parseInt(parts[0], 10);
                const m = parseInt(parts[1], 10);
                if (h > 8 || (h === 8 && m > 15)) status = "Terlambat";
            }
            status = status === "Terlambat" ? "Terlambat" : "Hadir";
        }
        return { date: dateStr, checkIn: waktuMasuk, status: status, isPresent: dbStatus === "hadir" };
    });
}

let attendanceHistory = buildHistoryFromServer();
let todayStatus = { hasCheckedIn: false, checkInTime: null };

function loadTodayFromServer() {
    const today = window.serverToday;
    if (today && today.waktu_masuk) {
        todayStatus.hasCheckedIn = true;
        todayStatus.checkInTime = String(today.waktu_masuk).slice(0, 5);
    }
}
loadTodayFromServer();

function updatePersonalStats() {
    // Total gaji dihitung di server (KaryawanMagangController@index) pakai
    // tarif per hari yang sebenarnya (gaji_pokok jabatan utk karyawan, atau
    // gaji_magang shift utk magang) — BUKAN tarif tetap Rp 50.000/hari
    // seperti sebelumnya, supaya sinkron dengan halaman Kehadiran.
    const totalGaji = typeof window.serverTotalGaji === "number" ? window.serverTotalGaji : 0;
    const totalGajiFormatted = totalGaji.toLocaleString("id-ID", { style: "currency", currency: "IDR", maximumFractionDigits: 0 });
    document.getElementById("personalStats").innerHTML = `
        <div class="stat-card-employee"><div class="stat-left"><h4>TOTAL GAJI DITERIMA</h4><div class="stat-number salary-number">${totalGajiFormatted}</div></div><div class="stat-icon-employee"><i class="fas fa-wallet"></i></div></div>
    `;
}

function renderTodayStatus() {
    const container = document.getElementById("todayStatusContainer");
    const shiftHariIni = "08:00 - 16:00";
    if (!todayStatus.hasCheckedIn) {
        container.innerHTML = `<div class="status-badge-large"><i class="fas fa-hourglass-half" style="font-size:2rem;"></i><div class="status-text" style="color:#d97706;">Belum Absen Masuk</div><div class="time-info">Klik tombol scan di pojok kanan</div></div>
            <div class="info-row"><span>📅 Tanggal</span><span>${new Date().toLocaleDateString("id-ID")}</span></div>
            <div class="info-row"><span>⏰ Waktu</span><span id="liveStatusTimer">--:--:--</span></div>
            <div class="info-row"><span>🕒 Shift Hari Ini</span><span>${shiftHariIni}</span></div>`;
    } else {
        container.innerHTML = `<div class="status-badge-large" style="background:#dcfce7;"><i class="fas fa-calendar-check" style="font-size:2rem;"></i><div class="status-text">✅ Sudah Absen Masuk</div><div class="time-info">Jam masuk: ${todayStatus.checkInTime}</div></div>
            <div class="info-row"><span>⏰ Waktu</span><span id="liveStatusTimer">--:--:--</span></div>
            <div class="info-row"><span>🕒 Shift Hari Ini</span><span>${shiftHariIni}</span></div>`;
    }
    updateStatusTimer();
}

function formatTanggal(val) {
    if (!val || val === "-") return "-";
    const d = new Date(val + "T00:00:00");
    if (isNaN(d)) return val;
    return d.toLocaleDateString("id-ID", { day: "2-digit", month: "long", year: "numeric" });
}

function renderProfileSummary() {
    const container = document.getElementById("profileSummaryContainer");
    if (!container) return;

    // Baris info beda buat karyawan tetap vs magang, karena datanya beda:
    // karyawan punya NIK & status kepegawaian, magang punya asal sekolah,
    // pembimbing, dan periode magang.
    const rows = currentEmployee.isMagang
        ? [
            ["🏫 Asal Sekolah/Kampus", currentEmployee.asalSekolah],
            ["🏢 Divisi", currentEmployee.division],
            ["📱 No. HP", currentEmployee.phone],
            ["🧑‍🏫 Pembimbing", currentEmployee.pembimbing],
            ["📅 Periode Magang", `${formatTanggal(currentEmployee.tglBergabung)} — ${formatTanggal(currentEmployee.tglSelesai)}`],
        ]
        : [
            ["🆔 NIK", currentEmployee.nik],
            ["🏢 Divisi", currentEmployee.division],
            ["📱 No. HP", currentEmployee.phone],
            ["📌 Status", currentEmployee.status && currentEmployee.status !== "-" ? currentEmployee.status.charAt(0).toUpperCase() + currentEmployee.status.slice(1) : "-"],
            ["📅 Tanggal Bergabung", formatTanggal(currentEmployee.tglBergabung)],
        ];

    container.innerHTML = `
        <div class="profile-summary-header">
            <div class="profile-summary-avatar">${currentEmployee.avatar || "NA"}</div>
            <div>
                <div class="profile-summary-name">${currentEmployee.name || "-"}</div>
                <div class="profile-summary-role">${currentEmployee.position || "Karyawan"}</div>
            </div>
        </div>
        ${rows.map(([label, value]) => `<div class="info-row"><span>${label}</span><span>${value || "-"}</span></div>`).join("")}
    `;
}

function showToast(title, desc, variant = "info") {
    const toast = document.getElementById("toast");
    const toastTitle = document.getElementById("toastTitle");
    const toastDesc = document.getElementById("toastDesc");
    if (!toast || !toastTitle || !toastDesc) return;
    toast.classList.remove("toast-success", "toast-danger");
    if (variant === "success") toast.classList.add("toast-success");
    if (variant === "danger") toast.classList.add("toast-danger");
    toastTitle.textContent = title;
    toastDesc.textContent = desc || "";
    toast.classList.add("show");
    clearTimeout(showToast._t);
    showToast._t = setTimeout(() => toast.classList.remove("show"), 3800);
}

// Gabungkan pengajuan izin/sakit (dari window.serverAttendance) dan lembur
// (dari window.serverLembur) jadi satu daftar notifikasi pengajuan, diambil
// langsung dari database lewat KaryawanMagangController@index — bukan dari
// localStorage lagi (kunci lama "attendance_subs_biweekly" itu memang tidak
// pernah diisi oleh bagian manapun dari sistem, makanya kartu ini selalu
// kosong sebelumnya).
function readSubmissions() {
    const izinSakit = (window.serverAttendance || [])
        .filter(rec => {
            const s = (rec.status || "").toLowerCase();
            return s === "izin" || s === "sakit";
        })
        .map(rec => ({
            id: "absensi-" + rec.tanggal,
            type: rec.status.charAt(0).toUpperCase() + rec.status.slice(1),
            isoDate: rec.tanggal,
            date: new Date(rec.tanggal + "T00:00:00").toLocaleDateString("id-ID", { day: "2-digit", month: "short", year: "numeric" }),
            reason: rec.alasan || "-",
            status: rec.approval_status || "pending",
            sortKey: rec.created_at || rec.tanggal,
        }));

    const lembur = (window.serverLembur || []).map(rec => ({
        id: "lembur-" + rec.tanggal,
        type: "Lembur",
        isoDate: rec.tanggal,
        date: new Date(rec.tanggal + "T00:00:00").toLocaleDateString("id-ID", { day: "2-digit", month: "short", year: "numeric" }),
        reason: rec.alasan || "-",
        status: rec.status || "pending",
        sortKey: rec.created_at || rec.tanggal,
    }));

    return [...izinSakit, ...lembur].sort((a, b) => new Date(a.sortKey) - new Date(b.sortKey));
}

function renderRequestNotifications() {
    const container = document.getElementById("requestNotifContainer");
    if (!container) return;
    const subs = readSubmissions().slice().reverse();
    if (!subs.length) {
        container.innerHTML = `<div class="history-empty">Belum ada pengajuan izin/sakit.</div>`;
        return;
    }
    const pendingCount  = subs.filter(s => s.status === "pending").length;
    const approvedCount = subs.filter(s => s.status === "approved").length;
    const rejectedCount = subs.filter(s => s.status === "rejected").length;
    const rows = subs.slice(0, 3).map(s => {
        const statusText = s.status === "pending" ? "Menunggu" : s.status === "approved" ? "Disetujui" : "Ditolak";
        const badgeClass = s.status === "pending" ? "badge-pending" : s.status === "approved" ? "badge-approved" : "badge-rejected";
        return `<div class="notif-row"><div class="notif-left"><div class="notif-title">${s.type || "Pengajuan"} • ${s.date || s.isoDate || "-"}</div><div class="notif-sub">${s.reason || "—"}</div></div><span class="badge-status ${badgeClass}">${statusText}</span></div>`;
    }).join("");
    container.innerHTML = `<div class="history-summary-grid" style="margin-bottom:10px;">
        <div class="history-mini"><div class="label">Menunggu</div><div class="value">${pendingCount}</div></div>
        <div class="history-mini"><div class="label">Disetujui</div><div class="value">${approvedCount}</div></div>
        <div class="history-mini"><div class="label">Ditolak</div><div class="value">${rejectedCount}</div></div>
    </div>${rows}`;
    const prev = JSON.parse(localStorage.getItem("worky_submissions_snapshot") || "{}");
    const next = {};
    let changed = null;
    for (const s of subs) {
        if (!s.id) continue;
        next[s.id] = s.status;
        if (prev[s.id] && prev[s.id] !== s.status) { changed = s; break; }
    }
    localStorage.setItem("worky_submissions_snapshot", JSON.stringify(next));
    if (changed) {
        if (changed.status === "approved") showToast("Pengajuan Disetujui", `${changed.type} • ${changed.date || changed.isoDate}`, "success");
        else if (changed.status === "rejected") showToast("Pengajuan Ditolak", `${changed.type} • ${changed.date || changed.isoDate}`, "danger");
    }
}

function updateStatusTimer() {
    const timerEl = document.getElementById("liveStatusTimer");
    if (!timerEl) return;
    timerEl.textContent = new Date().toLocaleTimeString("id-ID", { hour: "2-digit", minute: "2-digit", second: "2-digit", hour12: false });
}

function renderHistory() {
    const summaryEl = document.getElementById("historySummary");
    const bodyEl    = document.getElementById("historyBody");
    const records   = attendanceHistory.slice(0, 30);
    const totalHadir     = records.filter(rec => rec.status === "Hadir" || rec.status === "Terlambat").length;
    const totalTerlambat = records.filter(rec => rec.status === "Terlambat").length;
    const totalAlpha     = records.filter(rec => rec.status === "Alpha").length;
    summaryEl.innerHTML = `
        <div class="history-mini"><div class="label">Hadir</div><div class="value">${totalHadir}</div></div>
        <div class="history-mini"><div class="label">Terlambat</div><div class="value">${totalTerlambat}</div></div>
        <div class="history-mini"><div class="label">Alpha</div><div class="value">${totalAlpha}</div></div>
    `;
    const latestFive = records.slice(0, 5);
    if (!latestFive.length) { bodyEl.innerHTML = `<div class="history-empty">Belum ada riwayat absensi.</div>`; return; }
    bodyEl.innerHTML = latestFive.map(rec => `
        <div class="history-item">
            <div class="history-item-left">
                <div class="history-item-date">${rec.date}</div>
                <div class="history-item-time">Masuk: ${rec.checkIn}</div>
            </div>
            <span class="badge-hadir ${rec.status === "Terlambat" ? "badge-terlambat" : ""}">${rec.status}</span>
        </div>
    `).join("");
}

async function performAttendance(qrData) {
    if (todayStatus.hasCheckedIn) { alert("Anda sudah absen masuk hari ini!"); return false; }
    const token = document.querySelector('meta[name="csrf-token"]')?.content;
    if (!token) { alert("Muat ulang halaman (token keamanan hilang)."); return false; }

    // ===== TAMBAHAN: Ambil koordinat GPS karyawan =====
    let userLat = null;
    let userLng = null;
    try {
        const position = await new Promise((resolve, reject) =>
            navigator.geolocation.getCurrentPosition(resolve, reject, {
                enableHighAccuracy: true,
                timeout: 10000,
                maximumAge: 0
            })
        );
        userLat = position.coords.latitude;
        userLng = position.coords.longitude;
    } catch (geoErr) {
        alert("Gagal mendapatkan lokasi GPS. Pastikan izin lokasi diaktifkan dan gunakan HTTPS.");
        return false;
    }
    // ==================================================

    let res;
    try {
        res = await fetch("/karyawan/scan-absensi", {
            method: "POST",
            headers: { "Content-Type": "application/json", Accept: "application/json", "X-CSRF-TOKEN": token, "X-Requested-With": "XMLHttpRequest" },
            body: JSON.stringify({
                type: "in",
                raw: String(qrData || ""),
                user_latitude: userLat,   // TAMBAHAN
                user_longitude: userLng,  // TAMBAHAN
            }),
        });
    } catch (e) { alert(`Gagal terhubung ke server: ${e}`); return false; }

    const data = await res.json().catch(() => ({}));
    if (!res.ok) {
        alert(data.message || (data.errors && Object.values(data.errors).flat().join(" ")) || `Scan gagal (${res.status})`);
        return false;
    }
    const payload = data.data || {};
    const dateNow = new Date().toLocaleDateString("id-ID", { day: "2-digit", month: "short", year: "numeric" });
    const timeStr = String(payload.waktu_masuk || "").slice(0, 5);
    const late    = typeof payload.alasan === "string" && payload.alasan.includes("Terlambat");
    const status  = late ? "Terlambat" : "Hadir";
    todayStatus.hasCheckedIn = true;
    todayStatus.checkInTime  = timeStr || null;
    const existingIndex = attendanceHistory.findIndex(h => h.date === dateNow);
    if (existingIndex !== -1) {
        attendanceHistory[existingIndex].checkIn   = timeStr || "-";
        attendanceHistory[existingIndex].status    = status;
        attendanceHistory[existingIndex].isPresent = true;
    } else {
        attendanceHistory.unshift({ date: dateNow, checkIn: timeStr || "-", status, isPresent: true });
    }
    alert(data.message || `✅ Absen Masuk ${timeStr}`);
    updatePersonalStats();
    renderTodayStatus();
    renderHistory();
    return true;
}

// ========== FLOATING SCAN BUTTON & MODAL SCANNER ==========
const floatingScanBtn = document.getElementById("floatingScanBtn");
const scannerModal    = document.getElementById("scannerModal");
const closeModalBtn   = document.getElementById("closeModalBtn");
let html5QrCode = null;

function openScannerModal() {
    scannerModal.classList.add("active");
    if (!html5QrCode) {
        html5QrCode = new Html5Qrcode("modalReader");
    }
    html5QrCode.start(
        { facingMode: "environment" },
        { fps: 10, qrbox: { width: 250, height: 250 } },
        async (decodedText) => {
            await closeScannerModal();
            await performAttendance(decodedText);
        },
        () => {}
    ).catch(err => {
        document.getElementById("modalScannerMessage").innerHTML =
            `<i class="fas fa-exclamation-circle"></i> Kamera tidak bisa diakses: ${err}`;
    });
}

async function closeScannerModal() {
    scannerModal.classList.remove("active");
    if (html5QrCode) { try { await html5QrCode.stop(); } catch (e) {} }
}

floatingScanBtn.addEventListener("click", openScannerModal);
closeModalBtn.addEventListener("click", closeScannerModal);
scannerModal.addEventListener("click", e => { if (e.target === scannerModal) closeScannerModal(); });

// ========== SIDEBAR ==========
// Sidebar logic sudah di-handle sepenuhnya oleh sidebark.js

// ========== MISC ==========
document.getElementById("refreshHistoryBtn").addEventListener("click", () => window.location.reload());
document.getElementById("currentDate").innerHTML =
    `<i class="far fa-calendar-alt"></i> ${new Date().toLocaleDateString("id-ID", { weekday: "long", year: "numeric", month: "long", day: "numeric" })}`;

// ========== INIT ==========
function init() {
    updatePersonalStats();
    renderTodayStatus();
    renderProfileSummary();
    renderRequestNotifications();
    renderHistory();
    updateStatusTimer();
    setInterval(updateStatusTimer, 1000);
    setInterval(renderRequestNotifications, 5000);
}
init();
