<?php
require_once '../config/database.php';
require_once '../config/session.php';
checkLogin();

if ($_SESSION['role'] != 'mahasiswa') {
    header('Location: ../index.php');
    exit();
}

$mahasiswa_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Handle registration
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['daftar_jadwal'])) {
    $jadwal_id = intval($_POST['jadwal_id']);
    $catatan = mysqli_real_escape_string($conn, $_POST['catatan'] ?? '');
    
    // Check if already registered
    $check_query = "SELECT * FROM pendaftaran 
                    WHERE mahasiswa_id = $mahasiswa_id 
                    AND jadwal_id = $jadwal_id 
                    AND status IN ('pending', 'diterima')";
    $check_result = mysqli_query($conn, $check_query);
    
    if (mysqli_num_rows($check_result) > 0) {
        $error = "Anda sudah terdaftar pada jadwal ini!";
    } else {
        // Check if schedule is still open
        $schedule_query = "SELECT * FROM jadwal_bimbel 
                          WHERE id = $jadwal_id 
                          AND status = 'terbuka' 
                          AND max_peserta > (
                              SELECT COUNT(*) FROM pendaftaran 
                              WHERE jadwal_id = $jadwal_id 
                              AND status = 'diterima'
                          )";
        $schedule_result = mysqli_query($conn, $schedule_query);
        
        if (mysqli_num_rows($schedule_result) == 0) {
            $error = "Jadwal sudah penuh atau tidak tersedia!";
        } else {
            // Register
            $query = "INSERT INTO pendaftaran (mahasiswa_id, jadwal_id, catatan_mahasiswa, status) 
                      VALUES ($mahasiswa_id, $jadwal_id, '$catatan', 'pending')";
            
            if (mysqli_query($conn, $query)) {
                $message = "Pendaftaran berhasil! Silakan tunggu konfirmasi dari admin.";
                
                // Log activity
                $log_query = "INSERT INTO logs (user_id, action, table_name, record_id, description) 
                             VALUES ($mahasiswa_id, 'INSERT', 'pendaftaran', LAST_INSERT_ID(), 
                             'Mahasiswa mendaftar ke jadwal bimbel')";
                mysqli_query($conn, $log_query);
            } else {
                $error = "Gagal mendaftar: " . mysqli_error($conn);
            }
        }
    }
}

// Get available schedules (not full and not yet registered)
$query = "SELECT j.*, 
          mk.kode_matkul, mk.nama_matkul, mk.biaya, mk.sks, mk.semester,
          t.nama_lengkap as nama_tutor,
          (SELECT COUNT(*) FROM pendaftaran p WHERE p.jadwal_id = j.id AND p.status = 'diterima') as terdaftar,
          (j.max_peserta - (SELECT COUNT(*) FROM pendaftaran p WHERE p.jadwal_id = j.id AND p.status = 'diterima')) as sisa_kuota,
          CASE 
            WHEN EXISTS (SELECT 1 FROM pendaftaran p WHERE p.mahasiswa_id = $mahasiswa_id AND p.jadwal_id = j.id AND p.status IN ('pending', 'diterima')) THEN 1
            ELSE 0
          END as sudah_daftar
          FROM jadwal_bimbel j
          JOIN mata_kuliah mk ON j.mata_kuliah_id = mk.id
          JOIN users t ON j.tutor_id = t.id
          WHERE j.status = 'terbuka'
          AND j.tanggal_mulai >= CURDATE()
          AND (SELECT COUNT(*) FROM pendaftaran p WHERE p.jadwal_id = j.id AND p.status = 'diterima') < j.max_peserta
          ORDER BY j.hari, j.jam_mulai, mk.nama_matkul";

$jadwal_result = mysqli_query($conn, $query);

