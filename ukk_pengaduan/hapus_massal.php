<?php
session_start();
require 'functions.php';

// 1. KEAMANAN: Cek apakah yang akses beneran admin
if (!isset($_SESSION['login']) || $_SESSION['role'] != 'admin') {
    header("Location: index.php");
    exit;
}

// 2. CEK DATA: Apakah ada ID yang dikirim dari checkbox?
if (isset($_POST['delete_bulk']) && isset($_POST['id_pilih'])) {
    
    $ids = $_POST['id_pilih']; // Ini isinya array ID aspirasi
    
    // Kita ubah array ID jadi string yang dipisahkan koma (misal: 1, 4, 7)
    // Gunakan array_map + intval biar aman dari SQL Injection
    $id_list = implode(',', array_map('intval', $ids));

    // 3. EKSEKUSI HAPUS
    // Kita pakai operator "IN" untuk hapus banyak ID sekaligus
    $query = "DELETE FROM aspirasi WHERE id_aspirasi IN ($id_list)";
    
    if (mysqli_query($conn, $query)) {
        echo "
            <script>
                alert('Data berhasil dihapus massal!');
                document.location.href = 'admin.php';
            </script>
        ";
    } else {
        echo "
            <script>
                alert('Gagal menghapus data: " . mysqli_error($conn) . "');
                document.location.href = 'admin.php';
            </script>
        ";
    }
} else {
    // Kalau user klik tombol hapus tapi nggak nyentang apapun
    echo "
        <script>
            alert('Pilih minimal satu data untuk dihapus!');
            document.location.href = 'admin.php';
        </script>
    ";
}
?>