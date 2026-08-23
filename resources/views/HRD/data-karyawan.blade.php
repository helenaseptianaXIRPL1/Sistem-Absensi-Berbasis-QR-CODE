@include('HRD.sidebar')

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Manajemen Data | Worky</title>
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <!-- Google Fonts: Plus Jakarta Sans -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- SheetJS untuk import/export Excel -->
    <script src="https://cdn.sheetjs.com/xlsx-0.20.2/package/dist/xlsx.full.min.js"></script>
    <!-- jsPDF + autoTable untuk export PDF modern -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js"></script>
    <!-- Custom CSS -->
    <link rel="stylesheet" href="{{ asset('css-hrd/data.css') }}">
</head>
<body>
<div class="dashboard-container">
    <!-- Sidebar -->
    @yield('sidebar')

    <div class="main-content">
        <div class="top-bar">
            <div class="page-title"><h1>Manajemen Data</h1><p>Kelola data karyawan dan magang, atur hak akses absensi</p></div>
  <div class="admin-info"><div class="admin-name"><div class="name">{{ auth()->user()->username ?? 'Admin' }}</div><div class="role">{{ auth()->user()->role }}</div></div><div class="admin-avatar"><span>{{ strtoupper(substr(auth()->user()->username ?? 'A', 0, 1)) }}</span></div></div>

        </div>

        @if (session('success'))
            <div class="alert alert-success" style="margin-bottom:16px;">
                <i class="fas fa-check-circle"></i> {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-error" style="margin-bottom:16px;">
                <i class="fas fa-exclamation-circle"></i>
                <strong>Gagal menyimpan:</strong>
                <ul style="margin:8px 0 0 18px;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="stats-grid">
            <div class="stat-card"><div class="stat-info"><h3 id="totalKeseluruhan">0</h3><p>Total Pegawai</p></div><div class="stat-icon" style="background:#e0f2fe"><i class="fas fa-users-cog" style="color:#0284c7"></i></div></div>
            <div class="stat-card"><div class="stat-info"><h3 id="totalKaryawan">0</h3><p>Total Karyawan</p></div><div class="stat-icon" style="background:#ede9fe"><i class="fas fa-users" style="color:#7c3aed"></i></div></div>
            <div class="stat-card"><div class="stat-info"><h3 id="totalMagang">0</h3><p>Total Magang</p></div><div class="stat-icon" style="background:#fce7f3"><i class="fas fa-user-graduate" style="color:#db2777"></i></div></div>
            <div class="stat-card"><div class="stat-info"><h3 id="totalAktif">0</h3><p>Karyawan Aktif</p></div><div class="stat-icon" style="background:#d1fae5"><i class="fas fa-user-check" style="color:#059669"></i></div></div>
            <div class="stat-card"><div class="stat-info"><h3 id="totalNonaktif">0</h3><p>Karyawan Nonaktif</p></div><div class="stat-icon" style="background:#fee2e2"><i class="fas fa-user-times" style="color:#dc2626"></i></div></div>
            <div class="stat-card"><div class="stat-info"><h3 id="totalDepartemen">0</h3><p>Departemen</p></div><div class="stat-icon" style="background:#ffedd5"><i class="fas fa-building" style="color:#ea580c"></i></div></div>
            <div class="stat-card"><div class="stat-info"><h3 id="totalJabatan">0</h3><p>Jabatan</p></div><div class="stat-icon" style="background:#fef3c7"><i class="fas fa-briefcase" style="color:#d97706"></i></div></div>
        </div>

        <div class="main-tabs">
            <button class="main-tab-btn active" onclick="switchTab('karyawan', this)"><i class="fas fa-users"></i>Karyawan</button>
            <button class="main-tab-btn" onclick="switchTab('jabatan', this)"><i class="fas fa-briefcase"></i>Jabatan</button>
            <button class="main-tab-btn" onclick="switchTab('departemen', this)"><i class="fas fa-building"></i>Departemen</button>
        </div>

    <!-- Section 1: Daftar Karyawan -->
    <div id="karyawanSection" class="tab-section active-section">
        <div class="content-card content-card--daftar-pegawai">
            <div class="content-card__pegawai-top">
                <div class="card-header">
                    <h2><i class="fas fa-list"></i> Daftar Karyawan & Magang</h2>
                    <div class="btn-group">
                        <button class="btn btn-primary" onclick="showTambahModal()"><i class="fas fa-plus"></i> Tambah Karyawan</button>
                        {{--  <button class="btn btn-success" onclick="importData()"><i class="fas fa-file-import"></i> Import</button>  --}}
                        <!-- Export Dropdown: Pilih PDF atau Excel -->
                        <div class="export-dropdown">
                            <button class="btn btn-warning" id="exportDropdownBtn" onclick="toggleExportDropdown()"><i class="fas fa-download"></i> Export ▼</button>
                            <div id="exportDropdownMenu" class="dropdown-menu">
                                <button onclick="exportToExcel()"><i class="fas fa-file-excel" style="color:#1e7e34;"></i> Export ke Excel (XLSX)</button>
                                <button onclick="exportToPDF()"><i class="fas fa-file-pdf" style="color:#dc2626;"></i> Export ke PDF</button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card-header" style="margin-top: -10px;">
                    <div class="search-box"><i class="fas fa-search"></i><input type="text" id="searchInput" placeholder="Cari karyawan..." onkeyup="searchKaryawan()"></div>
                </div>
                <div class="dept-tabs" id="deptTabs">
                    <button type="button" class="dept-pill active" onclick="switchPegawaiTab('magang', this)">Magang</button>
                    <button type="button" class="dept-pill" onclick="switchPegawaiTab('karyawan', this)">Karyawan</button>
                </div>
            </div>
            <div class="content-card__table-scroll">
                <div class="table-wrapper table-wrapper--pegawai-inner">
                    <table id="karyawanTable">
                        <thead id="karyawanTableHead"></thead>
                        <tbody id="tableBody"></tbody>
                    </table>
                </div>
            </div>
            <div class="pagination-wrapper" id="karyawanPaginationWrapper"></div>
        </div>
    </div>


    <!-- Section 2: Daftar Jabatan -->
    <div id="jabatanSection" class="tab-section">
        <div class="content-card">
            <div class="card-header">
                <h2><i class="fas fa-briefcase"></i> Daftar Jabatan</h2>
                <div class="btn-group">
                    <button class="btn btn-primary" onclick="showOptionModal('jabatan')"><i class="fas fa-plus"></i> Tambah Jabatan</button>
                </div>
            </div>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Jabatan</th>
                            <th>Gaji Pokok</th>
                            <th>Jumlah Karyawan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="jabatanTableBody">
                        @forelse($jabatan as $j)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $j->nama_jabatan }}</td>
                                <td>{{ $j->gaji_pokok }}</td>
                                <td>{{ $j->karyawan_count }}</td>
                                <td>
                                    <button
                                        class="btn btn-sm btn-warning"
                                        onclick="showEditOptionModal('jabatan', {{ $j->id_jabatan }}, @js($j->nama_jabatan), {{ $j->gaji_pokok }})"
                                    ><i class="fas fa-edit"></i></button>
                                    <button class="btn btn-sm btn-danger" onclick="deleteOption('jabatan', {{ $j->id_jabatan }})"><i class="fas fa-trash"></i></button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" style="text-align:center;padding:40px">Tidak ada data jabatan</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="pagination-wrapper" id="jabatanPaginationWrapper"></div>
        </div>
    </div>

    <!-- Section 3: Daftar Departemen -->
    <div id="departemenSection" class="tab-section">
        <div class="content-card">
            <div class="card-header">
                <h2><i class="fas fa-building"></i> Daftar Departemen</h2>
                <div class="btn-group">
                    <button class="btn btn-primary" onclick="showOptionModal('departemen')"><i class="fas fa-plus"></i> Tambah Departemen</button>
                </div>
            </div>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>

                            <th>No</th>
                            <th>Nama Departemen</th>
                            <th>Jumlah Karyawan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="departemenTableBody">
                        @forelse ($departemen as $d)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $d->nama_departemen }}</td>
                            <td>{{ $d->karyawan_count }}</td>
                            <td>
                                <button
                                    class="btn btn-sm btn-warning"
                                    onclick="showEditOptionModalDepartemen({{ $d->id_departemen }}, @js($d->nama_departemen))"
                                >
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button onclick="deleteDepartemen({{ $d->id_departemen }})" class="btn btn-sm btn-danger">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" style="text-align:center;padding:40px">Tidak ada data Departemen</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="pagination-wrapper" id="departemenPaginationWrapper"></div>
        </div>
    </div>
    </div>
