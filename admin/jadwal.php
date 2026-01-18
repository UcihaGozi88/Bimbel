<?php
require_once '../config/database.php';
require_once '../config/session.php';
checkLogin();

if ($_SESSION['role'] != 'admin') {
    header('Location: ../index.php');
    exit();
}

// Handle CRUD operations
$action = $_GET['action'] ?? '';
$id = $_GET['id'] ?? 0;

// Add/Edit Jadwal
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $mata_kuliah_id = intval($_POST['mata_kuliah_id']);
    $tutor_id = intval($_POST['tutor_id']);
    $hari = mysqli_real_escape_string($conn, $_POST['hari']);
    $jam_mulai = mysqli_real_escape_string($conn, $_POST['jam_mulai']);
    $jam_selesai = mysqli_real_escape_string($conn, $_POST['jam_selesai']);
    $ruangan = mysqli_real_escape_string($conn, $_POST['ruangan']);
    $jenis = mysqli_real_escape_string($conn, $_POST['jenis']);
    $link_meeting = mysqli_real_escape_string($conn, $_POST['link_meeting']);
    $max_peserta = intval($_POST['max_peserta']);
    $min_peserta = intval($_POST['min_peserta']);
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    $tanggal_mulai = mysqli_real_escape_string($conn, $_POST['tanggal_mulai']);
    $tanggal_selesai = mysqli_real_escape_string($conn, $_POST['tanggal_selesai']);
    
    if (isset($_POST['add_jadwal'])) {
        $query = "INSERT INTO jadwal_bimbel (
            mata_kuliah_id, tutor_id, hari, jam_mulai, jam_selesai, ruangan, 
            jenis, link_meeting, max_peserta, min_peserta, status, 
            tanggal_mulai, tanggal_selesai
        ) VALUES (
            $mata_kuliah_id, $tutor_id, '$hari', '$jam_mulai', '$jam_selesai', '$ruangan',
            '$jenis', '$link_meeting', $max_peserta, $min_peserta, '$status',
            '$tanggal_mulai', '$tanggal_selesai'
        )";
        
        if (mysqli_query($conn, $query)) {
            $_SESSION['success'] = "Jadwal berhasil ditambahkan!";
        } else {
            $_SESSION['error'] = "Gagal menambahkan jadwal: " . mysqli_error($conn);
        }
    } elseif (isset($_POST['edit_jadwal'])) {
        $id = intval($_POST['id']);
        $query = "UPDATE jadwal_bimbel SET 
            mata_kuliah_id = $mata_kuliah_id,
            tutor_id = $tutor_id,
            hari = '$hari',
            jam_mulai = '$jam_mulai',
            jam_selesai = '$jam_selesai',
            ruangan = '$ruangan',
            jenis = '$jenis',
            link_meeting = '$link_meeting',
            max_peserta = $max_peserta,
            min_peserta = $min_peserta,
            status = '$status',
            tanggal_mulai = '$tanggal_mulai',
            tanggal_selesai = '$tanggal_selesai'
            WHERE id = $id";
        
        if (mysqli_query($conn, $query)) {
            $_SESSION['success'] = "Jadwal berhasil diperbarui!";
        } else {
            $_SESSION['error'] = "Gagal memperbarui jadwal: " . mysqli_error($conn);
        }
    }
    header('Location: jadwal.php');
    exit();
}

// Delete Jadwal
if ($action == 'delete' && $id > 0) {
    $query = "DELETE FROM jadwal_bimbel WHERE id = $id";
    if (mysqli_query($conn, $query)) {
        $_SESSION['success'] = "Jadwal berhasil dihapus!";
    } else {
        $_SESSION['error'] = "Gagal menghapus jadwal: " . mysqli_error($conn);
    }
    header('Location: jadwal.php');
    exit();
}

// Get data for dropdowns
$matkul_query = "SELECT * FROM mata_kuliah ORDER BY kode_matkul";
$matkul_result = mysqli_query($conn, $matkul_query);

