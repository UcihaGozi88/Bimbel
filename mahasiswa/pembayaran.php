<?php
require_once '../config/database.php';
require_once '../config/session.php';
checkLogin();

if ($_SESSION['role'] != 'mahasiswa') {
    header('Location: ../index.php');
    exit();
}

$mahasiswa_id = $_SESSION['user_id'];
$pendaftaran_id = $_GET['pendaftaran_id'] ?? 0;
$message = '';
$error = '';

// Get registration details
if ($pendaftaran_id > 0) {
    $query = "SELECT p.*, 
              j.hari, j.jam_mulai, j.jam_selesai,
              mk.kode_matkul, mk.nama_matkul, mk.biaya,
              t.nama_lengkap as nama_tutor
              FROM pendaftaran p
              JOIN jadwal_bimbel j ON p.jadwal_id = j.id
              JOIN mata_kuliah mk ON j.mata_kuliah_id = mk.id
              JOIN users t ON j.tutor_id = t.id
              WHERE p.id = $pendaftaran_id 
              AND p.mahasiswa_id = $mahasiswa_id
              AND p.status = 'diterima'";
    
    $result = mysqli_query($conn, $query);
    if (mysqli_num_rows($result) == 0) {
        header('Location: pendaftaran_list.php');
        exit();
    }
    $pendaftaran = mysqli_fetch_assoc($result);
    
    // Check if already paid
    $check_payment = "SELECT * FROM pembayaran WHERE pendaftaran_id = $pendaftaran_id";
    $payment_result = mysqli_query($conn, $check_payment);
    if (mysqli_num_rows($payment_result) > 0) {
        $error = "Pembayaran untuk pendaftaran ini sudah dilakukan!";
    }
}

// Handle payment submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['upload_bukti'])) {
    $pendaftaran_id = intval($_POST['pendaftaran_id']);
    $metode = mysqli_real_escape_string($conn, $_POST['metode']);
    $nama_bank = mysqli_real_escape_string($conn, $_POST['nama_bank'] ?? '');
    $nama_pengirim = mysqli_real_escape_string($conn, $_POST['nama_pengirim']);
    $jumlah = floatval($_POST['jumlah']);
    $tanggal_transfer = mysqli_real_escape_string($conn, $_POST['tanggal_transfer']);
    
    // Handle file upload
    $bukti_bayar = '';
    if (isset($_FILES['bukti_bayar']) && $_FILES['bukti_bayar']['error'] == 0) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/jpg', 'application/pdf'];
        $file_type = $_FILES['bukti_bayar']['type'];
        
        if (in_array($file_type, $allowed_types)) {
            $file_name = time() . '_' . basename($_FILES['bukti_bayar']['name']);
            $upload_dir = '../uploads/payments/';
            
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $target_file = $upload_dir . $file_name;
            
            if (move_uploaded_file($_FILES['bukti_bayar']['tmp_name'], $target_file)) {
                $bukti_bayar = $file_name;
            }
        }
    }
    
    // Generate payment code
    $kode_pembayaran = 'PMB-' . date('Ymd') . '-' . str_pad(rand(1, 999), 3, '0', STR_PAD_LEFT);
    
    $query = "INSERT INTO pembayaran (
                pendaftaran_id, kode_pembayaran, jumlah, metode, 
                nama_bank, nama_pengirim, bukti_bayar, 
                tanggal_bayar, status, catatan
              ) VALUES (
                $pendaftaran_id, '$kode_pembayaran', $jumlah, '$metode',
                '$nama_bank', '$nama_pengirim', '$bukti_bayar',
                '$tanggal_transfer', 'pending', 'Menunggu verifikasi admin'
              )";
    
    if (mysqli_query($conn, $query)) {
        $message = "Bukti pembayaran berhasil diupload! Kode pembayaran: $kode_pembayaran";
        
        // Update registration note
        $update_query = "UPDATE pendaftaran SET catatan_mahasiswa = CONCAT(catatan_mahasiswa, '\\n\\n[Pembayaran: $kode_pembayaran diupload]') WHERE id = $pendaftaran_id";
        mysqli_query($conn, $update_query);
        
        // Log activity
        $log_query = "INSERT INTO logs (user_id, action, table_name, record_id, description) 
                     VALUES ($mahasiswa_id, 'INSERT', 'pembayaran', LAST_INSERT_ID(), 
                     'Mahasiswa mengupload bukti pembayaran')";
        mysqli_query($conn, $log_query);
    } else {
        $error = "Gagal mengupload bukti pembayaran: " . mysqli_error($conn);
    }
}

// Get my pending payments
$payments_query = "SELECT pb.*, 
                   mk.nama_matkul, mk.kode_matkul,
                   p.status as status_pendaftaran
                   FROM pembayaran pb
                   JOIN pendaftaran p ON pb.pendaftaran_id = p.id
                   JOIN jadwal_bimbel j ON p.jadwal_id = j.id
                   JOIN mata_kuliah mk ON j.mata_kuliah_id = mk.id
                   WHERE p.mahasiswa_id = $mahasiswa_id
                   ORDER BY pb.created_at DESC
                   LIMIT 5";

