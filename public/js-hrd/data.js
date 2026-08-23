const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
const apiBase = window.dataKaryawanApiUrl || '/admin/data-karyawan-api';
const jabatanApiBase = (window.jabatanApiUrl || '/admin/jabatan-api').replace(/\/$/, '');
const DepartemenApiBase = (window.DepartemenApiUrl || '/admin/departemen-api').replace(/\/$/, '');
const magangApiBase = (window.magangApiUrl || '/admin/magang-api').replace(/\/$/, '');
let data = [];
let editId = null;
let selectedPegawaiTab = 'magang';

// Pagination: semua tabel di halaman ini (Karyawan/Magang, Jabatan, Departemen)
// ditampilkan 5 data per halaman. Ini murni tampilan di sisi browser.
const PAGE_SIZE = 5;
let karyawanPage = 1;
let jabatanPage = 1;
let departemenPage = 1;

const $ = (id) => document.getElementById(id);

function clampPage(page, totalItems) {
  const totalPages = Math.max(1, Math.ceil(totalItems / PAGE_SIZE));
  if (page < 1) return 1;
  if (page > totalPages) return totalPages;
  return page;
}

// Render tombol-tombol pagination generik, dipakai oleh ketiga tabel.
// gotoFnName adalah nama fungsi global (string) yang dipanggil saat tombol diklik,
// jadi fungsi ini bisa dipakai ulang untuk goToKaryawanPage/goToJabatanPage/goToDepartemenPage.
function renderPaginationControls(wrapperId, totalItems, currentPage, gotoFnName) {
  const wrapper = document.getElementById(wrapperId);
  if (!wrapper) return;

  if (totalItems === 0) {
    wrapper.innerHTML = '';
    return;
  }

  const totalPages = Math.max(1, Math.ceil(totalItems / PAGE_SIZE));
  const startItem = (currentPage - 1) * PAGE_SIZE + 1;
  const endItem = Math.min(currentPage * PAGE_SIZE, totalItems);

  let html = `<div class="pagination-info">Menampilkan ${startItem}-${endItem} dari ${totalItems} data</div>`;
  html += '<div class="pagination-buttons">';
  html += `<button type="button" class="btn btn-sm btn-secondary" ${currentPage === 1 ? 'disabled' : ''} onclick="${gotoFnName}(${currentPage - 1})"><i class="fas fa-chevron-left"></i></button>`;

  const maxButtons = 5;
  let startPage = Math.max(1, currentPage - Math.floor(maxButtons / 2));
  let endPage = Math.min(totalPages, startPage + maxButtons - 1);
  startPage = Math.max(1, endPage - maxButtons + 1);

  if (startPage > 1) {
    html += `<button type="button" class="btn btn-sm btn-secondary" onclick="${gotoFnName}(1)">1</button>`;
    if (startPage > 2) html += '<span class="pagination-ellipsis">...</span>';
  }
  for (let p = startPage; p <= endPage; p++) {
    html += `<button type="button" class="btn btn-sm ${p === currentPage ? 'btn-primary' : 'btn-secondary'}" onclick="${gotoFnName}(${p})">${p}</button>`;
  }
  if (endPage < totalPages) {
    if (endPage < totalPages - 1) html += '<span class="pagination-ellipsis">...</span>';
    html += `<button type="button" class="btn btn-sm btn-secondary" onclick="${gotoFnName}(${totalPages})">${totalPages}</button>`;
  }
  html += `<button type="button" class="btn btn-sm btn-secondary" ${currentPage === totalPages ? 'disabled' : ''} onclick="${gotoFnName}(${currentPage + 1})"><i class="fas fa-chevron-right"></i></button>`;
  html += '</div>';
  wrapper.innerHTML = html;
}

function showAlert(msg, type = 'success') {
  const div = document.createElement('div');
  div.className = `alert alert-${type}`;
  div.innerHTML = `<i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'}"></i> ${msg}`;
  document.body.appendChild(div);
  setTimeout(() => div.remove(), 2500);
}

async function api(url, options = {}) {
  const res = await fetch(url, {
    credentials: 'same-origin',
    headers: {
      'Content-Type': 'application/json',
      'Accept': 'application/json',
      'X-CSRF-TOKEN': csrf,
      'X-Requested-With': 'XMLHttpRequest',
    },
    ...options,
  });
  if (!res.ok) {
    let msg = 'Request gagal';
    const ct = res.headers.get('content-type') || '';
    try {
      if (ct.includes('application/json')) {
        const body = await res.json();
        if (body.errors && typeof body.errors === 'object') {
          const firstKey = Object.keys(body.errors)[0];
          const arr = firstKey ? body.errors[firstKey] : null;
          if (Array.isArray(arr) && arr[0]) msg = arr[0];
          else if (body.message) msg = body.message;
        } else if (body.message) msg = body.message;
      } else if (res.status === 419) {
        msg = 'Sesi kedaluwarsa — muat ulang halaman lalu coba lagi.';
      } else if (res.status === 401 || res.status === 403) {
        msg = 'Tidak punya akses atau belum login.';
      }
    } catch (e) {
      if (res.status === 419) msg = 'Sesi kedaluwarsa — muat ulang halaman.';
    }
    throw new Error(msg);
  }
  if (res.status === 204) return null;
  return res.json();
}

