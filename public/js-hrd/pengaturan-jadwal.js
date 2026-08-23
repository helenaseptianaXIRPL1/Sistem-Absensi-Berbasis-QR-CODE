(function() {
    'use strict';

    const dayEmojis = ['🌙', '📌', '📌', '📌', '📌', '🕌', '🌤️'];
    const dayAbbr = ['Mg', 'Sn', 'Sl', 'Rb', 'Km', 'Jm', 'Sb'];

    const defaults = [
        { hari_id: 0, nama_hari: 'Minggu', is_libur: true,  is_setengah_hari: false, jam_masuk: '08:00', jam_keluar: '17:00', batas_telat: '08:15' },
        { hari_id: 1, nama_hari: 'Senin',  is_libur: false, is_setengah_hari: false, jam_masuk: '08:00', jam_keluar: '17:00', batas_telat: '08:15' },
        { hari_id: 2, nama_hari: 'Selasa', is_libur: false, is_setengah_hari: false, jam_masuk: '08:00', jam_keluar: '17:00', batas_telat: '08:15' },
        { hari_id: 3, nama_hari: 'Rabu',   is_libur: false, is_setengah_hari: false, jam_masuk: '08:00', jam_keluar: '17:00', batas_telat: '08:15' },
        { hari_id: 4, nama_hari: 'Kamis',  is_libur: false, is_setengah_hari: false, jam_masuk: '08:00', jam_keluar: '17:00', batas_telat: '08:15' },
        { hari_id: 5, nama_hari: 'Jumat',  is_libur: false, is_setengah_hari: false, jam_masuk: '08:00', jam_keluar: '17:00', batas_telat: '08:15' },
        { hari_id: 6, nama_hari: 'Sabtu',  is_libur: true,  is_setengah_hari: false, jam_masuk: '08:00', jam_keluar: '17:00', batas_telat: '08:15' },
    ];

    let jadwalData = [];

    function timeToHHMM(timeStr) {
        if (!timeStr) return '08:00';
        return String(timeStr).slice(0, 5);
    }

    function loadData() {
        const server = window.serverJadwal || [];
        if (Array.isArray(server) && server.length === 7) {
            jadwalData = server.map(j => ({
                hari_id: j.hari_id,
                nama_hari: j.nama_hari,
                is_libur: !!j.is_libur,
                is_setengah_hari: !!j.is_setengah_hari,
                jam_masuk: timeToHHMM(j.jam_masuk),
                jam_keluar: timeToHHMM(j.jam_keluar),
                batas_telat: timeToHHMM(j.batas_telat),
            }));
        } else {
            jadwalData = JSON.parse(JSON.stringify(defaults));
        }
    }

    function renderTable() {
        const tbody = document.getElementById('scheduleBody');
        tbody.innerHTML = jadwalData.map(day => {
            const isLibur = day.is_libur;
            const isSetengah = day.is_setengah_hari;
            const rowClass = isLibur ? 'is-libur' : (isSetengah ? 'is-setengah' : '');
            const iconClass = isLibur ? 'day-icon-libur' : 'day-icon-kerja';
            const disabled = isLibur ? 'disabled' : '';

            let statusVal = 'kerja';
            if (isLibur) statusVal = 'libur';
            else if (isSetengah) statusVal = 'setengah_hari';

            return `
                <tr class="${rowClass}" data-hari="${day.hari_id}">
                    <td>
                        <div class="day-name">
                            <div class="day-icon ${iconClass}">${dayAbbr[day.hari_id]}</div>
                            ${day.nama_hari}
                        </div>
                    </td>
                    <td>
                        <select class="status-select form-control" data-hari="${day.hari_id}" style="width: auto;">
                            <option value="kerja" ${statusVal === 'kerja' ? 'selected' : ''}>🟢 Kerja Penuh</option>
                            <option value="setengah_hari" ${statusVal === 'setengah_hari' ? 'selected' : ''}>🟡 Setengah Hari</option>
                            <option value="libur" ${statusVal === 'libur' ? 'selected' : ''}>🔴 Libur</option>
                        </select>
                    </td>
                    <td>
                        <input type="time" class="time-input input-jam-masuk" data-hari="${day.hari_id}" value="${day.jam_masuk}" ${disabled}>
                    </td>
                    <td>
                        <input type="time" class="time-input input-jam-keluar" data-hari="${day.hari_id}" value="${day.jam_keluar}" ${disabled}>
                    </td>
                    <td>
                        <input type="time" class="time-input time-input-late input-batas-telat" data-hari="${day.hari_id}" value="${day.batas_telat}" ${disabled}>
                    </td>
                </tr>
            `;
        }).join('');

        // Bind events
        document.querySelectorAll('.status-select').forEach(sel => {
            sel.addEventListener('change', function() {
                const hariId = parseInt(this.dataset.hari);
                const val = this.value;
                jadwalData[hariId].is_libur = val === 'libur';
                jadwalData[hariId].is_setengah_hari = val === 'setengah_hari';
                renderTable();
            });
        });

        document.querySelectorAll('.input-jam-masuk').forEach(inp => {
            inp.addEventListener('change', function() {
                jadwalData[parseInt(this.dataset.hari)].jam_masuk = this.value;
            });
        });

        document.querySelectorAll('.input-jam-keluar').forEach(inp => {
            inp.addEventListener('change', function() {
                jadwalData[parseInt(this.dataset.hari)].jam_keluar = this.value;
            });
        });

        document.querySelectorAll('.input-batas-telat').forEach(inp => {
            inp.addEventListener('change', function() {
                jadwalData[parseInt(this.dataset.hari)].batas_telat = this.value;
            });
        });
    }

    function showToast(message, type = 'success') {
        const container = document.getElementById('toastContainer');
        const toast = document.createElement('div');
        toast.className = `toast ${type}`;
        const icon = type === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle';
        toast.innerHTML = `
            <div class="toast-icon"><i class="fas ${icon}"></i></div>
            <div class="toast-text">${message}</div>
        `;
        container.appendChild(toast);
        requestAnimationFrame(() => toast.classList.add('show'));
        setTimeout(() => {
            toast.classList.remove('show');
            setTimeout(() => toast.remove(), 400);
        }, 3500);
    }

    // Save
    document.getElementById('saveBtn').addEventListener('click', function() {
        const btn = this;
        const oldText = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyimpan...';
        btn.disabled = true;

        const payload = jadwalData.map(d => ({
            hari_id: d.hari_id,
            is_libur: d.is_libur,
            is_setengah_hari: d.is_setengah_hari,
            jam_masuk: d.jam_masuk,
            jam_keluar: d.jam_keluar,
            batas_telat: d.batas_telat,
        }));

        const token = document.querySelector('meta[name="csrf-token"]')?.content;
        fetch('/admin/pengaturan-jadwal/update', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': token,
                Accept: 'application/json'
            },
            body: JSON.stringify({ jadwal: payload })
        })
        .then(res => res.json())
        .then(data => {
            btn.innerHTML = oldText;
            btn.disabled = false;
            if (data.success) {
                showToast('Pengaturan jadwal berhasil disimpan!', 'success');
            } else {
                showToast(data.message || 'Gagal menyimpan', 'error');
            }
        })
        .catch(err => {
            btn.innerHTML = oldText;
            btn.disabled = false;
            console.error(err);
            showToast('Kesalahan jaringan saat menyimpan', 'error');
        });
    });

    // Reset
    document.getElementById('resetBtn').addEventListener('click', function() {
        if (!confirm('Reset semua pengaturan ke default?')) return;
        jadwalData = JSON.parse(JSON.stringify(defaults));
        renderTable();
        showToast('Pengaturan direset ke default. Klik "Simpan" untuk menyimpan perubahan.', 'success');
    });

    // --- EKSEPSI LOGIC ---
    let eksepsiData = [];

    function loadEksepsi() {
        fetch('/admin/pengaturan-jadwal/eksepsi')
            .then(res => res.json())
            .then(data => {
                eksepsiData = data;
                renderEksepsiTable();
            })
            .catch(err => console.error(err));
    }

    function renderEksepsiTable() {
        const tbody = document.getElementById('eksepsiBody');
        if (eksepsiData.length === 0) {
            tbody.innerHTML = '<tr><td colspan="4" style="text-align:center; color:#6b7280;">Tidak ada hari khusus.</td></tr>';
            return;
        }

        tbody.innerHTML = eksepsiData.map(e => {
            let badgeHtml = '';
            if (e.status_hari === 'libur') badgeHtml = '<span style="background:#fee2e2; color:#b91c1c; padding:4px 8px; border-radius:4px; font-weight:600; font-size:12px;">🔴 Libur</span>';
            else if (e.status_hari === 'setengah_hari') badgeHtml = '<span style="background:#fef3c7; color:#b45309; padding:4px 8px; border-radius:4px; font-weight:600; font-size:12px;">🟡 Setengah Hari</span>';
            else badgeHtml = '<span style="background:#d1fae5; color:#047857; padding:4px 8px; border-radius:4px; font-weight:600; font-size:12px;">🟢 Kerja Penuh</span>';

            return `
                <tr>
                    <td><strong>${e.tanggal}</strong></td>
                    <td>${badgeHtml}</td>
                    <td>${e.keterangan || '-'}</td>
                    <td style="text-align:right;">
                        <button class="btn-delete-eksepsi" data-id="${e.id}" style="background:#fee2e2; color:#ef4444; border:none; padding:6px 10px; border-radius:4px; cursor:pointer;"><i class="fas fa-trash"></i> Hapus</button>
                    </td>
                </tr>
            `;
        }).join('');

        document.querySelectorAll('.btn-delete-eksepsi').forEach(btn => {
            btn.addEventListener('click', function() {
                if (confirm('Hapus hari khusus ini?')) {
                    deleteEksepsi(this.dataset.id);
                }
            });
        });
    }

    const modal = document.getElementById('eksepsiModal');
    document.getElementById('addEksepsiBtn').addEventListener('click', () => {
        document.getElementById('eksepsiTanggal').value = '';
        document.getElementById('eksepsiStatus').value = 'libur';
        document.getElementById('eksepsiKeterangan').value = '';
        modal.style.display = 'flex';
    });
    
    document.getElementById('closeEksepsiModal').addEventListener('click', () => modal.style.display = 'none');
    document.getElementById('cancelEksepsiBtn').addEventListener('click', () => modal.style.display = 'none');

    document.getElementById('saveEksepsiBtn').addEventListener('click', () => {
        const btn = document.getElementById('saveEksepsiBtn');
        const tanggal = document.getElementById('eksepsiTanggal').value;
        const status_hari = document.getElementById('eksepsiStatus').value;
        const keterangan = document.getElementById('eksepsiKeterangan').value;

        if (!tanggal) return alert('Pilih tanggal!');

        btn.disabled = true;
        const token = document.querySelector('meta[name="csrf-token"]')?.content;
        fetch('/admin/pengaturan-jadwal/eksepsi', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': token,
                Accept: 'application/json'
            },
            body: JSON.stringify({ tanggal, status_hari, keterangan })
        })
        .then(res => res.json())
        .then(data => {
            btn.disabled = false;
            if (data.success) {
                modal.style.display = 'none';
                showToast('Hari khusus berhasil ditambahkan!', 'success');
                loadEksepsi();
            } else {
                showToast(data.message || 'Gagal menyimpan', 'error');
            }
        }).catch(() => {
            btn.disabled = false;
            showToast('Kesalahan jaringan', 'error');
        });
    });

    function deleteEksepsi(id) {
        const token = document.querySelector('meta[name="csrf-token"]')?.content;
        fetch(`/admin/pengaturan-jadwal/eksepsi/${id}`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': token,
                Accept: 'application/json'
            }
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showToast('Hari khusus dihapus!', 'success');
                loadEksepsi();
            }
        });
    }

    // Init
    loadData();
    renderTable();
    loadEksepsi();
})();
