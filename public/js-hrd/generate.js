let currentQRType = "static";
let currentQRCode = null;
let dynamicInterval = null;
let countdownInterval = null;
let currentExpiryTimestamp = null; // expire timestamp (akhir jadwal)
let currentStartTimestamp = null; // mulai berlaku
let qrHistoryById = {};
/** Riwayat terakhir dari server (untuk tick status live). */
let qrHistoryItemsCache = [];
let lastHistoryStatusKey = "";
let historyStatusTimer = null;

    /** Jam 24 jam (HH:mm), bukan input type=time (AM/PM mengikuti Windows). */
    function parseTime24(raw) {
        const s = String(raw || '').trim();
        const m = s.match(/^([01]?\d|2[0-3]):([0-5]\d)$/);
        if (!m) return null;
        const h = parseInt(m[1], 10);
        const min = parseInt(m[2], 10);
        return `${String(h).padStart(2, '0')}:${String(min).padStart(2, '0')}`;
    }
    function wireTime24Inputs() {
        ['startTime', 'endTime'].forEach((id) => {
            const el = document.getElementById(id);
            if (!el) return;
            el.addEventListener('blur', () => {
                const ok = parseTime24(el.value);
                if (ok) el.value = ok;
            });
        });
    }

/** Normalisasi kolom time MySQL (08:00:00) ke HH:mm untuk input & Date. */
function normalizeDbTime(t) {
    if (t == null || t === "") return "00:00";
    const s = String(t).trim();
    const m = s.match(/^(\d{1,2}):(\d{2})/);
    if (!m) return s.slice(0, 5);
    return `${String(parseInt(m[1], 10)).padStart(2, "0")}:${m[2]}`;
}

function sessionRowToFixed(session) {
    const validDate = session.valid_date;
    const startTime = normalizeDbTime(session.start_time);
    const endTime = normalizeDbTime(session.end_time);
    const startDateTime = new Date(`${validDate}T${startTime}:00`);
    const endDateTime = new Date(`${validDate}T${endTime}:00`);
    return {
        type: session.type,
        validDate,
        startTime,
        endTime,
        startTimestamp: startDateTime.getTime(),
        endTimestamp: endDateTime.getTime(),
        note: session.note || "",
    };
}

function typeLabel(type) {
    return type === "dynamic" ? "Dinamis" : "Statis";
}

function statusLabel(status) {
    if (status === "upcoming") return "Belum aktif";
    if (status === "active") return "Aktif";
    if (status === "expired") return "Kadaluarsa";
    return status;
}

/** Status dari batas waktu server (start_timestamp / end_timestamp ms). */
function resolveHistoryStatus(item, nowMs) {
    const now = nowMs ?? Date.now();
    if (
        item.start_timestamp != null &&
        item.end_timestamp != null &&
        Number.isFinite(item.start_timestamp) &&
        Number.isFinite(item.end_timestamp)
    ) {
        if (now < item.start_timestamp) return "upcoming";
        if (now > item.end_timestamp) return "expired";
        return "active";
    }
    return item.status;
}

function applyLiveHistoryStatus(items) {
    const now = Date.now();
    return items.map((item) => ({
        ...item,
        status: resolveHistoryStatus(item, now),
    }));
}

function historyStatusSignature(items) {
    return items.map((i) => `${i.id_generate}:${i.status}`).join("|");
}

function tickHistoryTableStatus() {
    if (!qrHistoryItemsCache.length) return;
    const updated = applyLiveHistoryStatus(qrHistoryItemsCache);
    const sig = historyStatusSignature(updated);
    if (sig === lastHistoryStatusKey) return;
    lastHistoryStatusKey = sig;
    qrHistoryById = Object.fromEntries(
        updated.map((i) => [String(i.id_generate), i]),
    );
    renderQrHistory(updated);
}

function startHistoryStatusTicker() {
    if (historyStatusTimer) clearInterval(historyStatusTimer);
    historyStatusTimer = setInterval(tickHistoryTableStatus, 1000);
}