</div>

<div id="optionModalJabatan" class="modal">
    <div class="modal-content modal-content-sm">
        <div class="modal-header">
            <h3 id="optionModalTitleJabatan">Tambah Opsi</h3>
            <span class="close" onclick="closeOptionModalJabatan()">&times;</span>
        </div>
        <div class="modal-body">
            <form id="jabatanForm">
                @csrf
                <input type="hidden" id="optionType">
                <input type="hidden" id="optionId">

                <div class="form-group">
                    <label for="nama_jabatan" id="optionLabel">Nama Jabatan *</label>
                    <input value="{{ old('nama_jabatan') }}" type="text" id="nama_jabatan" name="nama_jabatan" required placeholder="Masukkan nama jabatan">
                </div>
                <div class="form-group">
                    <label for="gaji_pokok">Gaji Pokok *</label>
                    <input value="{{ old('gaji_pokok') }}" type="number" id="gaji_pokok" name="gaji_pokok" required placeholder="Masukkan gaji pokok">
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%">
                    <i class="fas fa-save"></i> Simpan
                </button>
            </form>
        </div>
    </div>
</div>



<!-- Modal Departemen -->
<div id="optionModalDepartemen" class="modal">
    <div class="modal-content modal-content-sm">
        <div class="modal-header">
            <h3 id="optionModalTitleDepartemen">Tambah Departemen</h3>
            <span class="close" onclick="closeOptionModalDepartemen()">&times;</span>
        </div>

        <div class="modal-body">
            <form id="departemenForm">
                @csrf

                <!-- ID khusus departemen (FIX: tidak bentrok) -->
                <input type="hidden" id="departemenOptionId">

                <div class="form-group">
                    <label for="nama_departemen">Nama Departemen *</label>
                    <input
                        type="text"
                        id="nama_departemen"
                        name="nama_departemen"
                        required
                        placeholder="Masukkan nama departemen"
                    >
                </div>

                <button type="submit" class="btn btn-primary" style="width:100%">
                    <i class="fas fa-save"></i> Simpan
                </button>
            </form>
        </div>
    </div>
