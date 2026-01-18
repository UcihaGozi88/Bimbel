<?php
// Mulai session
session_start();

// Jika sudah login, redirect ke halaman sesuai role
if (isset($_SESSION['user_id'])) {
    if (isset($_SESSION['role'])) {
        switch ($_SESSION['role']) {
            case 'admin':
                header('Location: admin/dashboard.php');
                break;
            case 'tutor':
                header('Location: tutor/dashboard.php');
                break;
            case 'mahasiswa':
                header('Location: mahasiswa/dashboard.php');
                break;
            default:
                header('Location: index.php');
        }
        exit();
    }
}

// Include file database
require_once 'config/database.php';

// Variabel untuk pesan error
$error = '';

// Proses login ketika form di-submit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Ambil data dari form
    $username = $_POST['username'];
    $password = $_POST['password'];
    
    // Bersihkan input untuk mencegah SQL Injection
    $username = mysqli_real_escape_string($conn, $username);
    
    // Query untuk mencari user berdasarkan username
    $sql = "SELECT * FROM users WHERE username = '$username'";
    $result = mysqli_query($conn, $sql);
    
    // Cek apakah query berhasil
    if ($result) {
        // Cek apakah user ditemukan
        if (mysqli_num_rows($result) == 1) {
            // Ambil data user
            $user = mysqli_fetch_assoc($result);
            
            // Verifikasi password
            if (password_verify($password, $user['password'])) {
                // Login berhasil
                // Simpan data user ke session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['email'] = $user['email'];
                
                // Redirect ke halaman sesuai role
                switch ($user['role']) {
                    case 'admin':
                        header('Location: admin/dashboard.php');
                        break;
                    case 'tutor':
                        header('Location: tutor/dashboard.php');
                        break;
                    case 'mahasiswa':
                        header('Location: mahasiswa/dashboard.php');
                        break;
                    default:
                        header('Location: index.php');
                }
                exit();
            } else {
                $error = "Password salah!";
            }
        } else {
            $error = "Username tidak ditemukan!";
        }
    } else {
        $error = "Terjadi kesalahan sistem. Silakan coba lagi.";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistem Bimbel Mahasiswa</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    
    <!-- Custom CSS -->
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .login-container {
            width: 100%;
            max-width: 400px;
            padding: 20px;
        }
        
        .login-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }
        
        .login-header {
            background: linear-gradient(135deg, #4361ee 0%, #3a0ca3 100%);
            color: white;
            padding: 30px 20px;
            text-align: center;
        }
        
        .login-header h3 {
            margin: 0;
            font-weight: 600;
        }
        
        .login-header p {
            margin: 5px 0 0;
            opacity: 0.9;
            font-size: 0.9rem;
        }
        
        .login-body {
            padding: 30px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-label {
            font-weight: 500;
            margin-bottom: 8px;
            color: #333;
        }
        
        .form-control {
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            transition: all 0.3s;
        }
        
        .form-control:focus {
            border-color: #4361ee;
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.1);
        }
        
        .btn-login {
            background: linear-gradient(135deg, #4361ee 0%, #3a0ca3 100%);
            color: white;
            padding: 12px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            width: 100%;
            transition: all 0.3s;
        }
        
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.3);
        }
        
        .login-footer {
            text-align: center;
            padding: 20px;
            border-top: 1px solid #eee;
            background: #f8f9fa;
        }
        
        .demo-accounts {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            margin-top: 20px;
            font-size: 0.9rem;
        }
        
        .demo-title {
            font-weight: 600;
            margin-bottom: 10px;
            color: #333;
        }
        
        .demo-item {
            margin-bottom: 8px;
            padding-bottom: 8px;
            border-bottom: 1px solid #eee;
        }
        
        .demo-item:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }
        
        .error-alert {
            animation: shake 0.5s;
        }
        
        @keyframes shake {
            0%, 100% {transform: translateX(0);}
            10%, 30%, 50%, 70%, 90% {transform: translateX(-5px);}
            20%, 40%, 60%, 80% {transform: translateX(5px);}
        }
        
        .back-home {
            position: absolute;
            top: 20px;
            left: 20px;
        }
        
        @media (max-width: 576px) {
            .login-container {
                padding: 15px;
            }
            
            .login-body {
                padding: 20px;
            }
            
            .back-home {
                position: relative;
                top: 0;
                left: 0;
                margin-bottom: 20px;
            }
        }
    </style>