// Set tanggal default = hari ini
const today = new Date().toISOString().split("T")[0];
document.getElementById("validDate").value = today;
wireTime24Inputs();


function setQRType(type) {
    currentQRType = type;
    document.getElementById("staticBtn").classList.remove("active");
    document.getElementById("dynamicBtn").classList.remove("active");
    if (type === "static")
        document.getElementById("staticBtn").classList.add("active");
    else document.getElementById("dynamicBtn").classList.add("active");
    clearTimersAndReset();
}

function clearTimersAndReset() {
    if (dynamicInterval) {
        clearInterval(dynamicInterval);
        dynamicInterval = null;
    }
    if (countdownInterval) {
        clearInterval(countdownInterval);
        countdownInterval = null;
    }
    // reset visual
}

function clearQR() {
    if (dynamicInterval) clearInterval(dynamicInterval);
    if (countdownInterval) clearInterval(countdownInterval);
    dynamicInterval = null;
    countdownInterval = null;
    document.getElementById("qrcode").innerHTML =
        '<div style="padding:40px;color:#94a3b8;text-align:center"><i class="fas fa-qrcode" style="font-size:64px;margin-bottom:10px;display:block"></i>Belum ada QR<br>Silakan generate</div>';
    document.getElementById("qrStatus").innerHTML = "";
    document.getElementById("qrDetail").innerHTML = "";
    document.getElementById("timerDisplay").innerHTML = "";
    document.getElementById("scheduleDisplay").innerHTML = "";
    currentQRCode = null;
    currentExpiryTimestamp = null;
    currentStartTimestamp = null;
    showAlert("QR dihapus", "success");
}

// Generate QR utama (global, tanpa user)
function generateQR() {
    console.log('=== GENERATE QR START ===');

    try {
        const type = currentQRType;
        const validDate = document.getElementById('validDate').value;
        const startTime = document.getElementById('startTime').value;
        const endTime = document.getElementById('endTime').value;
        const note = document.getElementById('sessionNote').value;
        const latitude = document.getElementById('latitude').value;
        const longitude = document.getElementById('longitude').value;
        const radiusMeter = document.getElementById('radiusMeter').value;

        console.log('Form elements found:', {
            validDateEl: !!document.getElementById('validDate'),
            startTimeEl: !!document.getElementById('startTime'),
            endTimeEl: !!document.getElementById('endTime'),
            noteEl: !!document.getElementById('sessionNote'),
            latitudeEl: !!document.getElementById('latitude'),
            longitudeEl: !!document.getElementById('longitude'),
            radiusMeterEl: !!document.getElementById('radiusMeter')
        });

        console.log('Form values:', {
            type, validDate, startTime, endTime, note, latitude, longitude, radiusMeter
        });

        if (!validDate || !startTime || !endTime || !latitude || !longitude || !radiusMeter) {
            console.error('Missing fields:', {validDate, startTime, endTime, latitude, longitude, radiusMeter});
            alert('Semua field harus diisi: tanggal, jam, lokasi (latitude/longitude), dan radius!');
            return;
        }

    // Parse latitude and longitude properly
    const latValue = parseFloat(latitude.toString().replace(',', '.'));
    const lngValue = parseFloat(longitude.toString().replace(',', '.'));

    const data = {
        nama: note || 'QR Code ' + new Date().toISOString(),
        tanggal: validDate,
        start_time: startTime,
        end_time: endTime,
        type: type,
        latitude: latValue,
        longitude: lngValue,
        radius_meter: parseInt(radiusMeter)
    };

    console.log('Data to send:', data);

    document.getElementById('startTime').value = startTime;
    document.getElementById('endTime').value = endTime;

    // Buat timestamp mulai & selesai (berdasarkan tanggal + jam)
    const startDateTime = new Date(`${validDate}T${startTime}:00`);
    const endDateTime = new Date(`${validDate}T${endTime}:00`);

    if (isNaN(startDateTime.getTime()) || isNaN(endDateTime.getTime())) {
        showAlert("Format tanggal/jam tidak valid", "error");
        return;
    }

    if (startDateTime >= endDateTime) {
        showAlert("Jam mulai harus lebih awal dari jam selesai!", "error");
        return;
    }

    const now = new Date();
    const isCurrentlyActive = now >= startDateTime && now <= endDateTime;

    currentStartTimestamp = startDateTime.getTime();
    currentExpiryTimestamp = endDateTime.getTime();

    // Simpan data session
    const qrSession = {
        nama: note || 'QR Code ' + new Date().toISOString(),
        tanggal: validDate,
        start_time: startTime,
        end_time: endTime,
        type: currentQRType,
        latitude: latValue,
        longitude: lngValue,
        radius_meter: parseInt(radiusMeter)
    };

    // Tampilkan informasi jadwal
    document.getElementById("scheduleDisplay").innerHTML = `
            <i class="fas fa-calendar-day"></i> ${validDate} &nbsp;|&nbsp;
            <i class="fas fa-clock"></i> ${startTime} - ${endTime}
            ${sessionNote ? `<br><i class="fas fa-pen"></i> ${escapeHtml(sessionNote)}` : ""}
            <br><span class="info-badge" style="margin-top:6px;"><i class="fas ${isCurrentlyActive ? "fa-check-circle" : "fa-hourglass-half"}"></i> ${isCurrentlyActive ? "Saat ini AKTIF dalam jadwal" : "Saat ini BELUM/SELESAI jadwal"}</span>
        `;

    if (currentQRType === "static") {
        generateStaticQRForSchedule(qrSession, startDateTime, endDateTime);
    } else {
        generateDynamicQRForSchedule(qrSession, startDateTime, endDateTime);
    }

    console.log('Sending to backend:', qrSession);
    saveQRToBackend(qrSession);

    } catch (error) {
        console.error('Error in generateQR:', error);
        alert('Terjadi error: ' + error.message);
    }
}


