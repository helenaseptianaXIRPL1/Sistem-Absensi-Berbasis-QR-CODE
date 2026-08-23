@section('sidebar')

<head>
<link rel="stylesheet" href="{{ asset('sidebark.css') }}">
</head>

    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <div class="logo-icon"><i class="fas fa-qrcode"></i></div>
            <div class="logo-text">QR Absen</div>
        </div>
        <ul class="nav-menu">
             <li class="nav-item {{ request()->routeIs('karyawan.dashboard') ? 'active' : '' }}">
                <a href="{{ route('karyawan.dashboard') }}">
                    <i class="fas fa-home"></i><span class="nav-text"> Home</span>
                </a>
            </li>
            <li class="nav-item {{ request()->routeIs('karyawan.kehadiran') ? 'active' : '' }}">
                <a href="{{ route('karyawan.kehadiran') }}">
                    <i class="fas fa-calendar-check"></i><span class="nav-text"> Kehadiran</span>
                </a>
            </li>
            {{--  <li class="nav-item {{ request()->routeIs('karyawan.pengajuan-lembur') ? 'active' : '' }}">
                <a href="{{ route('karyawan.pengajuan-lembur') }}">
                    <i class="fas fa-clock"></i><span class="nav-text"> Pengajuan Lembur</span>
                </a>
            </li>  --}}
            <li class="nav-item {{ request()->routeIs('karyawan.notifikasi') ? 'active' : '' }}">
                <a href="{{ route('karyawan.notifikasi') }}">
                    <i class="fas fa-bell"></i><span class="nav-text"> Notifikasi</span>
                </a>
            </li>
            <li class="nav-item nav-item-logout">
                <form action="{{ route('logout') }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin logout?');">
                    @csrf
                    <button type="submit" class="nav-link nav-link-logout">
                        <i class="fas fa-right-from-bracket"></i><span class="nav-text">Logout</span>
                    </button>
                </form>
            </li>
        </ul>
        <button class="sidebar-toggle" id="sidebarToggleBtn">
            <i class="fas fa-chevron-right" id="toggleIcon"></i>
        </button>
    </aside>

    <div class="sidebar-overlay" id="sidebarOverlay"></div>

@endsection