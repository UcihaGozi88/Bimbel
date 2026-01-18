<?php
// Database Setup Script
echo "<h2>Database Setup for Bimbel Mahasiswa</h2>";
echo "<pre>";

// Database configuration
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'bimbel_mahasiswa';

// Create connection
$conn = mysqli_connect($host, $username, $password);

// Check connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

echo "✓ Connected to MySQL server\n";

// Create database
$sql = "CREATE DATABASE IF NOT EXISTS $database";
if (mysqli_query($conn, $sql)) {
    echo "✓ Database '$database' created or already exists\n";
} else {
    echo "✗ Error creating database: " . mysqli_error($conn) . "\n";
}

// Select database
mysqli_select_db($conn, $database);

// Create users table
$sql = "CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    nama_lengkap VARCHAR(100) NOT NULL,
    nim_nip VARCHAR(20),
    telepon VARCHAR(15),
    alamat TEXT,
    role ENUM('admin', 'tutor', 'mahasiswa') NOT NULL,
    foto_profil VARCHAR(255) DEFAULT 'default.png',
    status ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";

if (mysqli_query($conn, $sql)) {
    echo "✓ Table 'users' created\n";
} else {
    echo "✗ Error creating table users: " . mysqli_error($conn) . "\n";
}

// Create mata_kuliah table
$sql = "CREATE TABLE IF NOT EXISTS mata_kuliah (
    id INT PRIMARY KEY AUTO_INCREMENT,
    kode_matkul VARCHAR(20) UNIQUE NOT NULL,
    nama_matkul VARCHAR(100) NOT NULL,
    sks INT NOT NULL,
    semester INT NOT NULL,
    kategori ENUM('teori', 'praktikum', 'campuran') DEFAULT 'teori',
    deskripsi TEXT,
    biaya DECIMAL(10,2) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";

if (mysqli_query($conn, $sql)) {
    echo "✓ Table 'mata_kuliah' created\n";
} else {
    echo "✗ Error creating table mata_kuliah: " . mysqli_error($conn) . "\n";
}

// Insert sample mata kuliah data
$sample_courses = [
    ["CS101", "Algoritma dan Pemrograman", 3, 1, "teori", "Pengenalan dasar algoritma dan pemrograman menggunakan bahasa C", 500000],
    ["CS102", "Struktur Data", 3, 2, "teori", "Mempelajari berbagai struktur data seperti array, linked list, stack, queue", 550000],
    ["CS201", "Basis Data", 3, 3, "campuran", "Konsep dasar basis data, SQL, dan normalisasi", 600000],
    ["CS202", "Pemrograman Web", 3, 4, "campuran", "Pemrograman web dengan HTML, CSS, JavaScript, PHP", 650000],
    ["CS301", "Jaringan Komputer", 3, 5, "teori", "Dasar-dasar jaringan komputer dan protokol komunikasi", 700000],
    ["CS302", "Kecerdasan Buatan", 3, 6, "teori", "Pengenalan AI, machine learning, dan neural networks", 750000],
    ["MA101", "Kalkulus 1", 3, 1, "teori", "Dasar-dasar kalkulus diferensial dan integral", 450000],
    ["MA102", "Kalkulus 2", 3, 2, "teori", "Lanjutan kalkulus dan aplikasinya", 500000]
];

foreach ($sample_courses as $course) {
    $kode = $course[0];
    $nama = $course[1];
    $sks = $course[2];
    $semester = $course[3];
    $kategori = $course[4];
    $deskripsi = $course[5];
    $biaya = $course[6];
    
    $sql = "INSERT IGNORE INTO mata_kuliah (kode_matkul, nama_matkul, sks, semester, kategori, deskripsi, biaya) 
            VALUES ('$kode', '$nama', $sks, $semester, '$kategori', '$deskripsi', $biaya)";
    
    if (mysqli_query($conn, $sql)) {
        if (mysqli_affected_rows($conn) > 0) {
            echo "✓ Course '$nama' inserted\n";
        }
    }
}

// Insert default users (password: password123)
$password_hash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'; // password123

$users = [
    ['admin', $password_hash, 'admin@bimbel.com', 'Admin Utama', null, null, null, 'admin'],
    ['tutor1', $password_hash, 'tutor1@bimbel.com', 'Dr. Budi Santoso, M.Kom.', null, '081234567891', null, 'tutor'],
    ['tutor2', $password_hash, 'tutor2@bimbel.com', 'Ir. Sari Dewi, M.T.', null, '081234567892', null, 'tutor'],
    ['mhs1', $password_hash, 'mhs1@email.com', 'Andi Wijaya', '20210001', '081234567893', null, 'mahasiswa'],
    ['mhs2', $password_hash, 'mhs2@email.com', 'Dina Anggraeni', '20210002', '081234567894', null, 'mahasiswa'],
    ['mhs3', $password_hash, 'mhs3@email.com', 'Rizky Pratama', '20210003', '081234567895', null, 'mahasiswa']
];

foreach ($users as $user) {
    $username = $user[0];
    $password = $user[1];
    $email = $user[2];
    $nama_lengkap = $user[3];
    $nim_nip = $user[4];
    $telepon = $user[5];
    $alamat = $user[6];
    $role = $user[7];
    
    $sql = "INSERT IGNORE INTO users (username, password, email, nama_lengkap, nim_nip, telepon, alamat, role) 
            VALUES ('$username', '$password', '$email', '$nama_lengkap', " .
           ($nim_nip ? "'$nim_nip'" : "NULL") . ", " .
           ($telepon ? "'$telepon'" : "NULL") . ", " .
           ($alamat ? "'$alamat'" : "NULL") . ", '$role')";
    
    if (mysqli_query($conn, $sql)) {
        if (mysqli_affected_rows($conn) > 0) {
            echo "✓ User '$username' inserted\n";
        }
    }
}

echo "\n=== Database Setup Complete ===\n";
echo "You can now access the system with:\n";
echo "1. Admin: admin / password123\n";
echo "2. Tutor: tutor1 / password123\n";
echo "3. Student: mhs1 / password123\n";
echo "\nVisit: http://localhost/bimbel_mahasiswa/\n";

mysqli_close($conn);
echo "</pre>";
?>