</div>



<!-- Modal Detail Karyawan/Magang -->
<div id="detailModal" class="modal">
    <div class="modal-content modal-content-sm">
        <div class="modal-header">
            <h3 id="detailModalTitle">Detail</h3>
            <span class="close" onclick="closeDetailModal()">&times;</span>
        </div>
        <div class="modal-body">
            <div id="detailNikRow" class="detail-row" style="display:flex; justify-content:space-between; margin-bottom:10px; padding-bottom:10px; border-bottom:1px solid #f1f5f9;">
                <strong>NIK</strong><span id="detailNik">-</span>
            </div>
            <div class="detail-row" style="display:flex; justify-content:space-between; margin-bottom:10px; padding-bottom:10px; border-bottom:1px solid #f1f5f9;">
                <strong>Nama</strong><span id="detailNama">-</span>
            </div>
            <div id="detailJabatanRow" class="detail-row" style="display:flex; justify-content:space-between; margin-bottom:10px; padding-bottom:10px; border-bottom:1px solid #f1f5f9;">
                <strong>Jabatan</strong><span id="detailJabatan">-</span>
            </div>
            <div class="detail-row" style="display:flex; justify-content:space-between; margin-bottom:10px; padding-bottom:10px; border-bottom:1px solid #f1f5f9;">
                <strong>Departemen</strong><span id="detailDepartemen">-</span>
            </div>
            <div class="detail-row" style="display:flex; justify-content:space-between; margin-bottom:10px; padding-bottom:10px; border-bottom:1px solid #f1f5f9;">
                <strong>No HP</strong><span id="detailNoHp">-</span>
            </div>
            <div class="detail-row" style="display:flex; justify-content:space-between; margin-bottom:10px; padding-bottom:10px; border-bottom:1px solid #f1f5f9;">
                <strong>Jenis Kelamin</strong><span id="detailJenisKelamin">-</span>
            </div>
            <div id="detailTanggalBergabungRow" class="detail-row" style="display:flex; justify-content:space-between; margin-bottom:10px; padding-bottom:10px; border-bottom:1px solid #f1f5f9;">
                <strong>Tanggal Bergabung</strong><span id="detailTanggalBergabung">-</span>
            </div>
            <div id="detailStatusRow" class="detail-row" style="display:flex; justify-content:space-between; margin-bottom:10px; padding-bottom:10px; border-bottom:1px solid #f1f5f9;">
                <strong>Status</strong><span id="detailStatus">-</span>
            </div>
            {{--  <div class="detail-row" style="display:flex; justify-content:space-between; margin-bottom:10px; padding-bottom:10px; border-bottom:1px solid #f1f5f9;">
                <strong>Total Gaji</strong><span id="detailTotalGaji">-</span>
            </div>  --}}


            <div id="detailMagangGroup" style="display:none; border-top:1px solid #e2e8f0; margin-top:12px; padding-top:12px;">
                <div class="detail-row" style="display:flex; justify-content:space-between; margin-bottom:10px; padding-bottom:10px; border-bottom:1px solid #f1f5f9;">
                    <strong>Asal Sekolah</strong><span id="detailAsalSekolah">-</span>
                </div>
                <div class="detail-row" style="display:flex; justify-content:space-between; margin-bottom:10px; padding-bottom:10px; border-bottom:1px solid #f1f5f9;">
                    <strong>Pembimbing</strong><span id="detailPembimbing">-</span>
                </div>
                <div class="detail-row" style="display:flex; justify-content:space-between; margin-bottom:10px; padding-bottom:10px; border-bottom:1px solid #f1f5f9;">
                    <strong>Tanggal Mulai</strong><span id="detailTanggalMulai">-</span>
                </div>
                <div class="detail-row" style="display:flex; justify-content:space-between;">
                    <strong>Tanggal Selesai</strong><span id="detailTanggalSelesai">-</span>
                </div>
                <div class="detail-row" style="display:flex; justify-content:space-between; margin-bottom:10px;">
                <strong>Shift Aktif</strong><span id="detailShiftAktif">-</span>
            </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Karyawan Form -->

