<?php
require_once '../config/database.php';
require_once '../config/session.php';
checkLogin();

if ($_SESSION['role'] != 'admin') {
    header('Location: ../index.php');
    exit();
}

// Handle add tutor
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_tutor'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $nama_lengkap = mysqli_real_escape_string($conn, $_POST['nama_lengkap']);
    
    $query = "INSERT INTO users (username, password, email, nama_lengkap, role) 
              VALUES ('$username', '$password', '$email', '$nama_lengkap', 'tutor')";
    
    if (mysqli_query($conn, $query)) {
        $success = "Tutor berhasil ditambahkan!";
    } else {
        $error = "Gagal menambahkan tutor: " . mysqli_error($conn);
    }
}

// Get all tutors
$query = "SELECT * FROM users WHERE role = 'tutor' ORDER BY created_at DESC";
$tutors = mysqli_query($conn, $query);

$page_title = "Data Tutor";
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
            <h1><i class="bi bi-person-badge me-2"></i>Data Tutor</h1>
        </div>
        
        <div class="user-actions">
            <!-- Same as dashboard -->
        </div>
    </div>

    <div class="content-wrapper">
        <?php if (isset($success)): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle me-2"></i>
                <?php echo $success; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle me-2"></i>
                <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <div class="dashboard-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5><i class="bi bi-people me-2"></i>Daftar Tutor</h5>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTutorModal">
                    <i class="bi bi-person-plus me-1"></i>Tambah Tutor
                </button>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Nama Lengkap</th>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Tanggal Bergabung</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($tutors) > 0): ?>
                                <?php $no = 1; ?>
                                <?php while ($tutor = mysqli_fetch_assoc($tutors)): ?>
                                <tr>
                                    <td><?php echo $no++; ?></td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="bg-primary text-white rounded-circle p-2 me-3">
                                                <i class="bi bi-person"></i>
                                            </div>
                                            <div>
                                                <strong><?php echo $tutor['nama_lengkap']; ?></strong>
                                                <div class="text-muted small">Tutor</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo $tutor['username']; ?></td>
                                    <td><?php echo $tutor['email']; ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($tutor['created_at'])); ?></td>
                                    <td>
                                        <div class="btn-group">
                                            <a href="edit_tutor.php?id=<?php echo $tutor['id']; ?>" class="btn btn-sm btn-warning">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <a href="?delete=<?php echo $tutor['id']; ?>" 
                                               class="btn btn-sm btn-danger" 
                                               onclick="return confirm('Hapus tutor ini?')">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center py-4">
                                        <i class="bi bi-person-x" style="font-size: 2rem; color: #6c757d;"></i>
                                        <p class="mt-2 mb-0">Belum ada data tutor</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Tutor Modal -->
<div class="modal fade" id="addTutorModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-person-plus me-2"></i>Tambah Tutor Baru
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nama Lengkap</label>
                        <input type="text" class="form-control" name="nama_lengkap" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <input type="text" class="form-control" name="username" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control" name="email" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" class="form-control" name="password" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="add_tutor" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>