$payments_result = mysqli_query($conn, $payments_query);

$page_title = "Pembayaran Bimbel";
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
            <h1><i class="bi bi-cash-stack me-2"></i>Pembayaran Bimbel</h1>
        </div>
        
        <div class="user-actions">
            <a href="pendaftaran_list.php" class="btn btn-secondary btn-sm me-2">
                <i class="bi bi-arrow-left me-1"></i> Kembali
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
        <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle me-2"></i>
                <?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle me-2"></i>
                <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Two Column Layout -->
        <div class="row">
            <!-- Left Column: Payment Form -->
            <div class="col-lg-8">
                <?php if ($pendaftaran_id > 0 && !$error): ?>
                <div class="dashboard-card mb-4">
                    <div class="card-header">
                        <h5><i class="bi bi-credit-card me-2"></i>Form Pembayaran</h5>
                    </div>
                    <div class="card-body">
                        <!-- Registration Info -->
                        <div class="alert alert-info mb-4">
                            <h6><i class="bi bi-info-circle me-2"></i>Informasi Pendaftaran</h6>
                            <div class="row mt-2">
                                <div class="col-md-6">
                                    <strong><?php echo $pendaftaran['kode_matkul']; ?> - <?php echo $pendaftaran['nama_matkul']; ?></strong><br>
                                    <small class="text-muted">
                                        <?php echo $pendaftaran['hari']; ?>, 
                                        <?php echo date('H:i', strtotime($pendaftaran['jam_mulai'])); ?>
                                    </small>
                                </div>
                                <div class="col-md-6 text-end">
                                    <h4 class="text-success mb-0">Rp <?php echo number_format($pendaftaran['biaya'], 0, ',', '.'); ?></h4>
                                    <small class="text-muted">Total yang harus dibayar</small>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Payment Form -->
                        <form method="POST" action="" enctype="multipart/form-data">
                            <input type="hidden" name="pendaftaran_id" value="<?php echo $pendaftaran_id; ?>">
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Metode Pembayaran *</label>
                                    <select class="form-control" name="metode" required>
                                        <option value="">Pilih Metode</option>
                                        <option value="transfer">Transfer Bank</option>
                                        <option value="qris">QRIS</option>
                                        <option value="cash">Cash (di kantor)</option>
                                    </select>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Nama Bank (jika transfer)</label>
                                    <input type="text" class="form-control" name="nama_bank" placeholder="Contoh: BCA, Mandiri, BRI">
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Nama Pengirim *</label>
                                    <input type="text" class="form-control" name="nama_pengirim" 
                                           value="<?php echo $_SESSION['nama_lengkap']; ?>" required>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Jumlah (Rp) *</label>
                                    <input type="number" class="form-control" name="jumlah" 
                                           value="<?php echo $pendaftaran['biaya']; ?>" min="0" step="1000" required>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Tanggal Transfer *</label>
                                    <input type="date" class="form-control" name="tanggal_transfer" 
                                           value="<?php echo date('Y-m-d'); ?>" required>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Bukti Pembayaran *</label>
                                    <input type="file" class="form-control" name="bukti_bayar" accept=".jpg,.jpeg,.png,.pdf" required>
                                    <div class="form-text">Format: JPG, PNG, PDF (max 2MB)</div>
                                </div>
                            </div>
                            
                            <!-- Bank Information -->
                            <div class="alert alert-warning">
                                <h6><i class="bi bi-bank me-2"></i>Informasi Rekening</h6>
                                <div class="row">
                                    <div class="col-md-6">
                                        <strong>Bank BCA</strong><br>
                                        No. Rek: 1234567890<br>
                                        a.n. Bimbel Mahasiswa
                                    </div>
                                    <div class="col-md-6">
                                        <strong>Bank Mandiri</strong><br>
                                        No. Rek: 0987654321<br>
                                        a.n. Bimbel Mahasiswa
                                    </div>
                                </div>
                                <div class="mt-2">
                                    <small class="text-danger">
                                        <i class="bi bi-exclamation-triangle"></i>
                                        Pastikan mengupload bukti transfer yang jelas
                                    </small>
                                </div>
                            </div>
                            
                            <div class="d-grid">
                                <button type="submit" name="upload_bukti" class="btn btn-primary btn-lg">
                                    <i class="bi bi-upload me-2"></i> Upload Bukti Pembayaran
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                <?php elseif ($pendaftaran_id == 0): ?>
                <div class="dashboard-card">
                    <div class="card-body text-center py-5">
                        <i class="bi bi-credit-card" style="font-size: 3rem; color: #6c757d;"></i>
                        <h5 class="mt-3">Pilih Pendaftaran untuk Bayar</h5>
                        <p class="text-muted">Silakan pilih pendaftaran yang sudah diterima untuk melakukan pembayaran.</p>
                        <a href="pendaftaran_list.php" class="btn btn-primary">
                            <i class="bi bi-list-check me-1"></i> Lihat Pendaftaran Saya
                        </a>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Right Column: Payment History & Info -->
            <div class="col-lg-4">
                <!-- My Payments -->
                <div class="dashboard-card mb-4">
                    <div class="card-header">
                        <h5><i class="bi bi-clock-history me-2"></i>Riwayat Pembayaran</h5>
                    </div>
                    <div class="card-body">
                        <?php if (mysqli_num_rows($payments_result) > 0): ?>
                            <div class="list-group">
                                <?php while ($payment = mysqli_fetch_assoc($payments_result)): 
                                    $status_class = [
                                        'pending' => 'warning',
                                        'diproses' => 'info',
                                        'lunas' => 'success',
                                        'gagal' => 'danger'
                                    ];
                                ?>
                                <div class="list-group-item border-0 px-0 py-3">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <h6 class="mb-1"><?php echo $payment['kode_pembayaran']; ?></h6>
                                            <small class="text-muted"><?php echo $payment['nama_matkul']; ?></small>
                                        </div>
                                        <span class="badge bg-<?php echo $status_class[$payment['status']]; ?>">
                                            <?php echo ucfirst($payment['status']); ?>
                                        </span>
                                    </div>
                                    <div class="mt-2">
                                        <div class="small">
                                            <i class="bi bi-cash me-1"></i>
                                            Rp <?php echo number_format($payment['jumlah'], 0, ',', '.'); ?>
                                        </div>
                                        <small class="text-muted">
                                            <i class="bi bi-clock me-1"></i>
                                            <?php echo date('d/m/Y', strtotime($payment['created_at'])); ?>
                                        </small>
                                    </div>
                                </div>
                                <?php endwhile; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-3">
                                <i class="bi bi-credit-card" style="font-size: 2rem; color: #6c757d;"></i>
                                <p class="mt-2 mb-0">Belum ada riwayat pembayaran</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Payment Instructions -->
                <div class="dashboard-card">
                    <div class="card-header">
                        <h5><i class="bi bi-info-circle me-2"></i>Panduan Pembayaran</h5>
                    </div>
                    <div class="card-body">
                        <div class="timeline">
                            <div class="timeline-item completed">
                                <div class="timeline-content">
                                    <h6>1. Pilih Pendaftaran</h6>
                                    <small>Pilih pendaftaran dengan status "Diterima"</small>
                                </div>
                            </div>
                            
                            <div class="timeline-item <?php echo $pendaftaran_id > 0 ? 'completed' : 'pending'; ?>">
                                <div class="timeline-content">
                                    <h6>2. Isi Form Pembayaran</h6>
                                    <small>Lengkapi data pembayaran dengan benar</small>
                                </div>
                            </div>
                            
                            <div class="timeline-item pending">
                                <div class="timeline-content">
                                    <h6>3. Upload Bukti</h6>
                                    <small>Upload bukti transfer/pembayaran</small>
                                </div>
                            </div>
                            
                            <div class="timeline-item pending">
                                <div class="timeline-content">
                                    <h6>4. Tunggu Verifikasi</h6>
                                    <small>Admin akan memverifikasi dalam 1x24 jam</small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="alert alert-info mt-3">
                            <h6><i class="bi bi-exclamation-triangle"></i> Penting!</h6>
                            <ul class="small mb-0">
                                <li>Pembayaran harus lunas sebelum bimbel dimulai</li>
                                <li>Simpan bukti pembayaran asli</li>
                                <li>Hubungi admin jika ada kendala</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Auto-format currency input
