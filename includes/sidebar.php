<?php
// Determine current role
$current_role = $_SESSION['role'] ?? 'guest';
$current_page = basename($_SERVER['PHP_SELF']);

// Define menu items based on role
$menu_items = [];

if ($current_role == 'admin') {
    $menu_items = [
        'dashboard.php' => [
            'icon' => 'bi-speedometer2', 
            'label' => 'Dashboard', 
            'active' => ($current_page == 'dashboard.php')
        ],
        'mahasiswa.php' => [
            'icon' => 'bi-people', 
            'label' => 'Mahasiswa', 
            'active' => ($current_page == 'mahasiswa.php' || $current_page == 'edit_mahasiswa.php')
        ],
        'tutor.php' => [
            'icon' => 'bi-person-badge', 
            'label' => 'Tutor', 
            'active' => ($current_page == 'tutor.php' || $current_page == 'edit_tutor.php')
        ],
        'matkul.php' => [
            'icon' => 'bi-journal-bookmark', 
            'label' => 'Mata Kuliah', 
            'active' => ($current_page == 'matkul.php')
        ],
        'jadwal.php' => [
            'icon' => 'bi-calendar-week', 
            'label' => 'Jadwal', 
            'active' => ($current_page == 'jadwal.php' || $current_page == 'jadwal_detail.php')
        ],
        'pendaftaran.php' => [
            'icon' => 'bi-clipboard-check', 
            'label' => 'Pendaftaran', 
            'active' => ($current_page == 'pendaftaran.php' || $current_page == 'pendaftaran_detail.php')
        ],
        'pembayaran.php' => [
            'icon' => 'bi-cash-stack', 
            'label' => 'Pembayaran', 
            'active' => ($current_page == 'pembayaran.php' || $current_page == 'pembayaran_detail.php')
        ],
        'laporan.php' => [
            'icon' => 'bi-bar-chart', 
            'label' => 'Laporan', 
            'active' => ($current_page == 'laporan.php')
        ],
    ];
} elseif ($current_role == 'tutor') {
    $menu_items = [
        'dashboard.php' => [
            'icon' => 'bi-speedometer2', 
            'label' => 'Dashboard', 
            'active' => ($current_page == 'dashboard.php')
        ],
        'jadwal.php' => [
            'icon' => 'bi-calendar-week', 
            'label' => 'Jadwal Mengajar', 
            'active' => ($current_page == 'jadwal.php' || $current_page == 'jadwal_detail.php')
        ],
        'materi.php' => [
            'icon' => 'bi-file-earmark-text', 
            'label' => 'Materi', 
            'active' => ($current_page == 'materi.php')
        ],
        'presensi.php' => [
            'icon' => 'bi-clipboard-check', 
            'label' => 'Presensi', 
            'active' => ($current_page == 'presensi.php')
        ],
        'nilai.php' => [
            'icon' => 'bi-journal-check', 
            'label' => 'Nilai Mahasiswa', 
            'active' => ($current_page == 'nilai.php')
        ],
        'profil.php' => [
            'icon' => 'bi-person', 
            'label' => 'Profil', 
            'active' => ($current_page == 'profil.php')
        ],
    ];
} elseif ($current_role == 'mahasiswa') {
    $menu_items = [
        'dashboard.php' => [
            'icon' => 'bi-speedometer2', 
            'label' => 'Dashboard', 
            'active' => ($current_page == 'dashboard.php')
        ],
        'jadwal.php' => [
            'icon' => 'bi-calendar-week', 
            'label' => 'Jadwal Bimbel', 
            'active' => ($current_page == 'jadwal.php')
        ],
        'materi.php' => [
            'icon' => 'bi-file-earmark-text', 
            'label' => 'Materi', 
            'active' => ($current_page == 'materi.php')
        ],
        'nilai.php' => [
            'icon' => 'bi-journal-check', 
            'label' => 'Nilai Saya', 
            'active' => ($current_page == 'nilai.php')
        ],
        'presensi.php' => [
            'icon' => 'bi-clipboard-check', 
            'label' => 'Presensi', 
            'active' => ($current_page == 'presensi.php')
        ],
        'pembayaran.php' => [
            'icon' => 'bi-cash-stack', 
            'label' => 'Pembayaran', 
            'active' => ($current_page == 'pembayaran.php')
        ],
        'profil.php' => [
            'icon' => 'bi-person', 
            'label' => 'Profil', 
            'active' => ($current_page == 'profil.php')
        ],
    ];
}

