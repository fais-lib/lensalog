<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/koneksi.php';
date_default_timezone_set('Asia/Jakarta');

// Pastikan user sudah login
if (!isset($_SESSION['user_id'])) {
    // Deteksi apakah file dipanggil dari subfolder (seperti /actions) atau dari root
    $isSubfolder = (strpos(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/actions') !== false);
    $loginPath   = $isSubfolder ? '../login.php' : 'login.php';
    header("Location: $loginPath");
    exit;
}

$isAdmin = ($_SESSION['role'] === 'Admin');

// Fungsi pembantu khusus halaman yang wajib Admin
function wajibAdmin() {
    global $isAdmin;
    if (!$isAdmin) {
        header("Location: index.php?pesan=forbidden");
        exit;
    }
}
?>