</head>
<body>
    <!-- Tombol kembali ke home -->
    <a href="index.php" class="btn btn-light back-home d-none d-sm-block">
        <i class="bi bi-arrow-left"></i> Kembali ke Home
    </a>
    
    <div class="login-container">
        <div class="login-card">
            <!-- Header -->
            <div class="login-header">
                <i class="bi bi-mortarboard-fill" style="font-size: 2.5rem; margin-bottom: 10px;"></i>
                <h3>BIMBEL MAHASISWA</h3>
                <p>Sistem Informasi Bimbingan Belajar</p>
            </div>
            
            <!-- Body -->
            <div class="login-body">
                <!-- Pesan Error -->
                <?php if (!empty($error)): ?>
                <div class="alert alert-danger error-alert">
                    <i class="bi bi-exclamation-triangle"></i> <?php echo $error; ?>
                </div>
                <?php endif; ?>
                
                <!-- Form Login -->
                <form method="POST" action="">
                    <!-- Username -->
                    <div class="form-group">
                        <label for="username" class="form-label">
                            <i class="bi bi-person"></i> Username
                        </label>
                        <input type="text" 
                               class="form-control" 
                               id="username" 
                               name="username" 
                               placeholder="Masukkan username"
                               required
                               autofocus>
                    </div>
                    
                    <!-- Password -->
                    <div class="form-group">
                        <label for="password" class="form-label">
                            <i class="bi bi-lock"></i> Password
                        </label>
                        <input type="password" 
                               class="form-control" 
                               id="password" 
                               name="password" 
                               placeholder="Masukkan password"
                               required>
                    </div>
                    
                    <!-- Tombol Login -->
                    <div class="form-group">
                        <button type="submit" class="btn-login">
                            <i class="bi bi-box-arrow-in-right"></i> LOGIN
                        </button>
                    </div>
                </form>
                
                <!-- Demo Accounts -->
                <div class="demo-accounts">
                    <div class="demo-title">
                        <i class="bi bi-info-circle"></i> Akun Demo untuk Testing:
                    </div>
                    
                    <div class="demo-item">
                        <strong>Admin:</strong><br>
                        <span class="text-muted">Username:</span> admin<br>
                        <span class="text-muted">Password:</span> password123
                    </div>
                    
                    <div class="demo-item">
                        <strong>Tutor:</strong><br>
                        <span class="text-muted">Username:</span> tutor1<br>
                        <span class="text-muted">Password:</span> password123
                    </div>
                    
                    <div class="demo-item">
                        <strong>Mahasiswa:</strong><br>
                        <span class="text-muted">Username:</span> mhs1<br>
                        <span class="text-muted">Password:</span> password123
                    </div>
                </div>
            </div>
            
            <!-- Footer -->
            <div class="login-footer">
                <p class="mb-0 text-muted">
                    <small>
                        &copy; <?php echo date('Y'); ?> Bimbel Mahasiswa. All rights reserved.
                    </small>
                </p>
            </div>
        </div>
        
        <!-- Tombol kembali ke home untuk mobile -->
        <div class="text-center mt-3 d-block d-sm-none">
            <a href="index.php" class="btn btn-light btn-sm">
                <i class="bi bi-arrow-left"></i> Kembali ke Home
            </a>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JS -->
    <script>
        // Focus ke input username saat halaman dimuat
        document.getElementById('username').focus();
        
        // Toggle show/hide password
        const passwordInput = document.getElementById('password');
        const togglePassword = document.createElement('span');
        togglePassword.innerHTML = '<i class="bi bi-eye"></i>';
        togglePassword.style.position = 'absolute';
        togglePassword.style.right = '15px';
        togglePassword.style.top = '50%';
        togglePassword.style.transform = 'translateY(-50%)';
        togglePassword.style.cursor = 'pointer';
        togglePassword.style.color = '#999';
        
        const passwordGroup = passwordInput.parentElement;
        passwordGroup.style.position = 'relative';
        passwordGroup.appendChild(togglePassword);
        
        togglePassword.addEventListener('click', function() {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            this.innerHTML = type === 'password' ? '<i class="bi bi-eye"></i>' : '<i class="bi bi-eye-slash"></i>';
        });
        
        // Auto remove error message after 5 seconds
        const errorAlert = document.querySelector('.error-alert');
        if (errorAlert) {
            setTimeout(() => {
                errorAlert.style.opacity = '0';
                errorAlert.style.transition = 'opacity 0.5s';
                setTimeout(() => {
                    if (errorAlert.parentNode) {
                        errorAlert.parentNode.removeChild(errorAlert);
                    }
                }, 500);
            }, 5000);
        }
    </script>
</body>
</html>