const shiftData = window.shiftData || [];

function formatTime(value) {
    if (!value) return '-';
    return String(value).slice(0, 5);
}

function getDurationLabel(jamMasuk, jamKeluar) {
    if (!jamMasuk || !jamKeluar) return '-';

    const [inH, inM] = jamMasuk.split(':').map(Number);
    const [outH, outM] = jamKeluar.split(':').map(Number);

    let start = inH * 60 + inM;
    let end = outH * 60 + outM;

    if (end <= start) {
        end += 24 * 60;
    }

    const totalMinutes = end - start;
    const hours = Math.floor(totalMinutes / 60);
    const minutes = totalMinutes % 60;

    return minutes > 0 ? `${hours} jam ${minutes} menit` : `${hours} jam`;
}

function getJamMasukCategory(jamMasuk) {
    const hour = parseInt(String(jamMasuk).slice(0, 2), 10);

    if (hour >= 6 && hour < 12) return 'pagi';
    if (hour >= 12 && hour < 18) return 'siang';
    return 'malam';
}

function applyFilters() {
    const search = document.getElementById('searchShift').value.trim().toLowerCase();
    const sort = document.getElementById('sortShift').value;
    const jamFilter = document.getElementById('filterJamMasuk').value;

    let filtered = [...shiftData];

    if (search) {
        filtered = filtered.filter(item =>
            (item.nama_shift || '').toLowerCase().includes(search)
        );
    }

    if (jamFilter !== 'all') {
        filtered = filtered.filter(item => getJamMasukCategory(item.jam_masuk) === jamFilter);
    }

    filtered.sort((a, b) => {
        switch (sort) {
            case 'nama_desc':
                return (b.nama_shift || '').localeCompare(a.nama_shift || '');
            case 'masuk_asc':
                return String(a.jam_masuk).localeCompare(String(b.jam_masuk));
            case 'masuk_desc':
                return String(b.jam_masuk).localeCompare(String(a.jam_masuk));
            default:
                return (a.nama_shift || '').localeCompare(b.nama_shift || '');
        }
    });

    renderShiftTable(filtered);
}

function renderShiftTable(data) {
    const tbody = document.getElementById('shiftTableBody');

    if (!data.length) {
        tbody.innerHTML = '<tr><td colspan="6" class="empty-state">Tidak ada data shift yang cocok.</td></tr>';
        return;
    }

    tbody.innerHTML = data.map((item, index) => `
        <tr data-id="${item.id_shift}">
            <td>${index + 1}</td>
            <td><span class="badge-shift"><i class="fas fa-clock"></i> ${item.nama_shift}</span></td>
            <td>${formatTime(item.jam_masuk)}</td>
            <td>${formatTime(item.jam_keluar)}</td>
            <td>${item.durasi_label || getDurationLabel(item.jam_masuk, item.jam_keluar)}</td>
            <td>
                <div class="action-buttons">
                    <button type="button" class="btn-icon btn-edit" title="Edit" onclick='editShift(${JSON.stringify(item)})'>
                        <i class="fas fa-pen"></i>
                    </button>
                    <form action="/admin/shift/${item.id_shift}" method="POST" onsubmit="return confirm('Hapus shift ini?');" style="display:inline;">
                        <input type="hidden" name="_token" value="${document.querySelector('meta[name=\"csrf-token\"]').content}">
                        <input type="hidden" name="_method" value="DELETE">
                        <button type="submit" class="btn-icon btn-delete" title="Hapus">
                            <i class="fas fa-trash"></i>
                        </button>
                    </form>
                </div>
            </td>
        </tr>
    `).join('');
}

function toggleFilterPanel() {
    document.getElementById('filterPanel').classList.toggle('show');
}

function resetFilters() {
    document.getElementById('searchShift').value = '';
    document.getElementById('sortShift').value = 'nama_asc';
    document.getElementById('filterJamMasuk').value = 'all';
    applyFilters();
}

function openShiftModal() {
    document.getElementById('shiftModalTitle').innerHTML = '<i class="fas fa-clock"></i> Buat Shift';
    document.getElementById('shiftForm').action = '/admin/shift';
    document.getElementById('shiftFormMethod').value = 'POST';
    document.getElementById('nama_shift').value = '';
    document.getElementById('jam_masuk').value = '';
    document.getElementById('jam_keluar').value = '';
    document.getElementById('shiftModal').classList.add('show');
}

function editShift(shift) {
    document.getElementById('shiftModalTitle').innerHTML = '<i class="fas fa-pen"></i> Edit Shift';
    document.getElementById('shiftForm').action = `/admin/shift/${shift.id_shift}`;
    document.getElementById('shiftFormMethod').value = 'PUT';
    document.getElementById('nama_shift').value = shift.nama_shift || '';
    document.getElementById('jam_masuk').value = formatTime(shift.jam_masuk);
    document.getElementById('jam_keluar').value = formatTime(shift.jam_keluar);
    document.getElementById('shiftModal').classList.add('show');
}

function closeShiftModal() {
    document.getElementById('shiftModal').classList.remove('show');
}

function exportShiftExcel() {
    const rows = [['No', 'Nama Shift', 'Jam Masuk', 'Jam Keluar', 'Durasi']];
    const visibleRows = document.querySelectorAll('#shiftTableBody tr');

    visibleRows.forEach((row, index) => {
        const cells = row.querySelectorAll('td');
        if (cells.length < 5) return;

        rows.push([
            index + 1,
            cells[1].innerText.trim(),
            cells[2].innerText.trim(),
            cells[3].innerText.trim(),
            cells[4].innerText.trim(),
        ]);
    });

    const worksheet = XLSX.utils.aoa_to_sheet(rows);
    const workbook = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(workbook, worksheet, 'Jadwal Shift');
    XLSX.writeFile(workbook, 'jadwal-shift.xlsx');
}

document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('searchShift').addEventListener('keyup', (event) => {
        if (event.key === 'Enter') {
            applyFilters();
        }
    });

    document.getElementById('sortShift').addEventListener('change', applyFilters);
    document.getElementById('filterJamMasuk').addEventListener('change', applyFilters);

    document.getElementById('shiftModal').addEventListener('click', (event) => {
        if (event.target.id === 'shiftModal') {
            closeShiftModal();
        }
    });
});
