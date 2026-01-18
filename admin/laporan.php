<?php
require_once '../config/database.php';
require_once '../config/session.php';
checkLogin();

if ($_SESSION['role'] != 'admin') {
    header('Location: ../index.php');
    exit();
}

// Get date range from GET or default to current month
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-t');
$report_type = $_GET['report_type'] ?? 'pendaftaran';

// Generate reports based on type
$report_data = [];
$report_title = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['export_pdf'])) {
    // Export to PDF logic would go here
    // This requires a PDF library like TCPDF or DomPDF
}

switch ($report_type) {
    case 'pendaftaran':
        $report_title = 'Laporan Pendaftaran';
        $query = "SELECT 
                    DATE(p.tanggal_daftar) as tanggal,
                    COUNT(*) as total_pendaftaran,
                    COUNT(CASE WHEN p.status = 'diterima' THEN 1 END) as diterima,
                    COUNT(CASE WHEN p.status = 'ditolak' THEN 1 END) as ditolak,
                    COUNT(CASE WHEN p.status = 'pending' THEN 1 END) as pending
                  FROM pendaftaran p
                  WHERE DATE(p.tanggal_daftar) BETWEEN '$start_date' AND '$end_date'
                  GROUP BY DATE(p.tanggal_daftar)
                  ORDER BY tanggal";
        $report_data = mysqli_query($conn, $query);
        break;
        
    case 'pembayaran':
        $report_title = 'Laporan Pembayaran';
        $query = "SELECT 
                    DATE(pb.created_at) as tanggal,
                    COUNT(*) as total_transaksi,
                    SUM(CASE WHEN pb.status = 'lunas' THEN pb.jumlah ELSE 0 END) as total_lunas,
                    SUM(CASE WHEN pb.status = 'pending' THEN pb.jumlah ELSE 0 END) as total_pending,
                    SUM(pb.jumlah) as total_keseluruhan
                  FROM pembayaran pb
                  WHERE DATE(pb.created_at) BETWEEN '$start_date' AND '$end_date'
                  GROUP BY DATE(pb.created_at)
                  ORDER BY tanggal";
        $report_data = mysqli_query($conn, $query);
        break;
        
    case 'keuangan':
        $report_title = 'Laporan Keuangan';
        // Get financial summary
        $query = "SELECT 
                    'Pendapatan' as kategori,
                    SUM(pb.jumlah) as jumlah,
                    COUNT(*) as transaksi
                  FROM pembayaran pb
                  WHERE pb.status = 'lunas' 
                  AND DATE(pb.created_at) BETWEEN '$start_date' AND '$end_date'
                  
                  UNION ALL
                  
                  SELECT 
                    'Pending' as kategori,
                    SUM(pb.jumlah) as jumlah,
                    COUNT(*) as transaksi
                  FROM pembayaran pb
                  WHERE pb.status = 'pending' 
                  AND DATE(pb.created_at) BETWEEN '$start_date' AND '$end_date'
                  
                  UNION ALL
                  
                  SELECT 
                    'Diproses' as kategori,
                    SUM(pb.jumlah) as jumlah,
                    COUNT(*) as transaksi
                  FROM pembayaran pb
                  WHERE pb.status = 'diproses' 
                  AND DATE(pb.created_at) BETWEEN '$start_date' AND '$end_date'
                  
                  ORDER BY kategori";
        $report_data = mysqli_query($conn, $query);
        break;
        
    case 'mahasiswa':
        $report_title = 'Laporan Mahasiswa';
        $query = "SELECT 
                    mk.nama_matkul,
                    COUNT(DISTINCT p.mahasiswa_id) as total_mahasiswa,
                    COUNT(*) as total_pendaftaran,
                    AVG(n.nilai_akhir) as rata_nilai,
                    COUNT(CASE WHEN n.grade = 'A' THEN 1 END) as nilai_a,
                    COUNT(CASE WHEN n.grade IN ('B+', 'B', 'B-') THEN 1 END) as nilai_b,
                    COUNT(CASE WHEN n.grade IN ('C+', 'C', 'C-') THEN 1 END) as nilai_c,
                    COUNT(CASE WHEN n.grade IN ('D', 'E') THEN 1 END) as nilai_de
                  FROM pendaftaran p
                  JOIN jadwal_bimbel j ON p.jadwal_id = j.id
                  JOIN mata_kuliah mk ON j.mata_kuliah_id = mk.id
                  LEFT JOIN nilai n ON p.id = n.pendaftaran_id
                  WHERE DATE(p.tanggal_daftar) BETWEEN '$start_date' AND '$end_date'
                  GROUP BY mk.id
                  ORDER BY total_mahasiswa DESC";
        $report_data = mysqli_query($conn, $query);
        break;
        
    case 'tutor':
        $report_title = 'Laporan Tutor';
        $query = "SELECT 
                    t.nama_lengkap as nama_tutor,
                    COUNT(DISTINCT j.id) as total_jadwal,
                    COUNT(DISTINCT p.mahasiswa_id) as total_mahasiswa,
                    COUNT(p.id) as total_pendaftaran,
                    AVG(tm.rating) as rating,
                    COUNT(CASE WHEN pr.status = 'hadir' THEN 1 END) as total_hadir,
                    COUNT(CASE WHEN pr.status IN ('izin', 'sakit') THEN 1 END) as total_izin,
                    COUNT(CASE WHEN pr.status = 'alpha' THEN 1 END) as total_alpha
                  FROM users t
                  LEFT JOIN jadwal_bimbel j ON t.id = j.tutor_id
                  LEFT JOIN pendaftaran p ON j.id = p.jadwal_id
                  LEFT JOIN tutor_matkul tm ON t.id = tm.tutor_id
                  LEFT JOIN presensi pr ON j.id = pr.jadwal_id
                  WHERE t.role = 'tutor' 
                  AND DATE(j.tanggal_mulai) BETWEEN '$start_date' AND '$end_date'
                  GROUP BY t.id
                  ORDER BY rating DESC";
        $report_data = mysqli_query($conn, $query);
        break;
}