function filteredRows() {
  const q = ($('searchInput')?.value || '').toLowerCase();
  return data.filter((x) => {
    const nik = (x.nik || '').toLowerCase();
    const nama = (x.nama || '').toLowerCase();
    const jenisPegawai = getJenisPegawai(x);
    const matchSearch = nik.includes(q) || nama.includes(q);
    if (selectedPegawaiTab === 'magang') return matchSearch && jenisPegawai === 'magang';
    return matchSearch && jenisPegawai !== 'magang';
  });
}

function getJenisPegawai(item) {
  return String(
    item.jenis_pegawai ?? item.jenisPegawai ?? item.tipe_pegawai ?? item.tipePegawai ?? ''
  ).toLowerCase();
}

function getValue(item, ...keys) {
  for (const key of keys) {
    const value = item?.[key];
    if (value !== null && value !== undefined && String(value).trim() !== '') return value;
  }
  return '-';
}

function switchPegawaiTab(tab, btn) {
  selectedPegawaiTab = tab;
  karyawanPage = 1;
  document.querySelectorAll('#deptTabs .dept-pill').forEach((b) => b.classList.remove('active'));
  btn?.classList.add('active');
  render();
}

function isMagangRowId(id) {
  return String(id).startsWith('magang-');
}

function magangDbId(id) {
  return String(id).replace(/^magang-/, '');
}

function showDetail(id) {
  const item = data.find((x) => String(x.id) === String(id));
  if (!item) return showAlert('Data tidak ditemukan', 'error');

  const isMagang = getJenisPegawai(item) === 'magang';

  $('detailModalTitle').innerText = isMagang ? 'Detail Magang' : 'Detail Karyawan';
  $('detailNama').textContent = getValue(item, 'nama');
  $('detailJabatanRow').style.display = isMagang ? 'none' : 'flex';
  $('detailJabatan').textContent = getValue(item, 'jabatan');
  $('detailDepartemen').textContent = getValue(item, 'departemen');
  $('detailNoHp').textContent = getValue(item, 'nohp', 'no_hp');
  $('detailJenisKelamin').textContent = getValue(item, 'jenis_kelamin', 'jenisKelamin');

//   const totalGaji = getValue(item, 'total_gaji');
//   $('detailTotalGaji').textContent = totalGaji !== '-' ? 'Rp ' + Number(totalGaji).toLocaleString('id-ID') : '-';

  const shiftAktif = item.shift_aktif;
  $('detailShiftAktif').textContent = shiftAktif
    ? `${shiftAktif.nama_shift} (${shiftAktif.jam_masuk} - ${shiftAktif.jam_keluar})`
    : '-';

  // Field yang cuma relevan buat karyawan
  $('detailNikRow').style.display = isMagang ? 'none' : 'flex';
  $('detailNik').textContent = getValue(item, 'nik');

  $('detailStatusRow').style.display = isMagang ? 'none' : 'flex';
  $('detailStatus').textContent = getValue(item, 'status');

  $('detailTanggalBergabungRow').style.display = isMagang ? 'none' : 'flex';
  $('detailTanggalBergabung').textContent = getValue(item, 'tanggal_bergabung', 'tanggalBergabung');

  // Field yang cuma relevan buat magang
  $('detailMagangGroup').style.display = isMagang ? 'block' : 'none';
  if (isMagang) {
    $('detailAsalSekolah').textContent = getValue(item, 'asal_sekolah', 'asalSekolah');
    $('detailPembimbing').textContent = getValue(item, 'nama_pembimbing', 'namaPembimbing', 'pembimbing');
    $('detailTanggalMulai').textContent = getValue(item, 'tanggal_mulai', 'tanggalMulai');
    $('detailTanggalSelesai').textContent = getValue(item, 'tanggal_selesai', 'tanggalSelesai');
  }

  $('detailModal').style.display = 'flex';
}

function closeDetailModal() {
  $('detailModal').style.display = 'none';
}

