// ======================= Laporan Absensi (HRD) =======================
// Data kehadiran dikirim dari server lewat window.kehadiranData (di-set
// via inline script kecil di resources/views/HRD/laporan-absensi.blade.php,
// karena file .js murni ini tidak bisa membaca variabel Blade/PHP langsung).

// Catatan penting: menyetujui pengajuan izin/sakit di sini HANYA mengubah
// status persetujuan (approval_status). Hari izin/sakit TIDAK pernah
// dihitung sebagai "hadir", sehingga karyawan/magang tetap tidak
// menerima gaji pada hari tersebut walaupun pengajuannya disetujui.
// Pagination: tabel ditampilkan 10 data per halaman. Ini murni logika
// tampilan di sisi browser (client-side) — TIDAK mengubah data yang
// dikirim ke export Excel/PDF, karena export tetap memakai endpoint
// server terpisah (lihat exportExcel/exportPDF) yang menghasilkan
// seluruh data sesuai filter tanggal/status, bukan hanya 1 halaman.
let currentFilteredData = [];
let currentPage = 1;
const PAGE_SIZE = 10;

function prosesIzin(id, aksi) {
    const label = aksi === 'approve' ? 'menyetujui' : 'menolak';
    if (!confirm(`Yakin ingin ${label} pengajuan ini?`)) return;

    fetch(`/admin/kehadiran/${id}/${aksi}-izin`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
        }
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert(data.message || 'Terjadi kesalahan.');
        }
    })
    .catch(() => alert('Gagal memproses pengajuan. Coba lagi.'));
}

// Fungsi untuk menghitung statistik
function updateStats() {
    // Data kehadiran dari server (lihat window.kehadiranData)
    const attendanceData = window.kehadiranData || [];

    // Hitung statistik
    const hadir = attendanceData.filter(r => r.status === 'hadir').length;
    const terlambat = attendanceData.filter(r => r.status === 'terlambat').length;
    // "Tidak Hadir" = status alpha, ATAU izin/sakit yang ditolak HRD
    // (pengajuannya tidak disetujui sehingga dianggap tidak hadir/alpha)
    const tidakHadir = attendanceData.filter(r =>
        r.status === 'alpha' ||
        ((r.status === 'izin' || r.status === 'sakit') && r.approval_status === 'rejected')
    ).length;
    const pending = attendanceData.filter(r => (r.status === 'izin' || r.status === 'sakit') && (!r.approval_status || r.approval_status === 'pending')).length;
    // Izin & Sakit yang SUDAH disetujui HRD saja
    const izin = attendanceData.filter(r => r.status === 'izin' && r.approval_status === 'approved').length;
    const sakit = attendanceData.filter(r => r.status === 'sakit' && r.approval_status === 'approved').length;

    // Update DOM
    document.getElementById('totalHadir').textContent = hadir;
    document.getElementById('totalTerlambat').textContent = terlambat;
    document.getElementById('totalTidakHadir').textContent = tidakHadir;
    document.getElementById('totalPending').textContent = pending;
    document.getElementById('totalIzin').textContent = izin;
    document.getElementById('totalSakit').textContent = sakit;
}

// Fungsi untuk filter berdasarkan periode
function filterByPeriod() {
    const period = document.getElementById('filterPeriod').value;
    const date = document.getElementById('filterDate').value;
    const status = document.getElementById('filterStatus').value;
    const search = document.getElementById('searchAttendance').value.toLowerCase();

    // Data kehadiran dari server
    const attendanceData = window.kehadiranData || [];

    let filtered = [...attendanceData];

    // Filter berdasarkan periode
    if (period !== 'all' && date) {
        const filterDate = new Date(date);

        filtered = filtered.filter(record => {
            const recordDate = new Date(record.tanggal);

            switch(period) {
                case 'daily':
                    return recordDate.toDateString() === filterDate.toDateString();
                case 'weekly':
                    const weekStart = new Date(filterDate);
                    weekStart.setDate(filterDate.getDate() - filterDate.getDay());
                    weekStart.setHours(0, 0, 0, 0);
                    const weekEnd = new Date(weekStart);
                    weekEnd.setDate(weekStart.getDate() + 6);
                    weekEnd.setHours(23, 59, 59, 999);
                    return recordDate >= weekStart && recordDate <= weekEnd;
                case 'monthly':
                    return recordDate.getMonth() === filterDate.getMonth() &&
                           recordDate.getFullYear() === filterDate.getFullYear();
                case 'yearly':
                    return recordDate.getFullYear() === filterDate.getFullYear();
                default:
                    return true;
            }
        });
    }

    // Filter berdasarkan status
    if (status !== 'all') {
        filtered = filtered.filter(r => r.status === status);
    }

    // Filter berdasarkan search
    if (search) {
        filtered = filtered.filter(r =>
            (r.username && r.username.toLowerCase().includes(search)) ||
            (r.nama_departemen && r.nama_departemen.toLowerCase().includes(search))
        );
    }

    // Simpan seluruh hasil filter, lalu tampilkan mulai dari halaman 1
    currentFilteredData = filtered;
    currentPage = 1;
    renderPage();
}