document.addEventListener('DOMContentLoaded', function() {
    const jumlahInput = document.querySelector('input[name="jumlah"]');
    
    if (jumlahInput) {
        jumlahInput.addEventListener('input', function() {
            // Remove non-numeric characters
            let value = this.value.replace(/[^\d]/g, '');
            
            // Format with thousand separators
            if (value) {
                value = parseInt(value).toLocaleString('id-ID');
            }
            
            this.value = value;
        });
    }
    
    // Show/hide bank name field based on payment method
    const metodeSelect = document.querySelector('select[name="metode"]');
    const bankInput = document.querySelector('input[name="nama_bank"]');
    
    if (metodeSelect && bankInput) {
        metodeSelect.addEventListener('change', function() {
            if (this.value === 'transfer') {
                bankInput.required = true;
                bankInput.closest('.mb-3').style.display = 'block';
            } else {
                bankInput.required = false;
                bankInput.closest('.mb-3').style.display = 'none';
            }
        });
        
        // Trigger change on page load
        metodeSelect.dispatchEvent(new Event('change'));
    }
    
    // File upload preview
    const fileInput = document.querySelector('input[name="bukti_bayar"]');
    if (fileInput) {
        fileInput.addEventListener('change', function() {
            const file = this.files[0];
            if (file) {
                // Check file size (max 2MB)
                if (file.size > 2 * 1024 * 1024) {
                    alert('Ukuran file maksimal 2MB!');
                    this.value = '';
                }
                
                // Check file type
                const allowedTypes = ['image/jpeg', 'image/png', 'image/jpg', 'application/pdf'];
                if (!allowedTypes.includes(file.type)) {
                    alert('Format file harus JPG, PNG, atau PDF!');
                    this.value = '';
                }
            }
        });
    }
});
</script>

<?php include '../includes/footer.php'; ?>