function saveQRToBackend(session) {
    const token = document.querySelector('meta[name="csrf-token"]')?.content;
    if (!token) {
        console.warn("CSRF token tidak ada (meta csrf-token)");
        return;
    }
    console.log('Making request to: /admin/generate-qr-code');
    console.log('Request body:', JSON.stringify(session));

    fetch("/admin/generate-qr-code", {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': token,
            Accept: "application/json",
        },
        body: JSON.stringify(session),
    })
        .then(async (res) => {
            console.log('Response status:', res.status);
            console.log('Response ok:', res.ok);

            const data = await res.json().catch(() => {
                console.error('Failed to parse JSON response');
                return {};
            });

            console.log('Response data:', data);

            if (!res.ok) {
                const msg =
                    data.message ||
                    (data.errors && JSON.stringify(data.errors)) ||
                    `HTTP ${res.status}`;
                console.error("Simpan QR gagal:", res.status, data);
                showAlert(
                    "Gagal simpan QR ke server: " + msg,
                    "error",
                );
                return null;
            }
            return data;
        })
        .then((res) => {
            if (!res) return;
            console.log("QR tersimpan ke database", res);

            // Tampilkan QR code jika response sukses
            if (res.success && res.qr_image) {
                displayQRCode(res.qr_image, res.qr_data);
            }

            loadQrHistory();
        })
        .catch((err) => {
            console.error("Gagal simpan QR", err);
            showAlert("Gagal simpan QR (jaringan/kesalahan tidak diketahui).", "error");
        });
}

