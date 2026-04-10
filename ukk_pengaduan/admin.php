<?php
session_start();
require 'functions.php';

// --- LOGIKA KEAMANAN & AUTH ---
if (!isset($_SESSION['login']) || !in_array($_SESSION['role'] ?? '', ['admin', 'petugas'], true)) {
    header('Location: login.php');
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// --- LOGIKA PROSES TANGGAPAN ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kirim_tanggapan'])) {
    $redirectUrl = 'admin.php';
    if (!empty($_SERVER['QUERY_STRING'])) {
        $redirectUrl .= '?' . $_SERVER['QUERY_STRING'];
    }

    $csrf = (string)($_POST['csrf_token'] ?? '');
    $idAspirasi = (int)($_POST['id_aspirasi'] ?? 0);
    $isiTanggapan = trim((string)($_POST['tanggapan'] ?? ''));
    $statusBaru = strtolower(trim((string)($_POST['status'] ?? '')));
    $allowedStatus = ['proses', 'ditolak', 'selesai'];

    if (!hash_equals($_SESSION['csrf_token'], $csrf)) {
        $_SESSION['flash_error'] = 'Token keamanan tidak valid.';
        header('Location: ' . $redirectUrl);
        exit;
    }

    if ($idAspirasi <= 0 || $isiTanggapan === '' || !in_array($statusBaru, $allowedStatus, true)) {
        $_SESSION['flash_error'] = 'Data tidak lengkap atau status tidak valid.';
        header('Location: ' . $redirectUrl);
        exit;
    }

    $insertSql = "INSERT INTO tanggapan (id_aspirasi, tgl_tanggapan, tanggapan, id_petugas) VALUES (?, ?, ?, ?)";
    $insertStmt = mysqli_prepare($conn, $insertSql);
    $tgl = date('Y-m-d');
    $idPetugas = (int)$_SESSION['id'];
    mysqli_stmt_bind_param($insertStmt, 'issi', $idAspirasi, $tgl, $isiTanggapan, $idPetugas);
    $insertOk = mysqli_stmt_execute($insertStmt);
    mysqli_stmt_close($insertStmt);

    if ($insertOk) {
        $updateStmt = mysqli_prepare($conn, 'UPDATE aspirasi SET status = ? WHERE id_aspirasi = ?');
        mysqli_stmt_bind_param($updateStmt, 'si', $statusBaru, $idAspirasi);
        mysqli_stmt_execute($updateStmt);
        mysqli_stmt_close($updateStmt);
        $_SESSION['flash_success'] = 'Tanggapan berhasil dikirim!';
    }
    header('Location: ' . $redirectUrl);
    exit;
}

$flashSuccess = $_SESSION['flash_success'] ?? '';
$flashError = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

// --- LOGIKA FILTER & DATA ---
$filterTanggal = trim($_GET['tanggal'] ?? '');
$filterKategori = trim($_GET['kategori'] ?? '');
$kategoriOptions = ['fasilitas', 'kurikulum', 'kebersihan', 'keamanan', 'lainnya'];

$where = [];
$params = [];
$types = '';

if ($filterTanggal !== '') { $where[] = 'a.tgl_aspirasi = ?'; $types .= 's'; $params[] = $filterTanggal; }
if ($filterKategori !== '') { $where[] = 'a.kategori = ?'; $types .= 's'; $params[] = $filterKategori; }

$sql = "SELECT a.*, s.nama, s.kelas, 
        COALESCE(h.jumlah_tanggapan, 0) AS jumlah_tanggapan
        FROM aspirasi a 
        INNER JOIN siswa s ON s.nisn = a.nisn
        LEFT JOIN (SELECT id_aspirasi, COUNT(*) AS jumlah_tanggapan FROM tanggapan GROUP BY id_aspirasi) h ON h.id_aspirasi = a.id_aspirasi";

if (!empty($where)) { $sql .= ' WHERE ' . implode(' AND ', $where); }
$sql .= ' ORDER BY a.tgl_aspirasi DESC';

$laporan = [];
$stmt = mysqli_prepare($conn, $sql);
if ($types !== '') { mysqli_stmt_bind_param($stmt, $types, ...$params); }
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
while($row = mysqli_fetch_assoc($res)) { $laporan[] = $row; }

