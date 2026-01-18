<?php
session_start();

// Redirect to dashboard if already logged in
if (isset($_SESSION['user_id'])) {
    switch ($_SESSION['role']) {
        case 'admin':
            header('Location: admin/dashboard.php');
            break;
        case 'tutor':
            header('Location: tutor/dashboard.php');
            break;
        case 'mahasiswa':
            header('Location: mahasiswa/dashboard.php');
            break;
        default:
            header('Location: login.php');
    }
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bimbel Mahasiswa - Sistem Informasi Bimbingan Belajar</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Custom CSS -->
    <style>
        :root {
            --primary-color: #4361ee;
            --secondary-color: #3a0ca3;
            --accent-color: #4cc9f0;
            --light-color: #f8f9fa;
            --dark-color: #212529;
        }
        
        * {
            font-family: 'Poppins', sans-serif;
        }
        
        body {
            background-color: #f8f9fa;
        }
        
        .navbar-brand {
            font-weight: 700;
            color: var(--primary-color) !important;
        }
        
        .hero-section {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 100px 0;
            margin-top: -20px;
        }
        
        .hero-title {
            font-size: 3.5rem;
            font-weight: 700;
            margin-bottom: 20px;
        }
        
        .hero-subtitle {
            font-size: 1.2rem;
            margin-bottom: 30px;
            opacity: 0.9;
        }
        
        .btn-hero {
            padding: 12px 30px;
            border-radius: 50px;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .btn-primary-custom {
            background-color: #4cc9f0;
            border-color: #4cc9f0;
        }
        
        .btn-primary-custom:hover {
            background-color: #3ab8de;
            border-color: #3ab8de;
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        
        .feature-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            height: 100%;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            transition: all 0.3s;
            border: none;
        }
        
        .feature-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.1);
        }
        
        .feature-icon {
            width: 70px;
            height: 70px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px;
            color: white;
            font-size: 1.8rem;
        }
        
        .section-title {
            color: var(--dark-color);
            font-weight: 700;
            margin-bottom: 15px;
            position: relative;
            padding-bottom: 15px;
        }
        
        .section-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 60px;
            height: 4px;
            background: linear-gradient(to right, var(--primary-color), var(--accent-color));
            border-radius: 2px;
        }
        
        .section-title.text-center::after {
            left: 50%;
            transform: translateX(-50%);
        }
        
        .testimonial-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            border-left: 5px solid var(--primary-color);
        }
        
        .testimonial-text {
            font-style: italic;
            color: #555;
            line-height: 1.8;
        }
        
        .testimonial-author {
            font-weight: 600;
            color: var(--dark-color);
            margin-top: 20px;
        }
        
        .testimonial-role {
            color: #777;
            font-size: 0.9rem;
        }
        
        .stats-box {
            text-align: center;
            padding: 20px;
        }
        
        .stats-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 5px;
        }
        
        .stats-label {
            color: #777;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .footer {
            background-color: var(--dark-color);
            color: white;
            padding: 60px 0 30px;
        }
        
        .footer-title {
            color: white;
            font-weight: 600;
            margin-bottom: 20px;
        }
        
        .footer-link {
            color: #aaa;
            text-decoration: none;
            transition: color 0.3s;
            display: block;
            margin-bottom: 10px;
        }
        
        .footer-link:hover {
            color: white;
        }
        
        .copyright {
            border-top: 1px solid #444;
            padding-top: 20px;
            margin-top: 40px;
            text-align: center;
            color: #aaa;
            font-size: 0.9rem;
        }
        
        .login-modal .modal-content {
            border-radius: 15px;
            overflow: hidden;
        }
        
        .login-modal .modal-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border: none;
        }
        
        .login-btn {
            position: absolute;
            top: 20px;
            right: 20px;
            z-index: 1000;
        }
        
        @media (max-width: 768px) {
            .hero-title {
                font-size: 2.5rem;
            }
            
            .hero-section {
                padding: 60px 0;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm fixed-top">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="bi bi-mortarboard-fill me-2"></i>
                BimbelMahasiswa
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="#home">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#features">Fitur</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#about">Tentang</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#testimonials">Testimoni</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#contact">Kontak</a>
                    </li>
                    <li class="nav-item ms-2">
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#loginModal">
                            <i class="bi bi-box-arrow-in-right me-2"></i>Login
                        </button>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section id="home" class="hero-section">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <h1 class="hero-title">Tingkatkan Prestasi Akademikmu Bersama Kami</h1>
                    <p class="hero-subtitle">
                        Sistem informasi bimbingan belajar terintegrasi untuk mahasiswa. 
                        Akses materi, jadwal, dan tutor berpengalaman dalam satu platform.
                    </p>
                    <div class="d-flex flex-wrap gap-3">
                        <a href="#features" class="btn btn-light btn-hero">
                            <i class="bi bi-play-circle me-2"></i>Pelajari Lebih Lanjut
                        </a>
                        <button class="btn btn-primary-custom btn-hero" data-bs-toggle="modal" data-bs-target="#loginModal">
                            <i class="bi bi-box-arrow-in-right me-2"></i>Mulai Sekarang
                        </button>
                    </div>
                </div>
                <div class="col-lg-6 mt-5 mt-lg-0">
                    <img src="https://images.unsplash.com/photo-1523050854058-8df90110c9f1?ixlib=rb-1.2.1&auto=format&fit=crop&w=1000&q=80" 
                         alt="Bimbel Mahasiswa" class="img-fluid rounded-3 shadow-lg">
                </div>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="py-5 bg-white">
        <div class="container">
            <div class="row text-center">
                <div class="col-md-3 col-6 mb-4">
                    <div class="stats-box">
                        <div class="stats-number">500+</div>
                        <div class="stats-label">Mahasiswa</div>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-4">
                    <div class="stats-box">
                        <div class="stats-number">50+</div>
                        <div class="stats-label">Tutor</div>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-4">
                    <div class="stats-box">
                        <div class="stats-number">30+</div>
                        <div class="stats-label">Mata Kuliah</div>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-4">
                    <div class="stats-box">
                        <div class="stats-number">95%</div>
                        <div class="stats-label">Kepuasan</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section id="features" class="py-5">
        <div class="container">
            <div class="row mb-5">
                <div class="col-lg-8 mx-auto text-center">
                    <h2 class="section-title text-center">Fitur Lengkap Sistem Kami</h2>
                    <p class="text-muted">
                        Sistem informasi bimbel yang dirancang khusus untuk kebutuhan mahasiswa dengan berbagai fitur unggulan.
                    </p>
                </div>
            </div>
            
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="bi bi-calendar-week"></i>
                        </div>
                        <h4>Manajemen Jadwal</h4>
                        <p class="text-muted">
                            Atur jadwal bimbel dengan mudah, lihat ketersediaan tutor, dan pilih waktu yang sesuai dengan aktivitas kuliahmu.
                        </p>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="bi bi-file-earmark-text"></i>
                        </div>
                        <h4>Materi Digital</h4>
                        <p class="text-muted">
                            Akses materi pembelajaran digital, slide presentasi, latihan soal, dan video pembelajaran kapan saja.
                        </p>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="bi bi-person-video"></i>
                        </div>
                        <h4>Tutor Berpengalaman</h4>
                        <p class="text-muted">
                            Belajar dari tutor-tutor terbaik yang telah lolos seleksi ketat dan berpengalaman dalam bidangnya.
                        </p>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="bi bi-graph-up"></i>
                        </div>
                        <h4>Progress Tracking</h4>
                        <p class="text-muted">
                            Pantau perkembangan belajar dengan sistem tracking yang menampilkan progress dan rekomendasi pembelajaran.
                        </p>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="bi bi-chat-dots"></i>
                        </div>
                        <h4>Forum Diskusi</h4>
                        <p class="text-muted">
                            Diskusikan kesulitan belajar dengan tutor dan mahasiswa lain melalui forum diskusi terintegrasi.
                        </p>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="bi bi-bell"></i>
                        </div>
                        <h4>Notifikasi Real-time</h4>
                        <p class="text-muted">
                            Dapatkan notifikasi jadwal, pengumuman, dan materi baru secara real-time melalui sistem.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- About Section -->
    <section id="about" class="py-5 bg-light">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <h2 class="section-title">Tentang Sistem Bimbel Mahasiswa</h2>
                    <p class="mb-4">
                        Sistem Informasi Bimbingan Belajar untuk Mahasiswa adalah platform digital yang menghubungkan 
                        mahasiswa dengan tutor berkualitas untuk membantu meningkatkan pemahaman akademik.
                    </p>
                    <p class="mb-4">
                        Sistem ini dirancang khusus untuk mengatasi kesulitan belajar mahasiswa dengan metode pembelajaran 
                        yang terstruktur, fleksibel, dan dapat diakses kapan saja.
                    </p>
                    <div class="d-flex flex-wrap gap-2">
                        <span class="badge bg-primary p-2">Terintegrasi</span>
                        <span class="badge bg-success p-2">User-Friendly</span>
                        <span class="badge bg-warning p-2">Real-time</span>
                        <span class="badge bg-info p-2">Multi-platform</span>
                    </div>
                </div>
                <div class="col-lg-6 mt-5 mt-lg-0">
                    <img src="https://images.unsplash.com/photo-1524178239883-269a632bb546?ixlib=rb-1.2.1&auto=format&fit=crop&w=1000&q=80" 
                         alt="About Us" class="img-fluid rounded-3 shadow">
                </div>
            </div>
        </div>
    </section>

    <!-- Testimonials Section -->
    <section id="testimonials" class="py-5">
        <div class="container">
            <div class="row mb-5">
                <div class="col-lg-8 mx-auto text-center">
                    <h2 class="section-title text-center">Apa Kata Pengguna</h2>
                    <p class="text-muted">
                        Testimoni dari mahasiswa yang telah merasakan manfaat sistem bimbel kami.
                    </p>
                </div>
            </div>
            
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="testimonial-card">
                        <p class="testimonial-text">
                            "Sistem ini sangat membantu saya dalam memahami mata kuliah yang sulit. 
                            Tutor sangat profesional dan materi yang diberikan sangat lengkap."
                        </p>
                        <div class="testimonial-author">
                            <i class="bi bi-person-circle me-2"></i>Andi Wijaya
                        </div>
                        <div class="testimonial-role">
                            Mahasiswa Teknik Informatika - Semester 5
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="testimonial-card">
                        <p class="testimonial-text">
                            "Fleksibilitas waktu belajar yang ditawarkan sangat cocok untuk mahasiswa 
                            yang memiliki jadwal kuliah padat. Sistemnya juga mudah digunakan."
                        </p>
                        <div class="testimonial-author">
                            <i class="bi bi-person-circle me-2"></i>Sari Dewi
                        </div>
                        <div class="testimonial-role">
                            Mahasiswa Manajemen - Semester 3
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="testimonial-card">
                        <p class="testimonial-text">
                            "Sebagai tutor, sistem ini memudahkan saya dalam mengelola jadwal mengajar 
                            dan berbagi materi dengan mahasiswa. Interface yang intuitif dan lengkap."
                        </p>
                        <div class="testimonial-author">
                            <i class="bi bi-person-circle me-2"></i>Budi Santoso, M.Kom.
                        </div>
                        <div class="testimonial-role">
                            Tutor Pemrograman Web
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="py-5 bg-primary text-white">
        <div class="container">
            <div class="row text-center">
                <div class="col-lg-8 mx-auto">
                    <h2 class="mb-4">Siap Meningkatkan Prestasi Akademik Anda?</h2>
                    <p class="mb-4">
                        Bergabunglah dengan ratusan mahasiswa yang telah merasakan manfaat sistem bimbel kami.
                    </p>
                    <button class="btn btn-light btn-hero" data-bs-toggle="modal" data-bs-target="#loginModal">
                        <i class="bi bi-rocket-takeoff me-2"></i>Mulai Sekarang
                    </button>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer id="contact" class="footer">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 mb-4">
                    <h4 class="footer-title">
                        <i class="bi bi-mortarboard-fill me-2"></i>BimbelMahasiswa
                    </h4>
                    <p>
                        Sistem informasi bimbingan belajar terintegrasi untuk mahasiswa. 
                        Menghubungkan mahasiswa dengan tutor terbaik untuk meningkatkan prestasi akademik.
                    </p>
                </div>
                
                <div class="col-lg-2 col-md-6 mb-4">
                    <h5 class="footer-title">Menu</h5>
                    <a href="#home" class="footer-link">Home</a>
                    <a href="#features" class="footer-link">Fitur</a>
                    <a href="#about" class="footer-link">Tentang</a>
                    <a href="#testimonials" class="footer-link">Testimoni</a>
                </div>
                
                <div class="col-lg-3 col-md-6 mb-4">
                    <h5 class="footer-title">Kontak</h5>
                    <p class="mb-2">
                        <i class="bi bi-geo-alt me-2"></i>Jl. Pendidikan No. 123, Jakarta
                    </p>
                    <p class="mb-2">
                        <i class="bi bi-envelope me-2"></i>info@bimbelmahasiswa.ac.id
                    </p>
                    <p class="mb-2">
                        <i class="bi bi-phone me-2"></i>(021) 1234-5678
                    </p>
                </div>
                
                <div class="col-lg-3 mb-4">
                    <h5 class="footer-title">Ikuti Kami</h5>
                    <div class="d-flex gap-3">
                        <a href="#" class="footer-link">
                            <i class="bi bi-facebook fs-5"></i>
                        </a>
                        <a href="#" class="footer-link">
                            <i class="bi bi-instagram fs-5"></i>
                        </a>
                        <a href="#" class="footer-link">
                            <i class="bi bi-twitter fs-5"></i>
                        </a>
                        <a href="#" class="footer-link">
                            <i class="bi bi-youtube fs-5"></i>
                        </a>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-12">
                    <div class="copyright">
                        &copy; <?php echo date('Y'); ?> BimbelMahasiswa. All rights reserved.
                    </div>
                </div>
            </div>
        </div>
    </footer>

    <!-- Login Modal -->
    <div class="modal fade login-modal" id="loginModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="bi bi-box-arrow-in-right me-2"></i>Login Sistem
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form action="login.php" method="POST">
                        <div class="mb-3">
                            <label for="username" class="form-label">Username</label>
                            <input type="text" class="form-control" id="username" name="username" required>
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                        </div>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-box-arrow-in-right me-2"></i>Login
                            </button>
                        </div>
                    </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom Script -->
    <script>
        // Smooth scrolling
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
        
        // Navbar background on scroll
        window.addEventListener('scroll', function() {
            const navbar = document.querySelector('.navbar');
            if (window.scrollY > 50) {
                navbar.classList.add('bg-white', 'shadow-sm');
            } else {
                navbar.classList.remove('bg-white', 'shadow-sm');
            }
        });
        
        // Auto-show modal if there's login error in URL
        window.addEventListener('DOMContentLoaded', function() {
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.has('error')) {
                const loginModal = new bootstrap.Modal(document.getElementById('loginModal'));
                loginModal.show();
            }
        });
    </script>
</body>
</html>