function loadLatestQR() {
    fetch("/admin/latest-qr")
        .then((res) => res.json())
        .then((session) => {
            console.log("DATA DARI DB:", session);

            if (!session || !session.valid_date) {
                console.warn("Tidak ada data QR di database");
                return;
            }

            const fixedSession = sessionRowToFixed(session);

            document.getElementById("validDate").value = fixedSession.validDate;
            document.getElementById("startTime").value = fixedSession.startTime;
            document.getElementById("endTime").value = fixedSession.endTime;
            document.getElementById("sessionNote").value = fixedSession.note;

            setQRType(fixedSession.type);

            if (fixedSession.type === "static") {
                generateStaticQRForSchedule(
                    fixedSession,
                    new Date(fixedSession.startTimestamp),
                    new Date(fixedSession.endTimestamp),
                );
            } else {
                generateDynamicQRForSchedule(
                    fixedSession,
                    new Date(fixedSession.startTimestamp),
                    new Date(fixedSession.endTimestamp),
                );
            }

            showAlert("QR berhasil dimuat setelah refresh", "success");
        })
        .catch((err) => {
            console.error("Gagal load QR:", err);
        });
}

function loadQrHistory() {
    fetch("/admin/qr-history")
        .then((r) => r.json())
        .then((data) => {
            const items = data.items || [];
            qrHistoryItemsCache = items;
            const updated = applyLiveHistoryStatus(items);
            lastHistoryStatusKey = historyStatusSignature(updated);
            qrHistoryById = Object.fromEntries(
                updated.map((i) => [String(i.id_generate), i]),
            );
            renderQrHistory(updated);
        })
        .catch((err) => {
            console.error("Gagal muat riwayat QR:", err);
            qrHistoryItemsCache = [];
            lastHistoryStatusKey = "";
            renderQrHistory([]);
        });
}

function renderHistoryRowHtml(item, index) {
    const id = String(item.id_generate);
    const typeClass =
        item.type === "dynamic"
            ? "qr-history-type qr-history-type--dynamic"
            : "qr-history-type";
    const note = item.note ? escapeHtml(item.note) : "—";
    return `<tr>
        <td>${index + 1}</td>
        <td><strong>${escapeHtml(item.valid_date)}</strong></td>
        <td class="qr-history-table-mono">${escapeHtml(item.start_time)} – ${escapeHtml(item.end_time)}</td>
        <td class="qr-history-td-qr"><div class="qr-history-mini-qr" id="history-qr-${id}"></div></td>
        <td><span class="${typeClass}">${typeLabel(item.type)}</span></td>
        <td><span class="qr-status-pill qr-status-pill--${item.status}">${statusLabel(item.status)}</span></td>
        <td class="qr-history-table-note">${note}</td>
        <td class="qr-history-td-action">
            <div class="qr-history-actions">
                <button type="button" class="btn btn-secondary qr-history-load" onclick="applyHistoryItem('${id}')">
                    <i class="fas fa-file-import"></i> Muat
                </button>
                <button type="button" class="btn btn-danger-outline qr-history-delete" onclick="deleteQrHistory('${id}')">
                    <i class="fas fa-trash-alt"></i> Hapus
                </button>
            </div>
        </td>
    </tr>`;
}

function renderQrHistory(items) {
    const upcoming = items.filter((i) => i.status === "upcoming");
    const active = items.filter((i) => i.status === "active");
    const expired = items.filter((i) => i.status === "expired");

    document.getElementById("historyCountUpcoming").textContent = String(
        upcoming.length,
    );
    document.getElementById("historyCountActive").textContent = String(
        active.length,
    );
    document.getElementById("historyCountExpired").textContent = String(
        expired.length,
    );

    const tbody = document.getElementById("historyTableBody");
    if (!items.length) {
        tbody.innerHTML =
            '<tr><td colspan="8" class="qr-history-table-empty">Belum ada riwayat QR.</td></tr>';
        return;
    }
    tbody.innerHTML = items
        .map((row, i) => renderHistoryRowHtml(row, i))
        .join("");
    renderHistoryMiniQrs(items);
}