// Ambil potongan (slice) data sesuai halaman aktif, lalu render tabel + pagination
function renderPage() {
    const totalItems = currentFilteredData.length;
    const totalPages = Math.max(1, Math.ceil(totalItems / PAGE_SIZE));

    if (currentPage < 1) currentPage = 1;
    if (currentPage > totalPages) currentPage = totalPages;

    const startIdx = (currentPage - 1) * PAGE_SIZE;
    const pageData = currentFilteredData.slice(startIdx, startIdx + PAGE_SIZE);

    renderFilteredData(pageData);
    renderPagination(totalItems, totalPages);
}

// Dipanggil saat tombol nomor halaman / prev / next diklik
function goToPage(page) {
    currentPage = page;
    renderPage();
}

// Render tombol-tombol pagination di bawah tabel
function renderPagination(totalItems, totalPages) {
    const wrapper = document.getElementById('paginationWrapper');
    if (!wrapper) return;

    if (totalItems === 0) {
        wrapper.innerHTML = '';
        return;
    }

    const startItem = (currentPage - 1) * PAGE_SIZE + 1;
    const endItem = Math.min(currentPage * PAGE_SIZE, totalItems);

    let html = `<div class="pagination-info">Menampilkan ${startItem}-${endItem} dari ${totalItems} data</div>`;
    html += '<div class="pagination-buttons">';

    html += `<button type="button" class="btn-sm btn-secondary-sm" ${currentPage === 1 ? 'disabled' : ''} onclick="goToPage(${currentPage - 1})"><i class="fas fa-chevron-left"></i></button>`;

    // Batasi jumlah tombol nomor halaman yang tampil sekaligus
    const maxButtons = 5;
    let startPage = Math.max(1, currentPage - Math.floor(maxButtons / 2));
    let endPage = Math.min(totalPages, startPage + maxButtons - 1);
    startPage = Math.max(1, endPage - maxButtons + 1);

    if (startPage > 1) {
        html += `<button type="button" class="btn-sm btn-secondary-sm" onclick="goToPage(1)">1</button>`;
        if (startPage > 2) html += '<span class="pagination-ellipsis">...</span>';
    }

    for (let p = startPage; p <= endPage; p++) {
        html += `<button type="button" class="btn-sm ${p === currentPage ? 'btn-primary-sm' : 'btn-secondary-sm'}" onclick="goToPage(${p})">${p}</button>`;
    }

    if (endPage < totalPages) {
        if (endPage < totalPages - 1) html += '<span class="pagination-ellipsis">...</span>';
        html += `<button type="button" class="btn-sm btn-secondary-sm" onclick="goToPage(${totalPages})">${totalPages}</button>`;
    }

    html += `<button type="button" class="btn-sm btn-secondary-sm" ${currentPage === totalPages ? 'disabled' : ''} onclick="goToPage(${currentPage + 1})"><i class="fas fa-chevron-right"></i></button>`;

    html += '</div>';
    wrapper.innerHTML = html;
}

// Fungsi untuk render baris tabel dari data yang sudah dipotong per halaman
function renderFilteredData(data) {
    const tbody = document.getElementById('attendanceTableBody');

    if (data.length === 0) {
        tbody.innerHTML = '<tr><td colspan="9" style="text-align:center; padding:40px">Tidak ada data kehadiran</td></tr>';
    } else {
        tbody.innerHTML = data.map(rec => `
            <tr id="kehadiran-row-${rec.id}">
                <td>${rec.username || '-'}</td>
                <td>${rec.nama_departemen || '-'}</td>
                <td>${rec.tanggal ? new Date(rec.tanggal).toLocaleDateString('en-US') : '-'}</td>
                <td>${rec.shift || '-'}</td>
                <td>${rec.waktu_masuk ? String(rec.waktu_masuk).slice(0,5) : '<span style="color:#9ca3af">Belum scan</span>'}</td>
                <td id="status-${rec.id}">${getStatusBadge(rec.status, rec.approval_status)}</td>
                <td>${rec.alasan || rec.ket || '-'}</td>
                <td>${rec.file_bukti ? '<a href="/storage/' + rec.file_bukti + '" target="_blank"><i class="fas fa-file"></i> Lihat</a>' : '-'}</td>
                <td id="aksi-${rec.id}">${getAksiButtons(rec)}</td>
            </tr>
        `).join('');
    }

    // Update statistik (selalu dihitung dari SELURUH data, bukan per halaman)
    updateStats();
}