function render() {
  const magangCount = data.filter((x) => getJenisPegawai(x) === 'magang').length;
  const karyawanCount = data.length - magangCount;
  const aktifCount = data.filter((x) => getJenisPegawai(x) !== 'magang' && x.status === 'aktif').length;
  const nonaktifCount = data.filter((x) => getJenisPegawai(x) !== 'magang' && x.status === 'nonaktif').length;

  if ($('totalKeseluruhan')) $('totalKeseluruhan').textContent = data.length;
  if ($('totalKaryawan')) $('totalKaryawan').textContent = karyawanCount;
  if ($('totalMagang')) $('totalMagang').textContent = magangCount;
  if ($('totalAktif')) $('totalAktif').textContent = aktifCount;
  if ($('totalNonaktif')) $('totalNonaktif').textContent = nonaktifCount;
  $('totalDepartemen').textContent = new Set(data.map((x) => x.departemen)).size;
  const tableHead = $('karyawanTableHead');
  const tbody = $('tableBody');
  const rows = filteredRows();

  karyawanPage = clampPage(karyawanPage, rows.length);
  const startIdx = (karyawanPage - 1) * PAGE_SIZE;
  const pageRows = rows.slice(startIdx, startIdx + PAGE_SIZE);

  if (tableHead) {
    tableHead.innerHTML = selectedPegawaiTab === 'magang'
      ? `
        <tr>
          <th>No</th>
          <th>Foto</th>
          <th>Nama Lengkap</th>
          <th>Departemen</th>
          <th>Shift Aktif</th>

          <th>Aksi</th>
        </tr>`
      : `
        <tr>
          <th>No</th>
          <th>Foto</th>
          <th>NIK</th>
          <th>Nama Lengkap</th>
          <th>Jabatan</th>
          <th>Departemen</th>

          <th>Tanggal Bergabung</th>
          <th>Status</th>
          <th>Aksi</th>
        </tr>`;
  }
  if (!rows.length) {
    const colspan = selectedPegawaiTab === 'magang' ? 6 : 9;
    tbody.innerHTML = `<tr><td colspan="${colspan}" style="text-align:center;padding:40px">Tidak ada data ${selectedPegawaiTab}</td></tr>`;
    renderPaginationControls('karyawanPaginationWrapper', 0, karyawanPage, 'goToKaryawanPage');
    return;
  }
  tbody.innerHTML = pageRows.map((k, idx) => {
    const idClick = JSON.stringify(k.id);
    const fotoCell = `<td>${k.foto ? `<img src="${k.foto}" class="foto-karyawan">` : '<div class="foto-placeholder"><i class="fas fa-user"></i></div>'}</td>`;
    const commonCells = selectedPegawaiTab === 'magang'
      ? `
      <td>${startIdx + idx + 1}</td>
      ${fotoCell}
      <td>${getValue(k, 'nama')}</td>
      <td>${getValue(k, 'departemen')}</td>
    `
      : `
      <td>${startIdx + idx + 1}</td>
      ${fotoCell}
      <td><strong>${getValue(k, 'nik')}</strong></td>
      <td>${getValue(k, 'nama')}</td>
      <td>${getValue(k, 'jabatan')}</td>
      <td>${getValue(k, 'departemen')}</td>
    `;
    const shiftAktifCell = selectedPegawaiTab === 'magang'
      ? `<td>${k.shift_aktif ? `${k.shift_aktif.nama_shift} (${k.shift_aktif.jam_masuk}-${k.shift_aktif.jam_keluar})` : '<span style="color:#94a3b8;">-</span>'}</td>`
      : '';
    // const totalGaji = getValue(k, 'total_gaji');
    // const totalGajiCell = `<td>${totalGaji !== '-' ? 'Rp ' + Number(totalGaji).toLocaleString('id-ID') : '-'}</td>`;
    const extraCells = selectedPegawaiTab === 'magang'
      ? ''
      : `
        <td>${getValue(k, 'tanggal_bergabung', 'tanggalBergabung')}</td>
        <td>${getValue(k, 'status')}</td>
      `;
    const actionCell = `<td class="action-buttons">
          <button type="button" class="btn btn-secondary btn-icon" onclick='showDetail(${idClick})'><i class="fas fa-eye"></i> Detail</button>
          <button type="button" class="btn btn-primary btn-icon" onclick='editKaryawan(${idClick})'><i class="fas fa-edit"></i> Edit</button>
          <button type="button" class="btn btn-danger btn-icon" onclick='deleteKaryawan(${idClick})'><i class="fas fa-trash"></i> Hapus</button>
        </td>`;
    return `
      <tr>
        ${commonCells}
        ${shiftAktifCell}

        ${extraCells}
        ${actionCell}
      </tr>
    `;
  }).join('');

  renderPaginationControls('karyawanPaginationWrapper', rows.length, karyawanPage, 'goToKaryawanPage');
}

function goToKaryawanPage(page) {
  karyawanPage = page;
  render();
}

function syncNikGroupForTambah() {
  if (editId != null) return;
  const jp = $('jenisPegawai')?.value;
  const showNik = jp === 'karyawan';
  if ($('nikGroup')) $('nikGroup').style.display = showNik ? 'block' : 'none';
  if ($('nik')) {
    $('nik').required = showNik;
    if (!showNik) $('nik').value = '';
  }
}

function showTambahModal() {
  editId = null;
  $('modalTitle').innerText = 'Tambah Karyawan';
  $('karyawanForm').reset();
  $('karyawanId').value = '';
  if ($('nikGroup')) $('nikGroup').style.display = 'none';
  if ($('nik')) {
    $('nik').value = '';
    $('nik').required = false;
  }
  $('passwordGroup').style.display = 'block';
  $('jenisPegawaiGroup').style.display = 'block';
  $('password').required = true;
  $('jenisPegawai').required = true;
  if ($('shiftAwal')) $('shiftAwal').disabled = false;
  if ($('shiftAwalNote')) $('shiftAwalNote').style.display = 'none';
  toggleMagangFields();
  toggleKaryawanFields();
  syncNikGroupForTambah();
  $('karyawanModal').style.display = 'flex';
}

