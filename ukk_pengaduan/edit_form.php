<?php
session_start();
require 'functions.php';

if (!isset($_SESSION['login'])) {
    header('Location: login.php');
    exit;
}

$id = (int)$_GET['id'];

// Ambil data
$data = mysqli_query($conn, "SELECT * FROM aspirasi WHERE id_aspirasi='$id'");
$item = mysqli_fetch_assoc($data);

// Jika tidak ada data
if (!$item) {
    echo "Data tidak ditemukan!";
    exit;
}

// PROSES UPDATE
if (isset($_POST['update'])) {
    $kategori = $_POST['kategori'];
    $isi = $_POST['isi_aspirasi'];
    $status = $_POST['status'];

    $stmt = mysqli_prepare($conn,
        "UPDATE aspirasi SET kategori=?, isi_aspirasi=?, status=? WHERE id_aspirasi=?"
    );

    mysqli_stmt_bind_param($stmt, "sssi", $kategori, $isi, $status, $id);
    mysqli_stmt_execute($stmt);

    echo "<script>
        alert('Data berhasil diupdate!');
        window.location='edit_aspirasi.php';
    </script>";
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Edit Aspirasi</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">

<style>
body { background: #f8f9fa; font-family: 'Inter', sans-serif; }
.container { max-width: 600px; margin-top: 50px; }
.card { border-radius: 15px; }
</style>
</head>

<body>

<div class="container">
<div class="card p-4">

<h4 class="mb-3">Edit Aspirasi</h4>

<form method="post">

<div class="mb-3">
<label>Kategori</label>
<select name="kategori" class="form-control">
    <option value="fasilitas" <?= $item['kategori']=='fasilitas'?'selected':'' ?>>Fasilitas</option>
    <option value="kurikulum" <?= $item['kategori']=='kurikulum'?'selected':'' ?>>Kurikulum</option>
    <option value="kebersihan" <?= $item['kategori']=='kebersihan'?'selected':'' ?>>Kebersihan</option>
    <option value="keamanan" <?= $item['kategori']=='keamanan'?'selected':'' ?>>Keamanan</option>
</select>
</div>

<div class="mb-3">
<label>Isi Aspirasi</label>
<textarea name="isi_aspirasi" class="form-control" rows="4"><?= htmlspecialchars($item['isi_aspirasi']); ?></textarea>
</div>

<div class="mb-3">
<label>Status</label>
<select name="status" class="form-control">
    <option value="menunggu" <?= $item['status']=='menunggu'?'selected':'' ?>>Menunggu</option>
    <option value="diproses" <?= $item['status']=='diproses'?'selected':'' ?>>Diproses</option>
    <option value="selesai" <?= $item['status']=='selesai'?'selected':'' ?>>Selesai</option>
</select>
</div>

<button name="update" class="btn btn-success">Update</button>
<a href="edit_aspirasi.php" class="btn btn-secondary">Kembali</a>

</form>

</div>
</div>

</body>
</html>