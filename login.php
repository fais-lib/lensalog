<?php
session_start();
require_once __DIR__ . '/config/koneksi.php';
/** @var mysqli $conn */

// Auto-buat akun default jika tabel users masih kosong (Password: 123456)
$cek_user = mysqli_query($conn, "SELECT COUNT(*) as total FROM users");
if (mysqli_fetch_assoc($cek_user)['total'] == 0) {
    $pass_default = password_hash('123456', PASSWORD_DEFAULT);
    mysqli_query($conn, "INSERT INTO users (nama_lengkap, username, password, role) VALUES 
        ('Kepala Studio', 'admin', '$pass_default', 'Admin'),
        ('Kru Piket', 'petugas', '$pass_default', 'Petugas')");
}

$error = '';
$username_input = '';

if (isset($_POST['login'])) {
    $username_input = trim($_POST['username']);
    $username = mysqli_real_escape_string($conn, $username_input);
    $password = $_POST['password'];

    $result = mysqli_query($conn, "SELECT * FROM users WHERE username = '$username' LIMIT 1");
    if ($user = mysqli_fetch_assoc($result)) {
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['nama']      = $user['nama_lengkap'];
            $_SESSION['username']  = $user['username'];
            $_SESSION['role']      = $user['role'];

            header("Location: index.php");
            exit;
        }
    }
    $error = "Username atau password salah!";
}
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — LensaLog Studio Ops</title>
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/custom.css">
</head>
<body class="d-flex align-items-center justify-content-center py-5">

<div class="container" style="max-width: 420px;">
    <div class="studio-card p-4 p-md-5">
        <div class="text-center mb-4">
            <span class="badge bg-warning text-dark mb-2 px-3 py-2 rounded-pill fw-bold">STUDIO ACCESS</span>
            <h1 class="h3 fw-bold mb-1">LensaLog <span class="text-warning">Login</span></h1>
            <p class="text-secondary small">Masuk sebagai Admin atau Petugas Studio</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger border-danger-subtle rounded-3 py-2 small text-center">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="mb-3">
                <label class="form-label small text-secondary">Username</label>
                <input type="text" name="username" class="form-control" 
                       value="<?= htmlspecialchars($username_input) ?>" 
                       required <?= $username_input === '' ? 'autofocus' : '' ?>>
            </div>
            
            <div class="mb-4">
                <label class="form-label small text-secondary">Password</label>
                <div class="input-group">
                    <input type="password" name="password" id="passwordInput" class="form-control border-end-0" 
                           required <?= $username_input !== '' ? 'autofocus' : '' ?>>
                    <button class="btn btn-outline-secondary border-start-0" type="button" id="togglePassword" 
                            style="background-color: rgba(15, 23, 42, 0.85); border-color: rgba(255, 255, 255, 0.12); border-radius: 0 12px 12px 0;">
                        <!-- Ikon Mata SVG (Bawaan bersih tanpa library tambahan) -->
                        <svg id="eyeIcon" xmlns="http://w3.org" width="18" height="18" fill="currentColor" viewBox="0 0 16 16">
                            <path d="M16 8s-3-5.5-8-5.5S0 8 0 8s3 5.5 8 5.5S16 8 16 8M1.173 8a13 13 0 0 1 1.66-2.043C4.12 4.668 5.88 3.5 8 3.5s3.879 1.168 5.168 2.457A13 13 0 0 1 14.828 8q-.086.13-.195.288c-.335.48-.83 1.12-1.465 1.755C11.879 11.332 10.119 12.5 8 12.5s-3.879-1.168-5.168-2.457A13 13 0 0 1 1.172 8z"/>
                            <path d="M8 5.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5M4.5 8a3.5 3.5 0 1 1 7 0 3.5 3.5 0 0 1-7 0"/>
                        </svg>
                    </button>
                </div>
            </div>

            <button type="submit" name="login" class="btn btn-primary w-100 py-2">Masuk ke Dashboard</button>
        </form>
    </div>
</div>

<script>
const togglePassword = document.getElementById('togglePassword');
const passwordInput  = document.getElementById('passwordInput');
const eyeIcon        = document.getElementById('eyeIcon');

const eyeOpenSVG = `
    <path d="M16 8s-3-5.5-8-5.5S0 8 0 8s3 5.5 8 5.5S16 8 16 8M1.173 8a13 13 0 0 1 1.66-2.043C4.12 4.668 5.88 3.5 8 3.5s3.879 1.168 5.168 2.457A13 13 0 0 1 14.828 8q-.086.13-.195.288c-.335.48-.83 1.12-1.465 1.755C11.879 11.332 10.119 12.5 8 12.5s-3.879-1.168-5.168-2.457A13 13 0 0 1 1.172 8z"/>
    <path d="M8 5.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5M4.5 8a3.5 3.5 0 1 1 7 0 3.5 3.5 0 0 1-7 0"/>
`;

const eyeSlashSVG = `
    <path d="M13.359 11.238C15.06 9.72 16 8 16 8s-3-5.5-8-5.5a7 7 0 0 0-2.79.588l.77.771A6 6 0 0 1 8 3.5c2.12 0 3.879 1.168 5.168 2.457A13 13 0 0 1 14.828 8q-.086.13-.195.288c-.335.48-.83 1.12-1.465 1.755q-.247.248-.517.486z"/>
    <path d="M11.297 9.176a3.5 3.5 0 0 0-4.474-4.474l.823.823a2.5 2.5 0 0 1 2.829 2.829zm-2.943 1.299.822.822a3.5 3.5 0 0 1-4.474-4.474l.823.823a2.5 2.5 0 0 0 2.829 2.829"/>
    <path d="M3.35 5.47q-.27.24-.518.487A13 13 0 0 0 1.172 8l.195.288c.335.48.83 1.12 1.465 1.755C4.121 11.332 5.881 12.5 8 12.5c.716 0 1.39-.133 2.02-.36l.77.772A7 7 0 0 1 8 13.5C3 13.5 0 8 0 8s.939-1.721 2.641-3.238l.708.709zm10.296 8.884-12-12 .708-.708 12 12z"/>
`;

togglePassword.addEventListener('click', function () {
    const isHidden = passwordInput.getAttribute('type') === 'password';
    passwordInput.setAttribute('type', isHidden ? 'text' : 'password');
    eyeIcon.innerHTML = isHidden ? eyeSlashSVG : eyeOpenSVG;
});
</script>

</body>
</html>