$tutor_query = "SELECT * FROM users WHERE role = 'tutor' AND status = 'aktif' ORDER BY nama_lengkap";
$tutor_result = mysqli_query($conn, $tutor_query);

// Get all jadwal with related data
$query = "SELECT j.*, 
          mk.kode_matkul, mk.nama_matkul, mk.biaya,
          t.nama_lengkap as nama_tutor,
          (SELECT COUNT(*) FROM pendaftaran p WHERE p.jadwal_id = j.id AND p.status = 'diterima') as total_peserta
          FROM jadwal_bimbel j
          JOIN mata_kuliah mk ON j.mata_kuliah_id = mk.id
          JOIN users t ON j.tutor_id = t.id
          ORDER BY j.hari, j.jam_mulai";
$jadwal_result = mysqli_query($conn, $query);

$page_title = "Manajemen Jadwal Bimbel";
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
            <h1><i class="bi bi-calendar-week me-2"></i>Manajemen Jadwal Bimbel</h1>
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

        <!-- Filter Section -->
        <div class="dashboard-card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Status</label>
                        <select class="form-control" name="status">
                            <option value="">Semua Status</option>
                            <option value="terbuka">Terbuka</option>
                            <option value="penuh">Penuh</option>
                            <option value="berjalan">Berjalan</option>
                            <option value="selesai">Selesai</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Hari</label>
                        <select class="form-control" name="hari">
                            <option value="">Semua Hari</option>
                            <option value="Senin">Senin</option>
                            <option value="Selasa">Selasa</option>
                            <option value="Rabu">Rabu</option>
                            <option value="Kamis">Kamis</option>
                            <option value="Jumat">Jumat</option>
                            <option value="Sabtu">Sabtu</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Mata Kuliah</label>
                        <select class="form-control" name="matkul">
                            <option value="">Semua Mata Kuliah</option>
                            <?php while ($matkul = mysqli_fetch_assoc($matkul_result)): ?>
                                <option value="<?php echo $matkul['id']; ?>"><?php echo $matkul['kode_matkul']; ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">&nbsp;</label>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-funnel"></i> Filter
                            </button>
                            <a href="jadwal.php" class="btn btn-secondary">
                                <i class="bi bi-arrow-clockwise"></i>
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Main Card -->
        <div class="dashboard-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5><i class="bi bi-calendar3 me-2"></i>Daftar Jadwal Bimbel</h5>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#jadwalModal">
                    <i class="bi bi-plus-circle me-1"></i>Tambah Jadwal
                </button>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover" id="jadwalTable">
                        <thead>
                            <tr>
                                <th>Mata Kuliah</th>
                                <th>Tutor</th>
                                <th>Hari/Jam</th>
                                <th>Lokasi</th>
                                <th>Peserta</th>
                                <th>Status</th>
                                <th>Periode</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($jadwal_result) > 0): ?>
                                <?php while ($jadwal = mysqli_fetch_assoc($jadwal_result)): 
                                    $progress = ($jadwal['total_peserta'] / $jadwal['max_peserta']) * 100;
                                    $status_class = [
                                        'terbuka' => 'success',
                                        'penuh' => 'danger',
                                        'berjalan' => 'warning',
                                        'selesai' => 'secondary',
                                        'dibatalkan' => 'dark'
                                    ];
                                ?>
                                <tr>
                                    <td>
                                        <div>
                                            <strong><?php echo $jadwal['kode_matkul']; ?></strong>
                                            <div class="text-muted small"><?php echo $jadwal['nama_matkul']; ?></div>
                                            <div class="small">Rp <?php echo number_format($jadwal['biaya'], 0, ',', '.'); ?></div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="bg-info text-white rounded-circle p-1 me-2">
                                                <i class="bi bi-person"></i>
                                            </div>
                                            <?php echo $jadwal['nama_tutor']; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div>
                                            <span class="badge bg-primary"><?php echo $jadwal['hari']; ?></span>
                                            <div class="small mt-1">
                                                <?php echo date('H:i', strtotime($jadwal['jam_mulai'])); ?> - 
                                                <?php echo date('H:i', strtotime($jadwal['jam_selesai'])); ?>
                                            </div>
                                            <div class="text-muted small"><?php echo $jadwal['durasi']; ?> menit</div>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if ($jadwal['jenis'] == 'online'): ?>
                                            <span class="badge bg-info">Online</span>
                                            <?php if ($jadwal['link_meeting']): ?>
                                                <a href="<?php echo $jadwal['link_meeting']; ?>" target="_blank" class="small d-block">Link Meeting</a>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Offline</span>
                                            <div class="small"><?php echo $jadwal['ruangan']; ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div>
                                            <?php echo $jadwal['total_peserta']; ?> / <?php echo $jadwal['max_peserta']; ?>
                                            <div class="progress" style="height: 5px;">
                                                <div class="progress-bar <?php echo $progress >= 100 ? 'bg-danger' : 'bg-success'; ?>" 
                                                     style="width: <?php echo min($progress, 100); ?>%"></div>
                                            </div>
                                            <small class="text-muted">Min: <?php echo $jadwal['min_peserta']; ?></small>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?php echo $status_class[$jadwal['status']]; ?>">
                                            <?php echo ucfirst($jadwal['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="small">
                                            <?php echo date('d/m/Y', strtotime($jadwal['tanggal_mulai'])); ?> -<br>
                                            <?php echo date('d/m/Y', strtotime($jadwal['tanggal_selesai'])); ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="jadwal_detail.php?id=<?php echo $jadwal['id']; ?>" 
                                               class="btn btn-info" 
                                               title="Detail">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <a href="?action=edit&id=<?php echo $jadwal['id']; ?>" 
                                               class="btn btn-warning" 
                                               data-bs-toggle="modal" 
                                               data-bs-target="#editJadwalModal"
                                               onclick="editJadwal(<?php echo htmlspecialchars(json_encode($jadwal)); ?>)"
                                               title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <a href="?action=delete&id=<?php echo $jadwal['id']; ?>" 
                                               class="btn btn-danger"
                                               onclick="return confirm('Hapus jadwal ini?')"
                                               title="Hapus">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="text-center py-4">
                                        <i class="bi bi-calendar-x" style="font-size: 2rem; color: #6c757d;"></i>
                                        <p class="mt-2 mb-0">Belum ada data jadwal</p>
                                        <button class="btn btn-primary mt-2" data-bs-toggle="modal" data-bs-target="#jadwalModal">
                                            <i class="bi bi-plus-circle me-1"></i>Tambah Jadwal Pertama
                                        </button>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Statistics -->
        <div class="row mt-4">
            <div class="col-md-3">
                <div class="stat-card primary">
                    <div class="stat-icon">
                        <i class="bi bi-calendar-check"></i>
                    </div>
                    <div class="stat-content">
                        <?php
                        $query = "SELECT COUNT(*) as total FROM jadwal_bimbel WHERE status = 'terbuka'";
                        $result = mysqli_query($conn, $query);
                        $total = mysqli_fetch_assoc($result)['total'];
                        ?>
                        <h3><?php echo $total; ?></h3>
                        <p>Jadwal Terbuka</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="stat-card success">
                    <div class="stat-icon">
                        <i class="bi bi-people"></i>
                    </div>
                    <div class="stat-content">
                        <?php
                        $query = "SELECT SUM(j.max_peserta) as total FROM jadwal_bimbel j WHERE j.status = 'terbuka'";
                        $result = mysqli_query($conn, $query);
                        $total = mysqli_fetch_assoc($result)['total'] ?? 0;
                        ?>
                        <h3><?php echo $total; ?></h3>
                        <p>Total Kuota</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="stat-card warning">
                    <div class="stat-icon">
                        <i class="bi bi-cash-stack"></i>
                    </div>
                    <div class="stat-content">
                        <?php
                        $query = "SELECT SUM(mk.biaya * j.max_peserta) as total 
                                 FROM jadwal_bimbel j 
                                 JOIN mata_kuliah mk ON j.mata_kuliah_id = mk.id 
                                 WHERE j.status = 'terbuka'";
                        $result = mysqli_query($conn, $query);
                        $total = mysqli_fetch_assoc($result)['total'] ?? 0;
                        ?>
                        <h3>Rp <?php echo number_format($total, 0, ',', '.'); ?></h3>
                        <p>Potensi Pendapatan</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="stat-card danger">
                    <div class="stat-icon">
                        <i class="bi bi-calendar-x"></i>
                    </div>
                    <div class="stat-content">
                        <?php
                        $query = "SELECT COUNT(*) as total FROM jadwal_bimbel WHERE status = 'penuh'";
                        $result = mysqli_query($conn, $query);
                        $total = mysqli_fetch_assoc($result)['total'];
                        ?>
                        <h3><?php echo $total; ?></h3>
                        <p>Jadwal Penuh</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Jadwal Modal -->
<div class="modal fade" id="jadwalModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-plus-circle me-2"></i>Tambah Jadwal Baru
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Mata Kuliah *</label>
                            <select class="form-control" name="mata_kuliah_id" required>
                                <option value="">Pilih Mata Kuliah</option>
                                <?php 
                                mysqli_data_seek($matkul_result, 0);
                                while ($matkul = mysqli_fetch_assoc($matkul_result)): ?>
                                    <option value="<?php echo $matkul['id']; ?>">
                                        <?php echo $matkul['kode_matkul']; ?> - <?php echo $matkul['nama_matkul']; ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Tutor *</label>
                            <select class="form-control" name="tutor_id" required>
                                <option value="">Pilih Tutor</option>
                                <?php 
                                mysqli_data_seek($tutor_result, 0);
                                while ($tutor = mysqli_fetch_assoc($tutor_result)): ?>
                                    <option value="<?php echo $tutor['id']; ?>">
                                        <?php echo $tutor['nama_lengkap']; ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Hari *</label>
                            <select class="form-control" name="hari" required>
                                <option value="Senin">Senin</option>
                                <option value="Selasa">Selasa</option>
                                <option value="Rabu">Rabu</option>
                                <option value="Kamis">Kamis</option>
                                <option value="Jumat">Jumat</option>
                                <option value="Sabtu">Sabtu</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Jam Mulai *</label>
                            <input type="time" class="form-control" name="jam_mulai" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Jam Selesai *</label>
                            <input type="time" class="form-control" name="jam_selesai" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Jenis Kelas *</label>
                            <select class="form-control" name="jenis" required>
                                <option value="offline">Offline</option>
                                <option value="online">Online</option>
                                <option value="hybrid">Hybrid</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Ruangan/Lokasi</label>
                            <input type="text" class="form-control" name="ruangan" placeholder="Contoh: Lab. Komputer A">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Link Meeting (jika online)</label>
                            <input type="url" class="form-control" name="link_meeting" placeholder="https://meet.google.com/xxx">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Max Peserta *</label>
                            <input type="number" class="form-control" name="max_peserta" min="5" max="50" value="20" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Min Peserta *</label>
                            <input type="number" class="form-control" name="min_peserta" min="1" max="10" value="5" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Status *</label>
                            <select class="form-control" name="status" required>
                                <option value="terbuka">Terbuka</option>
                                <option value="penuh">Penuh</option>
                                <option value="berjalan">Berjalan</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Tanggal Mulai *</label>
                            <input type="date" class="form-control" name="tanggal_mulai" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Tanggal Selesai *</label>
                            <input type="date" class="form-control" name="tanggal_selesai" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="add_jadwal" class="btn btn-primary">Simpan Jadwal</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Jadwal Modal -->
<div class="modal fade" id="editJadwalModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-pencil me-2"></i>Edit Jadwal
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-body">
                    <!-- Same form as add, populated with data -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="edit_jadwal" class="btn btn-primary">Update Jadwal</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editJadwal(jadwal) {
    // Populate form fields with jadwal data
    document.getElementById('edit_id').value = jadwal.id;
    // Populate other fields...
}
</script>

<?php include '../includes/footer.php'; ?>