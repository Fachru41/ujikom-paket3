<?php
session_start();
require 'functions.php';

if (!isset($_SESSION['login']) || ($_SESSION['role'] ?? '') !== 'siswa') {
    header('Location: login.php');
    exit;
}

$nisn = mysqli_real_escape_string($conn, $_SESSION['id']);
$editItem = null;
$editSuccess = '';

/* ================== UPDATE ================== */
if (isset($_POST['simpan_edit'])) {
    $id = (int)$_POST['id_aspirasi'];
    $kategori = $_POST['kategori'];
    $isi = $_POST['isi_aspirasi'];

    $fotoBaru = $_FILES['foto']['name'];
    $tmp = $_FILES['foto']['tmp_name'];
    $error = $_FILES['foto']['error'];

    // CEK ADA FILE BARU ATAU TIDAK
    if ($error === 0) {

        $ext = strtolower(pathinfo($fotoBaru, PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png'];

        if (!in_array($ext, $allowed)) {
            echo "<script>alert('Format harus jpg/png!');</script>";
        } else {

            // ambil foto lama
            $old = mysqli_query($conn, "SELECT foto FROM aspirasi WHERE id_aspirasi=$id");
            $oldData = mysqli_fetch_assoc($old);

            // hapus foto lama
            if (!empty($oldData['foto']) && file_exists('assets/img/'.$oldData['foto'])) {
                unlink('assets/img/'.$oldData['foto']);
            }

            // upload baru
            $namaBaru = uniqid() . '.' . $ext;
            move_uploaded_file($tmp, 'assets/img/' . $namaBaru);

            $stmt = mysqli_prepare($conn, 
                "UPDATE aspirasi 
                 SET kategori=?, isi_aspirasi=?, foto=? 
                 WHERE id_aspirasi=? AND nisn=? AND status='menunggu'"
            );

            mysqli_stmt_bind_param($stmt, "sssis", $kategori, $isi, $namaBaru, $id, $nisn);
        }

    } else {
        // TANPA GANTI FOTO
        $stmt = mysqli_prepare($conn, 
            "UPDATE aspirasi 
             SET kategori=?, isi_aspirasi=? 
             WHERE id_aspirasi=? AND nisn=? AND status='menunggu'"
        );

        mysqli_stmt_bind_param($stmt, "ssis", $kategori, $isi, $id, $nisn);
    }

    mysqli_stmt_execute($stmt);

    $_SESSION['flash'] = "Berhasil update!";
    header("Location: edit_aspirasi.php");
    exit;
}

/* ================== DELETE ================== */
if (isset($_POST['hapus_laporan'])) {
    $id = (int)$_POST['id_aspirasi'];

    $stmt = mysqli_prepare($conn, 
        "DELETE FROM aspirasi 
         WHERE id_aspirasi=? AND nisn=? AND status='menunggu'"
    );

    mysqli_stmt_bind_param($stmt, "is", $id, $nisn);
    mysqli_stmt_execute($stmt);

    $_SESSION['flash'] = "Berhasil dihapus!";
    header("Location: edit_aspirasi.php");
    exit;
}

/* ================== AMBIL DATA EDIT ================== */
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];

    $result = mysqli_query($conn, 
        "SELECT * FROM aspirasi 
         WHERE id_aspirasi='$id' 
         AND nisn='$nisn' 
         AND status='menunggu'"
    );

    $editItem = mysqli_fetch_assoc($result);
}

/* ================== FLASH ================== */
if (!empty($_SESSION['flash'])) {
    $editSuccess = $_SESSION['flash'];
    unset($_SESSION['flash']);
}