function editKaryawan(id) {
  const k = data.find((x) => String(x.id) === String(id));
  if (!k) return;
  editId = id;
  const magang = isMagangRowId(id) || getJenisPegawai(k) === 'magang';
  $('modalTitle').innerText = magang ? 'Edit Magang' : 'Edit Karyawan';
  $('karyawanId').value = id;
  if ($('nikGroup')) $('nikGroup').style.display = 'none';
  if ($('nik')) {
    $('nik').required = false;
    $('nik').value = '';
  }
  $('nama').value = k.nama;
  $('departemen').value = k.departemen;
  if ($('nohp')) $('nohp').value = k.no_hp ?? k.nohp ?? '';
  if ($('jenisKelamin')) $('jenisKelamin').value = k.jenis_kelamin ?? k.jenisKelamin ?? '';
  $('passwordGroup').style.display = 'none';
  $('jenisPegawaiGroup').style.display = 'none';
  $('password').required = false;
  $('jenisPegawai').required = false;
  if (magang) {
    $('jabatanGroup').style.display = 'none';
    $('jabatan').required = false;
    $('jabatan').value = '';
    $('asalSekolahGroup').style.display = 'block';
    $('pembimbingGroup').style.display = 'block';
    $('tanggalMulaiGroup').style.display = 'block';
    $('tanggalSelesaiGroup').style.display = 'block';
    if ($('shiftAwalGroup')) $('shiftAwalGroup').style.display = 'block';
    $('tanggalBergabungGroup').style.display = 'none';
    $('statusGroup').style.display = 'none';
    $('asalSekolah').value = (k.asal_sekolah != null && String(k.asal_sekolah) !== '-') ? String(k.asal_sekolah) : '';
    const pemb = k.nama_pembimbing ?? k.pembimbing;
    $('namaPembimbing').value = (pemb != null && String(pemb) !== '-') ? String(pemb) : '';
    const tm = getValue(k, 'tanggal_mulai', 'tanggalMulai');
    const ts = getValue(k, 'tanggal_selesai', 'tanggalSelesai');
    $('tanggalMulai').value = tm !== '-' ? tm : '';
    $('tanggalSelesai').value = ts !== '-' ? ts : '';
    if ($('shiftAwal')) {
      const shiftAwalId = getValue(k, 'id_shift_awal', 'shiftAwal');
      const sudahPunyaShift = shiftAwalId != null && String(shiftAwalId) !== '-' && String(shiftAwalId) !== '';
      $('shiftAwal').value = sudahPunyaShift ? String(shiftAwalId) : '';
      $('shiftAwal').required = true;
      // Shift awal dikunci begitu sudah pernah dipilih, biar riwayat rotasi
      // mingguan (riwayat_shift) & hitungan gaji yang udah kecatat nggak
      // jadi nggak nyambung sama titik awalnya.
      $('shiftAwal').disabled = sudahPunyaShift;
      if ($('shiftAwalNote')) {
        $('shiftAwalNote').style.display = sudahPunyaShift ? 'block' : 'none';
      }
    }
    $('asalSekolah').required = true;
    $('namaPembimbing').required = true;
    $('tanggalMulai').required = true;
    $('tanggalSelesai').required = true;
    $('tanggalBergabung').required = false;
    $('status').required = false;
  } else {
    $('jabatanGroup').style.display = 'block';
    $('jabatan').required = true;
    $('jabatan').value = k.jabatan;
    $('asalSekolahGroup').style.display = 'none';
    $('pembimbingGroup').style.display = 'none';
    $('tanggalMulaiGroup').style.display = 'none';
    $('tanggalSelesaiGroup').style.display = 'none';
    if ($('shiftAwalGroup')) $('shiftAwalGroup').style.display = 'none';
    $('tanggalBergabungGroup').style.display = 'block';
    $('statusGroup').style.display = 'block';
    $('asalSekolah').required = false;
    $('namaPembimbing').required = false;
    $('tanggalMulai').required = false;
    $('tanggalSelesai').required = false;
    if ($('shiftAwal')) $('shiftAwal').required = false;
    const tb = getValue(k, 'tanggal_bergabung', 'tanggalBergabung');
    $('tanggalBergabung').value = tb !== '-' ? tb : '';
    $('status').value = getValue(k, 'status') !== '-' ? (k.status || '') : '';
    $('tanggalBergabung').required = true;
    $('status').required = true;
  }
  $('karyawanModal').style.display = 'flex';
}

