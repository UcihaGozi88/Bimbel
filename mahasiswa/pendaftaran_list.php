<?php
require_once '../config/database.php';
require_once '../config/session.php';
checkLogin();

if ($_SESSION['role'] != 'mahasiswa') {
    header('Location: ../index.php');
    exit();
}

$mahasiswa_id = $_SESSION['user_id'];
$action = $_GET['action'] ?? '';
$id = $_GET['id'] ?? 0;

// Handle cancellation
if ($action == 'cancel' && $id > 0) {
    $query = "UPDATE pendaftaran SET status = 'batal' 
              WHERE id = $id AND mahasiswa_id = $mahasiswa_id AND status = 'pending'";
    
    if (mysqli_query($conn, $query)) {
        $_SESSION['success'] = "Pendaftaran berhasil dibatalkan!";
    } else {
        $_SESSION['error'] = "Gagal membatalkan pendaftaran!";
    }
    header('Location: pendaftaran_list.php');
    exit();
}

// Get filter parameters
$status = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';
$sort = $_GET['sort'] ?? 'tanggal_daftar';
$order = $_GET['order'] ?? 'DESC';

// Build query
$query = "SELECT p.*, 
          j.hari, j.jam_mulai, j.jam_selesai, j.ruangan, j.jenis, j.status as status_jadwal,
          mk.kode_matkul, mk.nama_matkul, mk.biaya, mk.sks,
          t.nama_lengkap as nama_tutor,
          pb.kode_pembayaran, pb.status as status_pembayaran, pb.jumlah as jumlah_bayar,
          n.nilai_akhir, n.grade
          FROM pendaftaran p
          JOIN jadwal_bimbel j ON p.jadwal_id = j.id
          JOIN mata_kuliah mk ON j.mata_kuliah_id = mk.id
          JOIN users t ON j.tutor_id = t.id
          LEFT JOIN pembayaran pb ON p.id = pb.pendaftaran_id
          LEFT JOIN nilai n ON p.id = n.pendaftaran_id
          WHERE p.mahasiswa_id = $mahasiswa_id";

if ($status) {
    $query .= " AND p.status = '$status'";
}

if ($search) {
    $search = mysqli_real_escape_string($conn, $search);
    $query .= " AND (mk.nama_matkul LIKE '%$search%' OR mk.kode_matkul LIKE '%$search%')";
}

$query .= " ORDER BY $sort $order";
$registrations = mysqli_query($conn, $query);

// Get statistics
$stats_query = "SELECT 
                COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending,
                COUNT(CASE WHEN status = 'diterima' THEN 1 END) as diterima,
                COUNT(CASE WHEN status = 'ditolak' THEN 1 END) as ditolak,
                COUNT(CASE WHEN status = 'batal' THEN 1 END) as batal,
                COUNT(*) as total
                FROM pendaftaran WHERE mahasiswa_id = $mahasiswa_id";
$stats_result = mysqli_query($conn, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);