// Get user avatar initial
$avatar_text = strtoupper(substr($_SESSION['nama_lengkap'] ?? 'User', 0, 1));

// Role colors
$role_colors = [
    'admin' => 'danger',
    'tutor' => 'warning',
    'mahasiswa' => 'success'
];

$role_color = $role_colors[$current_role] ?? 'primary';
?>

<!-- Sidebar -->
<div class="sidebar" id="sidebar">
    <!-- Sidebar Header -->
    <div class="sidebar-header">
        <h4>Bimbel Mahasiswa</h4>
        <p>Sistem Informasi</p>
        <div class="sidebar-toggle-mobile d-md-none">
            <button class="btn btn-sm btn-light" id="closeSidebar">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
    </div>
    
    <!-- User Info -->
    <div class="user-info">
        <div class="avatar">
            <?php echo $avatar_text; ?>
        </div>
        <h6><?php echo $_SESSION['nama_lengkap'] ?? 'Pengguna'; ?></h6>
        <span class="role-badge badge bg-<?php echo $role_color; ?>">
            <?php echo ucfirst($current_role); ?>
        </span>
        <div class="user-email text-muted small mt-1">
            <?php echo $_SESSION['email'] ?? ''; ?>
        </div>
    </div>
    
    <!-- Sidebar Menu -->
    <nav class="sidebar-menu">
        <?php foreach ($menu_items as $page => $menu): ?>
        <div class="nav-item">
            <a href="<?php echo $page; ?>" class="nav-link <?php echo $menu['active'] ? 'active' : ''; ?>">
                <i class="bi <?php echo $menu['icon']; ?>"></i>
                <span><?php echo $menu['label']; ?></span>
                <?php if ($menu['active']): ?>
                    <span class="active-indicator"></span>
                <?php endif; ?>
            </a>
        </div>
        <?php endforeach; ?>
        
        <!-- Divider -->
        <hr class="sidebar-divider">
        
        <!-- System Menu -->
        <div class="nav-item">
            <a href="../index.php" class="nav-link" target="_blank">
                <i class="bi bi-house"></i>
                <span>Homepage</span>
            </a>
        </div>
        
        <div class="nav-item">
            <a href="#" class="nav-link" data-bs-toggle="modal" data-bs-target="#helpModal">
                <i class="bi bi-question-circle"></i>
                <span>Bantuan</span>
            </a>
        </div>
        
        <div class="nav-item">
            <a href="#" class="nav-link">
                <i class="bi bi-gear"></i>
                <span>Pengaturan</span>
            </a>
        </div>
        
        <!-- Logout -->
        <div class="nav-item logout-item">
            <a href="../logout.php" class="nav-link text-danger">
                <i class="bi bi-box-arrow-right"></i>
                <span>Logout</span>
            </a>
        </div>
    </nav>
    
    <!-- Sidebar Footer -->
    <div class="sidebar-footer">
        <div class="system-info">
            <small class="text-muted">
                <i class="bi bi-clock"></i> <?php echo date('H:i'); ?>
            </small>
            <div class="mt-1">
                <small class="text-muted">v1.0.0</small>
            </div>
        </div>
    </div>
</div>

