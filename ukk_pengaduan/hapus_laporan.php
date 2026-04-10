<?php
session_start();
require 'functions.php';

// Proteksi admin
if (!isset($_SESSION['login']) || $_SESSION['role'] != 'admin') {
    header("Location: index.php");
    exit;
}

$id = $_GET['id'];

// Fungsi hapus (Pastikan kamu sudah buat fungsi hapus di functions.php)
if (hapus_aspirasi($id) > 0) {
    echo "<script>
            alert('Laporan berhasil dihapus!');
            document.location.href = 'admin.php';
          </script>";
} else {
    echo "<script>
            alert('Gagal menghapus data!');
            document.location.href = 'admin.php';
          </script>";
}
?>