function toggleMagangFields() {
  const isMagang = $('jenisPegawai')?.value === 'magang';
  $('jabatanGroup').style.display = isMagang ? 'none' : 'block';
  $('jabatan').required = !isMagang;
  if (isMagang) $('jabatan').value = '';
  $('asalSekolahGroup').style.display = isMagang ? 'block' : 'none';
  $('pembimbingGroup').style.display = isMagang ? 'block' : 'none';
  $('tanggalMulaiGroup').style.display = isMagang ? 'block' : 'none';
  $('tanggalSelesaiGroup').style.display = isMagang ? 'block' : 'none';
  if ($('shiftAwalGroup')) $('shiftAwalGroup').style.display = isMagang ? 'block' : 'none';
  $('asalSekolah').required = isMagang;
  $('namaPembimbing').required = isMagang;
  $('tanggalMulai').required = isMagang;
    $('tanggalSelesai').required = isMagang;
  if ($('shiftAwal')) $('shiftAwal').required = isMagang;
  if (!isMagang) {
    $('asalSekolah').value = '';
    $('namaPembimbing').value = '';
    $('tanggalMulai').value = '';
    $('tanggalSelesai').value = '';
    if ($('shiftAwal')) $('shiftAwal').value = '';
  }
}


function toggleKaryawanFields() {
  const isKaryawan = $('jenisPegawai')?.value === 'karyawan';
  $('tanggalBergabungGroup').style.display = isKaryawan ? 'block' : 'none';
  $('statusGroup').style.display = isKaryawan ? 'block' : 'none';
  $('tanggalBergabung').required = isKaryawan;
  $('status').required = isKaryawan;
  if (!isKaryawan) {
    $('tanggalBergabung').value = '';
    $('status').value = '';
  }
}

async function deleteKaryawan(id) {
  if (!confirm('Yakin hapus data ini?')) return;
  if (isMagangRowId(id)) {
    await api(`${magangApiBase}/${magangDbId(id)}`, { method: 'DELETE' });
  } else {
    await api(`${apiBase}/${id}`, { method: 'DELETE' });
  }
  data = data.filter((x) => String(x.id) !== String(id));
  render();
  showAlert('Data dihapus');
}

function closeModal() { $('karyawanModal').style.display = 'none'; }
function closeOptionModalJabatan() { $('optionModalJabatan').style.display = 'none'; }
function closeOptionModalDepartemen() { $('optionModalDepartemen').style.display = 'none'; }
function searchKaryawan() { karyawanPage = 1; render(); }
function switchTab(tab, btn) {
  ['karyawan','jabatan','departemen'].forEach((t) => $(`${t}Section`)?.classList.remove('active-section'));
  $(`${tab}Section`)?.classList.add('active-section');
  document.querySelectorAll('.main-tab-btn').forEach((b) => b.classList.remove('active'));
  btn?.classList.add('active');
}

// ============ Tabel Jabatan (data dikirim dari server lewat window.jabatanData) ============
function renderJabatanTable() {
  const tbody = document.getElementById('jabatanTableBody');
  if (!tbody) return;
  const items = window.jabatanData || [];

  if ($('totalJabatan')) $('totalJabatan').textContent = items.length;

  jabatanPage = clampPage(jabatanPage, items.length);
  const startIdx = (jabatanPage - 1) * PAGE_SIZE;
  const pageItems = items.slice(startIdx, startIdx + PAGE_SIZE);

  if (!items.length) {
    tbody.innerHTML = '<tr><td colspan="5" style="text-align:center;padding:40px">Tidak ada data jabatan</td></tr>';
    renderPaginationControls('jabatanPaginationWrapper', 0, jabatanPage, 'goToJabatanPage');
    return;
  }

  tbody.innerHTML = pageItems.map((j, idx) => `
    <tr>
      <td>${startIdx + idx + 1}</td>
      <td>${j.nama_jabatan}</td>
      <td>${j.gaji_pokok}</td>
      <td>${j.karyawan_count}</td>
      <td>
        <button
          class="btn btn-sm btn-warning"
          onclick='showEditOptionModal("jabatan", ${j.id_jabatan}, ${JSON.stringify(j.nama_jabatan)}, ${j.gaji_pokok})'
        ><i class="fas fa-edit"></i></button>
        <button class="btn btn-sm btn-danger" onclick='deleteOption("jabatan", ${j.id_jabatan})'><i class="fas fa-trash"></i></button>
      </td>
    </tr>
  `).join('');

  renderPaginationControls('jabatanPaginationWrapper', items.length, jabatanPage, 'goToJabatanPage');
}

function goToJabatanPage(page) {
  jabatanPage = page;
  renderJabatanTable();
}

