<?php
require_once __DIR__ . '/config/auth_check.php';
/** @var mysqli $conn */
/** @var bool $isAdmin */


// 1. Proses Tambah Gear Baru + Validasi Kode Ganda
if (isset($_POST['tambah_gear'])) {
    $nama     = mysqli_real_escape_string($conn, trim($_POST['nama_gear']));
    $kategori = mysqli_real_escape_string($conn, $_POST['kategori']);
    $kode     = strtoupper(mysqli_real_escape_string($conn, trim($_POST['kode_aset'])));

    $cek = mysqli_query($conn, "SELECT id FROM gear_items WHERE kode_aset = '$kode'");
    if (mysqli_num_rows($cek) > 0) {
        header("Location: index.php?pesan=duplicate&kode=" . urlencode($kode));
        exit;
    }

    mysqli_query($conn, "INSERT INTO gear_items (nama_gear, kategori, kode_aset) VALUES ('$nama', '$kategori', '$kode')");
    header("Location: index.php?pesan=added");
    exit;
}

// 2. Proses Peminjaman / Pengembalian + Log Riwayat Otomatis
if (isset($_POST['update_status'])) {
    $id          = (int) $_POST['id'];
    $status_baru = mysqli_real_escape_string($conn, $_POST['status']);
    $peminjam    = ($status_baru === 'Tersedia') ? '-' : mysqli_real_escape_string($conn, trim($_POST['peminjam']));
    if ($status_baru !== 'Tersedia' && $peminjam === '') {
        $peminjam = 'Kru Studio';
    }

    $gear_lama = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM gear_items WHERE id=$id"));
    $sekarang  = date('Y-m-d H:i:s');

    if ($status_baru !== 'Tersedia' && $gear_lama['status'] === 'Tersedia') {
        $kode_g = mysqli_real_escape_string($conn, $gear_lama['kode_aset']);
        $nama_g = mysqli_real_escape_string($conn, $gear_lama['nama_gear']);
        mysqli_query($conn, "INSERT INTO riwayat_peminjaman (gear_id, kode_aset, nama_gear, peminjam, waktu_pinjam, keterangan) 
                             VALUES ($id, '$kode_g', '$nama_g', '$peminjam', '$sekarang', '$status_baru')");
    }

    if ($status_baru === 'Tersedia' && $gear_lama['status'] !== 'Tersedia') {
        mysqli_query($conn, "UPDATE riwayat_peminjaman 
                             SET waktu_kembali='$sekarang', keterangan='Dikembalikan' 
                             WHERE gear_id=$id AND waktu_kembali IS NULL 
                             ORDER BY id DESC LIMIT 1");
    }

    mysqli_query($conn, "UPDATE gear_items SET status='$status_baru', peminjam='$peminjam' WHERE id=$id");
    header("Location: index.php?pesan=updated");
    exit;
}

// 3. Proses Hapus Gear (KHUSUS ADMIN)
if (isset($_GET['hapus'])) {
    if (!$isAdmin) {
        header("Location: index.php?pesan=forbidden");
        exit;
    }
    $id = (int) $_GET['hapus'];
    mysqli_query($conn, "DELETE FROM gear_items WHERE id=$id");
    header("Location: index.php?pesan=deleted");
    exit;
}

// 4. Statistik & Data Query
$total_gear = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM gear_items"))['total'];
$tersedia   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM gear_items WHERE status='Tersedia'"))['total'];
$dipinjam   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM gear_items WHERE status='Dipinjam'"))['total'];

$result_gear = mysqli_query($conn, "SELECT * FROM gear_items ORDER BY id DESC");
$result_log  = mysqli_query($conn, "SELECT * FROM riwayat_peminjaman ORDER BY id DESC LIMIT 30");
$modals_html = '';
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LensaLog — Studio Gear & Asset Tracker</title>
    <link rel="shortcut icon" href="assets/images/icon.png" type="image/x-icon">
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/custom.css">
</head>
<body>

<div class="container py-5">
    <!-- Top User Bar -->
    <div class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom border-secondary-subtle">
        <div class="d-flex align-items-center gap-2">
            <span class="badge <?= $isAdmin ? 'bg-warning text-dark' : 'bg-info-subtle text-info border border-info-subtle' ?> px-3 py-2 rounded-pill fw-bold">
                <?= htmlspecialchars($_SESSION['role']) ?>
            </span>
            <span class="text-light fw-semibold"><?= htmlspecialchars($_SESSION['nama']) ?></span>
        </div>
        <div class="d-flex align-items-center gap-2">
            <?php if ($isAdmin): ?>
                <a href="users.php" class="btn btn-sm btn-outline-warning rounded-pill px-3">
                    Kelola Akun
                </a>
            <?php endif; ?>
            <a href="actions/logout.php" class="btn btn-sm btn-outline-danger rounded-pill px-3" onclick="return confirm('Keluar dari sesi sekarang?')">
                Logout
            </a>
        </div>
    </div>

    <!-- Notifikasi Alert Dinamis -->
    <?php if (isset($_GET['pesan'])): ?>
        <?php if ($_GET['pesan'] === 'duplicate'): ?>
            <div class="alert alert-danger alert-dismissible fade show border-danger-subtle rounded-4 mb-4" role="alert">
                <strong>Gagal Registrasi!</strong> Kode aset <span class="font-monospace fw-bold"><?= htmlspecialchars($_GET['kode'] ?? '') ?></span> sudah terdaftar di sistem.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php elseif ($_GET['pesan'] === 'forbidden'): ?>
            <div class="alert alert-danger alert-dismissible fade show border-danger-subtle rounded-4 mb-4" role="alert">
                <strong>Akses Ditolak!</strong> Hanya akun dengan peran <strong>Admin</strong> yang diizinkan mengakses halaman atau menghapus aset.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php elseif ($_GET['pesan'] === 'added'): ?>
            <div class="alert alert-success alert-dismissible fade show border-success-subtle rounded-4 mb-4" role="alert">
                <strong>Berhasil!</strong> Gear baru telah ditambahkan ke inventaris studio.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php elseif ($_GET['pesan'] === 'updated'): ?>
            <div class="alert alert-warning alert-dismissible fade show border-warning-subtle rounded-4 mb-4" role="alert">
                <strong>Status Diperbarui!</strong> Sirkulasi gear berhasil dicatat ke riwayat peminjaman.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php elseif ($_GET['pesan'] === 'deleted'): ?>
            <div class="alert alert-secondary alert-dismissible fade show rounded-4 mb-4" role="alert">
                <strong>Dihapus!</strong> Data aset telah dihapus permanen oleh Admin.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <!-- Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <span class="badge bg-warning text-dark mb-2 px-3 py-2 rounded-pill fw-bold">STUDIO OPS v2.2</span>
            <h1 class="h2 fw-bold mb-0">LensaLog <span class="text-warning">Gear Tracker</span></h1>
            <p class="text-secondary mb-0">Manajemen inventaris & sirkulasi peralatan produksi kreatif</p>
        </div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah">
            + Registrasi Gear Baru
        </button>
    </div>

    <!-- Statistik Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="studio-card stat-card p-4" onclick="filterByStatus('')">
                <div class="text-secondary small fw-semibold text-uppercase">Total Aset Studio</div>
                <div class="display-6 fw-bold mt-1"><?= $total_gear ?> <span class="fs-6 text-secondary fw-normal">Unit</span></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="studio-card stat-card p-4" onclick="filterByStatus('Tersedia')">
                <div class="text-secondary small fw-semibold text-uppercase">Siap Pakai (Tersedia)</div>
                <div class="display-6 fw-bold text-success mt-1"><?= $tersedia ?> <span class="fs-6 text-secondary fw-normal">Unit</span></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="studio-card stat-card p-4" onclick="filterByStatus('Dipinjam')">
                <div class="text-secondary small fw-semibold text-uppercase">Sedang Dipinjam</div>
                <div class="display-6 fw-bold text-warning mt-1"><?= $dipinjam ?> <span class="fs-6 text-secondary fw-normal">Unit</span></div>
            </div>
        </div>
    </div>

    <!-- Navigasi Tab -->
    <ul class="nav nav-pills mb-3 gap-2" id="pills-tab" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="tab-inventaris" data-bs-toggle="pill" data-bs-target="#panel-inventaris" type="button">
                Daftar Inventaris Gear
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="tab-riwayat" data-bs-toggle="pill" data-bs-target="#panel-riwayat" type="button">
                Log Riwayat Sirkulasi
            </button>
        </li>
    </ul>

    <div class="tab-content">
        <!-- PANEL 1: TABEL INVENTARIS -->
        <div class="tab-pane fade show active" id="panel-inventaris">
            <div class="studio-card p-4">
                <div class="row g-2 mb-4">
                    <div class="col-md-6">
                        <input type="text" id="searchInput" class="form-control" placeholder="Cari nama gear, kode aset, atau nama peminjam...">
                    </div>
                    <div class="col-md-3">
                        <select id="filterKategori" class="form-select">
                            <option value="">Semua Kategori</option>
                            <option value="Kamera">Kamera</option>
                            <option value="Lensa">Lensa</option>
                            <option value="Audio">Audio</option>
                            <option value="Lighting">Lighting</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select id="filterStatus" class="form-select">
                            <option value="">Semua Status</option>
                            <option value="Tersedia">Tersedia</option>
                            <option value="Dipinjam">Dipinjam</option>
                            <option value="Maintenance">Maintenance</option>
                        </select>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-studio align-middle mb-0" id="gearTable">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Nama Peralatan</th>
                                <th>Kategori</th>
                                <th>Status</th>
                                <th>Pemegang Saat Ini</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = mysqli_fetch_assoc($result_gear)) : ?>
                                <?php
                                    $badgeClass = match($row['status']) {
                                        'Tersedia'    => 'bg-success-subtle text-success border border-success-subtle',
                                        'Dipinjam'    => 'bg-warning-subtle text-warning border border-warning-subtle',
                                        'Maintenance' => 'bg-danger-subtle text-danger border border-danger-subtle',
                                    };
                                ?>
                                <tr class="gear-row" 
                                    data-kategori="<?= htmlspecialchars($row['kategori']) ?>" 
                                    data-status="<?= htmlspecialchars($row['status']) ?>">
                                    <td class="font-monospace text-warning fw-bold"><?= htmlspecialchars($row['kode_aset']) ?></td>
                                    <td class="fw-semibold"><?= htmlspecialchars($row['nama_gear']) ?></td>
                                    <td><span class="badge bg-secondary-subtle text-light"><?= htmlspecialchars($row['kategori']) ?></span></td>
                                    <td><span class="badge rounded-pill px-3 py-2 <?= $badgeClass ?>"><?= $row['status'] ?></span></td>
                                    <td class="text-secondary"><?= htmlspecialchars($row['peminjam']) ?></td>
                                    <td class="text-end">
                                        <button class="btn btn-sm btn-outline-light <?= $isAdmin ? 'me-1' : '' ?>" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#modalStatus<?= $row['id'] ?>">
                                            Ubah Status
                                        </button>
                                        <?php if ($isAdmin): ?>
                                            <a href="?hapus=<?= $row['id'] ?>" 
                                               class="btn btn-sm btn-outline-danger"
                                               onclick="return confirm('Hapus gear ini secara permanen?')">
                                                Hapus
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php
                                    // Tampung Modal ke variabel agar dicetak di luar tabel
                                    $selTersedia = $row['status'] == 'Tersedia' ? 'selected' : '';
                                    $selDipinjam = $row['status'] == 'Dipinjam' ? 'selected' : '';
                                    $selMaint    = $row['status'] == 'Maintenance' ? 'selected' : '';
                                    $valPeminjam = $row['peminjam'] === '-' ? '' : htmlspecialchars($row['peminjam']);
                                    $namaGear    = htmlspecialchars($row['nama_gear']);

                                    $modals_html .= "
                                    <div class='modal fade' id='modalStatus{$row['id']}' tabindex='-1'>
                                        <div class='modal-dialog modal-dialog-centered'>
                                            <form method='POST' class='modal-content studio-card'>
                                                <div class='modal-header border-secondary-subtle'>
                                                    <h5 class='modal-title fw-bold'>Sirkulasi: {$namaGear}</h5>
                                                    <button type='button' class='btn-close' data-bs-dismiss='modal'></button>
                                                </div>
                                                <div class='modal-body'>
                                                    <input type='hidden' name='id' value='{$row['id']}'>
                                                    <div class='mb-3'>
                                                        <label class='form-label'>Status Baru</label>
                                                        <select name='status' class='form-select'>
                                                            <option value='Tersedia' {$selTersedia}>Tersedia (Dikembalikan)</option>
                                                            <option value='Dipinjam' {$selDipinjam}>Dipinjam</option>
                                                            <option value='Maintenance' {$selMaint}>Maintenance</option>
                                                        </select>
                                                    </div>
                                                    <div class='mb-3'>
                                                        <label class='form-label'>Nama Peminjam / Teknisi</label>
                                                        <input type='text' name='peminjam' class='form-control' 
                                                               value='{$valPeminjam}' 
                                                               placeholder='Kosongkan jika dikembalikan (Tersedia)'>
                                                    </div>
                                                </div>
                                                <div class='modal-footer border-secondary-subtle'>
                                                    <button type='submit' name='update_status' class='btn btn-primary w-100'>Simpan Perubahan</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>";
                                ?>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- PANEL 2: LOG RIWAYAT PEMINJAMAN -->
        <div class="tab-pane fade" id="panel-riwayat">
            <div class="studio-card p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                    <h5 class="fw-bold mb-0">Catatan Aktivitas Keluar-Masuk Gear</h5>
                    <a href="actions/export_excel.php" class="btn btn-sm btn-success rounded-pill px-3 fw-semibold">
                        Export Excel (.xls)
                    </a>
                </div>
                <div class="table-responsive">
                    <table class="table table-studio align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Nama Gear</th>
                                <th>Peminjam / PIC</th>
                                <th>Waktu Keluar</th>
                                <th>Waktu Kembali</th>
                                <th>Status Log</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($result_log) === 0): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-secondary py-4">Belum ada riwayat sirkulasi tercatat.</td>
                                </tr>
                            <?php else: ?>
                                <?php while ($log = mysqli_fetch_assoc($result_log)) : ?>
                                    <tr>
                                        <td class="font-monospace text-warning"><?= htmlspecialchars($log['kode_aset']) ?></td>
                                        <td class="fw-semibold"><?= htmlspecialchars($log['nama_gear']) ?></td>
                                        <td><?= htmlspecialchars($log['peminjam']) ?></td>
                                        <td class="small text-secondary"><?= date('d M Y, H:i', strtotime($log['waktu_pinjam'])) ?></td>
                                        <td class="small text-secondary">
                                            <?= $log['waktu_kembali'] ? date('d M Y, H:i', strtotime($log['waktu_kembali'])) : '<span class="text-warning">Masih di luar</span>' ?>
                                        </td>
                                        <td>
                                            <?php if ($log['keterangan'] === 'Dikembalikan'): ?>
                                                <span class="badge bg-success-subtle text-success rounded-pill px-3">Dikembalikan</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning-subtle text-warning rounded-pill px-3"><?= htmlspecialchars($log['keterangan']) ?></span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Semua Modal Update Status Dicetak di Luar Tabel -->