/* ================== DATA ================== */
$riwayat = query("SELECT * FROM aspirasi WHERE nisn='$nisn' ORDER BY tgl_aspirasi DESC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Riwayat Aspirasi</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">

<style>
body { font-family: 'Inter', sans-serif; background: #f8f9fa; }

.sidebar {
    width: 260px;
    height: 100vh;
    position: fixed;
    background: #fff;
    border-right: 1px solid #e9ecef;
    padding: 20px;
}

.brand-logo {
    font-weight: 700;
    font-size: 1.25rem;
    display: flex;
    gap: 10px;
    margin-bottom: 2rem;
}

.nav-pills .nav-link {
    padding: 10px;
    border-radius: 10px;
    color: #64748b;
}

.nav-pills .nav-link.active {
    background: #0f172a;
    color: #fff;
}

.user-profile-box {
    background: #f8fafc;
    padding: 1rem;
    border-radius: 12px;
    margin-top: 50px;
}

.main {
    margin-left: 260px;
    padding: 30px;
}

.card { border-radius: 15px; }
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

        <a href="buat_laporan.php" class="nav-link">
            <i class="bi bi-plus-circle me-2"></i> Buat Laporan
        </a>

        <a href="edit_aspirasi.php" class="nav-link active">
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
<h3 class="mb-4">Riwayat Aspirasi</h3>

<?php if ($editSuccess): ?>
<div class="alert alert-success"><?= $editSuccess ?></div>
<?php endif; ?>

<!-- 🔥 FORM EDIT -->
<?php if ($editItem): ?>
<div class="card p-4 mb-4 border-warning">
    <h5>Edit Laporan</h5>

    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="id_aspirasi" value="<?= $editItem['id_aspirasi']; ?>">

        <div class="mb-3">
            <label>Kategori</label>
            <select name="kategori" class="form-control">
                <option value="fasilitas" <?= $editItem['kategori']=='fasilitas'?'selected':'' ?>>Fasilitas</option>
                <option value="kurikulum" <?= $editItem['kategori']=='kurikulum'?'selected':'' ?>>Kurikulum</option>
                <option value="kebersihan" <?= $editItem['kategori']=='kebersihan'?'selected':'' ?>>Kebersihan</option>
                <option value="keamanan" <?= $editItem['kategori']=='keamanan'?'selected':'' ?>>Keamanan</option>
            </select>
        </div>

        <div class="mb-3">
            <label>Isi</label>
            <textarea name="isi_aspirasi" class="form-control"><?= htmlspecialchars($editItem['isi_aspirasi']); ?></textarea>
            <div class="mb-3">
    <label>Ganti Foto (opsional)</label>
    <input type="file" name="foto" class="form-control">
</div>

<?php if (!empty($editItem['foto'])): ?>
    <img src="assets/img/<?= $editItem['foto']; ?>" width="100" class="mb-2">
<?php endif; ?>
        </div>

        <button name="simpan_edit" class="btn btn-warning">Simpan</button>
        <a href="edit_aspirasi.php" class="btn btn-secondary">Batal</a>
    </form>
</div>
<?php endif; ?>

<!-- TABLE -->
<div class="card p-3">
<table class="table">
<thead>
<tr>
<th>Tanggal</th>
<th>Kategori</th>
<th>Laporan</th>
<th>Foto</th>
<th>Status</th>
<th>Aksi</th>
</tr>
</thead>

<?php foreach ($riwayat as $row): ?>
<tr>
<td><?= $row['tgl_aspirasi']; ?></td>
<td><?= $row['kategori']; ?></td>
<td><?= $row['isi_aspirasi']; ?></td>
<td>
<?php 
$path = "assets/img/" . $row['foto'];

if (!empty($row['foto']) && file_exists($path)): ?>
    
    <img src="<?= $path; ?>" 
         width="60" height="60"
         style="object-fit: cover; border-radius:8px; cursor:pointer;"
         data-bs-toggle="modal"
         data-bs-target="#fotoModal<?= $row['id_aspirasi']; ?>">

    <!-- MODAL -->
    <div class="modal fade" id="fotoModal<?= $row['id_aspirasi']; ?>">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-body text-center">
                    <img src="<?= $path; ?>" class="img-fluid rounded">
                </div>
            </div>
        </div>
    </div>

<?php else: ?>
    <span class="text-muted">Tidak ada</span>
<?php endif; ?>
</td>
<td><?= $row['status']; ?></td>
<td>

<?php if ($row['status']=='menunggu'): ?>
<a href="?edit=<?= $row['id_aspirasi']; ?>" class="btn btn-warning btn-sm">
<i class="bi bi-pencil"></i>
</a>

<form method="post" style="display:inline;">
<input type="hidden" name="id_aspirasi" value="<?= $row['id_aspirasi']; ?>">
<button name="hapus_laporan" class="btn btn-danger btn-sm">
<i class="bi bi-trash"></i>
</button>
</form>

<?php else: ?>
<button class="btn btn-secondary btn-sm" disabled>
<i class="bi bi-lock"></i>
</button>
<?php endif; ?>

</td>
</tr>
<?php endforeach; ?>

</table>
</div>

</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>