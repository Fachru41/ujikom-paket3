<?php
session_start();
require 'functions.php';

if (!isset($_SESSION['login']) || ($_SESSION['role'] ?? '') !== 'siswa') {
    header('Location: login.php');
    exit;
}

$success = '';
$error = '';

if (isset($_POST['kirim'])) {
    $kategori = trim($_POST['kategori'] ?? '');
    $lokasi = trim($_POST['lokasi'] ?? '');
    $isi = trim($_POST['isi_aspirasi'] ?? '');

    if ($kategori === '' || $lokasi === '' || $isi === '') {
        $error = 'Kategori, lokasi kejadian, dan isi laporan wajib diisi.';
    } else {
        $result = tambah_aspirasi_siswa([
            'nisn' => (string)($_SESSION['id'] ?? ''),
            'kategori' => $kategori,
            'lokasi' => $lokasi,
            'isi_aspirasi' => $isi,
            'foto' => $_FILES['foto'] ?? null,
        ]);

        if ($result > 0) {
            $success = 'Laporan berhasil dikirim. Admin akan menindaklanjuti laporan Anda.';
        } elseif (is_string($result) && strpos($result, 'ERROR:') === 0) {
            $error = substr($result, 6);
        } elseif ($result === -1) {
            $error = 'Kategori tidak valid.';
        } else {
            $error = 'Gagal mengirim laporan. Silakan coba lagi.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Buat Laporan | Smart Report</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">

<style>
body {
    font-family: 'Inter', sans-serif;
    background: #f8f9fa;
}

/* SIDEBAR FIX */
.sidebar {
    width: 260px;
    height: 100vh;
    position: fixed;
    background: #fff;
    border-right: 1px solid #e9ecef;
    padding: 20px;
}

/* BRAND */
.brand-logo {
    font-weight: 700;
    font-size: 1.25rem;
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 2rem;
}

/* NAV */
.nav-pills .nav-link {
    padding: 10px;
    border-radius: 10px;
    color: #64748b;
    display: flex;
    align-items: center;
}

.nav-pills .nav-link:hover {
    background: #f1f5f9;
}

.nav-pills .nav-link.active {
    background: #0f172a;
    color: #fff;
}

/* ICON RAPI */
.nav-link i {
    width: 20px;
    text-align: center;
}

/* USER BOX */
.user-profile-box {
    background: #f8fafc;
    padding: 1rem;
    border-radius: 12px;
    margin-top: 50px;
}

/* MAIN */
.main {
    margin-left: 260px;
    padding: 30px;
}

/* CARD */
.card-custom {
    border-radius: 16px;
    border: none;
}

/* BUTTON */
.btn-submit {
    background: #0f172a;
    color: white;
    border-radius: 10px;
}

.btn-submit:hover {
    background: #1e293b;
}
</style>
</head>

<body>

<!-- SIDEBAR -->
<div class="sidebar">
    <div class="brand-logo">
        <div class="bg-dark text-white rounded p-1">
            <i class="bi bi-megaphone-fill"></i>
        </div>
        SmartReport
    </div>

    <div class="nav nav-pills flex-column">
        <a href="siswa.php" class="nav-link">
            <i class="bi bi-grid-1x2-fill me-2"></i> Dashboard
        </a>

        <a href="buat_laporan.php" class="nav-link active">
            <i class="bi bi-plus-circle me-2"></i> Buat Laporan
        </a>

        <a href="edit_aspirasi.php" class="nav-link">
            <i class="bi bi-clock-history me-2"></i> Riwayat
        </a>

        <hr>

        <a href="logout.php" class="nav-link text-danger">
            <i class="bi bi-box-arrow-left me-2"></i> Logout
        </a>
    </div>

    <div class="user-profile-box">
        <small>Login sebagai:</small>
        <h6><?= htmlspecialchars($_SESSION['nama'] ?? 'Siswa'); ?></h6>
    </div>
</div>

<!-- MAIN -->
<div class="main">
    <h3 class="mb-4">Buat Laporan Aspirasi</h3>

    <?php if ($success): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>

    <div class="card card-custom p-4">
        <form method="post" enctype="multipart/form-data">
            <div class="mb-3">
                <label>Kategori</label>
                <select name="kategori" class="form-control" required>
                    <option value="">Pilih</option>
                    <option value="fasilitas">Fasilitas</option>
                    <option value="kurikulum">Kurikulum</option>
                    <option value="kebersihan">Kebersihan</option>
                    <option value="keamanan">Keamanan</option>
                </select>
            </div>

            <div class="mb-3">
                <label>Lokasi</label>
                <input type="text" name="lokasi" class="form-control" required>
            </div>

            <div class="mb-3">
                <label>Foto</label>
                <input type="file" name="foto" class="form-control">
            </div>

            <div class="mb-3">
                <label>Isi Laporan</label>
                <textarea name="isi_aspirasi" class="form-control" rows="4" required></textarea>
            </div>

            <button type="submit" name="kirim" class="btn btn-submit">
                <i class="bi bi-send me-2"></i> Kirim
            </button>
        </form>
    </div>
</div>

</body>
</html>