// Get my registrations
$my_reg_query = "SELECT p.*, 
                j.hari, j.jam_mulai, j.jam_selesai, j.ruangan,
                mk.kode_matkul, mk.nama_matkul, mk.biaya,
                t.nama_lengkap as nama_tutor,
                pb.status as status_pembayaran
                FROM pendaftaran p
                JOIN jadwal_bimbel j ON p.jadwal_id = j.id
                JOIN mata_kuliah mk ON j.mata_kuliah_id = mk.id
                JOIN users t ON j.tutor_id = t.id
                LEFT JOIN pembayaran pb ON p.id = pb.pendaftaran_id
                WHERE p.mahasiswa_id = $mahasiswa_id
                ORDER BY p.tanggal_daftar DESC
                LIMIT 5";

$my_reg_result = mysqli_query($conn, $my_reg_query);

$page_title = "Pendaftaran Bimbel";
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
            <h1><i class="bi bi-calendar-plus me-2"></i>Pendaftaran Bimbel</h1>
        </div>
        
        <div class="user-actions">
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

        <!-- Welcome Card -->
        <div class="dashboard-card mb-4">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h5 class="mb-2">Selamat datang, <?php echo $_SESSION['nama_lengkap']; ?>!</h5>
                        <p class="text-muted mb-0">
                            Daftarkan diri Anda pada jadwal bimbel yang tersedia. Pastikan memilih jadwal yang sesuai dengan waktu luang Anda.
                        </p>
                    </div>
                    <div class="col-md-4 text-end">
                        <div class="bg-primary text-white rounded p-3 d-inline-block">
                            <i class="bi bi-info-circle fs-4"></i>
                            <div class="small mt-1">Kuota Terbatas</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Two Column Layout -->
        <div class="row">
            <!-- Left Column: Available Schedules -->
            <div class="col-lg-8">
                <div class="dashboard-card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5><i class="bi bi-calendar-event me-2"></i>Jadwal Bimbel Tersedia</h5>
                        <span class="badge bg-primary">
                            <?php echo mysqli_num_rows($jadwal_result); ?> Jadwal
                        </span>
                    </div>
                    <div class="card-body">
                        <?php if (mysqli_num_rows($jadwal_result) > 0): ?>
                            <div class="row">
                                <?php while ($jadwal = mysqli_fetch_assoc($jadwal_result)): 
                                    $progress = ($jadwal['terdaftar'] / $jadwal['max_peserta']) * 100;
                                    $is_full = $jadwal['sisa_kuota'] <= 0;
                                    $is_registered = $jadwal['sudah_daftar'] == 1;
                                ?>
                                <div class="col-md-6 mb-4">
                                    <div class="card h-100 border <?php echo $is_full ? 'border-danger' : 'border-primary'; ?>">
                                        <div class="card-header bg-light">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <h6 class="mb-0">
                                                    <i class="bi bi-book me-1"></i>
                                                    <?php echo $jadwal['kode_matkul']; ?>
                                                </h6>
                                                <span class="badge <?php echo $is_full ? 'bg-danger' : 'bg-success'; ?>">
                                                    <?php echo $is_full ? 'Penuh' : 'Tersedia'; ?>
                                                </span>
                                            </div>
                                        </div>
                                        <div class="card-body">
                                            <h6 class="card-title"><?php echo $jadwal['nama_matkul']; ?></h6>
                                            <div class="mb-3">
                                                <div class="d-flex align-items-center mb-1">
                                                    <i class="bi bi-person-badge me-2 text-primary"></i>
                                                    <span class="small"><?php echo $jadwal['nama_tutor']; ?></span>
                                                </div>
                                                <div class="d-flex align-items-center mb-1">
                                                    <i class="bi bi-calendar me-2 text-primary"></i>
                                                    <span class="small">
                                                        <?php echo $jadwal['hari']; ?>, 
                                                        <?php echo date('H:i', strtotime($jadwal['jam_mulai'])); ?> - 
                                                        <?php echo date('H:i', strtotime($jadwal['jam_selesai'])); ?>
                                                    </span>
                                                </div>
                                                <div class="d-flex align-items-center mb-1">
                                                    <i class="bi bi-geo-alt me-2 text-primary"></i>
                                                    <span class="small">
                                                        <?php echo $jadwal['jenis'] == 'online' ? 'Online' : $jadwal['ruangan']; ?>
                                                    </span>
                                                </div>
                                                <div class="d-flex align-items-center mb-3">
                                                    <i class="bi bi-cash me-2 text-primary"></i>
                                                    <span class="small fw-bold">
                                                        Rp <?php echo number_format($jadwal['biaya'], 0, ',', '.'); ?>
                                                    </span>
                                                </div>
                                            </div>
                                            
                                            <!-- Progress Bar -->
                                            <div class="mb-3">
                                                <div class="d-flex justify-content-between small mb-1">
                                                    <span>Kuota: <?php echo $jadwal['terdaftar']; ?>/<?php echo $jadwal['max_peserta']; ?></span>
                                                    <span><?php echo $jadwal['sisa_kuota']; ?> kursi tersisa</span>
                                                </div>
                                                <div class="progress" style="height: 8px;">
                                                    <div class="progress-bar <?php echo $progress >= 90 ? 'bg-danger' : ($progress >= 70 ? 'bg-warning' : 'bg-success'); ?>" 
                                                         style="width: <?php echo min($progress, 100); ?>%"></div>
                                                </div>
                                            </div>
                                            
                                            <!-- Action Button -->
                                            <?php if ($is_registered): ?>
                                                <button class="btn btn-secondary w-100" disabled>
                                                    <i class="bi bi-check-circle me-1"></i> Sudah Terdaftar
                                                </button>
                                            <?php elseif ($is_full): ?>
                                                <button class="btn btn-danger w-100" disabled>
                                                    <i class="bi bi-x-circle me-1"></i> Kuota Penuh
                                                </button>
                                            <?php else: ?>
                                                <button class="btn btn-primary w-100" 
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#registerModal"
                                                        onclick="setJadwalId(<?php echo $jadwal['id']; ?>, '<?php echo addslashes($jadwal['nama_matkul']); ?>')">
                                                    <i class="bi bi-plus-circle me-1"></i> Daftar Sekarang
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                <?php endwhile; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-5">
                                <i class="bi bi-calendar-x" style="font-size: 3rem; color: #6c757d;"></i>
                                <h5 class="mt-3">Tidak Ada Jadwal Tersedia</h5>
                                <p class="text-muted">Semua jadwal bimbel sudah penuh atau tidak tersedia untuk saat ini.</p>
                                <a href="jadwal.php" class="btn btn-primary">
                                    <i class="bi bi-calendar-week me-1"></i> Lihat Semua Jadwal
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Right Column: My Registrations & Info -->
            <div class="col-lg-4">
                <!-- My Registrations -->
                <div class="dashboard-card mb-4">
                    <div class="card-header">
                        <h5><i class="bi bi-clipboard-check me-2"></i>Pendaftaran Saya</h5>
                    </div>
                    <div class="card-body">
                        <?php if (mysqli_num_rows($my_reg_result) > 0): ?>
                            <div class="list-group">
                                <?php while ($reg = mysqli_fetch_assoc($my_reg_result)): 
                                    $status_class = [
                                        'pending' => 'warning',
                                        'diterima' => 'success',
                                        'ditolak' => 'danger',
                                        'batal' => 'secondary'
                                    ];
                                ?>
                                <div class="list-group-item border-0 px-0 py-3">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <h6 class="mb-1"><?php echo $reg['nama_matkul']; ?></h6>
                                            <small class="text-muted">
                                                <?php echo $reg['hari']; ?>, 
                                                <?php echo date('H:i', strtotime($reg['jam_mulai'])); ?>
                                            </small>
                                        </div>
                                        <span class="badge bg-<?php echo $status_class[$reg['status']]; ?>">
                                            <?php echo ucfirst($reg['status']); ?>
                                        </span>
                                    </div>
                                    <div class="mt-2">
                                        <small class="text-muted">
                                            <i class="bi bi-clock me-1"></i>
                                            <?php echo date('d/m/Y', strtotime($reg['tanggal_daftar'])); ?>
                                        </small>
                                        <?php if ($reg['status'] == 'diterima'): ?>
                                            <div class="mt-1">
                                                <small class="<?php echo $reg['status_pembayaran'] == 'lunas' ? 'text-success' : 'text-warning'; ?>">
                                                    <i class="bi bi-cash-coin me-1"></i>
                                                    <?php echo $reg['status_pembayaran'] ? ucfirst($reg['status_pembayaran']) : 'Belum Bayar'; ?>
                                                </small>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php endwhile; ?>
                            </div>
                            <div class="text-center mt-3">
                                <a href="pendaftaran_list.php" class="btn btn-outline-primary btn-sm">
                                    <i class="bi bi-eye me-1"></i> Lihat Semua
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-3">
                                <i class="bi bi-clipboard" style="font-size: 2rem; color: #6c757d;"></i>
                                <p class="mt-2 mb-0">Belum ada pendaftaran</p>
                                <small class="text-muted">Daftar sekarang untuk bimbel!</small>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Registration Info -->
                <div class="dashboard-card">
                    <div class="card-header">
                        <h5><i class="bi bi-info-circle me-2"></i>Informasi Pendaftaran</h5>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-info">
                            <h6><i class="bi bi-exclamation-triangle"></i> Perhatian!</h6>
                            <ul class="small mb-0">
                                <li>Pendaftaran tidak dapat dibatalkan setelah disetujui</li>
                                <li>Pastikan jadwal tidak bentrok dengan aktivitas lain</li>
                                <li>Biaya harus dilunasi dalam 3 hari setelah diterima</li>
                                <li>Konfirmasi pendaftaran maksimal 2x24 jam</li>
                            </ul>
                        </div>
                        
                        <div class="mt-3">
                            <h6>Status Pendaftaran:</h6>
                            <div class="d-flex flex-column gap-2">
                                <div class="d-flex align-items-center">
                                    <span class="badge bg-warning me-2">&nbsp;&nbsp;</span>
                                    <small>Pending: Menunggu konfirmasi admin</small>
                                </div>
                                <div class="d-flex align-items-center">
                                    <span class="badge bg-success me-2">&nbsp;&nbsp;</span>
                                    <small>Diterima: Silakan lanjutkan pembayaran</small>
                                </div>
                                <div class="d-flex align-items-center">
                                    <span class="badge bg-danger me-2">&nbsp;&nbsp;</span>
                                    <small>Ditolak: Pendaftaran tidak disetujui</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Registration Modal -->
