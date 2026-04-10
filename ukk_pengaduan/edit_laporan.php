<?php
session_start();
require 'functions.php';

$isDemo = isset($_GET['demo']) && $_GET['demo'] === '1';

if (!$isDemo && (!isset($_SESSION['login']) || $_SESSION['role'] != 'admin')) {
    header("Location: index.php"); exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$rows = $isDemo
    ? query("SELECT * FROM aspirasi ORDER BY id_aspirasi ASC LIMIT 1")
    : query("SELECT * FROM aspirasi WHERE id_aspirasi = $id");
$row = $rows[0] ?? null;
$kategori_list = query("SELECT * FROM kategori");

if (isset($_POST['update'])) {
    if (ubah_aspirasi($_POST) > 0) {
        echo "<script>alert('Data berhasil diubah!'); document.location.href = 'admin.php';</script>";
    } else {
        echo "<script>alert('Tidak ada perubahan data.'); document.location.href = 'admin.php';</script>";
    }
}

if (!$row) {
    $row = [
        'id_aspirasi' => $id,
        'lokasi' => '',
        'id_kategori' => '',
        'keterangan' => '',
    ];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Laporan | SuaraLapor</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body { background: #0f172a; color: white; font-family: 'Plus Jakarta Sans'; padding: 50px; }
        .form-card { background: #1e293b; padding: 30px; border-radius: 20px; max-width: 600px; margin: auto; }
        input, select, textarea { 
            width: 100%; padding: 12px; margin: 10px 0; 
            background: #0f172a; border: 1px solid #334155; color: white; border-radius: 10px;
        }
        button { 
            background: linear-gradient(135deg, #8b5cf6 0%, #06b6d4 100%);
            border: none; padding: 15px; width: 100%; color: white; 
            font-weight: 700; border-radius: 10px; cursor: pointer; margin-top: 20px;
        }
        .btn-cancel { display: block; text-align: center; color: #94a3b8; margin-top: 15px; text-decoration: none; font-size: 14px; }
    </style>
</head>
<body>
    <div class="form-card">
        <h2>Update Laporan #<?= $id; ?></h2>
        <?php if ($isDemo) : ?>
            <p style="margin-bottom: 18px; color: #94a3b8; font-size: 14px;">Mode demo aktif. Form ini hanya untuk melihat tampilan, bukan untuk menyimpan perubahan.</p>
        <?php endif; ?>
        <form action="" method="post">
            <input type="hidden" name="id_aspirasi" value="<?= $row['id_aspirasi']; ?>">
            
            <label>Lokasi Kejadian</label>
            <input type="text" name="lokasi" value="<?= htmlspecialchars($row['lokasi']); ?>" <?= $isDemo ? 'readonly' : 'required'; ?>>

            <label>Kategori</label>
            <select name="id_kategori" <?= $isDemo ? 'disabled' : ''; ?>>
                <?php foreach($kategori_list as $k) : ?>
                    <option value="<?= $k['id_kategori']; ?>" <?= ($k['id_kategori'] == $row['id_kategori']) ? 'selected' : ''; ?>>
                        <?= $k['nama_kategori']; ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Isi Laporan</label>
            <textarea name="keterangan" rows="5" <?= $isDemo ? 'readonly' : 'required'; ?>><?= htmlspecialchars($row['keterangan']); ?></textarea>

            <?php if (!$isDemo) : ?>
                <button type="submit" name="update">Simpan Perubahan</button>
            <?php else : ?>
                <div style="padding: 15px; text-align: center; color: #94a3b8; border: 1px dashed #334155; border-radius: 10px; margin-top: 20px;">
                    Tombol simpan dinonaktifkan pada mode demo.
                </div>
            <?php endif; ?>
            <a href="index.php" class="btn-cancel">Batal & Kembali</a>
        </form>
    </div>
</body>
</html>