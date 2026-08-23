// ======================= INIT =======================
const currentUser = window.WORKY_USER;
const ROUTES = window.WORKY_ROUTES;
const CSRF = window.CSRF_TOKEN;

let overtimeRequests = [];

// Set default tanggal hari ini
const today = new Date().toISOString().split('T')[0];
document.getElementById('tanggal').value = today;

// ======================= FORCE 24 HOUR FORMAT =======================

// paksa format input time 24 jam
document.querySelectorAll('input[type="time"]').forEach(input => {
    input.setAttribute('lang', 'en-GB');
    input.setAttribute('step', '60'); // hanya jam & menit
});

// format jam HH:MM
function formatTime(time) {
    if (!time) return '-';
    return time.substring(0, 5);
}

// ======================= TIME PICKER 24 JAM =======================

flatpickr("#jamMulai", {
    enableTime: true,
    noCalendar: true,
    dateFormat: "H:i",
    time_24hr: true,
    minuteIncrement: 1
});

flatpickr("#jamSelesai", {
    enableTime: true,
    noCalendar: true,
    dateFormat: "H:i",
    time_24hr: true,
    minuteIncrement: 1
});

// ======================= API CALLS =======================

async function fetchOvertimeRequests() {
    try {
        const res = await fetch(ROUTES.lemburIndex, {
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': CSRF
            }
        });

        if (!res.ok) throw new Error('Gagal memuat data');

        const data = await res.json();

        // normalisasi data
        return data.map(item => ({
            ...item,
            jamMulai: item.jamMulai || item.jam_mulai,
            jamSelesai: item.jamSelesai || item.jam_selesai,
            alasan: item.alasan || item.ket,
            diajukanPada: item.diajukanPada || item.created_at,
        }));

    } catch (err) {
        console.error(err);
        showAlert('Gagal memuat riwayat lembur. Coba refresh halaman.', 'error');
        return [];
    }
}

async function storeOvertimeRequest(payload) {
    const res = await fetch(ROUTES.lemburStore, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': CSRF
        },
        body: JSON.stringify(payload)
    });

    const data = await res.json();

    if (!res.ok) {

        // Laravel validation error
        if (res.status === 422 && data.errors) {
            const messages = Object.values(data.errors)
                .flat()
                .join(' ');

            throw new Error(messages);
        }

        throw new Error(data.message || 'Terjadi kesalahan server');
    }

    return data;
}

// ======================= HELPERS =======================

function calculateDuration(startTime, endTime) {

    const start = new Date(`2000-01-01T${startTime}:00`);
    let end = new Date(`2000-01-01T${endTime}:00`);

    // jika lewat tengah malam
    if (end <= start) {
        end = new Date(end.getTime() + 24 * 60 * 60 * 1000);
    }

    return Math.round(
        ((end - start) / (1000 * 60 * 60)) * 10
    ) / 10;
}

function validateOvertime(tanggal, jamMulai, jamSelesai) {

    if (!tanggal || !jamMulai || !jamSelesai) {
        return {
            valid: false,
            message: 'Semua field wajib diisi!'
        };
    }

    if (jamMulai === jamSelesai) {
        return {
            valid: false,
            message: 'Jam mulai dan selesai tidak boleh sama!'
        };
    }

    const durasi = calculateDuration(jamMulai, jamSelesai);

    if (durasi <= 0) {
        return {
            valid: false,
            message: 'Durasi lembur tidak valid!'
        };
    }

    if (durasi > 12) {
        return {
            valid: false,
            message: 'Durasi lembur maksimal 12 jam per hari!'
        };
    }

    // cek duplikasi
    const existing = overtimeRequests.find(r =>
        r.tanggal === tanggal &&
        (r.status === 'pending' || r.status === 'disetujui')
    );

    if (existing) {

        const statusLabel =
            existing.status === 'pending'
                ? 'Menunggu Persetujuan'
                : 'Disetujui';

        return {
            valid: false,
            message:
                `Anda sudah memiliki pengajuan lembur pada ${tanggal} dengan status ${statusLabel}.`
        };
    }

    return { valid: true };
}

// ======================= FORM SUBMIT =======================

document
    .getElementById('overtimeForm')
    .addEventListener('submit', async function (e) {

        e.preventDefault();

        const tanggal = document.getElementById('tanggal').value;
        const jamMulai = document.getElementById('jamMulai').value;
        const jamSelesai = document.getElementById('jamSelesai').value;
        const alasan = document.getElementById('alasan').value.trim();

        if (!alasan) {
            showAlert('Alasan lembur harus diisi!', 'error');
            return;
        }

        const validation = validateOvertime(
            tanggal,
            jamMulai,
            jamSelesai
        );

        if (!validation.valid) {
            showAlert(validation.message, 'error');
            return;
        }

        const btnSubmit = document.getElementById('btnSubmit');

        btnSubmit.disabled = true;

        btnSubmit.innerHTML =
            '<i class="fas fa-spinner fa-spin"></i> Mengirim...';

        try {

            await storeOvertimeRequest({
                tanggal,
                user_id: currentUser.id,
                jam_mulai: jamMulai,
                jam_selesai: jamSelesai,
                ket: alasan
            });

            // reset form
            document.getElementById('jamMulai').value = '';
            document.getElementById('jamSelesai').value = '';
            document.getElementById('alasan').value = '';

            document.getElementById('durationPreview').style.display = 'none';

            showAlert(
                'Pengajuan lembur berhasil dikirim! Menunggu persetujuan admin.',
                'success'
            );

            // reload data
            overtimeRequests = await fetchOvertimeRequests();

            renderHistory();

        } catch (err) {

            showAlert(
                err.message || 'Gagal mengirim pengajuan.',
                'error'
            );

        } finally {

            btnSubmit.disabled = false;

            btnSubmit.innerHTML =
                '<i class="fas fa-paper-plane"></i> Ajukan Lembur';
        }
    });

