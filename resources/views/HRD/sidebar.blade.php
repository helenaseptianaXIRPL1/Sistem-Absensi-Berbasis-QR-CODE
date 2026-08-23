
@section('sidebar')

<head>
     <!-- Custom CSS -->
    <link rel="stylesheet" href="{{ asset('sidebar.css') }}">
</head>

<div class="sidebar">
        <div class="logo"><i class="fas fa-qrcode"></i><h2>SISTEM PRESENSI</h2></div>
        <ul class="nav-menu">
            <li class="nav-item"><a href="{{ route('hrd.dashboard') }}" class="nav-link {{ request()->routeIs('hrd.dashboard') ? 'active' : '' }}"><i class="fas fa-tachometer-alt"></i><span>Home</span></a></li>
            <li class="nav-item"><a href="{{ route('hrd.data-karyawan') }}" class="nav-link {{ request()->routeIs('hrd.data-karyawan') ? 'active' : '' }}"><i class="fas fa-users"></i><span>Manajemen Data</span></a></li>
            <li class="nav-item"><a href="{{ route('hrd.shift') }}" class="nav-link {{ request()->routeIs('hrd.shift') ? 'active' : '' }}"><i class="fas fa-clock"></i><span>Jadwal Shift</span></a></li>
            <li class="nav-item"><a href="{{ route('hrd.generate-qr') }}" class="nav-link {{ request()->routeIs('hrd.generate-qr') ? 'active' : '' }}"><i class="fas fa-qrcode"></i><span>Generate QR</span></a></li>
            <li class="nav-item"><a href="{{ route('hrd.laporan') }}" class="nav-link {{ request()->routeIs('hrd.laporan') ? 'active' : '' }}"><i class="fas fa-calendar-check"></i><span>Riwayat Kehadiran</span></a></li>
            <li class="nav-item"><a href="{{ route('hrd.penggajian') }}" class="nav-link {{ request()->routeIs('hrd.penggajian*') ? 'active' : '' }}"><i class="fas fa-money-bill"></i><span>Penggajian</span></a></li>
            {{--  <li class="nav-item"><a href="{{ route('hrd.lembur') }}" class="nav-link {{ request()->routeIs('hrd.lembur') ? 'active' : '' }}"><i class="fas fa-clipboard-list"></i><span>Jadwal Lembur</span></a></li>
            <li class="nav-item"><a href="{{ route('hrd.pengaturan-jadwal') }}" class="nav-link {{ request()->routeIs('hrd.pengaturan-jadwal') ? 'active' : '' }}"><i class="fas fa-calendar-alt"></i><span>Pengaturan Jadwal</span></a></li>  --}}
            <li class="nav-item nav-item-logout">
                <form action="{{ route('logout') }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin logout?');">
                    @csrf
                    <button type="submit" class="nav-link nav-link-logout">
                        <i class="fas fa-right-from-bracket"></i><span>Logout</span>
                    </button>
                </form>
            </li>
        </ul>
    </div>
@endsection

@section('sidebar')

<head>
     <!-- Custom CSS -->
    <link rel="stylesheet" href="{{ asset('sidebar.css') }}">
</head>

<div class="sidebar">
        <div class="logo"><i class="fas fa-qrcode"></i><h2>SISTEM PRESENSI</h2></div>
        <ul class="nav-menu">
            <li class="nav-item"><a href="{{ route('hrd.dashboard') }}" class="nav-link {{ request()->routeIs('hrd.dashboard') ? 'active' : '' }}"><i class="fas fa-tachometer-alt"></i><span>Home</span></a></li>
            <li class="nav-item"><a href="{{ route('hrd.data-karyawan') }}" class="nav-link {{ request()->routeIs('hrd.data-karyawan') ? 'active' : '' }}"><i class="fas fa-users"></i><span>Manajemen Data</span></a></li>
            <li class="nav-item"><a href="{{ route('hrd.shift') }}" class="nav-link {{ request()->routeIs('hrd.shift') ? 'active' : '' }}"><i class="fas fa-clock"></i><span>Jadwal Shift</span></a></li>
            <li class="nav-item"><a href="{{ route('hrd.generate-qr') }}" class="nav-link {{ request()->routeIs('hrd.generate-qr') ? 'active' : '' }}"><i class="fas fa-qrcode"></i><span>Generate QR</span></a></li>
            <li class="nav-item"><a href="{{ route('hrd.laporan') }}" class="nav-link {{ request()->routeIs('hrd.laporan') ? 'active' : '' }}"><i class="fas fa-calendar-check"></i><span>Riwayat Kehadiran</span></a></li>
            <li class="nav-item"><a href="{{ route('hrd.penggajian') }}" class="nav-link {{ request()->routeIs('hrd.penggajian*') ? 'active' : '' }}"><i class="fas fa-money-bill"></i><span>Penggajian</span></a></li>
            {{--  <li class="nav-item"><a href="{{ route('hrd.lembur') }}" class="nav-link {{ request()->routeIs('hrd.lembur') ? 'active' : '' }}"><i class="fas fa-clipboard-list"></i><span>Jadwal Lembur</span></a></li>
            <li class="nav-item"><a href="{{ route('hrd.pengaturan-jadwal') }}" class="nav-link {{ request()->routeIs('hrd.pengaturan-jadwal') ? 'active' : '' }}"><i class="fas fa-calendar-alt"></i><span>Pengaturan Jadwal</span></a></li>  --}}
            <li class="nav-item nav-item-logout">
                <form action="{{ route('logout') }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin logout?');">
                    @csrf
                    <button type="submit" class="nav-link nav-link-logout">
                        <i class="fas fa-right-from-bracket"></i><span>Logout</span>
                    </button>
                </form>
            </li>
        </ul>
    </div>
@endsection