function deleteQrHistory(id) {
    if (!confirm("Hapus riwayat QR ini dari database? Tindakan tidak bisa dibatalkan.")) {
        return;
    }
    const token = document.querySelector('meta[name="csrf-token"]')?.content;
    if (!token) {
        showAlert("CSRF token tidak ada.", "error");
        return;
    }
    fetch("/admin/qr-history/" + encodeURIComponent(id), {
        method: "DELETE",
        headers: {
            "X-CSRF-TOKEN": token,
            Accept: "application/json",
        },
    })
        .then(async (res) => {
            const data = await res.json().catch(() => ({}));
            if (!res.ok) {
                const msg =
                    data.message ||
                    (data.errors && JSON.stringify(data.errors)) ||
                    "HTTP " + res.status;
                showAlert("Gagal hapus: " + msg, "error");
                return null;
            }
            return data;
        })
        .then((data) => {
            if (!data) return;
            delete qrHistoryById[id];
            showAlert("Riwayat QR berhasil dihapus.", "success");
            loadQrHistory();
            loadLatestQR();
        })
        .catch((err) => {
            console.error("Gagal hapus QR:", err);
            showAlert("Gagal hapus (jaringan atau server).", "error");
        });
}

function utf8ToB64QrPayload(obj) {
    return btoa(unescape(encodeURIComponent(JSON.stringify(obj))));
}

function buildStaticQrDataString(session) {
    return utf8ToB64QrPayload({
        t: "ss",
        d: session.validDate,
        s: session.startTime,
        e: session.endTime,
        st: session.startTimestamp,
        et: session.endTimestamp,
        n: session.note,
    });
}

function buildDynamicQrDataString(session) {
    const secretKey =
        "worky_schedule_" +
        session.startTimestamp +
        "_" +
        session.endTimestamp;
    const timeStep = 30;
    const epoch = Math.floor(Date.now() / 1000);
    const counter = Math.floor(epoch / timeStep);
    let hash = 0;
    const str = secretKey + counter;
    for (let i = 0; i < str.length; i++) {
        hash = (hash << 5) - hash + str.charCodeAt(i);
        hash |= 0;
    }
    const otp = (Math.abs(hash) % 1000000).toString().padStart(6, "0");
    const now = Date.now();
    return utf8ToB64QrPayload({
        type: "dynamic_schedule",
        validDate: session.validDate,
        startTime: session.startTime,
        endTime: session.endTime,
        startTimestamp: session.startTimestamp,
        endTimestamp: session.endTimestamp,
        otp,
        timestamp: now,
        note: session.note,
        isExpired: now > session.endTimestamp,
    });
}

function renderHistoryMiniQrs(items) {
    if (!items.length || typeof QRCode === "undefined") return;
    items.forEach((item) => {
        const wrap = document.getElementById("history-qr-" + item.id_generate);
        if (!wrap) return;
        wrap.innerHTML = "";
        const session = sessionRowToFixed(item);
        let dataStr;
        try {
            dataStr =
                item.type === "dynamic"
                    ? buildDynamicQrDataString(session)
                    : buildStaticQrDataString(session);
        } catch (e) {
            wrap.innerHTML = '<span class="qr-thumb-fail">—</span>';
            return;
        }
        try {
            new QRCode(wrap, {
                text: dataStr,
                width: 72,
                height: 72,
                correctLevel: QRCode.CorrectLevel.L,
                colorDark: "#1e293b",
                colorLight: "#ffffff",
            });
        } catch (e) {
            wrap.innerHTML = '<span class="qr-thumb-fail">—</span>';
        }
    });
}

