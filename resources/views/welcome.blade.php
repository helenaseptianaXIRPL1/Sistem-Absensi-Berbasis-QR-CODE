<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Worky - Solusi Manajemen SDM Modern</title>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,500;14..32,600;14..32,700;14..32,800;14..32,900&display=swap" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <!-- AOS Animation -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #ffffff;
            color: #0a0f1c;
            overflow-x: hidden;
        }

        html {
            scroll-behavior: smooth;
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }
        ::-webkit-scrollbar-track {
            background: #f1f1f1;
        }
        ::-webkit-scrollbar-thumb {
            background: #3b82f6;
            border-radius: 10px;
        }

        /* Navbar Premium */
        .navbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
            padding: 16px 32px;
            transition: all 0.1s ease;
        }

        .nav-container {
            max-width: 1280px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .logo-icon {
            width: 38px;
            height: 38px;
            background: linear-gradient(135deg, #3b82f6, #1d4ed8);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            color: white;
        }

        .logo-text {
            font-size: 24px;
            font-weight: 800;
            background: linear-gradient(135deg, #0f172a, #3b82f6);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .nav-links {
            display: flex;
            gap: 32px;
            align-items: center;
        }

        .nav-links a {
            text-decoration: none;
            font-weight: 500;
            color: #334155;
            transition: 0.1s;
        }

        .nav-links a:hover {
            color: #3b82f6;
        }

        .btn-login {
            background: transparent;
            border: 1.5px solid #e2e8f0;
            padding: 8px 20px;
            border-radius: 40px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.1s;
        }

        .btn-login:hover {
            border-color: #3b82f6;
            color: #3b82f6;
        }

        .btn-register {
            background: #0f172a;
            color: white;
            border: none;
            padding: 8px 24px;
            border-radius: 40px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.1s;
        }

        .btn-register:hover {
            background: #1e293b;
            transform: translateY(-2px);
        }

        /* Hero Section */
        .hero {
            min-height: 100vh;
            display: flex;
            align-items: center;
            max-width: 1280px;
            margin: 0 auto;
            padding: 120px 32px 80px;
            gap: 60px;
            flex-wrap: wrap;
        }

        .hero-left {
            flex: 1;
            min-width: 300px;
        }

        .hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(59, 130, 246, 0.1);
            padding: 6px 16px;
            border-radius: 60px;
            font-size: 13px;
            font-weight: 500;
            color: #2563eb;
            margin-bottom: 28px;
        }

        .hero-left h1 {
            font-size: 56px;
            font-weight: 800;
            line-height: 1.2;
            margin-bottom: 24px;
            letter-spacing: -1px;
        }

        .gradient-text {
            background: linear-gradient(135deg, #3b82f6, #8b5cf6);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .hero-left p {
            font-size: 18px;
            color: #5b6e8c;
            line-height: 1.6;
            margin-bottom: 32px;
            max-width: 500px;
        }

        .hero-buttons {
            display: flex;
            gap: 16px;
            flex-wrap: wrap;
            margin-bottom: 40px;
        }

        .btn-primary {
            background: #0f172a;
            color: white;
            padding: 14px 32px;
            border-radius: 60px;
            font-weight: 600;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s;
        }

        .btn-primary:hover {
            background: #1e293b;
            transform: translateY(-2px);
            box-shadow: 0 10px 20px -5px rgba(0, 0, 0, 0.15);
        }

        .btn-outline {
            background: transparent;
            border: 1.5px solid #cbd5e1;
            color: #1e293b;
            padding: 14px 32px;
            border-radius: 60px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            transition: 0.3s;
        }

        .btn-outline:hover {
            border-color: #3b82f6;
            color: #3b82f6;
            transform: translateY(-2px);
        }

        .trust-badge {
            display: flex;
            align-items: center;
            gap: 24px;
            flex-wrap: wrap;
        }

        .trust-badge span {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            color: #5b6e8c;
        }

        .trust-badge i {
            color: #22c55e;
        }

        .hero-right {
            flex: 1;
            min-width: 300px;
            position: relative;
        }

        .dashboard-preview {
            background: linear-gradient(135deg, #f8fafc, #ffffff);
            border-radius: 32px;
            padding: 24px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            border: 1px solid rgba(59, 130, 246, 0.2);
            position: relative;
        }

        .preview-header {
            display: flex;
            gap: 8px;
            margin-bottom: 24px;
        }

        .preview-dot {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: #cbd5e1;
        }

        .preview-stats {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
            margin-bottom: 20px;
        }

        .stat-block {
            background: #f1f5f9;
            border-radius: 16px;
            padding: 16px;
            height: 80px;
        }

        .chart-preview {
            background: linear-gradient(90deg, #3b82f6, #8b5cf6);
            height: 100px;
            border-radius: 20px;
            margin-bottom: 16px;
        }

        .table-preview {
            background: #f8fafc;
            border-radius: 16px;
            padding: 12px;
        }

        .table-row {
            height: 10px;
            background: #e2e8f0;
            border-radius: 6px;
            margin-bottom: 10px;
        }

        /* Features Section */
        .features {
            padding: 100px 32px;
            background: #f8fafc;
        }

        .section-container {
            max-width: 1280px;
            margin: 0 auto;
        }

        .section-header {
            text-align: center;
            margin-bottom: 60px;
        }

        .section-header h2 {
            font-size: 40px;
            font-weight: 800;
            margin-bottom: 16px;
        }

        .section-header p {
            color: #5b6e8c;
            max-width: 600px;
            margin: 0 auto;
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 32px;
        }

        .feature-card {
            background: white;
            border-radius: 28px;
            padding: 32px;
            transition: all 0.3s;
            border: 1px solid #eef2ff;
        }

        .feature-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 30px -12px rgba(0, 0, 0, 0.1);
            border-color: #3b82f6;
        }

        .feature-icon {
            width: 64px;
            height: 64px;
            background: linear-gradient(135deg, #eef2ff, #dbeafe);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 24px;
        }

        .feature-icon i {
            font-size: 30px;
            color: #3b82f6;
        }

        .feature-card h3 {
            font-size: 22px;
            margin-bottom: 12px;
        }

        .feature-card p {
            color: #5b6e8c;
            line-height: 1.5;
        }

        /* Stats Section */
        .stats-section {
            padding: 80px 32px;
            background: linear-gradient(135deg, #0f172a, #1e293b);
            color: white;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 48px;
            text-align: center;
        }

        .stat-number {
            font-size: 48px;
            font-weight: 800;
            margin-bottom: 8px;
        }

        .stat-label {
            color: #94a3b8;
            font-weight: 500;
        }

        /* Testimonials */
        .testimonials {
            padding: 100px 32px;
            background: white;
        }

        .testimonials-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 32px;
        }

        .testimonial-card {
            background: #f8fafc;
            border-radius: 28px;
            padding: 32px;
            border: 1px solid #eef2ff;
            transition: 0.3s;
        }

        .testimonial-card:hover {
            transform: translateY(-4px);
        }

        .quote-icon {
            font-size: 32px;
            color: #3b82f6;
            opacity: 0.4;
            margin-bottom: 16px;
        }

        .testimonial-text {
            font-size: 16px;
            line-height: 1.6;
            color: #334155;
            margin-bottom: 24px;
        }

        .testimonial-author {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .author-avatar {
            width: 48px;
            height: 48px;
            background: linear-gradient(135deg, #3b82f6, #8b5cf6);
            border-radius: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            color: white;
        }

        .author-info h4 {
            font-size: 16px;
            font-weight: 700;
        }

        .author-info p {
            font-size: 13px;
            color: #5b6e8c;
        }

        /* CTA Section */
        .cta-section {
            padding: 80px 32px;
            background: linear-gradient(135deg, #0f172a, #1e293b);
            margin: 0 32px 60px;
            border-radius: 48px;
        }

        .cta-content {
            text-align: center;
            color: white;
            max-width: 700px;
            margin: 0 auto;
        }

        .cta-content h2 {
            font-size: 36px;
            font-weight: 800;
            margin-bottom: 16px;
        }

        .cta-content p {
            color: #94a3b8;
            margin-bottom: 32px;
        }

        .btn-cta {
            background: white;
            color: #0f172a;
            padding: 14px 36px;
            border-radius: 60px;
            font-weight: 700;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            transition: 0.3s;
        }

        .btn-cta:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px -5px rgba(255, 255, 255, 0.2);
        }

        /* Footer */
        .footer {
            background: #f8fafc;
            padding: 60px 32px 32px;
            border-top: 1px solid #eef2ff;
        }

        .footer-container {
            max-width: 1280px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 48px;
        }

        .footer-col h4 {
            font-size: 14px;
            font-weight: 700;
            margin-bottom: 20px;
            color: #0f172a;
        }

        .footer-col a {
            display: block;
            color: #5b6e8c;
            text-decoration: none;
            margin-bottom: 12px;
            font-size: 14px;
            transition: 0.2s;
        }

        .footer-col a:hover {
            color: #3b82f6;
        }

        .social-links {
            display: flex;
            gap: 16px;
        }

        .social-links a {
            width: 36px;
            height: 36px;
            background: #e2e8f0;
            border-radius: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .copyright {
            text-align: center;
            padding-top: 40px;
            margin-top: 40px;
            border-top: 1px solid #e2e8f0;
            color: #94a3b8;
            font-size: 13px;
        }

        /* Mobile Menu */
        .mobile-menu-btn {
            display: none;
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
        }

        @media (max-width: 768px) {
            .nav-links {
                display: none;
            }
            .mobile-menu-btn {
                display: block;
            }
            .hero-left h1 {
                font-size: 36px;
            }
            .hero {
                flex-direction: column;
                text-align: center;
            }
            .hero-buttons {
                justify-content: center;
            }
            .trust-badge {
                justify-content: center;
            }
            .section-header h2 {
                font-size: 28px;
            }
            .cta-section {
                margin: 0 16px 40px;
            }
            .cta-content h2 {
                font-size: 24px;
            }
        }
    </style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar">
    <div class="nav-container">
        <div class="logo">
            <div class="logo-icon"><i class="fas fa-briefcase"></i></div>
            <span class="logo-text">Worky</span>
        </div>
        {{-- <div class="nav-links">
            <a href="#home">Beranda</a>
            <a href="#features">Fitur</a>
            <a href="#testimonials">Testimoni</a>
            <a href="#contact">Kontak</a>
            <button class="btn-login" onclick="window.location.href='{{ route('login') }}'">Masuk</button>
            <button class="btn-register" onclick="window.location.href='#'">Daftar</button>
        </div> --}}
        {{-- <button class="mobile-menu-btn" id="mobileMenuBtn"><i class="fas fa-bars"></i></button> --}}
    </div>
</nav>

<!-- Hero Section -->
<section id="home" class="hero">
    <div class="hero-left" data-aos="fade-right" data-aos-duration="800">
        <div class="hero-badge">
            <i class="fas fa-rocket"></i> Platform HRD Terbaik 2025
        </div>
        <h1>Kelola SDM<br><span class="gradient-text">Lebih Cerdas & Efisien</span></h1>
        <p>Worky adalah platform manajemen karyawan modern yang membantu Anda mengelola data, absensi, dan performa tim dalam satu dashboard terintegrasi.</p>
        <div class="hero-buttons">
            <button class="btn-primary" onclick="window.location.href='{{ route('login') }}'">
                <i class="fas fa-user-plus"></i> Mulai Sekarang
            </button>
            <button class="btn-outline" onclick="window.location.href='/demo'">
                <i class="fas fa-play"></i> Demo Platform
            </button>
        </div>
        <div class="trust-badge">
            <span><i class="fas fa-check-circle"></i> Gratis 14 hari</span>
            <span><i class="fas fa-shield-alt"></i> Keamanan terenkripsi</span>
            <span><i class="fas fa-headset"></i> Dukungan 24/7</span>
        </div>
    </div>
    <div class="hero-right" data-aos="fade-left" data-aos-duration="800" data-aos-delay="200">
        <div class="dashboard-preview">
            <div class="preview-header">
                <div class="preview-dot"></div>
                <div class="preview-dot"></div>
                <div class="preview-dot"></div>
            </div>
            <div class="preview-stats">
                <div class="stat-block"></div>
                <div class="stat-block"></div>
            </div>
            <div class="chart-preview"></div>
            <div class="table-preview">
                <div class="table-row" style="width: 90%"></div>
                <div class="table-row" style="width: 75%"></div>
                <div class="table-row" style="width: 85%"></div>
            </div>
        </div>
    </div>
</section>

<!-- Features Section -->
<section id="features" class="features">
    <div class="section-container">
        <div class="section-header" data-aos="fade-up">
            <h2>Fitur Unggulan Worky</h2>
            <p>Semua yang Anda butuhkan untuk mengelola SDM perusahaan secara profesional</p>
        </div>
        <div class="features-grid">
            <div class="feature-card" data-aos="fade-up" data-aos-delay="100">
                <div class="feature-icon"><i class="fas fa-users"></i></div>
                <h3>Manajemen Karyawan</h3>
                <p>Kelola data lengkap karyawan, jabatan, departemen, dan riwayat pekerjaan dalam satu tempat.</p>
            </div>
            <div class="feature-card" data-aos="fade-up" data-aos-delay="200">
                <div class="feature-icon"><i class="fas fa-fingerprint"></i></div>
                <h3>Sistem Absensi</h3>
                <p>Absensi online, pengajuan izin, dan pelacakan kehadiran real-time dengan notifikasi otomatis.</p>
            </div>
            <div class="feature-card" data-aos="fade-up" data-aos-delay="300">
                <div class="feature-icon"><i class="fas fa-chart-line"></i></div>
                <h3>Analitik Kinerja</h3>
                <p>Dashboard interaktif untuk memantau produktivitas dan kinerja tim Anda secara visual.</p>
            </div>
            <div class="feature-card" data-aos="fade-up" data-aos-delay="400">
                <div class="feature-icon"><i class="fas fa-file-export"></i></div>
                <h3>Laporan & Ekspor</h3>
                <p>Ekspor data ke Excel/PDF, laporan gaji, dan analisis karyawan dengan mudah dan cepat.</p>
            </div>
        </div>
    </div>
</section>

<!-- Stats Section -->
<section class="stats-section">
    <div class="section-container">
        <div class="stats-grid">
            <div data-aos="zoom-in"><div class="stat-number">500+</div><div class="stat-label">Perusahaan Aktif</div></div>
            <div data-aos="zoom-in" data-aos-delay="100"><div class="stat-number">10K+</div><div class="stat-label">Karyawan Terkelola</div></div>
            <div data-aos="zoom-in" data-aos-delay="200"><div class="stat-number">99.9%</div><div class="stat-label">Uptime Terjamin</div></div>
            <div data-aos="zoom-in" data-aos-delay="300"><div class="stat-number">24/7</div><div class="stat-label">Dukungan Prioritas</div></div>
        </div>
    </div>
</section>

<!-- Testimonials -->
<section id="testimonials" class="testimonials">
    <div class="section-container">
        <div class="section-header" data-aos="fade-up">
            <h2>Apa Kata Mereka?</h2>
            <p>Dipercaya oleh HRD dari berbagai industri di Indonesia</p>
        </div>
        <div class="testimonials-grid">
            <div class="testimonial-card" data-aos="fade-right" data-aos-delay="100">
                <div class="quote-icon"><i class="fas fa-quote-left"></i></div>
                <p class="testimonial-text">"Worky membantu kami menghemat waktu rekap absensi hingga 70%. Fitur ekspor laporan sangat memudahkan pekerjaan tim HRD."</p>
                <div class="testimonial-author">
                    <div class="author-avatar">S</div>
                    <div class="author-info">
                        <h4>Sarah Wijaya</h4>
                        <p>HRD Manager, Maju Jaya Group</p>
                    </div>
                </div>
            </div>
            <div class="testimonial-card" data-aos="fade-up" data-aos-delay="200">
                <div class="quote-icon"><i class="fas fa-quote-left"></i></div>
                <p class="testimonial-text">"Sistem yang intuitif dan mudah digunakan. Tim kami bisa beradaptasi dengan cepat, dan fitur magang sangat membantu."</p>
                <div class="testimonial-author">
                    <div class="author-avatar">B</div>
                    <div class="author-info">
                        <h4>Budi Santoso</h4>
                        <p>Manajer Operasi, TechInove</p>
                    </div>
                </div>
            </div>
            <div class="testimonial-card" data-aos="fade-left" data-aos-delay="300">
                <div class="quote-icon"><i class="fas fa-quote-left"></i></div>
                <p class="testimonial-text">"Dukungan pelanggan yang responsif dan fitur lengkap. Worky adalah solusi HRD terbaik yang pernah kami gunakan."</p>
                <div class="testimonial-author">
                    <div class="author-avatar">D</div>
                    <div class="author-info">
                        <h4>Dinda Pratiwi</h4>
                        <p>Founder, StartupHub</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CTA Section -->
<section id="contact" class="cta-section" data-aos="flip-up">
    <div class="cta-content">
        <h2>Siap Mengelola SDM Lebih Baik?</h2>
        <p>Bergabunglah dengan ribuan perusahaan yang sudah menggunakan Worky untuk mengelola tim mereka</p>
        <button class="btn-cta" onclick="window.location.href='/register'">
            <i class="fas fa-arrow-right"></i> Daftar Sekarang Gratis
        </button>
    </div>
</section>

<!-- Footer -->
<footer class="footer">
    <div class="footer-container">
        <div class="footer-col">
            <h4>Worky</h4>
            <a href="#home">Tentang Kami</a>
            <a href="#features">Fitur</a>
            <a href="#">Karir</a>
            <a href="#">Blog</a>
        </div>
        <div class="footer-col">
            <h4>Produk</h4>
            <a href="#">Manajemen Karyawan</a>
            <a href="#">Sistem Absensi</a>
            <a href="#">Laporan SDM</a>
            <a href="#">Aplikasi Mobile</a>
        </div>
        <div class="footer-col">
            <h4>Dukungan</h4>
            <a href="#">Pusat Bantuan</a>
            <a href="#">Dokumentasi</a>
            <a href="#">API Reference</a>
            <a href="#">Status Sistem</a>
        </div>
        <div class="footer-col">
            <h4>Ikuti Kami</h4>
            <div class="social-links">
                <a href="#"><i class="fab fa-twitter"></i></a>
                <a href="#"><i class="fab fa-linkedin-in"></i></a>
                <a href="#"><i class="fab fa-instagram"></i></a>
                <a href="#"><i class="fab fa-facebook-f"></i></a>
            </div>
        </div>
    </div>
    <div class="copyright">
        <p>&copy; 2025 Worky - Platform Manajemen Karyawan Terintegrasi. All rights reserved.</p>
    </div>
</footer>

<script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
<script>
    AOS.init({
        once: true,
        offset: 80,
        duration: 600
    });

    // Navbar scroll effect
    window.addEventListener('scroll', function() {
        const navbar = document.querySelector('.navbar');
        if (window.scrollY > 50) {
            navbar.style.background = 'rgba(255, 255, 255, 0.98)';
            navbar.style.boxShadow = '0 4px 12px rgba(0, 0, 0, 0.05)';
        } else {
            navbar.style.background = 'rgba(255, 255, 255, 0.95)';
            navbar.style.boxShadow = 'none';
        }
    });

    // Simple mobile menu toggle (demo)
    const mobileBtn = document.getElementById('mobileMenuBtn');
    let mobileMenuOpen = false;
    mobileBtn.addEventListener('click', function() {
        const navLinks = document.querySelector('.nav-links');
        if (!mobileMenuOpen) {
            navLinks.style.display = 'flex';
            navLinks.style.flexDirection = 'column';
            navLinks.style.position = 'absolute';
            navLinks.style.top = '70px';
            navLinks.style.left = '0';
            navLinks.style.right = '0';
            navLinks.style.background = 'white';
            navLinks.style.padding = '20px';
            navLinks.style.boxShadow = '0 10px 20px rgba(0,0,0,0.1)';
            mobileMenuOpen = true;
        } else {
            navLinks.style.display = '';
            mobileMenuOpen = false;
        }
    });
</script>
</body>
</html>