<?= $modals_html ?>

<!-- Modal Tambah Gear -->
<div class="modal fade" id="modalTambah" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content studio-card">
            <div class="modal-header border-secondary-subtle">
                <h5 class="modal-title fw-bold">Registrasi Gear Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Kode Aset (Unik)</label>
                    <input type="text" name="kode_aset" class="form-control font-monospace text-uppercase" placeholder="Contoh: CAM-002" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Nama Peralatan</label>
                    <input type="text" name="nama_gear" class="form-control" placeholder="Contoh: Canon EOS R6 Mark II" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Kategori</label>
                    <select name="kategori" class="form-select">
                        <option value="Kamera">Kamera</option>
                        <option value="Lensa">Lensa</option>
                        <option value="Audio">Audio</option>
                        <option value="Lighting">Lighting</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer border-secondary-subtle">
                <button type="submit" name="tambah_gear" class="btn btn-primary w-100">Tambahkan ke Inventaris</button>
            </div>
        </form>
    </div>
</div>

<script src="assets/js/bootstrap.bundle.min.js"></script>
<script>
const searchInput = document.getElementById('searchInput');
const filterKategori = document.getElementById('filterKategori');
const filterStatus = document.getElementById('filterStatus');
const rows = document.querySelectorAll('.gear-row');

function filterTable() {
    const keyword = searchInput.value.toLowerCase();
    const kategori = filterKategori.value;
    const status = filterStatus.value;

    rows.forEach(row => {
        const text = row.innerText.toLowerCase();
        const rowKat = row.getAttribute('data-kategori');
        const rowStat = row.getAttribute('data-status');

        const matchKeyword = text.includes(keyword);
        const matchKategori = kategori === '' || rowKat === kategori;
        const matchStatus = status === '' || rowStat === status;

        row.style.display = (matchKeyword && matchKategori && matchStatus) ? '' : 'none';
    });
}

function filterByStatus(status) {
    filterStatus.value = status;
    filterTable();
    document.getElementById('tab-inventaris').click();
}

searchInput.addEventListener('input', filterTable);
filterKategori.addEventListener('change', filterTable);
filterStatus.addEventListener('change', filterTable);
</script>
</body>
</html>
