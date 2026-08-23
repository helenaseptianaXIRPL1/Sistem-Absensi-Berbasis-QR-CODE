@include('HRD.sidebar')

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Rekap Penggajian Magang - Worky Absensi</title>
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="{{ asset('css-hrd/penggajian.css') }}">
</head>
<body>
<div class="dashboard-container">
    @yield('sidebar')

    <div class="main-content">
        <div class="top-bar">
            <div class="page-title">
                <h1>Rekap Penggajian Magang</h1>
                <p>Gaji anak magang dihitung per periode 2 mingguan</p>
            </div>
            <div class="admin-info">
                <div class="admin-name"><div class="name">{{ auth()->user()->username ?? 'Admin HRD' }}</div><div class="role">HRD</div></div>
                <div class="admin-avatar"><span>{{ strtoupper(substr(auth()->user()->username ?? 'A', 0, 1)) }}</span></div>
            </div>
        </div>

        @if(session('success'))
            <div class="alert-banner success"><i class="fas fa-check-circle"></i> {{ session('success') }}</div>
        @endif

        <!-- Generate Periode Baru -->
        <div class="content-card" style="margin-bottom:24px;">
            <div class="card-header">
                <h2><i class="fas fa-calendar-plus"></i> Generate Gaji Periode</h2>
            </div>
            <form method="POST" action="{{ route('hrd.penggajian.generate') }}" class="filter-bar" style="margin-bottom:0;" onsubmit="return confirm('Generate/hitung ulang gaji semua magang untuk periode ini?');">
                @csrf
                <div class="filter-group">
                    <label><i class="fas fa-calendar"></i> Periode Mulai</label>
                    <input type="date" name="periode_mulai" value="{{ $defaultMulai }}" required>
                </div>
                <div class="filter-group">
                    <label><i class="fas fa-calendar"></i> Periode Selesai</label>
                    <input type="date" name="periode_selesai" value="{{ $defaultSelesai }}" required>
                </div>
                <button type="submit" class="btn-reset" style="background:#0f172a; color:white;">
                    <i class="fas fa-sync-alt"></i> Generate / Hitung Ulang
                </button>
            </form>
            <p style="font-size:12px; color:#64748b; margin-top:12px;">
                <i class="fas fa-circle-info"></i> Kalau periode yang sama sudah pernah digenerate, datanya akan dihitung ulang berdasarkan kehadiran &amp; lembur terbaru (status pembayaran yang sudah ada tidak berubah).
            </p>
        </div>

        @if($daftarPeriode->isEmpty())
            <div class="content-card">
                <p style="text-align:center; padding:40px; color:#64748b;">Belum ada periode gaji yang digenerate. Gunakan form di atas untuk mulai.</p>
            </div>
        @else
            <!-- Pilih Periode -->
            <form method="GET" action="{{ route('hrd.penggajian') }}" class="filter-bar">
                <div class="filter-group">
                    <label><i class="fas fa-layer-group"></i> Pilih Periode</label>
                    <select name="periode" onchange="const [m,s]=this.value.split('|'); this.form.periode_mulai.value=m; this.form.periode_selesai.value=s; this.form.submit();">
                        @foreach($daftarPeriode as $p)
                            @php $val = $p->periode_mulai->toDateString().'|'.$p->periode_selesai->toDateString(); @endphp
                            <option value="{{ $val }}" {{ ($periodeMulai === $p->periode_mulai->toDateString() && $periodeSelesai === $p->periode_selesai->toDateString()) ? 'selected' : '' }}>
                                {{ $p->periode_mulai->format('d M Y') }} - {{ $p->periode_selesai->format('d M Y') }}
                            </option>
                        @endforeach
                    </select>
                    <input type="hidden" name="periode_mulai" value="{{ $periodeMulai }}">
                    <input type="hidden" name="periode_selesai" value="{{ $periodeSelesai }}">
                </div>
                <div class="filter-group">
                    <label><i class="fas fa-search"></i> Cari Nama</label>
                    <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama magang...">
                </div>
                <div class="filter-group">
                    <label><i class="fas fa-building"></i> Departemen</label>
                    <select name="departemen">
                        <option value="">Semua Departemen</option>
                        @foreach($departemen as $dep)
                            <option value="{{ $dep->id_departemen }}" {{ (string) $departemenId === (string) $dep->id_departemen ? 'selected' : '' }}>
                                {{ $dep->nama_departemen }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="filter-group">
                    <label><i class="fas fa-money-check"></i> Status Bayar</label>
                    <select name="status">
                        <option value="all" {{ $status === 'all' ? 'selected' : '' }}>Semua</option>
                        <option value="belum_dibayar" {{ $status === 'belum_dibayar' ? 'selected' : '' }}>Belum Dibayar</option>
                        <option value="dibayar" {{ $status === 'dibayar' ? 'selected' : '' }}>Sudah Dibayar</option>
                    </select>
                </div>
                <button type="submit" class="btn-reset"><i class="fas fa-filter"></i> Filter</button>
            </form>

            <!-- Statistik Periode -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-info">
                        <h3>{{ $totalMagang }}</h3>
                        <p>Anak Magang Periode Ini</p>
                    </div>
                    <div class="stat-icon" style="background:#dbeafe;"><i class="fas fa-users" style="color:#2563eb"></i></div>
                </div>
                <div class="stat-card">
                    <div class="stat-info">
                        <h3>Rp {{ number_format($totalGajiPeriode, 0, ',', '.') }}</h3>
                        <p>Total Gaji Periode Ini</p>
                    </div>
                    <div class="stat-icon" style="background:#ede9fe;"><i class="fas fa-calculator" style="color:#7c3aed"></i></div>
                </div>
                <div class="stat-card">
                    <div class="stat-info">
                        <h3>Rp {{ number_format($sudahDibayar->sum('total_gaji'), 0, ',', '.') }}</h3>
                        <p>Sudah Dibayar ({{ $sudahDibayar->count() }} orang)</p>
                    </div>
                    <div class="stat-icon" style="background:#d1fae5;"><i class="fas fa-check-circle" style="color:#059669"></i></div>
                </div>
                <div class="stat-card">
                    <div class="stat-info">
                        <h3>Rp {{ number_format($belumDibayar->sum('total_gaji'), 0, ',', '.') }}</h3>
                        <p>Belum Dibayar ({{ $belumDibayar->count() }} orang)</p>
                    </div>
                    <div class="stat-icon" style="background:#fef3c7;"><i class="fas fa-clock" style="color:#d97706"></i></div>
                </div>
            </div>

            <!-- Tabel Rekap Gaji -->
            <div class="content-card">
                <div class="card-header">
                    <h2><i class="fas fa-money-bill-wave"></i> Detail Gaji Magang</h2>
                    <div class="header-actions">
                        <a href="{{ route('hrd.penggajian.export.excel') }}?{{ request()->getQueryString() }}" class="btn-export" style="background:#107c41; color:white;">
                            <i class="fas fa-file-excel"></i> Export Excel
                        </a>
                        <a href="{{ route('hrd.penggajian.export.pdf') }}?{{ request()->getQueryString() }}" class="btn-export" style="background:#dc3545; color:white;">
                            <i class="fas fa-file-pdf"></i> Export PDF
                        </a>
                    </div>
                </div>

                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama</th>
                                <th>Departemen</th>
                                <th class="text-right">Gaji Pokok/Hari</th>
                                <th class="text-center">Hadir</th>
                                <th class="text-center">Tidak Hadir</th>
                                <th class="text-center">Izin/Sakit</th>
                                {{--  <th class="text-center">Jam Lembur</th>  --}}
                                <th class="text-right">Total Gaji</th>
                                <th class="text-center">Status</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($data as $row)
                                <tr>
                                    <td>{{ ($data->currentPage() - 1) * $data->perPage() + $loop->iteration }}</td>
                                    <td><strong>{{ $row->user->username ?? '-' }}</strong></td>
                                    <td>{{ $row->magang->departemen->nama_departemen ?? '-' }}</td>
                                    <td class="text-right font-mono">Rp {{ number_format($row->gaji_pokok_per_hari, 0, ',', '.') }}</td>
                                    <td class="text-center">{{ $row->jumlah_hadir }} hari</td>
                                    <td class="text-center">{{ $row->jumlah_alpha }} hari</td>
                                    <td class="text-center">{{ $row->jumlah_izin_sakit }} hari</td>
                                    {{--  <td class="text-center">{{ number_format($row->jam_lembur, 1) }} jam</td>  --}}
                                    <td class="text-right font-mono" style="font-weight:700;">Rp {{ number_format($row->total_gaji, 0, ',', '.') }}</td>
                                    <td class="text-center">
                                        @if($row->status === 'dibayar')
                                            <span class="badge badge-approved">Dibayar</span>
                                        @else
                                            <span class="badge badge-pending">Belum Dibayar</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <div class="action-buttons" style="justify-content:center;">
                                            <form method="POST" action="{{ route('hrd.penggajian.toggle-pay', $row->id) }}" onsubmit="return confirm('{{ $row->status === 'dibayar' ? 'Batalkan status dibayar?' : 'Tandai sudah dibayar?' }}');">
                                                @csrf
                                                @if($row->status === 'dibayar')
                                                    <button type="submit" class="btn-sm btn-reject" title="Batalkan status dibayar"><i class="fas fa-rotate-left"></i></button>
                                                @else
                                                    <button type="submit" class="btn-sm btn-approve" title="Tandai sudah dibayar"><i class="fas fa-check"></i></button>
                                                @endif
                                            </form>
                                            <a href="{{ route('hrd.penggajian.slip', $row->id) }}" class="btn-sm btn-view" title="Cetak Slip Gaji"><i class="fas fa-file-pdf"></i></a>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="11" style="text-align:center; padding:40px;">Tidak ada data untuk periode/filter ini</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($data->hasPages())
                    <div class="pagination-wrapper">
                        <div class="pagination-info">
                            Menampilkan {{ $data->firstItem() ?? 0 }}–{{ $data->lastItem() ?? 0 }} dari {{ $data->total() }} data
                        </div>
                        <div class="pagination-links">
                            @if($data->onFirstPage())
                                <span class="page-btn disabled"><i class="fas fa-chevron-left"></i></span>
                            @else
                                <a href="{{ $data->previousPageUrl() }}" class="page-btn"><i class="fas fa-chevron-left"></i></a>
                            @endif

                            @foreach($data->getUrlRange(max(1, $data->currentPage() - 2), min($data->lastPage(), $data->currentPage() + 2)) as $page => $url)
                                <a href="{{ $url }}" class="page-btn {{ $page === $data->currentPage() ? 'active' : '' }}">{{ $page }}</a>
                            @endforeach

                            @if($data->hasMorePages())
                                <a href="{{ $data->nextPageUrl() }}" class="page-btn"><i class="fas fa-chevron-right"></i></a>
                            @else
                                <span class="page-btn disabled"><i class="fas fa-chevron-right"></i></span>
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        @endif
    </div>
</div>
</body>
</html>
