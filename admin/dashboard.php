<?php
require_once '../config/database.php';
require_once '../config/session.php';
checkLogin();

if ($_SESSION['role'] != 'admin') {
    header('Location: ../index.php');
    exit();
}

// Get statistics
$stats = [];

// Total Mahasiswa
$query = "SELECT COUNT(*) as total FROM users WHERE role = 'mahasiswa'";
$result = mysqli_query($conn, $query);
$stats['mahasiswa'] = mysqli_fetch_assoc($result)['total'];

// Total Tutor
$query = "SELECT COUNT(*) as total FROM users WHERE role = 'tutor'";
$result = mysqli_query($conn, $query);
$stats['tutor'] = mysqli_fetch_assoc($result)['total'];

// Total Mata Kuliah
$query = "SELECT COUNT(*) as total FROM mata_kuliah";
$result = mysqli_query($conn, $query);
$stats['matkul'] = mysqli_fetch_assoc($result)['total'];

// Total Jadwal Aktif
$query = "SELECT COUNT(*) as total FROM jadwal_bimbel";
$result = mysqli_query($conn, $query);
$stats['jadwal'] = mysqli_fetch_assoc($result)['total'];

// Latest Schedules
$query = "SELECT j.*, m.nama_matkul, u.nama_lengkap as tutor_nama 
          FROM jadwal_bimbel j
          JOIN mata_kuliah m ON j.mata_kuliah_id = m.id
          JOIN users u ON j.tutor_id = u.id
          ORDER BY j.id DESC LIMIT 5";
$latest_schedules = mysqli_query($conn, $query);

// Registration Statistics
$query = "SELECT 
            COUNT(CASE WHEN status = 'diterima' THEN 1 END) as diterima,
            COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending,
            COUNT(CASE WHEN status = 'ditolak' THEN 1 END) as ditolak
          FROM pendaftaran";
$result = mysqli_query($conn, $query);
$registration_stats = mysqli_fetch_assoc($result);

$page_title = "Dashboard Admin";
include '../includes/header.php';
include '../includes/sidebar.php';
?>