// ============ Tabel Departemen (data dikirim dari server lewat window.departemenData) ============
function renderDepartemenTable() {
  const tbody = document.getElementById('departemenTableBody');
  if (!tbody) return;
  const items = window.departemenData || [];

  departemenPage = clampPage(departemenPage, items.length);
  const startIdx = (departemenPage - 1) * PAGE_SIZE;
  const pageItems = items.slice(startIdx, startIdx + PAGE_SIZE);

  if (!items.length) {
    tbody.innerHTML = '<tr><td colspan="4" style="text-align:center;padding:40px">Tidak ada data Departemen</td></tr>';
    renderPaginationControls('departemenPaginationWrapper', 0, departemenPage, 'goToDepartemenPage');
    return;
  }

  tbody.innerHTML = pageItems.map((d, idx) => `
    <tr>
      <td>${startIdx + idx + 1}</td>
      <td>${d.nama_departemen}</td>
      <td>${d.karyawan_count}</td>
      <td>
        <button
          class="btn btn-sm btn-warning"
          onclick='showEditOptionModalDepartemen(${d.id_departemen}, ${JSON.stringify(d.nama_departemen)})'
        ><i class="fas fa-edit"></i></button>
        <button onclick='deleteDepartemen(${d.id_departemen})' class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button>
      </td>
    </tr>
  `).join('');

  renderPaginationControls('departemenPaginationWrapper', items.length, departemenPage, 'goToDepartemenPage');
}

function goToDepartemenPage(page) {
  departemenPage = page;
  renderDepartemenTable();
}
function showOptionModal(type) {
  $('optionType').value = type;
  if ($('optionId')) $('optionId').value = '';
  if (type === 'jabatan') {
    $('optionModalTitleJabatan').innerText = 'Tambah Jabatan';
    if ($('nama_jabatan')) $('nama_jabatan').value = '';
    if ($('gaji_pokok')) $('gaji_pokok').value = '';
    $('optionModalJabatan').style.display = 'flex';
  } else if (type === 'departemen') {
    if ($('departemenOptionId')) $('departemenOptionId').value = '';
    $('optionModalTitleDepartemen').innerText = 'Tambah Departemen';
    if ($('nama_departemen')) $('nama_departemen').value = '';
    $('optionModalDepartemen').style.display = 'flex';
  }
}

function showEditOptionModal(type, id, nama, gaji) {
  $('optionType').value = type;
  if ($('optionId')) $('optionId').value = String(id);
  if (type === 'jabatan') {
    $('optionModalTitleJabatan').innerText = 'Edit Jabatan';
    if ($('nama_jabatan')) $('nama_jabatan').value = nama ?? '';
    if ($('gaji_pokok')) $('gaji_pokok').value = gaji ?? '';
    $('optionModalJabatan').style.display = 'flex';
  } else if (type === 'departemen') {
    $('optionModalTitleDepartemen').innerText = 'Edit Departemen';
    if ($('nama_departemen')) $('nama_departemen').value = nama ?? '';
    if ($('departemenOptionId')) $('departemenOptionId').value = String(id);
    $('optionModalDepartemen').style.display = 'flex';
  }
}

// Departemen pakai id field terpisah (departemenOptionId) biar tidak
// bentrok dengan optionId punya Jabatan.
function showEditOptionModalDepartemen(id, nama) {
  showEditOptionModal('departemen', id, nama);
}

async function deleteOption(type, id) {
  if (type !== 'jabatan') return showAlert('Fitur ini belum aktif', 'error');
  if (!confirm('Yakin hapus jabatan ini?')) return;
  await api(`${jabatanApiBase}/${id}`, { method: 'DELETE' });
  showAlert('Jabatan dihapus');
  location.reload();
}

async function deleteDepartemen(id) {
  if (!confirm('Yakin hapus departemen ini?')) return;
  try {
    await api(`${DepartemenApiBase}/${id}`, { method: 'DELETE' });
    showAlert('Departemen dihapus');
    location.reload();
  } catch (e) {
    showAlert(e.message, 'error');
  }
}

function toggleExportDropdown() { $('exportDropdownMenu').classList.toggle('show'); }
function closeExportDropdown() { $('exportDropdownMenu').classList.remove('show'); }

// Susun baris data untuk export (Excel & PDF pakai kolom yang sama),
// mengikuti tab yang sedang aktif (Karyawan/Magang) & filter pencarian yang
// sedang jalan di layar, TAPI selalu mengambil SEMUA baris yang cocok
// (filteredRows()), bukan cuma yang sedang tampil di halaman pagination saat ini.
function getExportRows() {
  const rows = filteredRows();

  if (selectedPegawaiTab === 'magang') {
    const header = ['No', 'Nama Lengkap', 'Departemen', 'Shift Aktif', 'Total Gaji'];
    const body = rows.map((k, idx) => [
      idx + 1,
      getValue(k, 'nama'),
      getValue(k, 'departemen'),
      k.shift_aktif ? `${k.shift_aktif.nama_shift} (${k.shift_aktif.jam_masuk}-${k.shift_aktif.jam_keluar})` : '-',
      getValue(k, 'total_gaji') !== '-' ? 'Rp ' + Number(getValue(k, 'total_gaji')).toLocaleString('id-ID') : '-',
    ]);
    return { header, body, title: 'Data Magang' };
  }

  const header = ['No', 'NIK', 'Nama Lengkap', 'Jabatan', 'Departemen', 'Total Gaji', 'Tanggal Bergabung', 'Status'];
  const body = rows.map((k, idx) => [
    idx + 1,
    getValue(k, 'nik'),
    getValue(k, 'nama'),
    getValue(k, 'jabatan'),
    getValue(k, 'departemen'),
    getValue(k, 'total_gaji') !== '-' ? 'Rp ' + Number(getValue(k, 'total_gaji')).toLocaleString('id-ID') : '-',
    getValue(k, 'tanggal_bergabung', 'tanggalBergabung'),
    getValue(k, 'status'),
  ]);
  return { header, body, title: 'Data Karyawan' };
}

