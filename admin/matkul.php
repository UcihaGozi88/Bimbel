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

// Add/Edit Mata Kuliah
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $kode_matkul = mysqli_real_escape_string($conn, $_POST['kode_matkul']);
    $nama_matkul = mysqli_real_escape_string($conn, $_POST['nama_matkul']);
    $sks = intval($_POST['sks']);
    $semester = intval($_POST['semester']);
    $kategori = mysqli_real_escape_string($conn, $_POST['kategori']);
    $biaya = floatval($_POST['biaya']);
    $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsi']);
    
    if (isset($_POST['add_matkul'])) {
        $query = "INSERT INTO mata_kuliah (kode_matkul, nama_matkul, sks, semester, kategori, biaya, deskripsi) 
                  VALUES ('$kode_matkul', '$nama_matkul', $sks, $semester, '$kategori', $biaya, '$deskripsi')";
        
        if (mysqli_query($conn, $query)) {
            $_SESSION['success'] = "Mata kuliah berhasil ditambahkan!";
        } else {
            $_SESSION['error'] = "Gagal menambahkan mata kuliah: " . mysqli_error($conn);
        }
    } elseif (isset($_POST['edit_matkul'])) {
        $id = intval($_POST['id']);
        $query = "UPDATE mata_kuliah SET 
                  kode_matkul = '$kode_matkul',
                  nama_matkul = '$nama_matkul',
                  sks = $sks,
                  semester = $semester,
                  kategori = '$kategori',
                  biaya = $biaya,
                  deskripsi = '$deskripsi',
                  updated_at = NOW()
                  WHERE id = $id";
        
        if (mysqli_query($conn, $query)) {
            $_SESSION['success'] = "Mata kuliah berhasil diperbarui!";
        } else {
            $_SESSION['error'] = "Gagal memperbarui mata kuliah: " . mysqli_error($conn);
        }
    }
    header('Location: matkul.php');
    exit();
}

// Delete Mata Kuliah
if ($action == 'delete' && $id > 0) {
    // Check if mata kuliah is used in jadwal
    $check_query = "SELECT COUNT(*) as count FROM jadwal_bimbel WHERE mata_kuliah_id = $id";
    $check_result = mysqli_query($conn, $check_query);
    $check_data = mysqli_fetch_assoc($check_result);
    
    if ($check_data['count'] == 0) {
        $query = "DELETE FROM mata_kuliah WHERE id = $id";
        if (mysqli_query($conn, $query)) {
            $_SESSION['success'] = "Mata kuliah berhasil dihapus!";
        } else {
            $_SESSION['error'] = "Gagal menghapus mata kuliah: " . mysqli_error($conn);
        }
    } else {
        $_SESSION['error'] = "Mata kuliah tidak dapat dihapus karena masih digunakan dalam jadwal!";
    }
    header('Location: matkul.php');
    exit();
}

// Get mata kuliah for edit
$matkul_to_edit = null;
if ($action == 'edit' && $id > 0) {
    $query = "SELECT * FROM mata_kuliah WHERE id = $id";
    $result = mysqli_query($conn, $query);
    $matkul_to_edit = mysqli_fetch_assoc($result);
}

// Get all mata kuliah
$query = "SELECT mk.*, 
          (SELECT COUNT(*) FROM jadwal_bimbel j WHERE j.mata_kuliah_id = mk.id) as total_jadwal,
          (SELECT COUNT(*) FROM tutor_matkul tm WHERE tm.mata_kuliah_id = mk.id) as total_tutor
          FROM mata_kuliah mk 
          ORDER BY mk.semester, mk.kode_matkul";
$matkul_result = mysqli_query($conn, $query);

