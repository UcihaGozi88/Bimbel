<?php
require_once '../config/database.php';
require_once '../config/session.php';
checkLogin();

if ($_SESSION['role'] != 'admin') {
    header('Location: ../index.php');
    exit();
}

// Handle approval/rejection
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $action = $_GET['action'];
    
    if ($action == 'approve') {
        $query = "UPDATE pendaftaran SET status = 'diterima' WHERE id = $id";
        $message = "Pendaftaran berhasil disetujui!";
    } elseif ($action == 'reject') {
        $query = "UPDATE pendaftaran SET status = 'ditolak' WHERE id = $id";
        $message = "Pendaftaran berhasil ditolak!";
    } elseif ($action == 'cancel') {
        $query = "UPDATE pendaftaran SET status = 'batal' WHERE id = $id";
        $message = "Pendaftaran berhasil dibatalkan!";
    }
    
    if (isset($query) && mysqli_query($conn, $query)) {
        $_SESSION['success'] = $message;
    } else {
        $_SESSION['error'] = "Gagal memproses pendaftaran: " . mysqli_error($conn);
    }
    header('Location: pendaftaran.php');
    exit();
}

// Bulk actions
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['bulk_action'])) {
    $selected_ids = $_POST['selected_ids'] ?? [];
    $action = $_POST['bulk_action'];
    
    if (!empty($selected_ids)) {
        $ids = implode(',', array_map('intval', $selected_ids));
        
        if ($action == 'approve_all') {
            $query = "UPDATE pendaftaran SET status = 'diterima' WHERE id IN ($ids)";
            $message = "Pendaftaran terpilih berhasil disetujui!";
        } elseif ($action == 'reject_all') {
            $query = "UPDATE pendaftaran SET status = 'ditolak' WHERE id IN ($ids)";
            $message = "Pendaftaran terpilih berhasil ditolak!";
        } elseif ($action == 'delete_all') {
            $query = "DELETE FROM pendaftaran WHERE id IN ($ids)";
            $message = "Pendaftaran terpilih berhasil dihapus!";
        }
        
        if (isset($query) && mysqli_query($conn, $query)) {
            $_SESSION['success'] = $message;
        } else {
            $_SESSION['error'] = "Gagal memproses aksi bulk: " . mysqli_error($conn);
        }
    } else {
        $_SESSION['error'] = "Pilih pendaftaran terlebih dahulu!";
    }
    header('Location: pendaftaran.php');
    exit();
}

// Get all pendaftaran with filters
$status = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';

$query = "SELECT p.*, 
          m.nim_nip, m.nama_lengkap as nama_mahasiswa, m.email as email_mahasiswa,
          mk.kode_matkul, mk.nama_matkul, mk.biaya,
          t.nama_lengkap as nama_tutor,
          j.hari, j.jam_mulai, j.jam_selesai, j.ruangan,
          pb.kode_pembayaran, pb.status as status_pembayaran
          FROM pendaftaran p
          JOIN users m ON p.mahasiswa_id = m.id
          JOIN jadwal_bimbel j ON p.jadwal_id = j.id
          JOIN mata_kuliah mk ON j.mata_kuliah_id = mk.id
          JOIN users t ON j.tutor_id = t.id
          LEFT JOIN pembayaran pb ON p.id = pb.pendaftaran_id
          WHERE 1=1";

if ($status) {
    $query .= " AND p.status = '$status'";
}

if ($search) {
    $search = mysqli_real_escape_string($conn, $search);
    $query .= " AND (m.nama_lengkap LIKE '%$search%' OR m.nim_nip LIKE '%$search%' OR mk.nama_matkul LIKE '%$search%')";
}

$query .= " ORDER BY p.tanggal_daftar DESC";
$pendaftaran_result = mysqli_query($conn, $query);

// Get statistics
$stats_query = "SELECT 
                COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending,
                COUNT(CASE WHEN status = 'diterima' THEN 1 END) as diterima,
                COUNT(CASE WHEN status = 'ditolak' THEN 1 END) as ditolak,
                COUNT(CASE WHEN status = 'batal' THEN 1 END) as batal,
                COUNT(*) as total
                FROM pendaftaran";