function exportToExcel() {
  const { header, body, title } = getExportRows();

  if (!body.length) {
    showAlert('Tidak ada data untuk di-export', 'error');
    closeExportDropdown();
    return;
  }

  const sheetData = [header, ...body];
  const ws = XLSX.utils.aoa_to_sheet(sheetData);
  // Lebar kolom biar enak dibaca
  ws['!cols'] = header.map(() => ({ wch: 20 }));

  const wb = XLSX.utils.book_new();
  XLSX.utils.book_append_sheet(wb, ws, title);

  const tanggal = new Date().toISOString().slice(0, 10);
  XLSX.writeFile(wb, `${title.replace(/\s+/g, '-')}-${tanggal}.xlsx`);
  closeExportDropdown();
}

function exportToPDF() {
  const rows = filteredRows();

  if (!rows.length) {
    showAlert('Tidak ada data untuk di-export', 'error');
    closeExportDropdown();
    return;
  }

  // PDF di-generate di server (Dompdf) dengan style yang sama seperti
  // Laporan Absensi, bukan jsPDF di browser lagi.
  const search = ($('searchInput')?.value || '').trim();
  const params = new URLSearchParams({ tab: selectedPegawaiTab });
  if (search) params.set('search', search);

  window.open(`${window.dataKaryawanExportPdfUrl || '/admin/data_karyawan/export-pdf'}?${params.toString()}`, '_blank');
  closeExportDropdown();
}

function importData() { showAlert('Import belum diaktifkan', 'error'); }

$('karyawanForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const jenisPegawai = $('jenisPegawai')?.value;

  try {

  if (editId && isMagangRowId(editId)) {
    const payload = {
      nama: $('nama').value.trim(),
      departemen: $('departemen').value.trim(),
      asal_sekolah: $('asalSekolah').value.trim(),
      nama_pembimbing: $('namaPembimbing').value.trim(),
      tanggal_mulai: $('tanggalMulai').value,
      tanggal_selesai: $('tanggalSelesai').value,
      id_shift_awal: $('shiftAwal')?.value || '',
      nohp: ($('nohp')?.value || '').trim(),
      jenis_kelamin: $('jenisKelamin')?.value || '',
    };
    if (!payload.nama || !payload.departemen || !payload.asal_sekolah || !payload.nama_pembimbing || !payload.tanggal_mulai || !payload.tanggal_selesai || !payload.id_shift_awal) {
      return showAlert('Isi semua field wajib', 'error');
    }
    const saved = await api(`${magangApiBase}/${magangDbId(editId)}`, { method: 'PUT', body: JSON.stringify(payload) });
    data = data.map((x) => (String(x.id) === String(editId) ? saved : x));
    closeModal();
    render();
    return showAlert('Data diperbarui');
  }

  /* Tambah magang → simpan ke tabel magang (bukan karyawan) */
  if (!editId && jenisPegawai === 'magang') {
    const payload = {
      jenis_pegawai: 'magang',
      nama: $('nama').value.trim(),
      password: $('password').value.trim(),
      departemen: $('departemen').value.trim(),
      asal_sekolah: $('asalSekolah').value.trim(),
      nama_pembimbing: $('namaPembimbing').value.trim(),
      tanggal_mulai: $('tanggalMulai').value,
      tanggal_selesai: $('tanggalSelesai').value,
      id_shift_awal: $('shiftAwal')?.value || '',
      nohp: ($('nohp')?.value || '').trim(),
      jenis_kelamin: $('jenisKelamin')?.value || '',
    };
    if (!payload.password) return showAlert('Password wajib diisi', 'error');
    if (!payload.nama || !payload.departemen) return showAlert('Isi semua field wajib', 'error');
    if (!payload.asal_sekolah || !payload.nama_pembimbing) {
      return showAlert('Asal sekolah dan nama pembimbing wajib diisi', 'error');
    }
    if (!payload.tanggal_mulai || !payload.tanggal_selesai) {
      return showAlert('Tanggal mulai dan tanggal selesai wajib diisi', 'error');
    }
    if (!payload.id_shift_awal) {
      return showAlert('Shift awal wajib dipilih', 'error');
    }
    if (!payload.jenis_kelamin) {
      return showAlert('Jenis kelamin wajib dipilih', 'error');
    }
    const saved = await api(apiBase, { method: 'POST', body: JSON.stringify(payload) });
    data.unshift(saved);
    closeModal();
    render();
    return showAlert('Magang ditambahkan');
  }

  let nikVal = ($('nik')?.value || '').trim();
  if (editId && !isMagangRowId(editId)) {
    const row = data.find((x) => String(x.id) === String(editId));
    if (row?.nik != null && String(row.nik) !== '-') nikVal = String(row.nik);
  }

  const nama = $('nama').value.trim();
  const jabatan = $('jabatan').value.trim();
  const departemen = $('departemen').value.trim();
  if (!nama || !jabatan || !departemen) return showAlert('Isi semua field wajib', 'error');

  /* Tambah karyawan */
  if (!editId) {
    const password = $('password').value.trim();
    if (!password) return showAlert('Password wajib diisi', 'error');
    if (jenisPegawai !== 'karyawan') return showAlert('Pilih status pegawai Karyawan untuk menambah karyawan', 'error');
    if (!nikVal) return showAlert('NIK wajib diisi', 'error');
    const tanggalBergabung = $('tanggalBergabung')?.value;
    const status = $('status')?.value;
    if (!tanggalBergabung || !status) return showAlert('Tanggal bergabung dan status wajib diisi', 'error');
    const jenisKelamin = $('jenisKelamin')?.value || '';
    if (!jenisKelamin) return showAlert('Jenis kelamin wajib dipilih', 'error');
    const payload = {
      jenis_pegawai: 'karyawan',
      nik: nikVal,
      nama,
      password,
      jabatan,
      departemen,
      tanggal_bergabung: tanggalBergabung,
      status,
      nohp: ($('nohp')?.value || '').trim(),
      jenis_kelamin: jenisKelamin,
    };
    const saved = await api(apiBase, { method: 'POST', body: JSON.stringify(payload) });
    data.unshift(saved);
    closeModal();
    render();
    return showAlert('Karyawan ditambahkan');
  }

  /* Edit karyawan */
  if (!nikVal) return showAlert('Data NIK tidak ditemukan', 'error');
  const payload = {
    nik: nikVal,
    nama,
    jabatan,
    departemen,
    tanggal_bergabung: $('tanggalBergabung')?.value || null,
    status: $('status')?.value || null,
    jenis_kelamin: $('jenisKelamin')?.value || null,
  };
  const saved = await api(`${apiBase}/${editId}`, { method: 'PUT', body: JSON.stringify(payload) });
  data = data.map((x) => (String(x.id) === String(editId) ? saved : x));
  closeModal();
  render();
  showAlert('Data diperbarui');

  } catch (err) {
    console.error(err);
    showAlert(err.message || 'Gagal menyimpan data', 'error');
  }
});

