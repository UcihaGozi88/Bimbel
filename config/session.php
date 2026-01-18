<?php
session_start();

function checkLogin() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: ../login.php');
        exit();
    }
}

function redirectBasedOnRole($role) {
    switch ($role) {
        case 'admin':
            header('Location: ../admin/dashboard.php');
            break;
        case 'tutor':
            header('Location: ../tutor/dashboard.php');
            break;
        case 'mahasiswa':
            header('Location: ../mahasiswa/dashboard.php');
            break;
        default:
            header('Location: ../index.php');
    }
    exit();
}
?>