<div id="karyawanModal" class="modal">
    <div class="modal-content modal-content-sm">
        <div class="modal-header">
            <h3 id="modalTitle">Tambah Karyawan</h3>
            <span class="close" onclick="closeModal()">&times;</span>
        </div>
        <div class="modal-body">
            <form id="karyawanForm">
                <input type="hidden" id="karyawanId">
                <div class="form-group">
                    <label for="nama">Nama Lengkap *</label>
                    <input type="text" id="nama" required placeholder="Masukkan nama lengkap">
                </div>
                <div class="form-group" id="jabatanGroup">
                    <label for="jabatan">Jabatan *</label>
                    <select id="jabatan" required>
                        <option value="" disabled selected>Pilih jabatan</option>
                        @foreach ($jabatan as $j)
                            <option value="{{ $j->nama_jabatan }}">{{ $j->nama_jabatan }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label for="departemen">Departemen *</label>
                    <select id="departemen" required>
                        <option value="" disabled selected>Pilih departemen</option>
                        @foreach ($departemen as $d)
                            <option value="{{ $d->nama_departemen }}">{{ $d->nama_departemen }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label for="nohp">No HP *</label>
                    <input type="text" id="nohp" required placeholder="Masukkan No HP"
                           inputmode="numeric" maxlength="12"
                           oninput="this.value = this.value.replace(/\D/g, '').slice(0, 12)">
                </div>
                <div class="form-group">
                    <label for="jenisKelamin">Jenis Kelamin *</label>
                    <select id="jenisKelamin" required>
                        <option value="" disabled selected>Pilih jenis kelamin</option>
                        <option value="Laki-laki">Laki-laki</option>
                        <option value="Perempuan">Perempuan</option>
                    </select>
                </div>
                <div class="form-group" id="jenisPegawaiGroup">
                    <label for="jenisPegawai">Status Pegawai *</label>
                    <select id="jenisPegawai" required>
                        <option value="" disabled selected>Pilih status pegawai</option>
                        <option value="hrd">HRD</option>
                        <option value="karyawan">Karyawan</option>
                        <option value="magang">Magang</option>
                    </select>
                </div>
                <div class="form-group" id="asalSekolahGroup" style="display:none;">
                    <label for="asalSekolah">Asal Sekolah *</label>
                    <input type="text" id="asalSekolah" placeholder="Masukkan asal sekolah">
                </div>
                <div class="form-group" id="pembimbingGroup" style="display:none;">
                    <label for="namaPembimbing">Nama Pembimbing *</label>
                    <input type="text" id="namaPembimbing" placeholder="Masukkan nama pembimbing">
                </div>
                <div class="form-group" id="tanggalMulaiGroup" style="display:none;">
                    <label for="tanggalMulai">Tanggal Mulai *</label>
                    <input type="date" id="tanggalMulai" placeholder="Masukkan tanggal mulai">
                </div>
                <div class="form-group" id="tanggalSelesaiGroup" style="display:none;">
                    <label for="tanggalSelesai">Tanggal Selesai *</label>
                    <input type="date" id="tanggalSelesai" placeholder="Masukkan tanggal selesai">
                </div>
                <div class="form-group" id="shiftAwalGroup" style="display:none;">
                    <label for="shiftAwal">Shift Awal *</label>
                    <select id="shiftAwal">
                        <option value="" disabled selected>Pilih shift awal</option>
                        @foreach ($shifts as $s)
                            <option value="{{ $s->id_shift }}">
                                {{ $s->nama_shift }} ({{ \Carbon\Carbon::parse($s->jam_masuk)->format('H:i') }} - {{ \Carbon\Carbon::parse($s->jam_keluar)->format('H:i') }})
                            </option>
                        @endforeach
                    </select>
                    <small style="color:#64748b;">Shift tempat magang ini mulai. Rotasi mingguan otomatis dihitung dari sini.</small>
                    <small id="shiftAwalNote" style="display:none; color:#b45309;">Shift awal sudah pernah ditentukan dan tidak bisa diubah lagi, supaya riwayat rotasi & hitungan gaji yang sudah tercatat tetap konsisten.</small>
                </div>
                <div class="form-group" id="nikGroup">
                    <label for="nik">NIK *</label>
                    <input type="text" id="nik" placeholder="Masukkan NIK" autocomplete="off">
                </div>
                <div class="form-group" id="tanggalBergabungGroup" style="display:none;">
                    <label for="tanggalBergabung">Tanggal Bergabung *</label>
                    <input type="date" id="tanggalBergabung" placeholder="Masukkan tanggal bergabung">
                </div>
                <div class="form-group" id="statusGroup" style="display:none;">
                    <label for="status">Status *</label>
                    <select id="status">
                        <option value="" disabled selected>Pilih status</option>
                        <option value="aktif">Aktif</option>
                        <option value="nonaktif">Nonaktif</option>
                    </select>
                </div>

                <div class="form-group" id="passwordGroup">
                    <label for="password">Password Login *</label>
                    <input type="password" id="password" required placeholder="Masukkan password">
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%">
                    <i class="fas fa-save"></i> Simpan Data
                </button>
            </form>
        </div>
    </div>
</div>

<script>
    window.dataKaryawanApiUrl = "{{ route('hrd.data-karyawan.index') }}";
    window.dataKaryawanExportPdfUrl = "{{ route('hrd.data-karyawan.export-pdf') }}";
    window.jabatanApiUrl = "{{ route('hrd.jabatan.index') }}";
    window.DepartemenApiUrl = "{{ route('hrd.departemen.index') }}";

    window.magangApiUrl = "{{ route('hrd.magang.index') }}";

    // Data jabatan & departemen dari server, dipakai untuk render tabel + pagination
    // di public/js-hrd/data.js (karena file .js murni tidak bisa baca variabel Blade).
    window.jabatanData = @json($jabatan);
    window.departemenData = @json($departemen);
</script>
<script src="{{ asset('js-hrd/data.js') }}"></script>
</body>
</html>