// ======================= DURATION PREVIEW =======================

function updateDurationPreview() {

    const jamMulai = document.getElementById('jamMulai').value;
    const jamSelesai = document.getElementById('jamSelesai').value;

    const preview = document.getElementById('durationPreview');

    if (jamMulai && jamSelesai) {

        const durasi = calculateDuration(
            jamMulai,
            jamSelesai
        );

        if (durasi > 0) {

            document.getElementById('durationText').textContent =
                `${durasi} jam`;

            preview.style.display = 'block';

        } else {

            preview.style.display = 'none';
        }

    } else {

        preview.style.display = 'none';
    }
}

document
    .getElementById('jamMulai')
    .addEventListener('input', updateDurationPreview);

document
    .getElementById('jamSelesai')
    .addEventListener('input', updateDurationPreview);

// ======================= RENDER HISTORY =======================

function renderHistory() {

    const statusFilter =
        document.getElementById('filterStatusRiwayat').value;

    const searchTerm =
        document.getElementById('searchRiwayat')
            .value
            .toLowerCase();

    const historyList =
        document.getElementById('historyList');

    let filtered = [...overtimeRequests];

    // filter status
    if (statusFilter !== 'all') {

        filtered = filtered.filter(
            r => r.status === statusFilter
        );
    }

    // search alasan
    if (searchTerm) {

        filtered = filtered.filter(r =>
            r.alasan.toLowerCase().includes(searchTerm)
        );
    }

    // sort terbaru
    filtered.sort(
        (a, b) =>
            new Date(b.diajukanPada) -
            new Date(a.diajukanPada)
    );

    // kosong
    if (filtered.length === 0) {

        historyList.innerHTML = `
            <div class="empty-state">
                <i class="fas fa-clock"
                   style="font-size:48px;margin-bottom:16px;"></i>

                <p>Belum ada pengajuan lembur</p>

                <small>
                    Silakan ajukan lembur melalui form di samping
                </small>
            </div>
        `;

        return;
    }

    // render
    historyList.innerHTML = filtered.map(item => `

        <div class="history-item">

            <div class="history-header">

                <span class="history-date">
                    <i class="fas fa-calendar-alt"></i>
                    ${item.tanggal}
                </span>

                <span class="history-status ${getStatusClass(item.status)}">
                    ${getStatusText(item.status)}
                </span>

            </div>

            <div class="history-detail">

                <i class="fas fa-clock"></i>

                ${formatTime(item.jamMulai)}
                -
                ${formatTime(item.jamSelesai)}

                <span class="duration-badge">
                    ${item.durasi} jam
                </span>

            </div>

            <div class="history-reason">

                <i class="fas fa-comment"></i>

                ${item.alasan}

            </div>

            <div class="history-submitted">

                <i class="fas fa-paper-plane"></i>

                Diajukan:
                ${item.diajukanPada}

            </div>

        </div>

    `).join('');
}

// ======================= STATUS HELPERS =======================

function getStatusClass(status) {

    if (status === 'pending') {
        return 'status-pending';
    }

    if (status === 'disetujui') {
        return 'status-approved';
    }

    return 'status-rejected';
}

function getStatusText(status) {

    if (status === 'pending') {
        return '⏳ Menunggu Persetujuan';
    }

    if (status === 'disetujui') {
        return '✓ Disetujui';
    }

    return '✗ Ditolak';
}

// ======================= ALERT =======================

function showAlert(message, type) {

    const container =
        document.getElementById('alertContainer');

    const alertDiv =
        document.createElement('div');

    alertDiv.className = `alert alert-${type}`;

    const icons = {
        success: 'fa-check-circle',
        error: 'fa-exclamation-circle',
        info: 'fa-info-circle'
    };

    alertDiv.innerHTML = `
        <i class="fas ${icons[type] || icons.info}"></i>
        ${message}
    `;

    container.appendChild(alertDiv);

    setTimeout(() => {
        alertDiv.remove();
    }, 4000);
}

// ======================= FILTER EVENTS =======================

document
    .getElementById('filterStatusRiwayat')
    .addEventListener('change', renderHistory);

document
    .getElementById('searchRiwayat')
    .addEventListener('keyup', renderHistory);

// ======================= REFRESH BUTTON =======================

document
    .getElementById('btnRefresh')
    .addEventListener('click', async function() {
        const btn = this;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

        try {
            overtimeRequests = await fetchOvertimeRequests();
            renderHistory();
            showAlert('Data berhasil di-refresh', 'success');
        } catch (err) {
            showAlert('Gagal me-refresh data', 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-sync-alt"></i>';
        }
    });

// ======================= INITIAL LOAD =======================

(async function init() {

    overtimeRequests =
        await fetchOvertimeRequests();

    renderHistory();

})();