// Statistik Baru
$totalAspirasi = count($laporan);
$totalSelesai = count(array_filter($laporan, fn($i) => $i['status'] == 'selesai'));
$totalProses = count(array_filter($laporan, fn($i) => $i['status'] == 'proses'));
$totalDitolak = count(array_filter($laporan, fn($i) => $i['status'] == 'ditolak'));
$persenSelesai = $totalAspirasi > 0 ? round(($totalSelesai / $totalAspirasi) * 100, 1) : 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Aspirasi Siswa</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f8f9fa; }
        .sidebar { background: linear-gradient(180deg, #0d6efd 0%, #0056b3 100%); min-height: 100vh; color: white; }
        .sidebar .nav-link { color: rgba(255,255,255,0.8); margin: 5px 15px; border-radius: 8px; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background: rgba(255,255,255,0.2); color: white; }
        .card { border: none; border-radius: 15px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
        .stat-icon { width: 45px; height: 45px; border-radius: 10px; display: flex; align-items: center; justify-content: center; }
        .status-badge { font-size: 0.75rem; padding: 0.5em 1em; border-radius: 50px; font-weight: 600; }
    </style>
</head>
<body>

<div class="container-fluid">
    <div class="row">
        <nav class="col-md-3 col-lg-2 d-md-block sidebar collapse p-0 shadow">
            <div class="p-4 border-bottom border-white border-opacity-10 text-center">
                <h5 class="fw-bold mb-0"><i class="fas fa-comments me-2"></i>UKK PENGADUAN</h5>
            </div>
            <div class="nav flex-column mt-3">
                <a href="admin.php" class="nav-link active"><i class="fas fa-home me-2"></i> Dashboard</a>
                <a href="print.php" class="nav-link"><i class="fas fa-print me-2"></i> Cetak Laporan</a>
                <div class="mt-4 px-4 small text-white-50 uppercase">User Aktif</div>
                <div class="px-4 fw-bold mb-4"><?= htmlspecialchars($_SESSION['nama'] ?? 'Admin'); ?></div>
                <a href="logout.php" class="nav-link text-warning mt-5"><i class="fas fa-sign-out-alt me-2"></i> Keluar</a>
            </div>
        </nav>

        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="fw-bold m-0">Dashboard Aspirasi</h2>
                <span class="text-muted small"><?= date('l, d F Y') ?></span>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-md-2">
                    <div class="card p-3">
                        <div class="d-flex align-items-center">
                            <div class="stat-icon bg-primary text-white"><i class="fas fa-list"></i></div>
                            <div class="ms-2">
                                <div class="text-muted small">Total</div>
                                <h5 class="fw-bold mb-0"><?= $totalAspirasi ?></h5>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="card p-3">
                        <div class="d-flex align-items-center">
                            <div class="stat-icon bg-success text-white"><i class="fas fa-check"></i></div>
                            <div class="ms-2">
                                <div class="text-muted small">Tuntas</div>
                                <h5 class="fw-bold mb-0"><?= $totalSelesai ?></h5>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="card p-3">
                        <div class="d-flex align-items-center">
                            <div class="stat-icon bg-warning text-dark"><i class="fas fa-spinner"></i></div>
                            <div class="ms-2">
                                <div class="text-muted small">Proses</div>
                                <h5 class="fw-bold mb-0"><?= $totalProses ?></h5>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="card p-3">
                        <div class="d-flex align-items-center">
                            <div class="stat-icon bg-danger text-white"><i class="fas fa-times"></i></div>
                            <div class="ms-2">
                                <div class="text-muted small">Tolak</div>
                                <h5 class="fw-bold mb-0"><?= $totalDitolak ?></h5>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card p-3">
                        <div class="d-flex align-items-center">
                            <div class="stat-icon bg-info text-white"><i class="fas fa-percentage"></i></div>
                            <div class="ms-3">
                                <div class="text-muted small">Penyelesaian</div>
                                <h4 class="fw-bold mb-0"><?= $persenSelesai ?>%</h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-4 shadow-sm">
                <div class="card-body">
                    <form class="row g-3 align-items-end" method="get">
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">Tanggal</label>
                            <input type="date" name="tanggal" class="form-control" value="<?= $filterTanggal ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">Kategori</label>
                            <select name="kategori" class="form-select">
                                <option value="">Semua Kategori</option>
                                <?php foreach($kategoriOptions as $k): ?>
                                    <option value="<?= $k ?>" <?= $filterKategori == $k ? 'selected' : '' ?>><?= ucfirst($k) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 d-flex gap-2">
                            <button type="submit" class="btn btn-primary flex-grow-1">Terapkan Filter</button>
                            <a href="admin.php" class="btn btn-outline-secondary px-4">Reset</a>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card shadow-sm border-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">Siswa</th>
                                <th>Laporan</th>
                                <th>Status</th>
                                <th>Foto</th>
                                <th class="text-center">Tanggapan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($laporan as $row): ?>
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-bold"><?= htmlspecialchars($row['nama']) ?></div>
                                    <div class="text-primary small"><?= date('d/m/Y', strtotime($row['tgl_aspirasi'])) ?></div>
                                </td>
                                <td>
                                    <div class="text-truncate" style="max-width: 200px;"><?= nl2br(htmlspecialchars($row['isi_aspirasi'])) ?></div>
                                    <span class="badge bg-light text-dark border mt-1 fw-normal"><?= ucfirst($row['kategori']) ?></span>
                                </td>
                                <td>
                                    <?php 
                                        $cls = 'bg-danger';
                                        if($row['status'] == 'proses') $cls = 'bg-warning text-dark';
                                        if($row['status'] == 'selesai') $cls = 'bg-success';
                                    ?>
                                    <span class="badge <?= $cls ?> status-badge"><?= strtoupper($row['status']) ?></span>
                                </td>
                                <td>
                                    <?php if($row['foto']): ?>
                                        <a href="assets/img/<?= $row['foto'] ?>" target="_blank" class="btn btn-sm btn-outline-primary"><i class="fas fa-image"></i></a>
                                    <?php else: ?> - <?php endif; ?>
                                </td>
                                <td class="pe-4">
                                    <?php if($row['jumlah_tanggapan'] > 0): ?>
                                        <div class="text-center text-success fw-bold small"><i class="fas fa-check-double"></i> Terkirim</div>
                                    <?php else: ?>
                                        <form method="post" class="bg-light p-2 rounded shadow-sm border">
                                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                            <input type="hidden" name="id_aspirasi" value="<?= $row['id_aspirasi'] ?>">
                                            <textarea name="tanggapan" class="form-control form-control-sm mb-2" placeholder="Balasan..." required></textarea>
                                            <div class="input-group input-group-sm">
                                                <select name="status" class="form-select">
                                                    <option value="proses">Proses</option>
                                                    <option value="selesai">Selesai</option>
                                                    <option value="ditolak">Tolak</option>
                                                </select>
                                                <button class="btn btn-primary" type="submit" name="kirim_tanggapan">Kirim</button>
                                            </div>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if(empty($laporan)): ?>
                                <tr><td colspan="5" class="text-center py-4 text-muted">Tidak ada data ditemukan.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>