function applyHistoryItem(id) {
    const row = qrHistoryById[id];
    if (!row) return;
    const fixedSession = sessionRowToFixed(row);
    document.getElementById("validDate").value = fixedSession.validDate;
    document.getElementById("startTime").value = fixedSession.startTime;
    document.getElementById("endTime").value = fixedSession.endTime;
    document.getElementById("sessionNote").value = fixedSession.note;
    setQRType(fixedSession.type);

    const now = Date.now();
    const isCurrentlyActive =
        now >= fixedSession.startTimestamp &&
        now <= fixedSession.endTimestamp;
    const sessionNote = fixedSession.note;
    document.getElementById("scheduleDisplay").innerHTML = `
            <i class="fas fa-calendar-day"></i> ${fixedSession.validDate} &nbsp;|&nbsp;
            <i class="fas fa-clock"></i> ${fixedSession.startTime} - ${fixedSession.endTime}
            ${sessionNote ? `<br><i class="fas fa-pen"></i> ${escapeHtml(sessionNote)}` : ""}
            <br><span class="info-badge" style="margin-top:6px;"><i class="fas ${isCurrentlyActive ? "fa-check-circle" : "fa-hourglass-half"}"></i> ${isCurrentlyActive ? "Saat ini AKTIF dalam jadwal" : "Saat ini BELUM/SELESAI jadwal"}</span>
        `;

    if (fixedSession.type === "static") {
        generateStaticQRForSchedule(
            fixedSession,
            new Date(fixedSession.startTimestamp),
            new Date(fixedSession.endTimestamp),
        );
    } else {
        generateDynamicQRForSchedule(
            fixedSession,
            new Date(fixedSession.startTimestamp),
            new Date(fixedSession.endTimestamp),
        );
    }
}

// QR STATIS dengan validasi jadwal
function generateStaticQRForSchedule(session, startDateTime, endDateTime) {
    const qrData = buildStaticQrDataString(session);

    renderQRCode(qrData);
    updateStatusInfo("static", session.startTimestamp, session.endTimestamp);
    startCountdownBasedOnSchedule(
        session.startTimestamp,
        session.endTimestamp,
    );

    const statusNow =
        Date.now() >= session.startTimestamp &&
        Date.now() <= session.endTimestamp;
    showAlert(
        `QR Statis dengan jadwal ${session.startTime} - ${session.endTime} berhasil dibuat. ${statusNow ? "Saat ini AKTIF" : "Menunggu jadwal aktif"}`,
        "success",
    );
}

// QR DINAMIS (TOTP 30 detik) + jadwal
function generateDynamicQRForSchedule(session, startDateTime, endDateTime) {
    const renderDynamic = () => {
        if (Date.now() > session.endTimestamp) {
            // QR expired karena jadwal habis
            document.getElementById("qrcode").innerHTML =
                '<div style="padding:40px;text-align:center"><i class="fas fa-ban" style="font-size:48px;color:#ef4444"></i><p>Jadwal QR telah berakhir</p></div>';
            if (dynamicInterval) clearInterval(dynamicInterval);
            document.getElementById("timerDisplay").innerHTML =
                '<span class="qr-expiry"><i class="fas fa-hourglass-end"></i> Sesi Absensi Ditutup</span>';
            return;
        }
        const qrData = buildDynamicQrDataString(session);
        renderQRCode(qrData);
        updateStatusInfo(
            "dynamic",
            session.startTimestamp,
            session.endTimestamp,
        );
    };

    // Render pertama
    renderDynamic();
    startCountdownBasedOnSchedule(
        session.startTimestamp,
        session.endTimestamp,
    );

    // Timer regenerasi setiap 30 detik (selama dalam jadwal)
    if (dynamicInterval) clearInterval(dynamicInterval);
    dynamicInterval = setInterval(() => {
        if (Date.now() > session.endTimestamp) {
            clearInterval(dynamicInterval);
            dynamicInterval = null;
            document.getElementById("qrcode").innerHTML =
                '<div style="padding:40px;text-align:center"><i class="fas fa-hourglass-end" style="font-size:48px;color:#ef4444"></i><p>QR Dinamis Expired</p></div>';
            showAlert("Jadwal QR telah berakhir", "warning");
            return;
        }
        renderDynamic();
    }, 30000);

    const nowStatus =
        Date.now() >= session.startTimestamp &&
        Date.now() <= session.endTimestamp;
    showAlert(
        `QR Dinamis aktif ${session.startTime} - ${session.endTime}. ${nowStatus ? "Sekarang aktif & berubah tiap 30dt" : "Menunggu jadwal"}`,
        "success",
    );
}

