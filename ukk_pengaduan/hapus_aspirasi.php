<?php
session_start();
require 'functions.php';

if (!isset($_SESSION['login']) || $_SESSION['role'] != 'siswa') {
    header("Location: index.php"); exit;
}

$id = $_GET['id'];
$nis = $_SESSION['id'];

// Hapus hanya jika status masih menunggu dan milik siswa ybs
$query = "DELETE FROM aspirasi WHERE id_aspirasi = $id AND nis = '$nis' AND status = 'Menunggu'";
mysqli_query($conn, $query);

if (mysqli_affected_rows($conn) > 0) {
    echo "<script>alert('Laporan berhasil dibatalkan!'); document.location.href = 'siswa.php';</script>";
} else {
    echo "<script>alert('Gagal menghapus! Laporan mungkin sudah diproses admin.'); document.location.href = 'siswa.php';</script>";
}
?>