// Fungsi untuk status badge (termasuk status persetujuan izin/sakit)
function getStatusBadge(status, approvalStatus) {
    if (status === 'hadir') return '<span class="badge badge-hadir"><i class="fas fa-check-circle"></i> Hadir</span>';
    if (status === 'terlambat') return '<span class="badge badge-terlambat"><i class="fas fa-clock"></i> Terlambat</span>';
    if (status === 'izin' || status === 'sakit') {
        if (approvalStatus === 'rejected') {
            return '<span class="badge badge-alpha"><i class="fas fa-times-circle"></i> Ditolak</span>';
        }
        const jenis = status === 'izin' ? 'badge-izin' : 'badge-sakit';
        const label = status.charAt(0).toUpperCase() + status.slice(1);
        let approvalBadge = '';
        if (approvalStatus !== 'approved') {
            approvalBadge = '<br><span class="badge badge-pending" style="margin-top:4px"><i class="fas fa-clock"></i> Menunggu</span>';
        }
        return `<span class="badge ${jenis}">${label}</span>${approvalBadge}`;
    }
    let badge = '<span class="badge badge-alpha"><i class="fas fa-times-circle"></i> Tidak Hadir</span>';
    if (approvalStatus === 'rejected') {
        badge += '<br><span style="font-size:11px;color:#991b1b">(Pengajuan izin ditolak)</span>';
    }
    return badge;
}

// Tombol Setujui/Tolak, hanya muncul untuk izin/sakit yang masih menunggu
function getAksiButtons(rec) {
    const isIzinSakit = rec.status === 'izin' || rec.status === 'sakit';
    const isPending = !rec.approval_status || rec.approval_status === 'pending';
    if (isIzinSakit && isPending) {
        return `<button class="btn-sm btn-success-sm" onclick="prosesIzin(${rec.id}, 'approve')"><i class="fas fa-check"></i> Setujui</button>
                <button class="btn-sm btn-danger-sm" onclick="prosesIzin(${rec.id}, 'reject')"><i class="fas fa-times"></i> Tolak</button>`;
    }
    return '-';
}

// Fungsi export Excel
// Hitung rentang start_date/end_date yang sama persis dengan logika filter
// periode di layar (lihat filterByPeriod), supaya hasil export sama dengan
// yang sedang ditampilkan di tabel.
function getExportDateRange() {
    const period = document.getElementById('filterPeriod').value;
    const date = document.getElementById('filterDate').value;

    if (period === 'all' || !date) {
        return { start: '', end: '' };
    }

    const d = new Date(date);
    const pad = n => String(n).padStart(2, '0');
    const toStr = dt => `${dt.getFullYear()}-${pad(dt.getMonth()+1)}-${pad(dt.getDate())}`;

    switch (period) {
        case 'daily':
            return { start: date, end: date };
        case 'weekly': {
            const start = new Date(d);
            start.setDate(d.getDate() - d.getDay());
            const end = new Date(start);
            end.setDate(start.getDate() + 6);
            return { start: toStr(start), end: toStr(end) };
        }
        case 'monthly': {
            const start = new Date(d.getFullYear(), d.getMonth(), 1);
            const end = new Date(d.getFullYear(), d.getMonth() + 1, 0);
            return { start: toStr(start), end: toStr(end) };
        }
        case 'yearly': {
            const start = new Date(d.getFullYear(), 0, 1);
            const end = new Date(d.getFullYear(), 11, 31);
            return { start: toStr(start), end: toStr(end) };
        }
        default:
            return { start: date, end: date };
    }
}

function exportExcel() {
    const status = document.getElementById('filterStatus').value;
    const { start, end } = getExportDateRange();

    let url = '/admin/laporan/export-excel?';
    if (start && end) url += 'start_date=' + start + '&end_date=' + end + '&';
    if (status !== 'all') url += 'status=' + status + '&';

    window.open(url, '_blank');
}

// Fungsi export PDF
function exportPDF() {
    const status = document.getElementById('filterStatus').value;
    const { start, end } = getExportDateRange();

    let url = '/admin/laporan/export-pdf?';
    if (start && end) url += 'start_date=' + start + '&end_date=' + end + '&';
    if (status !== 'all') url += 'status=' + status + '&';

    window.open(url, '_blank');
}

// Fungsi reset filter
function resetFilters() {
    document.getElementById('filterPeriod').value = 'all';
    document.getElementById('filterDate').value = '';
    document.getElementById('filterStatus').value = 'all';
    document.getElementById('searchAttendance').value = '';
    filterByPeriod();
}

// Event listeners
document.addEventListener('DOMContentLoaded', function() {
    // Aktifkan pagination sejak tampilan awal (tabel yang di-render Blade
    // diganti dengan render dari window.kehadiranData supaya konsisten
    // dengan tabel hasil filter/pencarian yang juga dipaginasi)
    filterByPeriod();

    // Tambahkan event listeners untuk filter
    document.getElementById('filterPeriod').addEventListener('change', filterByPeriod);
    document.getElementById('filterDate').addEventListener('change', filterByPeriod);
    document.getElementById('filterStatus').addEventListener('change', filterByPeriod);
    document.getElementById('searchAttendance').addEventListener('keyup', filterByPeriod);
});