<div class="modal fade" id="registerModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-calendar-plus me-2"></i>Form Pendaftaran
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <input type="hidden" name="jadwal_id" id="modal_jadwal_id">
                    
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle me-2"></i>
                        Anda akan mendaftar pada: 
                        <strong id="modal_matkul_name"></strong>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Catatan (Opsional)</label>
                        <textarea class="form-control" name="catatan" rows="3" 
                                  placeholder="Contoh: Saya ingin fokus pada materi struktur data bagian linked list..."></textarea>
                        <div class="form-text">Berikan catatan khusus jika diperlukan</div>
                    </div>
                    
                    <div class="alert alert-warning">
                        <h6><i class="bi bi-exclamation-triangle"></i> Persyaratan:</h6>
                        <ol class="small mb-0">
                            <li>Pastikan data diri sudah lengkap</li>
                            <li>Pembayaran harus lunas sebelum bimbel dimulai</li>
                            <li>Kehadiran minimal 80% untuk mendapatkan sertifikat</li>
                        </ol>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="daftar_jadwal" class="btn btn-primary">
                        <i class="bi bi-check-circle me-1"></i> Konfirmasi Pendaftaran
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function setJadwalId(id, matkulName) {
    document.getElementById('modal_jadwal_id').value = id;
    document.getElementById('modal_matkul_name').textContent = matkulName;
}

// Auto-dismiss alerts
setTimeout(() => {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        alert.style.transition = 'opacity 0.5s';
        alert.style.opacity = '0';
        setTimeout(() => {
            if (alert.parentNode) {
                alert.parentNode.removeChild(alert);
            }
        }, 500);
    });
}, 5000);
</script>

<?php include '../includes/footer.php'; ?>