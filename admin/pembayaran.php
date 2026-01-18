<?php
require_once '../config/database.php';
require_once '../config/session.php';
checkLogin();

if ($_SESSION['role'] != 'admin') {
    header('Location: ../index.php');
    exit();
}

// Handle payment actions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $action = $_GET['action'];
    
    if ($action == 'verify') {
        $query = "UPDATE pembayaran SET status = 'lunas', tanggal_konfirmasi = NOW(), admin_id = {$_SESSION['user_id']} WHERE id = $id";
        $message = "Pembayaran berhasil diverifikasi!";
    } elseif ($action == 'reject') {
        $query = "UPDATE pembayaran SET status = 'ditolak', tanggal_konfirmasi = NOW(), admin_id = {$_SESSION['user_id']} WHERE id = $id";
        $message = "Pembayaran berhasil ditolak!";
    } elseif ($action == 'process') {
        $query = "UPDATE pembayaran SET status = 'diproses' WHERE id = $id";
        $message = "Status pembayaran diubah menjadi diproses!";
    }
    
    if (isset($query) && mysqli_query($conn, $query)) {
        $_SESSION['success'] = $message;
    } else {
        $_SESSION['error'] = "Gagal memproses pembayaran: " . mysqli_error($conn);
    }
    header('Location: pembayaran.php');
    exit();
}

// Handle manual payment entry
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_manual_payment'])) {
    $pendaftaran_id = intval($_POST['pendaftaran_id']);
    $jumlah = floatval($_POST['jumlah']);
    $metode = mysqli_real_escape_string($conn, $_POST['metode']);
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    $catatan = mysqli_real_escape_string($conn, $_POST['catatan']);
    
    // Generate payment code
    $kode_pembayaran = 'PMB-' . date('Ymd') . '-' . str_pad(rand(1, 999), 3, '0', STR_PAD_LEFT);
    
    $query = "INSERT INTO pembayaran (pendaftaran_id, kode_pembayaran, jumlah, metode, status, catatan, admin_id) 
              VALUES ($pendaftaran_id, '$kode_pembayaran', $jumlah, '$metode', '$status', '$catatan', {$_SESSION['user_id']})";
    
    if (mysqli_query($conn, $query)) {
        $_SESSION['success'] = "Pembayaran manual berhasil ditambahkan!";
    } else {
        $_SESSION['error'] = "Gagal menambahkan pembayaran: " . mysqli_error($conn);
    }
    header('Location: pembayaran.php');
    exit();
}

// Get all payments with filters
$status = $_GET['status'] ?? '';
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';

$query = "SELECT pb.*, 
          p.mahasiswa_id, p.jadwal_id,
          m.nama_lengkap as nama_mahasiswa, m.nim_nip,
          mk.kode_matkul, mk.nama_matkul, mk.biaya,
          j.hari, j.jam_mulai, j.jam_selesai,
          a.nama_lengkap as nama_admin
          FROM pembayaran pb
          JOIN pendaftaran p ON pb.pendaftaran_id = p.id
          JOIN users m ON p.mahasiswa_id = m.id
          JOIN jadwal_bimbel j ON p.jadwal_id = j.id
          JOIN mata_kuliah mk ON j.mata_kuliah_id = mk.id
          LEFT JOIN users a ON pb.admin_id = a.id
          WHERE 1=1";

if ($status) {
    $query .= " AND pb.status = '$status'";
}

if ($start_date && $end_date) {
    $query .= " AND DATE(pb.created_at) BETWEEN '$start_date' AND '$end_date'";
}

$query .= " ORDER BY pb.created_at DESC";
$pembayaran_result = mysqli_query($conn, $query);

// Get statistics
$stats_query = "SELECT 
                SUM(CASE WHEN status = 'lunas' THEN jumlah ELSE 0 END) as total_lunas,
                SUM(CASE WHEN status = 'pending' THEN jumlah ELSE 0 END) as total_pending,
                SUM(CASE WHEN status = 'diproses' THEN jumlah ELSE 0 END) as total_diproses,
                COUNT(CASE WHEN status = 'lunas' THEN 1 END) as count_lunas,
                COUNT(CASE WHEN status = 'pending' THEN 1 END) as count_pending,
                COUNT(CASE WHEN status = 'diproses' THEN 1 END) as count_diproses,
                COUNT(*) as total_count
                FROM pembayaran";
$stats_result = mysqli_query($conn, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);

// Get pending registrations for manual payment
$pending_query = "SELECT p.*, m.nama_lengkap, mk.nama_matkul 
                  FROM pendaftaran p
                  JOIN users m ON p.mahasiswa_id = m.id
                  JOIN jadwal_bimbel j ON p.jadwal_id = j.id
                  JOIN mata_kuliah mk ON j.mata_kuliah_id = mk.id
                  WHERE p.status = 'diterima' 
                  AND NOT EXISTS (
                      SELECT 1 FROM pembayaran pb WHERE pb.pendaftaran_id = p.id
                  )";
