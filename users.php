<?php
require_once __DIR__ . '/config/auth_check.php';
/** @var mysqli $conn */
wajibAdmin();


// 1. Proses Tambah User Baru
if (isset($_POST['tambah_user'])) {
    $nama     = mysqli_real_escape_string($conn, trim($_POST['nama_lengkap']));
    $username = mysqli_real_escape_string($conn, strtolower(trim($_POST['username'])));
    $password = $_POST['password'];
    $role     = ($_POST['role'] === 'Admin') ? 'Admin' : 'Petugas';

    $cek = mysqli_query($conn, "SELECT id FROM users WHERE username = '$username'");
    if (mysqli_num_rows($cek) > 0) {
        header("Location: users.php?pesan=duplicate");
        exit;
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    mysqli_query($conn, "INSERT INTO users (nama_lengkap, username, password, role) VALUES ('$nama', '$username', '$hash', '$role')");
    header("Location: users.php?pesan=added");
    exit;
}

// 2. Proses Hapus User (Cegah hapus akun diri sendiri)
if (isset($_GET['hapus'])) {
    $id = (int) $_GET['hapus'];
    if ($id === (int) $_SESSION['user_id']) {
        header("Location: users.php?pesan=self_delete");
        exit;
    }
    mysqli_query($conn, "DELETE FROM users WHERE id=$id");
    header("Location: users.php?pesan=deleted");
    exit;
}

$result_users = mysqli_query($conn, "SELECT * FROM users ORDER BY role ASC, id ASC");
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Akun — LensaLog Studio Ops</title>
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/custom.css">
</head>
<body>

<div class="container py-5" style="max-width: 900px;">
    <!-- Top Bar -->
    <div class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom border-secondary-subtle">
        <a href="index.php" class="btn btn-sm btn-outline-light rounded-pill px-3">
            &larr; Kembali ke Dashboard
        </a>
        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-warning text-dark px-3 py-2 rounded-pill fw-bold">Admin</span>
            <span class="text-light fw-semibold"><?= htmlspecialchars($_SESSION['nama']) ?></span>
        </div>
    </div>

    <!-- Alert Notifikasi -->
    <?php if (isset($_GET['pesan'])): ?>
        <?php if ($_GET['pesan'] === 'duplicate'): ?>
            <div class="alert alert-danger alert-dismissible fade show rounded-4 mb-4">
                <strong>Gagal!</strong> Username tersebut sudah digunakan akun lain.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php elseif ($_GET['pesan'] === 'self_delete'): ?>
            <div class="alert alert-warning alert-dismissible fade show rounded-4 mb-4">
                <strong>Tidak Diizinkan!</strong> Anda tidak dapat menghapus akun yang sedang digunakan login.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php elseif ($_GET['pesan'] === 'added'): ?>
            <div class="alert alert-success alert-dismissible fade show rounded-4 mb-4">
                <strong>Berhasil!</strong> Akun petugas/admin baru telah dibuat.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php elseif ($_GET['pesan'] === 'deleted'): ?>
            <div class="alert alert-secondary alert-dismissible fade show rounded-4 mb-4">
                <strong>Dihapus!</strong> Akun pengguna telah dihapus dari sistem.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <!-- Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h1 class="h2 fw-bold mb-0">Manajemen <span class="text-warning">Akun Studio</span></h1>
            <p class="text-secondary mb-0">Kelola hak akses Admin & Petugas piket LensaLog</p>
        </div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambahUser">
            + Tambah Akun Baru
        </button>
    </div>

    <!-- Tabel Daftar User -->
    <div class="studio-card p-4">
        <div class="table-responsive">
            <table class="table table-studio align-middle mb-0">
                <thead>
                    <tr>
                        <th>Nama Lengkap</th>
                        <th>Username</th>
                        <th>Peran (Role)</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($u = mysqli_fetch_assoc($result_users)) : ?>
                        <tr>
                            <td class="fw-semibold">
                                <?= htmlspecialchars($u['nama_lengkap']) ?>
                                <?php if ($u['id'] == $_SESSION['user_id']): ?>
                                    <span class="badge bg-secondary-subtle text-secondary ms-1">Anda</span>
                                <?php endif; ?>
                            </td>
                            <td class="font-monospace text-warning"><?= htmlspecialchars($u['username']) ?></td>
                            <td>
                                <?php if ($u['role'] === 'Admin'): ?>
                                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill px-3 py-2">Admin (Full Akses)</span>
                                <?php else: ?>
                                    <span class="badge bg-info-subtle text-info border border-info-subtle rounded-pill px-3 py-2">Petugas (Operasional)</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <?php if ($u['id'] != $_SESSION['user_id']): ?>
                                    <a href="?hapus=<?= $u['id'] ?>" 
                                       class="btn btn-sm btn-outline-danger"
                                       onclick="return confirm('Hapus akses akun <?= htmlspecialchars($u['username']) ?>?')">
                                        Hapus Akun
                                    </a>
                                <?php else: ?>
                                    <span class="text-secondary small">Aktif</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Tambah Akun -->
<div class="modal fade" id="modalTambahUser" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content studio-card">
            <div class="modal-header border-secondary-subtle">
                <h5 class="modal-title fw-bold">Buat Akun Studio Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Nama Lengkap</label>
                    <input type="text" name="nama_lengkap" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Username</label>
                    <input type="text" name="username" class="form-control font-monospace text-lowercase" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" minlength="4" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Peran (Role)</label>
                    <select name="role" class="form-select">
                        <option value="Petugas">Petugas (Input & Sirkulasi saja)</option>
                        <option value="Admin">Admin (Full Akses + Hapus + Kelola Akun)</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer border-secondary-subtle">
                <button type="submit" name="tambah_user" class="btn btn-primary w-100">Simpan Akun</button>
            </div>
        </form>
    </div>
</div>

<script src="assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