$page_title = "Manajemen Mata Kuliah";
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
            <h1><i class="bi bi-journal-bookmark me-2"></i>Manajemen Mata Kuliah</h1>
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

        <!-- Main Card -->
        <div class="dashboard-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5><i class="bi bi-journals me-2"></i>Daftar Mata Kuliah</h5>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#matkulModal">
                    <i class="bi bi-plus-circle me-1"></i>Tambah Mata Kuliah
                </button>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover" id="matkulTable">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Nama Mata Kuliah</th>
                                <th>SKS</th>
                                <th>Semester</th>
                                <th>Kategori</th>
                                <th>Biaya</th>
                                <th>Jadwal</th>
                                <th>Tutor</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($matkul_result) > 0): ?>
                                <?php while ($matkul = mysqli_fetch_assoc($matkul_result)): ?>
                                <tr>
                                    <td>
                                        <span class="badge bg-primary"><?php echo $matkul['kode_matkul']; ?></span>
                                    </td>
                                    <td>
                                        <strong><?php echo $matkul['nama_matkul']; ?></strong>
                                        <?php if ($matkul['deskripsi']): ?>
                                            <small class="text-muted d-block"><?php echo substr($matkul['deskripsi'], 0, 50); ?>...</small>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $matkul['sks']; ?></td>
                                    <td>
                                        <span class="badge bg-info">Semester <?php echo $matkul['semester']; ?></span>
                                    </td>
                                    <td>
                                        <?php 
                                        $kategori_badge = [
                                            'teori' => 'primary',
                                            'praktikum' => 'success',
                                            'campuran' => 'warning'
                                        ];
                                        ?>
                                        <span class="badge bg-<?php echo $kategori_badge[$matkul['kategori']]; ?>">
                                            <?php echo ucfirst($matkul['kategori']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <strong>Rp <?php echo number_format($matkul['biaya'], 0, ',', '.'); ?></strong>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo $matkul['total_jadwal'] > 0 ? 'bg-success' : 'bg-secondary'; ?>">
                                            <?php echo $matkul['total_jadwal']; ?> Jadwal
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo $matkul['total_tutor'] > 0 ? 'bg-info' : 'bg-secondary'; ?>">
                                            <?php echo $matkul['total_tutor']; ?> Tutor
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-success">Aktif</span>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="?action=edit&id=<?php echo $matkul['id']; ?>" 
                                               class="btn btn-warning" 
                                               data-bs-toggle="modal" 
                                               data-bs-target="#editMatkulModal"
                                               onclick="editMatkul(<?php echo htmlspecialchars(json_encode($matkul)); ?>)">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <a href="?action=delete&id=<?php echo $matkul['id']; ?>" 
                                               class="btn btn-danger"
                                               onclick="return confirm('Hapus mata kuliah <?php echo addslashes($matkul['nama_matkul']); ?>?')">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="10" class="text-center py-4">
                                        <i class="bi bi-journal-x" style="font-size: 2rem; color: #6c757d;"></i>
                                        <p class="mt-2 mb-0">Belum ada data mata kuliah</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Statistics Card -->
        <div class="row mt-4">
            <div class="col-md-4">
                <div class="stat-card primary">
                    <div class="stat-icon">
                        <i class="bi bi-journal-bookmark"></i>
                    </div>
                    <div class="stat-content">
                        <?php
                        $query = "SELECT COUNT(*) as total FROM mata_kuliah";
                        $result = mysqli_query($conn, $query);
                        $total = mysqli_fetch_assoc($result)['total'];
                        ?>
                        <h3><?php echo $total; ?></h3>
                        <p>Total Mata Kuliah</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="stat-card success">
                    <div class="stat-icon">
                        <i class="bi bi-currency-exchange"></i>
                    </div>
                    <div class="stat-content">
                        <?php
                        $query = "SELECT SUM(biaya) as total FROM mata_kuliah";
                        $result = mysqli_query($conn, $query);
                        $total = mysqli_fetch_assoc($result)['total'] ?? 0;
                        ?>
                        <h3>Rp <?php echo number_format($total, 0, ',', '.'); ?></h3>
                        <p>Total Potensi Pendapatan</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="stat-card warning">
                    <div class="stat-icon">
                        <i class="bi bi-mortarboard"></i>
                    </div>
                    <div class="stat-content">
                        <?php
                        $query = "SELECT COUNT(DISTINCT semester) as total FROM mata_kuliah";
                        $result = mysqli_query($conn, $query);
                        $total = mysqli_fetch_assoc($result)['total'];
                        ?>
                        <h3><?php echo $total; ?></h3>
                        <p>Semester Tersedia</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Matkul Modal -->
<div class="modal fade" id="matkulModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-plus-circle me-2"></i>Tambah Mata Kuliah Baru
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Kode Mata Kuliah *</label>
                            <input type="text" class="form-control" name="kode_matkul" required maxlength="20">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Nama Mata Kuliah *</label>
                            <input type="text" class="form-control" name="nama_matkul" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <label class="form-label">SKS *</label>
                            <select class="form-control" name="sks" required>
                                <option value="1">1 SKS</option>
                                <option value="2">2 SKS</option>
                                <option value="3" selected>3 SKS</option>
                                <option value="4">4 SKS</option>
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Semester *</label>
                            <select class="form-control" name="semester" required>
                                <?php for($i = 1; $i <= 8; $i++): ?>
                                    <option value="<?php echo $i; ?>"><?php echo $i; ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Kategori *</label>
                            <select class="form-control" name="kategori" required>
                                <option value="teori">Teori</option>
                                <option value="praktikum">Praktikum</option>
                                <option value="campuran">Campuran</option>
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Biaya (Rp) *</label>
                            <input type="number" class="form-control" name="biaya" min="0" step="50000" value="500000" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Deskripsi</label>
                        <textarea class="form-control" name="deskripsi" rows="3" placeholder="Deskripsi singkat mata kuliah..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="add_matkul" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Matkul Modal -->
<div class="modal fade" id="editMatkulModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-pencil me-2"></i>Edit Mata Kuliah
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Kode Mata Kuliah *</label>
                            <input type="text" class="form-control" name="kode_matkul" id="edit_kode_matkul" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Nama Mata Kuliah *</label>
                            <input type="text" class="form-control" name="nama_matkul" id="edit_nama_matkul" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <label class="form-label">SKS *</label>
                            <select class="form-control" name="sks" id="edit_sks" required>
                                <?php for($i = 1; $i <= 4; $i++): ?>
                                    <option value="<?php echo $i; ?>"><?php echo $i; ?> SKS</option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Semester *</label>
                            <select class="form-control" name="semester" id="edit_semester" required>
                                <?php for($i = 1; $i <= 8; $i++): ?>
                                    <option value="<?php echo $i; ?>"><?php echo $i; ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Kategori *</label>
                            <select class="form-control" name="kategori" id="edit_kategori" required>
                                <option value="teori">Teori</option>
                                <option value="praktikum">Praktikum</option>
                                <option value="campuran">Campuran</option>
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Biaya (Rp) *</label>
                            <input type="number" class="form-control" name="biaya" id="edit_biaya" min="0" step="50000" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Deskripsi</label>
                        <textarea class="form-control" name="deskripsi" id="edit_deskripsi" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="edit_matkul" class="btn btn-primary">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editMatkul(matkul) {
    document.getElementById('edit_id').value = matkul.id;
    document.getElementById('edit_kode_matkul').value = matkul.kode_matkul;
    document.getElementById('edit_nama_matkul').value = matkul.nama_matkul;
    document.getElementById('edit_sks').value = matkul.sks;
    document.getElementById('edit_semester').value = matkul.semester;
    document.getElementById('edit_kategori').value = matkul.kategori;
    document.getElementById('edit_biaya').value = matkul.biaya;
    document.getElementById('edit_deskripsi').value = matkul.deskripsi || '';
}
</script>

<?php include '../includes/footer.php'; ?>