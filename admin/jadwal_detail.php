<?php
require_once '../config/database.php';
require_once '../config/session.php';
checkLogin();

if ($_SESSION['role'] != 'admin') {
    header('Location: ../index.php');
    exit();
}

$id = intval($_GET['id'] ?? 0);
if (!$id) {
    header('Location: jadwal.php');
    exit();
}

// Get jadwal details
$query = "SELECT j.*, 
          mk.kode_matkul, mk.nama_matkul, mk.sks, mk.semester, mk.biaya,
          t.nama_lengkap as nama_tutor, t.email as email_tutor, t.telepon as telepon_tutor,
          (SELECT COUNT(*) FROM pendaftaran p WHERE p.jadwal_id = j.id AND p.status = 'diterima') as total_peserta,
          (SELECT COUNT(*) FROM materi m WHERE m.jadwal_id = j.id) as total_materi,
          (SELECT COUNT(*) FROM presensi pr WHERE pr.jadwal_id = j.id) as total_presensi
          FROM jadwal_bimbel j
          JOIN mata_kuliah mk ON j.mata_kuliah_id = mk.id
          JOIN users t ON j.tutor_id = t.id
          WHERE j.id = $id";

$result = mysqli_query($conn, $query);
if (mysqli_num_rows($result) == 0) {
    header('Location: jadwal.php');
    exit();
}

$jadwal = mysqli_fetch_assoc($result);

// Get enrolled students
$students_query = "SELECT p.*, 
                   u.nim_nip, u.nama_lengkap, u.email, u.telepon,
                   pb.kode_pembayaran, pb.status as status_pembayaran
                   FROM pendaftaran p
                   JOIN users u ON p.mahasiswa_id = u.id
                   LEFT JOIN pembayaran pb ON p.id = pb.pendaftaran_id
                   WHERE p.jadwal_id = $id AND p.status = 'diterima'
                   ORDER BY u.nama_lengkap";
$students_result = mysqli_query($conn, $students_query);

// Get attendance for today
$today = date('Y-m-d');
$attendance_query = "SELECT * FROM presensi 
                     WHERE jadwal_id = $id AND tanggal = '$today'";
$attendance_result = mysqli_query($conn, $attendance_query);

