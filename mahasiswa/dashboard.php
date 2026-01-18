<?php
require_once '../config/database.php';
require_once '../config/session.php';
checkLogin();

if ($_SESSION['role'] != 'mahasiswa') {
    header('Location: ../index.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Get student's enrolled classes
$query = "SELECT p.*, j.*, m.nama_matkul, u.nama_lengkap as tutor_nama
          FROM pendaftaran p
          JOIN jadwal_bimbel j ON p.jadwal_id = j.id
          JOIN mata_kuliah m ON j.mata_kuliah_id = m.id
          JOIN users u ON j.tutor_id = u.id
          WHERE p.mahasiswa_id = $user_id AND p.status = 'diterima'
          ORDER BY j.hari, j.jam_mulai";
$result = mysqli_query($conn, $query);

$page_title = "Dashboard Mahasiswa";
include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="main-content">
    <nav class="navbar navbar-expand navbar-light bg-white shadow-sm">
        <div class="container-fluid">
            <button class="btn btn-sidebar" id="sidebarToggle">
                <i class="bi bi-list"></i>
            </button>
            <h4 class="mb-0">Dashboard Mahasiswa</h4>
        </div>
    </nav>
    
    <div class="content p-4">
        <div class="row">
            <div class="col-md-8">
                <div class="card shadow mb-4">
                    <div class="card-header bg-light">
                        <h5 class="mb-0">Jadwal Bimbel Saya</h5>
                    </div>
                    <div class="card-body">
                        <?php if (mysqli_num_rows($result) > 0): ?>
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
                                    <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                    <tr>
                                        <td><?php echo $row['nama_matkul']; ?></td>
                                        <td><?php echo $row['tutor_nama']; ?></td>
                                        <td><?php echo $row['hari']; ?></td>
                                        <td><?php echo date('H:i', strtotime($row['jam_mulai'])) . ' - ' . date('H:i', strtotime($row['jam_selesai'])); ?></td>
                                        <td><?php echo $row['ruangan']; ?></td>
                                        <td>
                                            <span class="badge bg-success"><?php echo ucfirst($row['status']); ?></span>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <div class="alert alert-info">
                            Anda belum terdaftar di jadwal bimbel. Silakan daftar melalui menu Jadwal Bimbel.
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card shadow mb-4">
                    <div class="card-header bg-light">
                        <h5 class="mb-0">Informasi Penting</h5>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-info">
                            <h6><i class="bi bi-info-circle"></i> Cara Mendaftar</h6>
                            <p class="small mb-0">
                                1. Pilih menu "Jadwal Bimbel"<br>
                                2. Pilih jadwal yang tersedia<br>
                                3. Klik tombol "Daftar"<br>
                                4. Tunggu konfirmasi dari admin
                            </p>
                        </div>
                        
                        <div class="alert alert-warning">
                            <h6><i class="bi bi-exclamation-triangle"></i> Peraturan</h6>
                            <ul class="small mb-0">
                                <li>Hadir minimal 15 menit sebelum mulai</li>
                                <li>Bawa buku catatan sendiri</li>
                                <li>Maksimal absen 3 kali</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>