<!-- Help Modal -->
<div class="modal fade" id="helpModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-question-circle me-2"></i>Bantuan Sistem
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <h6>Panduan Penggunaan:</h6>
                <ul class="small">
                    <li><strong>Dashboard:</strong> Lihat statistik dan ringkasan sistem</li>
                    <li><strong>Mahasiswa/Tutor:</strong> Kelola data pengguna</li>
                    <li><strong>Mata Kuliah:</strong> Tambah/edit mata kuliah yang tersedia</li>
                    <li><strong>Jadwal:</strong> Atur jadwal bimbel</li>
                    <li><strong>Pendaftaran:</strong> Kelola pendaftaran mahasiswa</li>
                    <li><strong>Pembayaran:</strong> Verifikasi pembayaran</li>
                    <li><strong>Laporan:</strong> Lihat laporan sistem</li>
                </ul>
                <div class="alert alert-info mt-3">
                    <i class="bi bi-info-circle"></i>
                    <small>Untuk bantuan lebih lanjut, hubungi administrator sistem.</small>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
/* Sidebar Improvements */
.sidebar {
    width: 280px;
    background: linear-gradient(180deg, #1a237e 0%, #283593 100%);
    color: white;
    position: fixed;
    height: 100vh;
    z-index: 1050;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    box-shadow: 2px 0 15px rgba(0, 0, 0, 0.1);
    overflow-y: auto;
}

.sidebar.collapsed {
    width: 70px;
}

.sidebar-header {
    padding: 25px 20px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    position: relative;
}

.sidebar-header h4 {
    color: white;
    font-weight: 700;
    margin-bottom: 5px;
    font-size: 1.3rem;
}

.sidebar-header p {
    font-size: 0.85rem;
    opacity: 0.8;
    margin: 0;
    color: #b0b7e3;
}

.sidebar-toggle-mobile {
    position: absolute;
    top: 20px;
    right: 20px;
    display: none;
}

.sidebar-toggle-mobile .btn {
    width: 30px;
    height: 30px;
    padding: 0;
    display: flex;
    align-items: center;
    justify-content: center;
}

.user-info {
    padding: 25px 20px;
    text-align: center;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    background: rgba(255, 255, 255, 0.05);
}

.user-info .avatar {
    width: 80px;
    height: 80px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 50%;
    margin: 0 auto 15px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2rem;
    font-weight: 600;
    color: white;
    border: 3px solid rgba(255, 255, 255, 0.2);
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
}

.user-info h6 {
    margin: 0;
    font-weight: 600;
    font-size: 1.1rem;
    color: white;
}

.role-badge {
    display: inline-block;
    padding: 5px 15px;
    background: rgba(255, 255, 255, 0.15);
    border: 1px solid rgba(255, 255, 255, 0.2);
    border-radius: 20px;
    font-size: 0.8rem;
    margin-top: 8px;
    font-weight: 500;
    letter-spacing: 0.5px;
}

.user-email {
    margin-top: 8px;
    opacity: 0.7;
}

.sidebar-menu {
    padding: 20px 0;
    flex: 1;
}

.sidebar-menu .nav-item {
    margin-bottom: 2px;
}

.sidebar-menu .nav-link {
    color: rgba(255, 255, 255, 0.8);
    padding: 14px 25px;
    display: flex;
    align-items: center;
    transition: all 0.3s;
    border-left: 4px solid transparent;
    text-decoration: none;
    font-weight: 500;
    position: relative;
    background: transparent;
}

.sidebar-menu .nav-link:hover {
    color: white;
    background: rgba(255, 255, 255, 0.1);
    border-left-color: rgba(255, 255, 255, 0.3);
    padding-left: 30px;
}

.sidebar-menu .nav-link.active {
    color: white;
    background: linear-gradient(90deg, rgba(102, 126, 234, 0.2) 0%, rgba(118, 75, 162, 0.1) 100%);
    border-left-color: #667eea;
    font-weight: 600;
}

.sidebar-menu .nav-link.active::before {
    content: '';
    position: absolute;
    right: 0;
    top: 0;
    bottom: 0;
    width: 3px;
    background: #667eea;
}

.sidebar-menu .nav-link i {
    width: 24px;
    font-size: 1.2rem;
    margin-right: 15px;
    transition: all 0.3s;
}

.sidebar-menu .nav-link:hover i {
    transform: scale(1.1);
}

.sidebar-menu .nav-link span {
    font-size: 0.95rem;
    transition: all 0.3s;
}

.active-indicator {
    position: absolute;
    right: 20px;
    width: 8px;
    height: 8px;
    background: #4ade80;
    border-radius: 50%;
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0% { opacity: 1; }
    50% { opacity: 0.5; }
    100% { opacity: 1; }
}

.sidebar-divider {
    border-color: rgba(255, 255, 255, 0.1);
    margin: 20px 25px;
}

.logout-item {
    margin-top: 10px;
    border-top: 1px solid rgba(255, 255, 255, 0.1);
    padding-top: 10px;
}

.logout-item .nav-link {
    color: #f87171 !important;
}

.logout-item .nav-link:hover {
    background: rgba(248, 113, 113, 0.1);
    border-left-color: #f87171;
}

.sidebar-footer {
    padding: 20px;
    border-top: 1px solid rgba(255, 255, 255, 0.1);
    background: rgba(0, 0, 0, 0.1);
}

.system-info {
    text-align: center;
}

/* Collapsed Sidebar */
.sidebar.collapsed .sidebar-header h4,
.sidebar.collapsed .sidebar-header p,
.sidebar.collapsed .user-info h6,
.sidebar.collapsed .user-info .role-badge,
.sidebar.collapsed .user-email,
.sidebar.collapsed .nav-link span,
.sidebar.collapsed .sidebar-footer,
.sidebar.collapsed .sidebar-divider {
    display: none;
}

.sidebar.collapsed .user-info .avatar {
    width: 40px;
    height: 40px;
    font-size: 1rem;
    margin-bottom: 0;
}

.sidebar.collapsed .user-info {
    padding: 20px 10px;
}

.sidebar.collapsed .nav-link {
    padding: 15px;
    justify-content: center;
    border-left: 3px solid transparent;
}

.sidebar.collapsed .nav-link i {
    margin-right: 0;
    font-size: 1.3rem;
}

.sidebar.collapsed .nav-link:hover::after {
    content: attr(data-title);
    position: absolute;
    left: 100%;
    top: 50%;
    transform: translateY(-50%);
    background: #1a237e;
    color: white;
    padding: 8px 15px;
    border-radius: 4px;
    font-size: 0.85rem;
    white-space: nowrap;
    z-index: 1000;
    box-shadow: 2px 2px 10px rgba(0, 0, 0, 0.2);
}

.sidebar.collapsed .nav-link.active::before {
    width: 3px;
    right: 0;
}

.sidebar.collapsed .logout-item {
    padding-top: 5px;
    margin-top: 5px;
}

/* Mobile Responsive */
@media (max-width: 768px) {
    .sidebar {
        transform: translateX(-100%);
        width: 280px;
    }
    
    .sidebar.show {
        transform: translateX(0);
    }
    
    .sidebar-toggle-mobile {
        display: block;
    }
    
    .sidebar.collapsed {
        width: 280px;
        transform: translateX(-100%);
    }
    
    .sidebar.collapsed.show {
        transform: translateX(0);
    }
    
    .sidebar.collapsed .sidebar-header h4,
    .sidebar.collapsed .sidebar-header p,
    .sidebar.collapsed .user-info h6,
    .sidebar.collapsed .user-info .role-badge,
    .sidebar.collapsed .user-email,
    .sidebar.collapsed .nav-link span,
    .sidebar.collapsed .sidebar-footer,
    .sidebar.collapsed .sidebar-divider {
        display: block;
    }
    
    .sidebar.collapsed .user-info .avatar {
        width: 80px;
        height: 80px;
        font-size: 2rem;
        margin-bottom: 15px;
    }
    
    .sidebar.collapsed .user-info {
        padding: 25px 20px;
    }
    
    .sidebar.collapsed .nav-link {
        padding: 14px 25px;
        justify-content: flex-start;
    }
    
    .sidebar.collapsed .nav-link i {
        margin-right: 15px;
    }
    
    .sidebar.collapsed .nav-link:hover::after {
        display: none;
    }
}

/* Scrollbar Styling */
.sidebar::-webkit-scrollbar {
    width: 5px;
}

.sidebar::-webkit-scrollbar-track {
    background: rgba(255, 255, 255, 0.05);
}

.sidebar::-webkit-scrollbar-thumb {
    background: rgba(255, 255, 255, 0.2);
    border-radius: 3px;
}

.sidebar::-webkit-scrollbar-thumb:hover {
    background: rgba(255, 255, 255, 0.3);
}
</style>

<script>
// Enhanced Sidebar Functionality
document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.getElementById('sidebar');
    const sidebarToggle = document.getElementById('sidebarToggle');
    const closeSidebar = document.getElementById('closeSidebar');
    const mainContent = document.querySelector('.main-content');
    
    // Desktop Toggle
    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function() {
            sidebar.classList.toggle('collapsed');
            if (mainContent) {
                mainContent.classList.toggle('expanded');
            }
            
            // Save state to localStorage
            localStorage.setItem('sidebarCollapsed', sidebar.classList.contains('collapsed'));
            
            // Update tooltips for collapsed state
            updateSidebarTooltips();
        });
    }
    
    // Mobile Close Button
    if (closeSidebar) {
        closeSidebar.addEventListener('click', function() {
            sidebar.classList.remove('show');
        });
    }
    
    // Load saved state
    const isCollapsed = localStorage.getItem('sidebarCollapsed');
    if (isCollapsed === 'true') {
        sidebar.classList.add('collapsed');
        if (mainContent) {
            mainContent.classList.add('expanded');
        }
    }
    
    // Mobile menu toggle (for main content toggle button)
    if (window.innerWidth <= 768) {
        const mobileToggle = document.querySelector('.sidebar-toggle');
        if (mobileToggle) {
            mobileToggle.addEventListener('click', function() {
                sidebar.classList.toggle('show');
            });
        }
        
        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(event) {
            if (window.innerWidth <= 768 && sidebar.classList.contains('show')) {
                if (!sidebar.contains(event.target) && !event.target.closest('.sidebar-toggle')) {
                    sidebar.classList.remove('show');
                }
            }
        });
    }
    
    // Update tooltips for collapsed sidebar
    function updateSidebarTooltips() {
        const navLinks = sidebar.querySelectorAll('.nav-link');
        const isCollapsed = sidebar.classList.contains('collapsed');
        
        navLinks.forEach(link => {
            if (isCollapsed) {
                const span = link.querySelector('span');
                if (span) {
                    link.setAttribute('data-title', span.textContent);
                }
            } else {
                link.removeAttribute('data-title');
            }
        });
    }
    
    // Initialize tooltips
    updateSidebarTooltips();
    
    // Auto-collapse on small screens
    function handleResize() {
        if (window.innerWidth <= 768) {
            sidebar.classList.remove('collapsed');
            if (mainContent) {
                mainContent.classList.remove('expanded');
            }
        }
    }
    
    window.addEventListener('resize', handleResize);
    handleResize(); // Initial check
    
    // Add active state animation
    const activeLinks = sidebar.querySelectorAll('.nav-link.active');
    activeLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            if (window.innerWidth <= 768) {
                sidebar.classList.remove('show');
            }
        });
    });
    
    // Add ripple effect to nav links
    const navLinks = sidebar.querySelectorAll('.nav-link');
    navLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            const ripple = document.createElement('span');
            const rect = this.getBoundingClientRect();
            const size = Math.max(rect.width, rect.height);
            const x = e.clientX - rect.left - size / 2;
            const y = e.clientY - rect.top - size / 2;
            
            ripple.style.cssText = `
                position: absolute;
                border-radius: 50%;
                background: rgba(255, 255, 255, 0.3);
                transform: scale(0);
                animation: ripple 0.6s linear;
                width: ${size}px;
                height: ${size}px;
                left: ${x}px;
                top: ${y}px;
                pointer-events: none;
            `;
            
            this.appendChild(ripple);
            
            setTimeout(() => {
                ripple.remove();
            }, 600);
        });
    });
});

// Add CSS for ripple effect
const style = document.createElement('style');
style.textContent = `
@keyframes ripple {
    to {
        transform: scale(4);
        opacity: 0;
    }
}
`;
document.head.appendChild(style);
</script>