$pending_result = mysqli_query($conn, $pending_query);

$page_title = "Manajemen Pembayaran";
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
            <h1><i class="bi bi-cash-stack me-2"></i>Manajemen Pembayaran</h1>
        </div>
        
        <div class="user-actions">
            <div class="notification">
                <i class="bi bi-bell"></i>
                <span class="notification-badge"><?php echo $stats['count_pending']; ?></span>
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
            <div class="col-md-4">
                <div class="stat-card success">
                    <div class="stat-icon">
                        <i class="bi bi-cash-coin"></i>
                    </div>
                    <div class="stat-content">
                        <h3>Rp <?php echo number_format($stats['total_lunas'], 0, ',', '.'); ?></h3>
                        <p>Total Lunas (<?php echo $stats['count_lunas']; ?> transaksi)</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="stat-card warning">
                    <div class="stat-icon">
                        <i class="bi bi-clock-history"></i>
                    </div>
                    <div class="stat-content">
                        <h3>Rp <?php echo number_format($stats['total_pending'], 0, ',', '.'); ?></h3>
                        <p>Pending (<?php echo $stats['count_pending']; ?> transaksi)</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="stat-card primary">
                    <div class="stat-icon">
                        <i class="bi bi-arrow-repeat"></i>
                    </div>
                    <div class="stat-content">
                        <h3>Rp <?php echo number_format($stats['total_diproses'], 0, ',', '.'); ?></h3>
                        <p>Diproses (<?php echo $stats['count_diproses']; ?> transaksi)</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filter & Actions -->
        <div class="dashboard-card mb-4">
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Status</label>
                        <select class="form-control" id="filterStatus" onchange="window.location.href='?status='+this.value">
                            <option value="">Semua Status</option>
                            <option value="pending" <?php echo $status == 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="diproses" <?php echo $status == 'diproses' ? 'selected' : ''; ?>>Diproses</option>
                            <option value="lunas" <?php echo $status == 'lunas' ? 'selected' : ''; ?>>Lunas</option>
                            <option value="gagal" <?php echo $status == 'gagal' ? 'selected' : ''; ?>>Gagal</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Tanggal Mulai</label>
                        <input type="date" class="form-control" id="startDate" value="<?php echo $start_date; ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Tanggal Selesai</label>
                        <input type="date" class="form-control" id="endDate" value="<?php echo $end_date; ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">&nbsp;</label>
                        <div class="d-flex gap-2">
                            <button class="btn btn-primary w-100" onclick="applyDateFilter()">
                                <i class="bi bi-funnel me-1"></i> Filter
                            </button>
                            <a href="pembayaran.php" class="btn btn-secondary">
                                <i class="bi bi-arrow-clockwise"></i>
                            </a>
                            <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#manualPaymentModal">
                                <i class="bi bi-plus-circle"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Payments Table -->
        <div class="dashboard-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5><i class="bi bi-receipt me-2"></i>Daftar Pembayaran</h5>
                <div class="text-muted">
                    Total <?php echo $stats['total_count']; ?> transaksi
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover" id="pembayaranTable">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Mahasiswa</th>
                                <th>Mata Kuliah</th>
                                <th>Jumlah</th>
                                <th>Metode</th>
                                <th>Status</th>
                                <th>Tanggal</th>
                                <th>Admin</th>
                                <th>Bukti</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($pembayaran_result) > 0): ?>
                                <?php while ($payment = mysqli_fetch_assoc($pembayaran_result)): 
                                    $status_class = [
                                        'pending' => 'warning',
                                        'diproses' => 'info',
                                        'lunas' => 'success',
                                        'gagal' => 'danger',
                                        'ditolak' => 'dark'
                                    ];
                                    $method_class = [
                                        'transfer' => 'primary',
                                        'cash' => 'success',
                                        'qris' => 'info',
                                        'edc' => 'warning'
                                    ];
                                ?>
                                <tr>
                                    <td>
                                        <strong><?php echo $payment['kode_pembayaran']; ?></strong>
                                    </td>
                                    <td>
                                        <div>
                                            <strong><?php echo $payment['nama_mahasiswa']; ?></strong>
                                            <div class="text-muted small"><?php echo $payment['nim_nip']; ?></div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="small">
                                            <?php echo $payment['kode_matkul']; ?>
                                            <div class="text-muted"><?php echo $payment['nama_matkul']; ?></div>
                                        </div>
                                    </td>
                                    <td>
                                        <strong>Rp <?php echo number_format($payment['jumlah'], 0, ',', '.'); ?></strong>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?php echo $method_class[$payment['metode']] ?? 'secondary'; ?>">
                                            <?php echo strtoupper($payment['metode']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?php echo $status_class[$payment['status']]; ?>">
                                            <?php echo ucfirst($payment['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="small">
                                            <?php if ($payment['tanggal_bayar']): ?>
                                                <?php echo date('d/m/Y', strtotime($payment['tanggal_bayar'])); ?>
                                                <div class="text-muted"><?php echo date('H:i', strtotime($payment['tanggal_bayar'])); ?></div>
                                            <?php else: ?>
                                                <span class="text-muted">Belum bayar</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if ($payment['nama_admin']): ?>
                                            <div class="small"><?php echo $payment['nama_admin']; ?></div>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($payment['bukti_bayar']): ?>
                                            <a href="../uploads/payments/<?php echo $payment['bukti_bayar']; ?>" 
                                               target="_blank" 
                                               class="btn btn-sm btn-outline-info">
                                                <i class="bi bi-image"></i> Lihat
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <?php if ($payment['status'] == 'pending'): ?>
                                                <a href="?action=verify&id=<?php echo $payment['id']; ?>" 
                                                   class="btn btn-success" 
                                                   title="Verifikasi"
                                                   onclick="return confirm('Verifikasi pembayaran ini?')">
                                                    <i class="bi bi-check-lg"></i>
                                                </a>
                                                <a href="?action=reject&id=<?php echo $payment['id']; ?>" 
                                                   class="btn btn-danger" 
                                                   title="Tolak"
                                                   onclick="return confirm('Tolak pembayaran ini?')">
                                                    <i class="bi bi-x-lg"></i>
                                                </a>
                                            <?php elseif ($payment['status'] == 'diproses'): ?>
                                                <a href="?action=verify&id=<?php echo $payment['id']; ?>" 
                                                   class="btn btn-success" 
                                                   title="Tandai Lunas"
                                                   onclick="return confirm('Tandai pembayaran sebagai lunas?')">
                                                    <i class="bi bi-cash-coin"></i>
                                                </a>
                                            <?php endif; ?>
                                            <a href="pembayaran_detail.php?id=<?php echo $payment['id']; ?>" 
                                               class="btn btn-info" 
                                               title="Detail">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <button class="btn btn-warning" 
                                                    onclick="editPayment(<?php echo $payment['id']; ?>)" 
                                                    title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="10" class="text-center py-4">
                                        <i class="bi bi-cash-stack" style="font-size: 2rem; color: #6c757d;"></i>
                                        <p class="mt-2 mb-0">Tidak ada data pembayaran</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Summary -->
                <div class="row mt-4 pt-3 border-top">
                    <div class="col-md-4">
                        <div class="alert alert-success">
                            <h6 class="mb-1">Total Lunas</h6>
                            <h4 class="mb-0">Rp <?php echo number_format($stats['total_lunas'], 0, ',', '.'); ?></h4>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="alert alert-warning">
                            <h6 class="mb-1">Total Pending</h6>
                            <h4 class="mb-0">Rp <?php echo number_format($stats['total_pending'], 0, ',', '.'); ?></h4>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="alert alert-info">
                            <h6 class="mb-1">Total Diproses</h6>
                            <h4 class="mb-0">Rp <?php echo number_format($stats['total_diproses'], 0, ',', '.'); ?></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Manual Payment Modal -->
<div class="modal fade" id="manualPaymentModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-plus-circle me-2"></i>Tambah Pembayaran Manual
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Pendaftaran *</label>
                            <select class="form-control" name="pendaftaran_id" required>
                                <option value="">Pilih Pendaftaran</option>
                                <?php while ($pending = mysqli_fetch_assoc($pending_result)): ?>
                                    <option value="<?php echo $pending['id']; ?>">
                                        <?php echo $pending['nama_lengkap']; ?> - <?php echo $pending['nama_matkul']; ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Jumlah (Rp) *</label>
                            <input type="number" class="form-control" name="jumlah" min="0" step="1000" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Metode Pembayaran *</label>
                            <select class="form-control" name="metode" required>
                                <option value="cash">Cash</option>
                                <option value="transfer">Transfer</option>
                                <option value="qris">QRIS</option>
                                <option value="edc">EDC</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Status *</label>
                            <select class="form-control" name="status" required>
                                <option value="lunas">Lunas</option>
                                <option value="diproses">Diproses</option>
                                <option value="pending">Pending</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Catatan</label>
                        <textarea class="form-control" name="catatan" rows="3" placeholder="Catatan pembayaran..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="add_manual_payment" class="btn btn-primary">Simpan Pembayaran</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function applyDateFilter() {
    const startDate = document.getElementById('startDate').value;
    const endDate = document.getElementById('endDate').value;
    const status = document.getElementById('filterStatus').value;
    
    let url = 'pembayaran.php?';
    if (status) url += 'status=' + status + '&';
    if (startDate) url += 'start_date=' + startDate + '&';
    if (endDate) url += 'end_date=' + endDate;
    
    window.location.href = url;
}

function editPayment(id) {
    // Implement edit payment
    alert('Edit payment ID: ' + id);
}
</script>

<?php include '../includes/footer.php'; ?>