// Render QR menggunakan QRCode.js
function renderQRCode(data) {
    const qrDiv = document.getElementById("qrcode");
    qrDiv.innerHTML = "";
    try {
        currentQRCode = new QRCode(qrDiv, {
            text: data,
            width: 300,
            height: 300,
            colorDark: "#1e293b",
            colorLight: "#ffffff",
            correctLevel: QRCode.CorrectLevel.M,
        });
    } catch (e) {
        qrDiv.innerHTML = '<p style="color:red">Gagal generate QR</p>';
    }
}

function updateStatusInfo(type, startTs, endTs) {
    const now = Date.now();
    const isActive = now >= startTs && now <= endTs;
    const statusDiv = document.getElementById("qrStatus");
    const detailDiv = document.getElementById("qrDetail");
    const typeLabel =
        type === "static" ? "STATIS (Tetap)" : "DINAMIS (TOTP 30dt)";
    const statusHtml = `
            <span class="info-badge" style="background:${isActive ? "#d1fae5" : "#fee2e2"}">
                <i class="fas ${isActive ? "fa-check-circle" : "fa-clock"}"></i>
                ${isActive ? "QR AKTIF dalam jadwal" : "QR tidak dalam jadwal aktif"}
            </span>
            <span class="info-badge" style="margin-left:6px"><i class="fas fa-qrcode"></i> Mode: ${typeLabel}</span>
        `;
    statusDiv.innerHTML = statusHtml;
    const startStr = new Date(startTs).toLocaleTimeString("id-ID");
    const endStr = new Date(endTs).toLocaleTimeString("id-ID");
    detailDiv.innerHTML = `<p><i class="fas fa-hourglass-half"></i> Jadwal: ${startStr} - ${endStr}</p>`;
}

// Countdown menuju akhir jadwal (hanya tampil hitungan saat sudah dalam jadwal aktif)
function startCountdownBasedOnSchedule(startTimestamp, endTimestamp) {
    if (countdownInterval) clearInterval(countdownInterval);

    const tick = () => {
        const now = Date.now();
        const timerDiv = document.getElementById("timerDisplay");

        if (now < startTimestamp) {
            timerDiv.innerHTML =
                '<div style="background:#f8fafc;padding:8px 16px;border-radius:40px;color:#64748b"><i class="fas fa-hourglass-start"></i> Sisa jadwal: <span style="font-weight:700">—</span></div>';
            return;
        }

        const remaining = endTimestamp - now;
        if (remaining <= 0) {
            timerDiv.innerHTML =
                '<span class="qr-expiry"><i class="fas fa-ban"></i> Waktu absensi telah berakhir</span>';
            clearInterval(countdownInterval);
            countdownInterval = null;
            if (dynamicInterval) clearInterval(dynamicInterval);
            if (
                document.getElementById("qrcode").innerHTML.includes("qrcode")
            ) {
                document.getElementById("qrcode").innerHTML =
                    '<div style="padding:40px;text-align:center"><i class="fas fa-hourglass-end" style="font-size:48px;color:#ef4444"></i><p>QR Expired</p></div>';
            }
            return;
        }
        const hours = Math.floor(remaining / 3600000);
        const minutes = Math.floor((remaining % 3600000) / 60000);
        const seconds = Math.floor((remaining % 60000) / 1000);
        if (hours > 0) {
            timerDiv.innerHTML = `<div style="background:#f1f5f9;padding:8px 16px;border-radius:40px"><i class="fas fa-hourglass-half"></i> Sisa jadwal: ${hours}j ${minutes}m ${seconds}d</div>`;
        } else {
            timerDiv.innerHTML = `<div style="background:#f1f5f9;padding:8px 16px;border-radius:40px"><i class="fas fa-hourglass-half"></i> Sisa jadwal: <span class="countdown-timer">${minutes.toString().padStart(2, "0")}:${seconds.toString().padStart(2, "0")}</span></div>`;
        }
    };

    tick();
    countdownInterval = setInterval(tick, 1000);
}