$('jenisPegawai')?.addEventListener('change', () => {
  toggleMagangFields();
  toggleKaryawanFields();
  syncNikGroupForTambah();
});

const optionForm = document.querySelector('#jabatanForm');
if (optionForm) {
  optionForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const id = ($('optionId')?.value || '').trim();
    const payload = {
      nama_jabatan: ($('nama_jabatan')?.value || '').trim(),
      gaji_pokok: Number(($('gaji_pokok')?.value || '').trim()),
    };
    if (!payload.nama_jabatan || Number.isNaN(payload.gaji_pokok)) return showAlert('Isi semua field wajib', 'error');

    try {
      if (id) {
        await api(`${jabatanApiBase}/${id}`, { method: 'PUT', body: JSON.stringify(payload) });
        showAlert('Jabatan diperbarui');
      } else {
        await api(jabatanApiBase, { method: 'POST', body: JSON.stringify(payload) });
        showAlert('Jabatan ditambahkan');
      }
      closeOptionModalJabatan();
      location.reload();
    } catch (err) {
      showAlert(err.message, 'error');
    }
  });
}

const departemenForm = document.querySelector('#departemenForm');
if (departemenForm) {
  departemenForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const id = ($('departemenOptionId')?.value || '').trim();
    const payload = {
      nama_departemen: ($('nama_departemen')?.value || '').trim(),
    };
    if (!payload.nama_departemen) return showAlert('Isi semua field wajib', 'error');

    try {
      if (id) {
        await api(`${DepartemenApiBase}/${id}`, { method: 'PUT', body: JSON.stringify(payload) });
        showAlert('Departemen diperbarui');
      } else {
        await api(DepartemenApiBase, { method: 'POST', body: JSON.stringify(payload) });
        showAlert('Departemen ditambahkan');
      }
      closeOptionModalDepartemen();
      location.reload();
    } catch (err) {
      showAlert(err.message, 'error');
    }
  });
}

window.onclick = (e) => {
  if (e.target === $('karyawanModal')) closeModal();
  if (e.target === $('detailModal')) closeDetailModal();
  if (e.target === $('optionModalJabatan')) closeOptionModalJabatan();
  if (e.target === $('optionModalDepartemen')) closeOptionModalDepartemen();
  if (!e.target.closest('.export-dropdown')) closeExportDropdown();
};

api(apiBase).then((res) => { data = res; render(); }).catch((e) => showAlert(e.message, 'error'));

// Render tabel Jabatan & Departemen (data sudah tersedia dari server lewat window.jabatanData/departemenData)
renderJabatanTable();
renderDepartemenTable();