$stats_result = mysqli_query($conn, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);

$page_title = "Manajemen Pendaftaran";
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
            <h1><i class="bi bi-clipboard-check me-2"></i>Manajemen Pendaftaran</h1>
        </div>
        
        <div class="user-actions">
            <div class="notification">
                <i class="bi bi-bell"></i>
                <span class="notification-badge"><?php echo $stats['pending']; ?></span>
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
            <div class="col-md-3">
                <div class="stat-card <?php echo $stats['pending'] > 0 ? 'warning' : 'secondary'; ?>">
                    <div class="stat-icon">
                        <i class="bi bi-clock-history"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $stats['pending']; ?></h3>
                        <p>Pending</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="stat-card success">
                    <div class="stat-icon">
                        <i class="bi bi-check-circle"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $stats['diterima']; ?></h3>
                        <p>Diterima</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="stat-card danger">
                    <div class="stat-icon">
                        <i class="bi bi-x-circle"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $stats['ditolak']; ?></h3>
                        <p>Ditolak</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="stat-card primary">
                    <div class="stat-icon">
                        <i class="bi bi-list-check"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $stats['total']; ?></h3>
                        <p>Total</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filter & Search -->
        <div class="dashboard-card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Status</label>
                        <select class="form-control" name="status">
                            <option value="">Semua Status</option>
                            <option value="pending" <?php echo $status == 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="diterima" <?php echo $status == 'diterima' ? 'selected' : ''; ?>>Diterima</option>
                            <option value="ditolak" <?php echo $status == 'ditolak' ? 'selected' : ''; ?>>Ditolak</option>
                            <option value="batal" <?php echo $status == 'batal' ? 'selected' : ''; ?>>Batal</option>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label">Cari (Nama/NIM/Mata Kuliah)</label>
                        <input type="text" class="form-control" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Cari...">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">&nbsp;</label>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-search me-1"></i> Filter
                            </button>
                            <a href="pendaftaran.php" class="btn btn-secondary">
                                <i class="bi bi-arrow-clockwise"></i>
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Bulk Actions -->
        <form method="POST" action="" id="bulkForm">
            <div class="dashboard-card mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5><i class="bi bi-list-check me-2"></i>Daftar Pendaftaran</h5>
                    <div class="d-flex gap-2">
                        <select class="form-control form-control-sm" name="bulk_action" style="width: 150px;">
                            <option value="">Aksi Bulk</option>
                            <option value="approve_all">Setujui Semua</option>
                            <option value="reject_all">Tolak Semua</option>
                            <option value="delete_all">Hapus Semua</option>
                        </select>
                        <button type="submit" class="btn btn-sm btn-primary" onclick="return confirm('Yakin melakukan aksi ini?')">
                            <i class="bi bi-play"></i> Jalankan
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover" id="pendaftaranTable">
                            <thead>
                                <tr>
                                    <th width="50">
                                        <input type="checkbox" id="selectAll">
                                    </th>
                                    <th>Mahasiswa</th>
                                    <th>Mata Kuliah</th>
                                    <th>Tutor</th>
                                    <th>Jadwal</th>
                                    <th>Biaya</th>
                                    <th>Status</th>
                                    <th>Pembayaran</th>
                                    <th>Tanggal Daftar</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (mysqli_num_rows($pendaftaran_result) > 0): ?>
                                    <?php while ($daftar = mysqli_fetch_assoc($pendaftaran_result)): 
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
                                            'gagal' => 'danger',
                                            'ditolak' => 'danger'
                                        ];
                                    ?>
                                    <tr>
                                        <td>
                                            <input type="checkbox" name="selected_ids[]" value="<?php echo $daftar['id']; ?>">
                                        </td>
                                        <td>
                                            <div>
                                                <strong><?php echo $daftar['nama_mahasiswa']; ?></strong>
                                                <div class="text-muted small"><?php echo $daftar['nim_nip']; ?></div>
                                                <div class="text-muted small"><?php echo $daftar['email_mahasiswa']; ?></div>
                                            </div>
                                        </td>
                                        <td>
                                            <div>
                                                <strong><?php echo $daftar['kode_matkul']; ?></strong>
                                                <div class="text-muted small"><?php echo $daftar['nama_matkul']; ?></div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="small"><?php echo $daftar['nama_tutor']; ?></div>
                                        </td>
                                        <td>
                                            <div class="small">
                                                <span class="badge bg-info"><?php echo $daftar['hari']; ?></span>
                                                <div><?php echo date('H:i', strtotime($daftar['jam_mulai'])); ?> - <?php echo date('H:i', strtotime($daftar['jam_selesai'])); ?></div>
                                                <div class="text-muted"><?php echo $daftar['ruangan']; ?></div>
                                            </div>
                                        </td>
                                        <td>
                                            <strong>Rp <?php echo number_format($daftar['biaya'], 0, ',', '.'); ?></strong>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php echo $status_class[$daftar['status']]; ?>">
                                                <?php echo ucfirst($daftar['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($daftar['kode_pembayaran']): ?>
                                                <span class="badge bg-<?php echo $payment_class[$daftar['status_pembayaran']] ?? 'secondary'; ?>">
                                                    <?php echo ucfirst($daftar['status_pembayaran']); ?>
                                                </span>
                                                <div class="small"><?php echo $daftar['kode_pembayaran']; ?></div>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Belum Bayar</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="small">
                                                <?php echo date('d/m/Y', strtotime($daftar['tanggal_daftar'])); ?>
                                                <div class="text-muted"><?php echo date('H:i', strtotime($daftar['tanggal_daftar'])); ?></div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <?php if ($daftar['status'] == 'pending'): ?>
                                                    <a href="?action=approve&id=<?php echo $daftar['id']; ?>" 
                                                       class="btn btn-success" 
                                                       title="Setujui"
                                                       onclick="return confirm('Setujui pendaftaran ini?')">
                                                        <i class="bi bi-check-lg"></i>
                                                    </a>
                                                    <a href="?action=reject&id=<?php echo $daftar['id']; ?>" 
                                                       class="btn btn-danger" 
                                                       title="Tolak"
                                                       onclick="return confirm('Tolak pendaftaran ini?')">
                                                        <i class="bi bi-x-lg"></i>
                                                    </a>
                                                <?php endif; ?>
                                                <a href="pendaftaran_detail.php?id=<?php echo $daftar['id']; ?>" 
                                                   class="btn btn-info" 
                                                   title="Detail">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                                <a href="?action=cancel&id=<?php echo $daftar['id']; ?>" 
                                                   class="btn btn-warning" 
                                                   title="Batalkan"
                                                   onclick="return confirm('Batalkan pendaftaran ini?')">
                                                    <i class="bi bi-x-circle"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="10" class="text-center py-4">
                                            <i class="bi bi-clipboard-x" style="font-size: 2rem; color: #6c757d;"></i>
                                            <p class="mt-2 mb-0">Tidak ada data pendaftaran</p>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Pagination -->
                    <div class="d-flex justify-content-between align-items-center mt-3">
                        <div class="text-muted">
                            Menampilkan <?php echo mysqli_num_rows($pendaftaran_result); ?> data
                        </div>
                        <nav>
                            <ul class="pagination mb-0">
                                <li class="page-item"><a class="page-link" href="#">Previous</a></li>
                                <li class="page-item active"><a class="page-link" href="#">1</a></li>
                                <li class="page-item"><a class="page-link" href="#">2</a></li>
                                <li class="page-item"><a class="page-link" href="#">3</a></li>
                                <li class="page-item"><a class="page-link" href="#">Next</a></li>
                            </ul>
                        </nav>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
// Select all checkboxes
document.getElementById('selectAll').addEventListener('change', function() {
    const checkboxes = document.querySelectorAll('input[name="selected_ids[]"]');
    checkboxes.forEach(checkbox => {
        checkbox.checked = this.checked;
    });
});
</script>

<?php include '../includes/footer.php'; ?>