async function downloadQR() {
    const container = document.getElementById("qrcode");
    const canvas = container.querySelector("canvas");
    if (!canvas) {
        showAlert("Tidak ada QR untuk diunduh", "error");
        return;
    }
    try {
        const link = document.createElement("a");
        link.download = `qr_absensi_${new Date().toISOString().slice(0, 19).replace(/:/g, "-")}.png`;
        link.href = canvas.toDataURL("image/png");
        link.click();
        showAlert("QR Code berhasil diunduh", "success");
    } catch (e) {
        showAlert("Gagal unduh QR", "error");
    }
}

function testInputs() {
    console.log('=== Testing Input Values ===');

    const latitude = document.getElementById('latitude');
    const longitude = document.getElementById('longitude');
    const radiusMeter = document.getElementById('radiusMeter');

    console.log('Latitude element:', latitude);
    console.log('Latitude value:', latitude.value);
    console.log('Latitude type:', latitude.type);
    console.log('Latitude disabled:', latitude.disabled);
    console.log('Latitude readonly:', latitude.readOnly);

    console.log('Longitude element:', longitude);
    console.log('Longitude value:', longitude.value);
    console.log('Longitude type:', longitude.type);
    console.log('Longitude disabled:', longitude.disabled);
    console.log('Longitude readonly:', longitude.readOnly);

    console.log('Radius element:', radiusMeter);
    console.log('Radius value:', radiusMeter.value);
    console.log('Radius type:', radiusMeter.type);
    console.log('Radius disabled:', radiusMeter.disabled);
    console.log('Radius readonly:', radiusMeter.readOnly);

    alert('Check console for input values debug info');
}

function displayQRCode(qrImage, qrData) {
    const qrContainer = document.getElementById('qrcode');

    // Check if it's SVG or base64 image
    if (qrImage.startsWith('<svg')) {
        // It's SVG - display directly
        qrContainer.innerHTML = qrImage;
    } else {
        // It's base64 image
        qrContainer.innerHTML = `<img src="${qrImage}" alt="QR Code" style="max-width: 100%; height: auto;">`;
    }

    // Update status
    document.getElementById('qrStatus').innerHTML = '<span style="color: green;">✅ QR Code Generated</span>';
    document.getElementById('qrDetail').innerHTML = `<small>Token: ${qrData ? qrData.substring(0, 50) + '...' : 'N/A'}</small>`;

    showAlert("QR Code berhasil di-generate!", "success");
}

function showAlert(message, type) {
    const div = document.createElement("div");
    div.className = `alert alert-${type}`;
    div.innerHTML = `<i class="fas ${type === "success" ? "fa-check-circle" : "fa-exclamation-circle"}"></i> ${message}`;
    document.body.appendChild(div);
    setTimeout(() => div.remove(), 3000);
}

function escapeHtml(str) {
    if (!str) return "";
    return str.replace(/[&<>]/g, function (m) {
        if (m === "&") return "&amp;";
        if (m === "<") return "&lt;";
        if (m === ">") return "&gt;";
        return m;
    });
}

// init
// setQRType("static");
// window.onload = function () {
//     loadLatestQR();
// };

document.addEventListener("DOMContentLoaded", function () {
    console.log("HALAMAN KELOAD");

    setQRType("static"); // tetap boleh

    loadLatestQR();
    loadQrHistory();
    startHistoryStatusTicker();

    document.addEventListener("visibilitychange", function () {
        if (document.visibilityState === "visible") {
            tickHistoryTableStatus();
        }
    });
});