// Get overall statistics for dashboard
$overall_query = "SELECT 
                    (SELECT COUNT(*) FROM users WHERE role = 'mahasiswa') as total_mahasiswa,
                    (SELECT COUNT(*) FROM users WHERE role = 'tutor') as total_tutor,
                    (SELECT COUNT(*) FROM mata_kuliah) as total_matkul,
                    (SELECT COUNT(*) FROM jadwal_bimbel) as total_jadwal,
                    (SELECT COUNT(*) FROM pendaftaran WHERE status = 'diterima') as total_pendaftaran,
                    (SELECT SUM(jumlah) FROM pembayaran WHERE status = 'lunas') as total_pendapatan";
$overall_result = mysqli_query($conn, $overall_query);
$overall = mysqli_fetch_assoc($overall_result);

$page_title = "Sistem Laporan";
include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="main-content">
    <!-- Top Navbar -->
    <div class="top-navbar">
        <button class="sidebar-toggle" id="sidebarToggle">
            <i class="bi bi-list"></i>
        </button>
        
        <div class="page-title">
            <h1><i class="bi bi-bar-chart me-2"></i>Sistem Laporan</h1>
        </div>
        
        <div class="user-actions">
            <div class="notification">
                <i class="bi bi-bell"></i>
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

    <div class="content-wrapper">
        <!-- Overall Statistics -->
        <div class="row mb-4">
            <div class="col-md-2 col-6 mb-3">
                <div class="stat-card primary small">
                    <div class="stat-icon">
                        <i class="bi bi-people"></i>
                    </div>
                    <div class="stat-content">
                        <h4><?php echo $overall['total_mahasiswa']; ?></h4>
                        <p>Mahasiswa</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-2 col-6 mb-3">
                <div class="stat-card success small">
                    <div class="stat-icon">
                        <i class="bi bi-person-badge"></i>
                    </div>
                    <div class="stat-content">
                        <h4><?php echo $overall['total_tutor']; ?></h4>
                        <p>Tutor</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-2 col-6 mb-3">
                <div class="stat-card warning small">
                    <div class="stat-icon">
                        <i class="bi bi-journal-bookmark"></i>
                    </div>
                    <div class="stat-content">
                        <h4><?php echo $overall['total_matkul']; ?></h4>
                        <p>Mata Kuliah</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-2 col-6 mb-3">
                <div class="stat-card info small">
                    <div class="stat-icon">
                        <i class="bi bi-calendar-week"></i>
                    </div>
                    <div class="stat-content">
                        <h4><?php echo $overall['total_jadwal']; ?></h4>
                        <p>Jadwal</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-2 col-6 mb-3">
                <div class="stat-card secondary small">
                    <div class="stat-icon">
                        <i class="bi bi-clipboard-check"></i>
                    </div>
                    <div class="stat-content">
                        <h4><?php echo $overall['total_pendaftaran']; ?></h4>
                        <p>Pendaftaran</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-2 col-6 mb-3">
                <div class="stat-card dark small">
                    <div class="stat-icon">
                        <i class="bi bi-cash-stack"></i>
                    </div>
                    <div class="stat-content">
                        <h4>Rp <?php echo number_format($overall['total_pendapatan'], 0, ',', '.'); ?></h4>
                        <p>Pendapatan</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Report Controls -->
        <div class="dashboard-card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Jenis Laporan</label>
                        <select class="form-control" name="report_type" onchange="this.form.submit()">
                            <option value="pendaftaran" <?php echo $report_type == 'pendaftaran' ? 'selected' : ''; ?>>Pendaftaran</option>
                            <option value="pembayaran" <?php echo $report_type == 'pembayaran' ? 'selected' : ''; ?>>Pembayaran</option>
                            <option value="keuangan" <?php echo $report_type == 'keuangan' ? 'selected' : ''; ?>>Keuangan</option>
                            <option value="mahasiswa" <?php echo $report_type == 'mahasiswa' ? 'selected' : ''; ?>>Mahasiswa</option>
                            <option value="tutor" <?php echo $report_type == 'tutor' ? 'selected' : ''; ?>>Tutor</option>
                        </select>
                    </div>
                    
                    <div class="col-md-3">
                        <label class="form-label">Tanggal Mulai</label>
                        <input type="date" class="form-control" name="start_date" value="<?php echo $start_date; ?>">
                    </div>
                    
                    <div class="col-md-3">
                        <label class="form-label">Tanggal Selesai</label>
                        <input type="date" class="form-control" name="end_date" value="<?php echo $end_date; ?>">
                    </div>
                    
                    <div class="col-md-3">
                        <label class="form-label">&nbsp;</label>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-funnel me-1"></i> Generate
                            </button>
                            <button type="button" class="btn btn-success" onclick="exportToExcel()">
                                <i class="bi bi-file-earmark-excel"></i>
                            </button>
                            <button type="button" class="btn btn-danger" onclick="exportToPDF()">
                                <i class="bi bi-file-earmark-pdf"></i>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Report Display -->
        <div class="dashboard-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5><i class="bi bi-graph-up me-2"></i><?php echo $report_title; ?></h5>
                <div class="text-muted">
                    Periode: <?php echo date('d/m/Y', strtotime($start_date)); ?> - <?php echo date('d/m/Y', strtotime($end_date)); ?>
                </div>
            </div>
            <div class="card-body">
                <?php if (mysqli_num_rows($report_data) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover" id="reportTable">
                            <thead>
                                <tr>
                                    <?php 
                                    // Dynamic headers based on report type
                                    switch ($report_type):
                                        case 'pendaftaran': ?>
                                            <th>Tanggal</th>
                                            <th>Total Pendaftaran</th>
                                            <th>Diterima</th>
                                            <th>Ditolak</th>
                                            <th>Pending</th>
                                            <th>% Diterima</th>
                                            <?php break;
                                        
                                        case 'pembayaran': ?>
                                            <th>Tanggal</th>
                                            <th>Total Transaksi</th>
                                            <th>Total Lunas</th>
                                            <th>Total Pending</th>
                                            <th>Total Keseluruhan</th>
                                            <th>Rata-rata/Transaksi</th>
                                            <?php break;
                                        
                                        case 'keuangan': ?>
                                            <th>Kategori</th>
                                            <th>Jumlah (Rp)</th>
                                            <th>Jumlah Transaksi</th>
                                            <th>Rata-rata/Transaksi</th>
                                            <th>Persentase</th>
                                            <?php break;
                                        
                                        case 'mahasiswa': ?>
                                            <th>Mata Kuliah</th>
                                            <th>Total Mahasiswa</th>
                                            <th>Total Pendaftaran</th>
                                            <th>Rata Nilai</th>
                                            <th>A</th>
                                            <th>B</th>
                                            <th>C</th>
                                            <th>D/E</th>
                                            <?php break;
                                        
                                        case 'tutor': ?>
                                            <th>Tutor</th>
                                            <th>Total Jadwal</th>
                                            <th>Total Mahasiswa</th>
                                            <th>Rating</th>
                                            <th>Hadir</th>
                                            <th>Izin/Sakit</th>
                                            <th>Alpha</th>
                                            <?php break;
                                    endswitch;
                                    ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $total_summary = [];
                                
                                while ($row = mysqli_fetch_assoc($report_data)): 
                                    switch ($report_type):
                                        case 'pendaftaran': 
                                            $percent = $row['total_pendaftaran'] > 0 ? round(($row['diterima'] / $row['total_pendaftaran']) * 100, 2) : 0;
                                            ?>
                                            <tr>
                                                <td><?php echo date('d/m/Y', strtotime($row['tanggal'])); ?></td>
                                                <td><strong><?php echo $row['total_pendaftaran']; ?></strong></td>
                                                <td><span class="badge bg-success"><?php echo $row['diterima']; ?></span></td>
                                                <td><span class="badge bg-danger"><?php echo $row['ditolak']; ?></span></td>
                                                <td><span class="badge bg-warning"><?php echo $row['pending']; ?></span></td>
                                                <td>
                                                    <div class="progress" style="height: 20px;">
                                                        <div class="progress-bar bg-success" style="width: <?php echo $percent; ?>%">
                                                            <?php echo $percent; ?>%
                                                        </div>
                                                    </div>
                                                </td>
                                            </tr>
                                            <?php 
                                            // Sum totals
                                            $total_summary['total'] = ($total_summary['total'] ?? 0) + $row['total_pendaftaran'];
                                            $total_summary['diterima'] = ($total_summary['diterima'] ?? 0) + $row['diterima'];
                                            $total_summary['ditolak'] = ($total_summary['ditolak'] ?? 0) + $row['ditolak'];
                                            $total_summary['pending'] = ($total_summary['pending'] ?? 0) + $row['pending'];
                                            break;
                                        
                                        case 'pembayaran': 
                                            $avg = $row['total_transaksi'] > 0 ? round($row['total_keseluruhan'] / $row['total_transaksi']) : 0;
                                            ?>
                                            <tr>
                                                <td><?php echo date('d/m/Y', strtotime($row['tanggal'])); ?></td>
                                                <td><strong><?php echo $row['total_transaksi']; ?></strong></td>
                                                <td><span class="text-success">Rp <?php echo number_format($row['total_lunas'], 0, ',', '.'); ?></span></td>
                                                <td><span class="text-warning">Rp <?php echo number_format($row['total_pending'], 0, ',', '.'); ?></span></td>
                                                <td><strong>Rp <?php echo number_format($row['total_keseluruhan'], 0, ',', '.'); ?></strong></td>
                                                <td>Rp <?php echo number_format($avg, 0, ',', '.'); ?></td>
                                            </tr>
                                            <?php 
                                            // Sum totals
                                            $total_summary['transaksi'] = ($total_summary['transaksi'] ?? 0) + $row['total_transaksi'];
                                            $total_summary['lunas'] = ($total_summary['lunas'] ?? 0) + $row['total_lunas'];
                                            $total_summary['pending'] = ($total_summary['pending'] ?? 0) + $row['total_pending'];
                                            $total_summary['total'] = ($total_summary['total'] ?? 0) + $row['total_keseluruhan'];
                                            break;
                                        
                                        case 'keuangan': ?>
                                            <tr>
                                                <td><strong><?php echo $row['kategori']; ?></strong></td>
                                                <td>Rp <?php echo number_format($row['jumlah'], 0, ',', '.'); ?></td>
                                                <td><?php echo $row['transaksi']; ?></td>
                                                <td>Rp <?php echo $row['transaksi'] > 0 ? number_format($row['jumlah'] / $row['transaksi'], 0, ',', '.') : '0'; ?></td>
                                                <td>
                                                    <?php if ($report_type == 'keuangan' && $row['kategori'] == 'Pendapatan'): ?>
                                                        <span class="badge bg-success">100%</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-info">N/A</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                            <?php break;
                                        
                                        case 'mahasiswa': 
                                            $total = $row['nilai_a'] + $row['nilai_b'] + $row['nilai_c'] + $row['nilai_de'];
                                            ?>
                                            <tr>
                                                <td><strong><?php echo $row['nama_matkul']; ?></strong></td>
                                                <td><span class="badge bg-primary"><?php echo $row['total_mahasiswa']; ?></span></td>
                                                <td><?php echo $row['total_pendaftaran']; ?></td>
                                                <td>
                                                    <div class="progress" style="height: 20px;">
                                                        <div class="progress-bar bg-info" style="width: <?php echo min($row['rata_nilai'], 100); ?>%">
                                                            <?php echo number_format($row['rata_nilai'], 1); ?>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td><span class="badge bg-success"><?php echo $row['nilai_a']; ?></span></td>
                                                <td><span class="badge bg-warning"><?php echo $row['nilai_b']; ?></span></td>
                                                <td><span class="badge bg-danger"><?php echo $row['nilai_c']; ?></span></td>
                                                <td><span class="badge bg-dark"><?php echo $row['nilai_de']; ?></span></td>
                                            </tr>
                                            <?php break;
                                        
                                        case 'tutor': ?>
                                            <tr>
                                                <td>
                                                    <div>
                                                        <strong><?php echo $row['nama_tutor']; ?></strong>
                                                        <div class="rating">
                                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                                <i class="bi bi-star<?php echo $i <= floor($row['rating']) ? '-fill text-warning' : ''; ?>"></i>
                                                            <?php endfor; ?>
                                                            <span class="ms-1">(<?php echo number_format($row['rating'], 1); ?>)</span>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td><span class="badge bg-primary"><?php echo $row['total_jadwal']; ?></span></td>
                                                <td><?php echo $row['total_mahasiswa']; ?></td>
                                                <td>
                                                    <div class="progress" style="height: 20px;">
                                                        <div class="progress-bar bg-warning" style="width: <?php echo min($row['rating'] * 20, 100); ?>%">
                                                            <?php echo number_format($row['rating'], 1); ?>/5
                                                        </div>
                                                    </div>
                                                </td>
                                                <td><span class="badge bg-success"><?php echo $row['total_hadir']; ?></span></td>
                                                <td><span class="badge bg-info"><?php echo $row['total_izin']; ?></span></td>
                                                <td><span class="badge bg-danger"><?php echo $row['total_alpha']; ?></span></td>
                                            </tr>
                                            <?php break;
                                    endswitch;
                                endwhile; 
                                ?>
                            </tbody>
                            
                            <!-- Summary Row -->
                            <?php if (!empty($total_summary)): ?>
                            <tfoot class="table-dark">
                                <tr>
                                    <td><strong>TOTAL</strong></td>
                                    <?php if ($report_type == 'pendaftaran'): ?>
                                        <td><strong><?php echo $total_summary['total']; ?></strong></td>
                                        <td><strong><?php echo $total_summary['diterima']; ?></strong></td>
                                        <td><strong><?php echo $total_summary['ditolak']; ?></strong></td>
                                        <td><strong><?php echo $total_summary['pending']; ?></strong></td>
                                        <td>
                                            <?php $total_percent = $total_summary['total'] > 0 ? round(($total_summary['diterima'] / $total_summary['total']) * 100, 2) : 0; ?>
                                            <strong><?php echo $total_percent; ?>%</strong>
                                        </td>
                                    <?php elseif ($report_type == 'pembayaran'): ?>
                                        <td><strong><?php echo $total_summary['transaksi']; ?></strong></td>
                                        <td><strong>Rp <?php echo number_format($total_summary['lunas'], 0, ',', '.'); ?></strong></td>
                                        <td><strong>Rp <?php echo number_format($total_summary['pending'], 0, ',', '.'); ?></strong></td>
                                        <td><strong>Rp <?php echo number_format($total_summary['total'], 0, ',', '.'); ?></strong></td>
                                        <td>
                                            <?php $avg_total = $total_summary['transaksi'] > 0 ? round($total_summary['total'] / $total_summary['transaksi']) : 0; ?>
                                            <strong>Rp <?php echo number_format($avg_total, 0, ',', '.'); ?></strong>
                                        </td>
                                    <?php endif; ?>
                                </tr>
                            </tfoot>
                            <?php endif; ?>
                        </table>
                    </div>
                    
                    <!-- Charts Section -->
                    <div class="row mt-4">
                        <div class="col-md-6">
                            <div class="dashboard-card">
                                <div class="card-header">
                                    <h6><i class="bi bi-pie-chart me-2"></i>Grafik Distribusi</h6>
                                </div>
                                <div class="card-body">
                                    <div id="chartContainer" style="height: 300px;">
                                        <!-- Chart would be rendered here with Chart.js -->
                                        <div class="text-center py-5">
                                            <i class="bi bi-bar-chart" style="font-size: 3rem; color: #6c757d;"></i>
                                            <p class="mt-2">Grafik akan ditampilkan di sini</p>
                                            <small class="text-muted">Gunakan Chart.js atau library lainnya</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="dashboard-card">
                                <div class="card-header">
                                    <h6><i class="bi bi-card-checklist me-2"></i>Insights & Rekomendasi</h6>
                                </div>
                                <div class="card-body">
                                    <?php 
                                    $insights = [];
                                    
                                    if ($report_type == 'pendaftaran' && isset($total_summary['total'])) {
                                        if ($total_summary['ditolak'] > $total_summary['diterima'] * 0.3) {
                                            $insights[] = "Tingkat penolakan cukup tinggi (" . round(($total_summary['ditolak'] / $total_summary['total']) * 100, 1) . "%). Perlu evaluasi proses seleksi.";
                                        }
                                        if ($total_summary['pending'] > 10) {
                                            $insights[] = "Ada " . $total_summary['pending'] . " pendaftaran pending yang perlu segera diproses.";
                                        }
                                    }
                                    
                                    if ($report_type == 'pembayaran' && isset($total_summary['transaksi'])) {
                                        if ($total_summary['pending'] > $total_summary['lunas'] * 0.2) {
                                            $insights[] = "Tingkat pembayaran pending tinggi (" . round(($total_summary['pending'] / $total_summary['total']) * 100, 1) . "%). Perlu follow up.";
                                        }
                                    }
                                    
                                    if (empty($insights)) {
                                        $insights[] = "Tidak ada insight khusus untuk periode ini.";
                                    }
                                    ?>
                                    
                                    <ul class="list-group">
                                        <?php foreach ($insights as $insight): ?>
                                            <li class="list-group-item">
                                                <i class="bi bi-info-circle text-primary me-2"></i>
                                                <?php echo $insight; ?>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                    
                                    <div class="mt-3">
                                        <h6>Rekomendasi:</h6>
                                        <ol class="small">
                                            <li>Perbanyak promosi untuk meningkatkan jumlah pendaftaran</li>
                                            <li>Optimalkan proses verifikasi pembayaran</li>
                                            <li>Lakukan evaluasi kinerja tutor secara berkala</li>
                                            <li>Perbarui materi pembelajaran sesuai kebutuhan</li>
                                        </ol>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="bi bi-clipboard-data" style="font-size: 3rem; color: #6c757d;"></i>
                        <h5 class="mt-3">Tidak Ada Data</h5>
                        <p class="text-muted">Tidak ada data laporan untuk periode yang dipilih.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
function exportToExcel() {
    // Export table to Excel
    alert('Fitur export Excel akan diimplementasikan');
}

function exportToPDF() {
    // Export to PDF
    alert('Fitur export PDF akan diimplementasikan');
}

// Initialize charts
document.addEventListener('DOMContentLoaded', function() {
    // Chart.js initialization would go here
});
</script>

<?php include '../includes/footer.php'; ?>