<!-- Main Content -->
<div class="main-content">
    <!-- Top Navbar -->
    <div class="top-navbar">
        <button class="sidebar-toggle" id="sidebarToggle">
            <i class="bi bi-list"></i>
        </button>
        
        <div class="page-title">
            <h1><i class="bi bi-speedometer2 me-2"></i>Dashboard Admin</h1>
        </div>
        
        <div class="user-actions">
            <div class="notification">
                <i class="bi bi-bell" style="font-size: 1.2rem;"></i>
                <span class="notification-badge">3</span>
            </div>
            <div class="dropdown">
                <a href="#" class="d-flex align-items-center text-decoration-none" data-bs-toggle="dropdown">
                    <div class="avatar-sm bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-2">
                        <?php echo strtoupper(substr($_SESSION['nama_lengkap'], 0, 1)); ?>
                    </div>
                    <span class="d-none d-md-inline"><?php echo $_SESSION['nama_lengkap']; ?></span>
                </a>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="#"><i class="bi bi-person me-2"></i>Profil</a></li>
                    <li><a class="dropdown-item" href="#"><i class="bi bi-gear me-2"></i>Settings</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item text-danger" href="../logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
                </ul>
            </div>
        </div>
    </div>

    <!-- Content Wrapper -->
    <div class="content-wrapper">
        <!-- Welcome Banner -->
        <div class="alert alert-primary mb-4">
            <div class="d-flex align-items-center">
                <i class="bi bi-info-circle-fill me-3" style="font-size: 1.5rem;"></i>
                <div>
                    <h5 class="mb-1">Selamat Datang, <?php echo $_SESSION['nama_lengkap']; ?>!</h5>
                    <p class="mb-0">Anda login sebagai Administrator. Terakhir login: <?php echo date('d/m/Y H:i'); ?></p>
                </div>
            </div>
        </div>

        <!-- Statistics Grid -->
        <div class="stats-grid">
            <!-- Total Mahasiswa -->
            <div class="stat-card primary">
                <div class="stat-icon">
                    <i class="bi bi-people"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $stats['mahasiswa']; ?></h3>
                    <p>Total Mahasiswa</p>
                    <div class="stat-trend up">
                        <i class="bi bi-arrow-up"></i>
                        <span>12% dari bulan lalu</span>
                    </div>
                </div>
            </div>

            <!-- Total Tutor -->
            <div class="stat-card success">
                <div class="stat-icon">
                    <i class="bi bi-person-badge"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $stats['tutor']; ?></h3>
                    <p>Total Tutor</p>
                    <div class="stat-trend up">
                        <i class="bi bi-arrow-up"></i>
                        <span>5% dari bulan lalu</span>
                    </div>
                </div>
            </div>

            <!-- Mata Kuliah -->
            <div class="stat-card warning">
                <div class="stat-icon">
                    <i class="bi bi-journal-bookmark"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $stats['matkul']; ?></h3>
                    <p>Mata Kuliah</p>
                    <div class="stat-trend">
                        <span>Semester aktif: 4</span>
                    </div>
                </div>
            </div>

            <!-- Jadwal Aktif -->
            <div class="stat-card danger">
                <div class="stat-icon">
                    <i class="bi bi-calendar-week"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo $stats['jadwal']; ?></h3>
                    <p>Jadwal Aktif</p>
                    <div class="stat-trend down">
                        <i class="bi bi-arrow-down"></i>
                        <span>2 jadwal belum diisi</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Content Row -->
        <div class="row">
            <!-- Left Column -->
            <div class="col-lg-8">
                <!-- Jadwal Terbaru -->
                <div class="dashboard-card">
                    <div class="card-header">
                        <h5><i class="bi bi-calendar-event me-2"></i>Jadwal Bimbel Terbaru</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Mata Kuliah</th>
                                        <th>Tutor</th>
                                        <th>Hari</th>
                                        <th>Jam</th>
                                        <th>Ruangan</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (mysqli_num_rows($latest_schedules) > 0): ?>
                                        <?php while ($schedule = mysqli_fetch_assoc($latest_schedules)): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="bg-primary text-white rounded-circle p-2 me-3">
                                                        <i class="bi bi-book"></i>
                                                    </div>
                                                    <div>
                                                        <strong><?php echo $schedule['nama_matkul']; ?></strong>
                                                        <div class="text-muted small">Max: <?php echo $schedule['max_peserta']; ?> peserta</div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="bg-success text-white rounded-circle p-2 me-2">
                                                        <i class="bi bi-person"></i>
                                                    </div>
                                                    <?php echo $schedule['tutor_nama']; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-info"><?php echo $schedule['hari']; ?></span>
                                            </td>
                                            <td>
                                                <?php echo date('H:i', strtotime($schedule['jam_mulai'])); ?>
                                                -
                                                <?php echo date('H:i', strtotime($schedule['jam_selesai'])); ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-secondary"><?php echo $schedule['ruangan'] ?? 'Online'; ?></span>
                                            </td>
                                            <td>
                                                <span class="badge badge-success">Aktif</span>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6" class="text-center py-4">
                                                <i class="bi bi-calendar-x" style="font-size: 2rem; color: #6c757d;"></i>
                                                <p class="mt-2 mb-0">Belum ada jadwal bimbel</p>
                                                <a href="jadwal.php" class="btn btn-sm btn-primary mt-2">Tambah Jadwal</a>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="text-end mt-3">
                            <a href="jadwal.php" class="btn btn-outline-primary">
                                <i class="bi bi-eye me-1"></i>Lihat Semua Jadwal
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column -->
            <div class="col-lg-4">
                <!-- Statistik Pendaftaran -->
                <div class="dashboard-card">
                    <div class="card-header">
                        <h5><i class="bi bi-bar-chart me-2"></i>Statistik Pendaftaran</h5>
                    </div>
                    <div class="card-body">
                        <div class="stats-progress">
                            <!-- Diterima -->
                            <div class="progress-item">
                                <div class="progress-label">
                                    <i class="bi bi-check-circle-fill text-success me-2"></i>
                                    Diterima
                                </div>
                                <div class="progress-value"><?php echo $registration_stats['diterima']; ?></div>
                            </div>
                            <div class="progress-bar-container">
                                <div class="progress-bar success" 
                                     style="width: <?php echo $registration_stats['diterima'] > 0 ? '70' : '0'; ?>%"></div>
                            </div>

                            <!-- Pending -->
                            <div class="progress-item">
                                <div class="progress-label">
                                    <i class="bi bi-clock-fill text-warning me-2"></i>
                                    Pending
                                </div>
                                <div class="progress-value"><?php echo $registration_stats['pending']; ?></div>
                            </div>
                            <div class="progress-bar-container">
                                <div class="progress-bar warning" 
                                     style="width: <?php echo $registration_stats['pending'] > 0 ? '20' : '0'; ?>%"></div>
                            </div>

                            <!-- Ditolak -->
                            <div class="progress-item">
                                <div class="progress-label">
                                    <i class="bi bi-x-circle-fill text-danger me-2"></i>
                                    Ditolak
                                </div>
                                <div class="progress-value"><?php echo $registration_stats['ditolak']; ?></div>
                            </div>
                            <div class="progress-bar-container">
                                <div class="progress-bar danger" 
                                     style="width: <?php echo $registration_stats['ditolak'] > 0 ? '10' : '0'; ?>%"></div>
                            </div>
                        </div>

                        <div class="mt-4 pt-3 border-top">
                            <div class="row text-center">
                                <div class="col-4">
                                    <h4 class="text-success"><?php echo $registration_stats['diterima']; ?></h4>
                                    <small class="text-muted">Diterima</small>
                                </div>
                                <div class="col-4">
                                    <h4 class="text-warning"><?php echo $registration_stats['pending']; ?></h4>
                                    <small class="text-muted">Pending</small>
                                </div>
                                <div class="col-4">
                                    <h4 class="text-danger"><?php echo $registration_stats['ditolak']; ?></h4>
                                    <small class="text-muted">Ditolak</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="dashboard-card">
                    <div class="card-header">
                        <h5><i class="bi bi-lightning me-2"></i>Quick Actions</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-6">
                                <a href="mahasiswa.php" class="btn btn-outline-primary w-100 d-flex flex-column align-items-center p-3">
                                    <i class="bi bi-person-plus" style="font-size: 1.5rem;"></i>
                                    <span class="mt-2">Tambah Mahasiswa</span>
                                </a>
                            </div>
                            <div class="col-6">
                                <a href="tutor.php" class="btn btn-outline-success w-100 d-flex flex-column align-items-center p-3">
                                    <i class="bi bi-person-badge" style="font-size: 1.5rem;"></i>
                                    <span class="mt-2">Tambah Tutor</span>
                                </a>
                            </div>
                            <div class="col-6">
                                <a href="jadwal.php" class="btn btn-outline-warning w-100 d-flex flex-column align-items-center p-3">
                                    <i class="bi bi-calendar-plus" style="font-size: 1.5rem;"></i>
                                    <span class="mt-2">Buat Jadwal</span>
                                </a>
                            </div>
                            <div class="col-6">
                                <a href="laporan.php" class="btn btn-outline-info w-100 d-flex flex-column align-items-center p-3">
                                    <i class="bi bi-file-earmark-text" style="font-size: 1.5rem;"></i>
                                    <span class="mt-2">Generate Laporan</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Activity -->
        <div class="dashboard-card mt-4">
            <div class="card-header">
                <h5><i class="bi bi-clock-history me-2"></i>Aktivitas Terbaru</h5>
            </div>
            <div class="card-body">
                <div class="timeline">
                    <?php 
                    // Get recent activities - FIXED QUERY
                    $query = "(SELECT 'mahasiswa' as type, nama_lengkap as name, created_at as time 
                              FROM users WHERE role = 'mahasiswa' 
                              ORDER BY id DESC LIMIT 3)
                              UNION ALL
                              (SELECT 'tutor' as type, nama_lengkap as name, created_at as time 
                              FROM users WHERE role = 'tutor' 
                              ORDER BY id DESC LIMIT 2)
                              UNION ALL
                              (SELECT 'jadwal' as type, CONCAT('Jadwal baru dibuat') as name, created_at as time 
                              FROM jadwal_bimbel 
                              ORDER BY id DESC LIMIT 2)
                              ORDER BY time DESC 
                              LIMIT 5";
                    
                    $activities = mysqli_query($conn, $query);
                    
                    if ($activities && mysqli_num_rows($activities) > 0):
                    ?>
                    <div class="row">
                        <?php while ($activity = mysqli_fetch_assoc($activities)): ?>
                        <div class="col-md-6 mb-3">
                            <div class="d-flex align-items-center">
                                <div class="activity-icon me-3">
                                    <?php if ($activity['type'] == 'mahasiswa'): ?>
                                        <div class="bg-primary text-white rounded-circle p-2">
                                            <i class="bi bi-person"></i>
                                        </div>
                                    <?php elseif ($activity['type'] == 'tutor'): ?>
                                        <div class="bg-success text-white rounded-circle p-2">
                                            <i class="bi bi-person-badge"></i>
                                        </div>
                                    <?php else: ?>
                                        <div class="bg-warning text-white rounded-circle p-2">
                                            <i class="bi bi-calendar"></i>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <h6 class="mb-0"><?php echo $activity['name']; ?></h6>
                                    <small class="text-muted">
                                        <i class="bi bi-clock"></i>
                                        <?php echo date('d M Y, H:i', strtotime($activity['time'])); ?>
                                    </small>
                                </div>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="bi bi-clock-history" style="font-size: 2rem; color: #6c757d;"></i>
                            <p class="mt-2 mb-0">Tidak ada aktivitas terbaru</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>