$page_title = "Daftar Pendaftaran Saya";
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
            <h1><i class="bi bi-clipboard-data me-2"></i>Daftar Pendaftaran Saya</h1>
        </div>
        
        <div class="user-actions">
            <a href="pendaftaran.php" class="btn btn-primary btn-sm me-2">
                <i class="bi bi-plus-circle me-1"></i> Daftar Baru
            </a>
            <div class="dropdown">
                <a href="#" class="d-flex align-items-center text-decoration-none" data-bs-toggle="dropdown">
                    <div class="avatar-sm bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-2">
                        <?php echo strtoupper(substr($_SESSION['nama_lengkap'], 0, 1)); ?>
                    </div>
                    <span class="d-none d-md-inline"><?php echo $_SESSION['nama_lengkap']; ?></span>
                </a>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="profil.php"><i class="bi bi-person me-2"></i>Profil</a></li>
                    <li><a class="dropdown-item" href="#"><i class="bi bi-gear me-2"></i>Settings</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item text-danger" href="../logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
                </ul>
            </div>
        </div>
    </div>

    <div class="content-wrapper">
        <!-- Messages -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle me-2"></i>
                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle me-2"></i>
                <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Statistics -->
        <div class="row mb-4">
            <div class="col-md-3 col-6 mb-3">
                <div class="stat-card primary small">
                    <div class="stat-icon">
                        <i class="bi bi-clock-history"></i>
                    </div>
                    <div class="stat-content">
                        <h4><?php echo $stats['pending']; ?></h4>
                        <p>Pending</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3 col-6 mb-3">
                <div class="stat-card success small">
                    <div class="stat-icon">
                        <i class="bi bi-check-circle"></i>
                    </div>
                    <div class="stat-content">
                        <h4><?php echo $stats['diterima']; ?></h4>
                        <p>Diterima</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3 col-6 mb-3">
                <div class="stat-card danger small">
                    <div class="stat-icon">
                        <i class="bi bi-x-circle"></i>
                    </div>
                    <div class="stat-content">
                        <h4><?php echo $stats['ditolak']; ?></h4>
                        <p>Ditolak</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3 col-6 mb-3">
                <div class="stat-card warning small">
                    <div class="stat-icon">
                        <i class="bi bi-list-check"></i>
                    </div>
                    <div class="stat-content">
                        <h4><?php echo $stats['total']; ?></h4>
                        <p>Total</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filter Section -->
        <div class="dashboard-card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Status</label>
                        <select class="form-control" name="status">
                            <option value="">Semua Status</option>
                            <option value="pending" <?php echo $status == 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="diterima" <?php echo $status == 'diterima' ? 'selected' : ''; ?>>Diterima</option>
                            <option value="ditolak" <?php echo $status == 'ditolak' ? 'selected' : ''; ?>>Ditolak</option>
                            <option value="batal" <?php echo $status == 'batal' ? 'selected' : ''; ?>>Batal</option>
                        </select>
                    </div>
                    
                    <div class="col-md-3">
                        <label class="form-label">Urutkan</label>
                        <select class="form-control" name="sort">
                            <option value="tanggal_daftar" <?php echo $sort == 'tanggal_daftar' ? 'selected' : ''; ?>>Tanggal Daftar</option>
                            <option value="mk.nama_matkul" <?php echo $sort == 'mk.nama_matkul' ? 'selected' : ''; ?>>Nama Matkul</option>
                            <option value="j.hari" <?php echo $sort == 'j.hari' ? 'selected' : ''; ?>>Hari</option>
                        </select>
                    </div>
                    
                    <div class="col-md-3">
                        <label class="form-label">Urutan</label>
                        <select class="form-control" name="order">
                            <option value="DESC" <?php echo $order == 'DESC' ? 'selected' : ''; ?>>Terbaru</option>
                            <option value="ASC" <?php echo $order == 'ASC' ? 'selected' : ''; ?>>Terlama</option>
                        </select>
                    </div>
                    
                    <div class="col-md-3">
                        <label class="form-label">Cari Matkul</label>
                        <input type="text" class="form-control" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Nama/Kode matkul...">
                    </div>
                    
                    <div class="col-12">
                        <div class="d-flex justify-content-between">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-funnel me-1"></i> Filter
                            </button>
                            <a href="pendaftaran_list.php" class="btn btn-secondary">
                                <i class="bi bi-arrow-clockwise me-1"></i> Reset
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Registrations Table -->
        <div class="dashboard-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5><i class="bi bi-list-check me-2"></i>Daftar Pendaftaran</h5>
                <span class="badge bg-primary">
                    Total: <?php echo mysqli_num_rows($registrations); ?>
                </span>
            </div>
            <div class="card-body">
                <?php if (mysqli_num_rows($registrations) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Mata Kuliah</th>
                                    <th>Tutor</th>
                                    <th>Jadwal</th>
                                    <th>Biaya</th>
                                    <th>Status</th>
                                    <th>Pembayaran</th>
                                    <th>Nilai</th>
                                    <th>Tanggal Daftar</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($reg = mysqli_fetch_assoc($registrations)): 
                                    $status_class = [
                                        'pending' => 'warning',
                                        'diterima' => 'success',
                                        'ditolak' => 'danger',
                                        'batal' => 'secondary'
                                    ];
                                    $payment_class = [
                                        'pending' => 'warning',
                                        'diproses' => 'info',
                                        'lunas' => 'success',
                                        'gagal' => 'danger'
                                    ];
                                    $grade_class = [
                                        'A' => 'success',
                                        'B+' => 'info',
                                        'B' => 'info',
                                        'B-' => 'info',
                                        'C+' => 'warning',
                                        'C' => 'warning',
                                        'C-' => 'warning',
                                        'D' => 'danger',
                                        'E' => 'danger'
                                    ];
                                ?>
                                <tr>
                                    <td>
                                        <div>
                                            <strong><?php echo $reg['kode_matkul']; ?></strong>
                                            <div class="text-muted small"><?php echo $reg['nama_matkul']; ?></div>
                                            <div class="text-muted small"><?php echo $reg['sks']; ?> SKS</div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="small"><?php echo $reg['nama_tutor']; ?></div>
                                    </td>
                                    <td>
                                        <div class="small">
                                            <span class="badge bg-info"><?php echo $reg['hari']; ?></span>
                                            <div><?php echo date('H:i', strtotime($reg['jam_mulai'])); ?> - <?php echo date('H:i', strtotime($reg['jam_selesai'])); ?></div>
                                            <div class="text-muted">
                                                <?php echo $reg['jenis'] == 'online' ? 'Online' : $reg['ruangan']; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <strong>Rp <?php echo number_format($reg['biaya'], 0, ',', '.'); ?></strong>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?php echo $status_class[$reg['status']]; ?>">
                                            <?php echo ucfirst($reg['status']); ?>
                                        </span>
                                        <?php if ($reg['catatan_admin']): ?>
                                            <div class="small text-muted mt-1" data-bs-toggle="tooltip" title="<?php echo htmlspecialchars($reg['catatan_admin']); ?>">
                                                <i class="bi bi-info-circle"></i> Ada catatan
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($reg['status'] == 'diterima'): ?>
                                            <?php if ($reg['kode_pembayaran']): ?>
                                                <span class="badge bg-<?php echo $payment_class[$reg['status_pembayaran']] ?? 'secondary'; ?>">
                                                    <?php echo ucfirst($reg['status_pembayaran']); ?>
                                                </span>
                                                <div class="small"><?php echo $reg['kode_pembayaran']; ?></div>
                                            <?php else: ?>
                                                <a href="pembayaran.php?pendaftaran_id=<?php echo $reg['id']; ?>" class="btn btn-sm btn-success">
                                                    <i class="bi bi-cash-coin"></i> Bayar
                                                </a>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($reg['nilai_akhir']): ?>
                                            <div class="text-center">
                                                <span class="badge bg-<?php echo $grade_class[$reg['grade']] ?? 'secondary'; ?>">
                                                    <?php echo $reg['nilai_akhir']; ?> (<?php echo $reg['grade']; ?>)
                                                </span>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="small">
                                            <?php echo date('d/m/Y', strtotime($reg['tanggal_daftar'])); ?>
                                            <div class="text-muted"><?php echo date('H:i', strtotime($reg['tanggal_daftar'])); ?></div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <?php if ($reg['status'] == 'pending'): ?>
                                                <a href="?action=cancel&id=<?php echo $reg['id']; ?>" 
                                                   class="btn btn-danger"
                                                   onclick="return confirm('Batalkan pendaftaran ini?')"
                                                   title="Batalkan">
                                                    <i class="bi bi-x-circle"></i>
                                                </a>
                                            <?php endif; ?>
                                            
                                            <?php if ($reg['status'] == 'diterima' && !$reg['kode_pembayaran']): ?>
                                                <a href="pembayaran.php?pendaftaran_id=<?php echo $reg['id']; ?>" 
                                                   class="btn btn-success"
                                                   title="Bayar">
                                                    <i class="bi bi-cash-coin"></i>
                                                </a>
                                            <?php endif; ?>
                                            
                                            <button class="btn btn-info" 
                                                    onclick="viewDetails(<?php echo htmlspecialchars(json_encode($reg)); ?>)"
                                                    title="Detail">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                            
                                            <?php if ($reg['catatan_mahasiswa']): ?>
                                                <button class="btn btn-warning" 
                                                        data-bs-toggle="tooltip" 
                                                        title="Catatan: <?php echo htmlspecialchars($reg['catatan_mahasiswa']); ?>">
                                                    <i class="bi bi-chat"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Summary -->
                    <div class="row mt-4 pt-3 border-top">
                        <div class="col-md-4">
                            <div class="card bg-light">
                                <div class="card-body text-center">
                                    <h6>Total Biaya Diterima</h6>
                                    <?php
                                    $total_query = "SELECT SUM(mk.biaya) as total 
                                                   FROM pendaftaran p
                                                   JOIN jadwal_bimbel j ON p.jadwal_id = j.id
                                                   JOIN mata_kuliah mk ON j.mata_kuliah_id = mk.id
                                                   WHERE p.mahasiswa_id = $mahasiswa_id 
                                                   AND p.status = 'diterima'";
                                    $total_result = mysqli_query($conn, $total_query);
                                    $total = mysqli_fetch_assoc($total_result)['total'] ?? 0;
                                    ?>
                                    <h4 class="text-success">Rp <?php echo number_format($total, 0, ',', '.'); ?></h4>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="card bg-light">
                                <div class="card-body text-center">
                                    <h6>Rata-rata Nilai</h6>
                                    <?php
                                    $avg_query = "SELECT AVG(n.nilai_akhir) as rata_nilai 
                                                 FROM pendaftaran p
                                                 LEFT JOIN nilai n ON p.id = n.pendaftaran_id
                                                 WHERE p.mahasiswa_id = $mahasiswa_id 
                                                 AND p.status = 'diterima'";
                                    $avg_result = mysqli_query($conn, $avg_query);
                                    $avg = mysqli_fetch_assoc($avg_result)['rata_nilai'] ?? 0;
                                    ?>
                                    <h4 class="text-primary"><?php echo number_format($avg, 1); ?></h4>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="card bg-light">
                                <div class="card-body text-center">
                                    <h6>Kehadiran</h6>
                                    <?php
                                    $attendance_query = "SELECT 
                                                        COUNT(CASE WHEN pr.status = 'hadir' THEN 1 END) as hadir,
                                                        COUNT(*) as total
                                                        FROM pendaftaran p
                                                        LEFT JOIN presensi pr ON p.jadwal_id = pr.jadwal_id 
                                                        AND pr.mahasiswa_id = $mahasiswa_id
                                                        WHERE p.mahasiswa_id = $mahasiswa_id 
                                                        AND p.status = 'diterima'";
                                    $attendance_result = mysqli_query($conn, $attendance_query);
                                    $attendance = mysqli_fetch_assoc($attendance_result);
                                    $attendance_percent = $attendance['total'] > 0 ? ($attendance['hadir'] / $attendance['total']) * 100 : 0;
                                    ?>
                                    <h4 class="<?php echo $attendance_percent >= 80 ? 'text-success' : 'text-warning'; ?>">
                                        <?php echo number_format($attendance_percent, 1); ?>%
                                    </h4>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="bi bi-clipboard-x" style="font-size: 3rem; color: #6c757d;"></i>
                        <h5 class="mt-3">Belum Ada Pendaftaran</h5>
                        <p class="text-muted">Anda belum mendaftar pada jadwal bimbel apapun.</p>
                        <a href="pendaftaran.php" class="btn btn-primary">
                            <i class="bi bi-plus-circle me-1"></i> Daftar Sekarang
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Details Modal -->
<div class="modal fade" id="detailsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-info-circle me-2"></i>Detail Pendaftaran
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="modalDetails">
                <!-- Details will be loaded here -->
            </div>
        </div>
    </div>
</div>

<script>
function viewDetails(data) {
    const modal = document.getElementById('modalDetails');
    
    const statusClass = {
        'pending': 'warning',
        'diterima': 'success',
        'ditolak': 'danger',
        'batal': 'secondary'
    };
    
    const paymentClass = {
        'pending': 'warning',
        'diproses': 'info',
        'lunas': 'success',
        'gagal': 'danger'
    };
    
    const details = `
        <div class="row">
            <div class="col-md-6">
                <h6>Informasi Mata Kuliah</h6>
                <table class="table table-sm">
                    <tr>
                        <th width="120">Kode</th>
                        <td>${data.kode_matkul}</td>
                    </tr>
                    <tr>
                        <th>Nama</th>
                        <td>${data.nama_matkul}</td>
                    </tr>
                    <tr>
                        <th>SKS</th>
                        <td>${data.sks} SKS</td>
                    </tr>
                    <tr>
                        <th>Biaya</th>
                        <td>Rp ${formatCurrency(data.biaya)}</td>
                    </tr>
                </table>
            </div>
            
            <div class="col-md-6">
                <h6>Informasi Jadwal</h6>
                <table class="table table-sm">
                    <tr>
                        <th width="120">Tutor</th>
                        <td>${data.nama_tutor}</td>
                    </tr>
                    <tr>
                        <th>Hari</th>
                        <td>${data.hari}</td>
                    </tr>
                    <tr>
                        <th>Jam</th>
                        <td>${formatTime(data.jam_mulai)} - ${formatTime(data.jam_selesai)}</td>
                    </tr>
                    <tr>
                        <th>Lokasi</th>
                        <td>${data.jenis == 'online' ? 'Online' : data.ruangan}</td>
                    </tr>
                </table>
            </div>
        </div>
        
        <div class="row mt-3">
            <div class="col-md-6">
                <h6>Status</h6>
                <div class="alert alert-${statusClass[data.status]}">
                    <strong>${data.status.charAt(0).toUpperCase() + data.status.slice(1)}</strong>
                    ${data.catatan_admin ? '<div class="mt-2"><small><strong>Catatan Admin:</strong> ' + data.catatan_admin + '</small></div>' : ''}
                </div>
            </div>
            
            <div class="col-md-6">
                <h6>Pembayaran</h6>
                ${data.kode_pembayaran ? `
                    <table class="table table-sm">
                        <tr>
                            <th width="120">Kode</th>
                            <td>${data.kode_pembayaran}</td>
                        </tr>
                        <tr>
                            <th>Status</th>
                            <td><span class="badge bg-${paymentClass[data.status_pembayaran] || 'secondary'}">${data.status_pembayaran ? data.status_pembayaran.charAt(0).toUpperCase() + data.status_pembayaran.slice(1) : 'Belum Bayar'}</span></td>
                        </tr>
                        ${data.jumlah_bayar ? `<tr><th>Jumlah</th><td>Rp ${formatCurrency(data.jumlah_bayar)}</td></tr>` : ''}
                    </table>
                ` : '<div class="alert alert-warning">Belum ada data pembayaran</div>'}
            </div>
        </div>
        
        ${data.catatan_mahasiswa ? `
            <div class="alert alert-info mt-3">
                <h6><i class="bi bi-chat me-2"></i>Catatan Anda</h6>
                <p class="mb-0">${data.catatan_mahasiswa}</p>
            </div>
        ` : ''}
        
        <div class="mt-3">
            <small class="text-muted">
                <i class="bi bi-clock me-1"></i>
                Didaftarkan pada: ${formatDateTime(data.tanggal_daftar)}
            </small>
        </div>
    `;
    
    modal.innerHTML = details;
    
    // Show modal
    const modalInstance = new bootstrap.Modal(document.getElementById('detailsModal'));
    modalInstance.show();
}

function formatCurrency(amount) {
    return amount.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
}

function formatTime(time) {
    return new Date('1970-01-01T' + time + 'Z').toLocaleTimeString('id-ID', { 
        hour: '2-digit', 
        minute: '2-digit',
        hour12: false 
    });
}

function formatDateTime(datetime) {
    const date = new Date(datetime);
    return date.toLocaleDateString('id-ID') + ' ' + date.toLocaleTimeString('id-ID', {
        hour: '2-digit',
        minute: '2-digit'
    });
}

// Initialize tooltips
document.addEventListener('DOMContentLoaded', function() {
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});
</script>

<?php include '../includes/footer.php'; ?>