$page_title = "Detail Jadwal: " . $jadwal['kode_matkul'];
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
            <h1><i class="bi bi-calendar-week me-2"></i>Detail Jadwal</h1>
        </div>
        
        <div class="user-actions">
            <a href="jadwal.php" class="btn btn-sm btn-secondary me-2">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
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
        <!-- Jadwal Header -->
        <div class="dashboard-card mb-4">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-8">
                        <h3 class="mb-2"><?php echo $jadwal['kode_matkul']; ?> - <?php echo $jadwal['nama_matkul']; ?></h3>
                        <div class="d-flex align-items-center mb-3">
                            <span class="badge bg-primary me-2"><?php echo $jadwal['sks']; ?> SKS</span>
                            <span class="badge bg-info me-2">Semester <?php echo $jadwal['semester']; ?></span>
                            <span class="badge bg-warning">Rp <?php echo number_format($jadwal['biaya'], 0, ',', '.'); ?></span>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <div class="mb-2">
                                    <i class="bi bi-person-badge text-primary me-2"></i>
                                    <strong>Tutor:</strong> <?php echo $jadwal['nama_tutor']; ?>
                                </div>
                                <div class="mb-2">
                                    <i class="bi bi-calendar-event text-primary me-2"></i>
                                    <strong>Hari:</strong> <?php echo $jadwal['hari']; ?>
                                </div>
                                <div class="mb-2">
                                    <i class="bi bi-clock text-primary me-2"></i>
                                    <strong>Jam:</strong> <?php echo date('H:i', strtotime($jadwal['jam_mulai'])); ?> - <?php echo date('H:i', strtotime($jadwal['jam_selesai'])); ?>
                                    (<?php echo $jadwal['durasi']; ?> menit)
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-2">
                                    <i class="bi bi-geo-alt text-primary me-2"></i>
                                    <strong>Lokasi:</strong> 
                                    <?php if ($jadwal['jenis'] == 'online'): ?>
                                        <span class="badge bg-info">Online</span>
                                        <?php if ($jadwal['link_meeting']): ?>
                                            <a href="<?php echo $jadwal['link_meeting']; ?>" target="_blank" class="small ms-2"><?php echo $jadwal['link_meeting']; ?></a>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Offline</span> <?php echo $jadwal['ruangan']; ?>
                                    <?php endif; ?>
                                </div>
                                <div class="mb-2">
                                    <i class="bi bi-calendar-range text-primary me-2"></i>
                                    <strong>Periode:</strong> 
                                    <?php echo date('d/m/Y', strtotime($jadwal['tanggal_mulai'])); ?> - <?php echo date('d/m/Y', strtotime($jadwal['tanggal_selesai'])); ?>
                                </div>
                                <div class="mb-2">
                                    <i class="bi bi-people text-primary me-2"></i>
                                    <strong>Kuota:</strong> <?php echo $jadwal['total_peserta']; ?>/<?php echo $jadwal['max_peserta']; ?> peserta
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="text-center">
                            <?php 
                            $progress = ($jadwal['total_peserta'] / $jadwal['max_peserta']) * 100;
                            $status_class = [
                                'terbuka' => 'success',
                                'penuh' => 'danger',
                                'berjalan' => 'warning',
                                'selesai' => 'secondary'
                            ];
                            ?>
                            <div class="mb-3">
                                <span class="badge bg-<?php echo $status_class[$jadwal['status']]; ?> p-2" style="font-size: 1rem;">
                                    <?php echo strtoupper($jadwal['status']); ?>
                                </span>
                            </div>
                            
                            <div class="progress mb-2" style="height: 20px;">
                                <div class="progress-bar <?php echo $progress >= 100 ? 'bg-danger' : 'bg-success'; ?>" 
                                     style="width: <?php echo min($progress, 100); ?>%">
                                    <?php echo round($progress, 1); ?>%
                                </div>
                            </div>
                            <small class="text-muted"><?php echo $jadwal['total_peserta']; ?> dari <?php echo $jadwal['max_peserta']; ?> peserta</small>
                            
                            <div class="mt-4">
                                <div class="row">
                                    <div class="col-6">
                                        <div class="bg-primary text-white rounded p-3">
                                            <i class="bi bi-people fs-4"></i>
                                            <div class="mt-2"><?php echo $jadwal['total_peserta']; ?></div>
                                            <small>Peserta</small>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="bg-success text-white rounded p-3">
                                            <i class="bi bi-file-earmark-text fs-4"></i>
                                            <div class="mt-2"><?php echo $jadwal['total_materi']; ?></div>
                                            <small>Materi</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Action Buttons -->
                <div class="mt-4 pt-3 border-top">
                    <div class="d-flex gap-2">
                        <a href="?action=edit&id=<?php echo $jadwal['id']; ?>" class="btn btn-warning">
                            <i class="bi bi-pencil me-1"></i> Edit Jadwal
                        </a>
                        <a href="pendaftaran.php?jadwal_id=<?php echo $jadwal['id']; ?>" class="btn btn-info">
                            <i class="bi bi-clipboard-check me-1"></i> Lihat Pendaftaran
                        </a>
                        <a href="presensi.php?jadwal_id=<?php echo $jadwal['id']; ?>" class="btn btn-success">
                            <i class="bi bi-clipboard-check me-1"></i> Presensi
                        </a>
                        <button class="btn btn-primary" onclick="printJadwal()">
                            <i class="bi bi-printer me-1"></i> Cetak
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabs -->
        <ul class="nav nav-tabs mb-4" id="jadwalTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="peserta-tab" data-bs-toggle="tab" data-bs-target="#peserta" type="button">
                    <i class="bi bi-people me-1"></i> Peserta (<?php echo $jadwal['total_peserta']; ?>)
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="presensi-tab" data-bs-toggle="tab" data-bs-target="#presensi" type="button">
                    <i class="bi bi-clipboard-check me-1"></i> Presensi
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="materi-tab" data-bs-toggle="tab" data-bs-target="#materi" type="button">
                    <i class="bi bi-file-earmark-text me-1"></i> Materi (<?php echo $jadwal['total_materi']; ?>)
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="statistik-tab" data-bs-toggle="tab" data-bs-target="#statistik" type="button">
                    <i class="bi bi-graph-up me-1"></i> Statistik
                </button>
            </li>
        </ul>

        <div class="tab-content" id="jadwalTabContent">
            <!-- Tab 1: Peserta -->
            <div class="tab-pane fade show active" id="peserta" role="tabpanel">
                <div class="dashboard-card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5><i class="bi bi-people me-2"></i>Daftar Peserta</h5>
                        <div class="text-muted">
                            Total: <?php echo $jadwal['total_peserta']; ?> peserta
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if (mysqli_num_rows($students_result) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>NIM</th>
                                            <th>Nama Mahasiswa</th>
                                            <th>Kontak</th>
                                            <th>Tanggal Daftar</th>
                                            <th>Pembayaran</th>
                                            <th>Status</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php $no = 1; ?>
                                        <?php while ($student = mysqli_fetch_assoc($students_result)): 
                                            $payment_class = [
                                                'pending' => 'warning',
                                                'diproses' => 'info',
                                                'lunas' => 'success',
                                                'gagal' => 'danger'
                                            ];
                                        ?>
                                        <tr>
                                            <td><?php echo $no++; ?></td>
                                            <td><?php echo $student['nim_nip']; ?></td>
                                            <td>
                                                <div>
                                                    <strong><?php echo $student['nama_lengkap']; ?></strong>
                                                    <div class="text-muted small"><?php echo $student['email']; ?></div>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="small"><?php echo $student['telepon']; ?></div>
                                            </td>
                                            <td>
                                                <?php echo date('d/m/Y', strtotime($student['tanggal_daftar'])); ?>
                                            </td>
                                            <td>
                                                <?php if ($student['kode_pembayaran']): ?>
                                                    <span class="badge bg-<?php echo $payment_class[$student['status_pembayaran']] ?? 'secondary'; ?>">
                                                        <?php echo ucfirst($student['status_pembayaran']); ?>
                                                    </span>
                                                    <div class="small"><?php echo $student['kode_pembayaran']; ?></div>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">Belum Bayar</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-success">Aktif</span>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="mahasiswa_detail.php?id=<?php echo $student['mahasiswa_id']; ?>" 
                                                       class="btn btn-info" title="Detail">
                                                        <i class="bi bi-eye"></i>
                                                    </a>
                                                    <a href="nilai.php?pendaftaran_id=<?php echo $student['id']; ?>" 
                                                       class="btn btn-warning" title="Nilai">
                                                        <i class="bi bi-journal-check"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-4">
                                <i class="bi bi-people" style="font-size: 2rem; color: #6c757d;"></i>
                                <p class="mt-2 mb-0">Belum ada peserta terdaftar</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Tab 2: Presensi -->
            <div class="tab-pane fade" id="presensi" role="tabpanel">
                <div class="dashboard-card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5><i class="bi bi-clipboard-check me-2"></i>Rekap Presensi</h5>
                        <div class="text-muted">
                            Hari ini: <?php echo date('d/m/Y'); ?>
                        </div>
                    </div>
                    <div class="card-body">
                        <!-- Today's Attendance -->
                        <div class="mb-4">
                            <h6>Presensi Hari Ini</h6>
                            <?php if (mysqli_num_rows($attendance_result) > 0): ?>
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>Mahasiswa</th>
                                                <th>Jam Masuk</th>
                                                <th>Jam Keluar</th>
                                                <th>Status</th>
                                                <th>Durasi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php while ($att = mysqli_fetch_assoc($attendance_result)): 
                                                $status_class = [
                                                    'hadir' => 'success',
                                                    'izin' => 'info',
                                                    'sakit' => 'warning',
                                                    'alpha' => 'danger',
                                                    'terlambat' => 'warning'
                                                ];
                                            ?>
                                            <tr>
                                                <td>
                                                    <?php 
                                                    $student_query = "SELECT nama_lengkap FROM users WHERE id = {$att['mahasiswa_id']}";
                                                    $student_result = mysqli_query($conn, $student_query);
                                                    $student = mysqli_fetch_assoc($student_result);
                                                    echo $student['nama_lengkap'];
                                                    ?>
                                                </td>
                                                <td><?php echo $att['jam_masuk'] ? date('H:i', strtotime($att['jam_masuk'])) : '-'; ?></td>
                                                <td><?php echo $att['jam_keluar'] ? date('H:i', strtotime($att['jam_keluar'])) : '-'; ?></td>
                                                <td>
                                                    <span class="badge bg-<?php echo $status_class[$att['status']]; ?>">
                                                        <?php echo ucfirst($att['status']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php echo $att['durasi_kehadiran'] ? $att['durasi_kehadiran'] . ' menit' : '-'; ?>
                                                </td>
                                            </tr>
                                            <?php endwhile; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <div class="alert alert-info">
                                    <i class="bi bi-info-circle me-2"></i>
                                    Belum ada presensi hari ini.
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Attendance Summary -->
                        <div>
                            <h6>Statistik Presensi</h6>
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="card bg-success text-white">
                                        <div class="card-body text-center">
                                            <i class="bi bi-check-circle fs-4"></i>
                                            <h4 class="mt-2 mb-0">75%</h4>
                                            <small>Kehadiran</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="card bg-warning text-white">
                                        <div class="card-body text-center">
                                            <i class="bi bi-clock-history fs-4"></i>
                                            <h4 class="mt-2 mb-0">15%</h4>
                                            <small>Terlambat</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="card bg-danger text-white">
                                        <div class="card-body text-center">
                                            <i class="bi bi-x-circle fs-4"></i>
                                            <h4 class="mt-2 mb-0">10%</h4>
                                            <small>Alpha</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="card bg-info text-white">
                                        <div class="card-body text-center">
                                            <i class="bi bi-calendar-check fs-4"></i>
                                            <h4 class="mt-2 mb-0">12</h4>
                                            <small>Pertemuan</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tab 3: Materi -->
            <div class="tab-pane fade" id="materi" role="tabpanel">
                <div class="dashboard-card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5><i class="bi bi-file-earmark-text me-2"></i>Materi Pembelajaran</h5>
                        <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addMateriModal">
                            <i class="bi bi-plus-circle me-1"></i> Tambah Materi
                        </button>
                    </div>
                    <div class="card-body">
                        <!-- Materi list would go here -->
                        <div class="text-center py-4">
                            <i class="bi bi-file-earmark-text" style="font-size: 2rem; color: #6c757d;"></i>
                            <p class="mt-2 mb-0">Fitur materi pembelajaran</p>
                            <small class="text-muted">Dapat diimplementasikan sesuai kebutuhan</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tab 4: Statistik -->
            <div class="tab-pane fade" id="statistik" role="tabpanel">
                <div class="dashboard-card">
                    <div class="card-header">
                        <h5><i class="bi bi-graph-up me-2"></i>Statistik Jadwal</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h6>Kehadiran per Minggu</h6>
                                <ul class="list-group">
                                    <li class="list-group-item d-flex justify-content-between">
                                        <span>Minggu 1</span>
                                        <span class="badge bg-success">85%</span>
                                    </li>
                                    <li class="list-group-item d-flex justify-content-between">
                                        <span>Minggu 2</span>
                                        <span class="badge bg-success">90%</span>
                                    </li>
                                    <li class="list-group-item d-flex justify-content-between">
                                        <span>Minggu 3</span>
                                        <span class="badge bg-warning">75%</span>
                                    </li>
                                    <li class="list-group-item d-flex justify-content-between">
                                        <span>Minggu 4</span>
                                        <span class="badge bg-success">88%</span>
                                    </li>
                                </ul>
                            </div>
                            <div class="col-md-6">
                                <h6>Nilai Rata-rata</h6>
                                <div class="progress-stacked mb-3">
                                    <div class="progress" style="width: 25%">
                                        <div class="progress-bar bg-success" style="width: 100%">A (25%)</div>
                                    </div>
                                    <div class="progress" style="width: 40%">
                                        <div class="progress-bar bg-warning" style="width: 100%">B (40%)</div>
                                    </div>
                                    <div class="progress" style="width: 25%">
                                        <div class="progress-bar bg-danger" style="width: 100%">C (25%)</div>
                                    </div>
                                    <div class="progress" style="width: 10%">
                                        <div class="progress-bar bg-dark" style="width: 100%">D/E (10%)</div>
                                    </div>
                                </div>
                                
                                <h6 class="mt-4">Kepuasan Peserta</h6>
                                <div class="d-flex align-items-center">
                                    <div class="me-3">
                                        <i class="bi bi-star-fill text-warning"></i>
                                        <i class="bi bi-star-fill text-warning"></i>
                                        <i class="bi bi-star-fill text-warning"></i>
                                        <i class="bi bi-star-fill text-warning"></i>
                                        <i class="bi bi-star-half text-warning"></i>
                                    </div>
                                    <span>4.5/5.0</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Materi Modal -->
<div class="modal fade" id="addMateriModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-plus-circle me-2"></i>Tambah Materi
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Fitur upload materi akan diimplementasikan di sini.</p>
            </div>
        </div>
    </div>
</div>

<script>
function printJadwal() {
    window.print();
}

// Initialize tab functionality
const triggerTabList = document.querySelectorAll('#jadwalTab button');
triggerTabList.forEach(triggerEl => {
    const tabTrigger = new bootstrap.Tab(triggerEl);
    triggerEl.addEventListener('click', event => {
        event.preventDefault();
        tabTrigger.show();
    });
});
</script>

<?php include '../includes/footer.php'; ?>