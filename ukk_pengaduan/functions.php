<?php
/**
 * Utility fungsi dasar aplikasi UKK Pengaduan Sekolah.
 */

// Konfigurasi Koneksi
$user = "root";
$pass = "";
$db   = "db_pengaduan_sekolah";

mysqli_report(MYSQLI_REPORT_OFF);

$connectionTargets = [
   
    ['host' => '127.0.0.1', 'port' => 3306],
    ['host' => 'localhost', 'port' => 3306],
   
];

$conn = null;
$connectionErrors = [];

foreach ($connectionTargets as $target) {
    $conn = @mysqli_connect($target['host'], $user, $pass, $db, $target['port']);

    if ($conn) {
        mysqli_set_charset($conn, 'utf8mb4');
        break;
    }

    $connectionErrors[] = $target['host'] . ':' . $target['port'] . ' - ' . mysqli_connect_error();
}

if (!$conn) {
    die("Koneksi database gagal. Pastikan MySQL/Laragon aktif dan database '$db' tersedia.<br>" . implode('<br>', $connectionErrors));
}

/**
 * Fungsi untuk mengambil data (Read)
 */
function query($query)
{
    global $conn;
    $result = mysqli_query($conn, $query);
    $rows = [];
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $rows[] = $row;
        }
    }
    return $rows;
}

/**
 * Fungsi Update Aspirasi oleh Siswa (Hanya jika status masih menunggu)
 */
function ubah_aspirasi_siswa($data)
{
    global $conn;

    $id = (int)$data['id_aspirasi'];
    $kategori = mysqli_real_escape_string($conn, $data['kategori']);
    $isi_aspirasi = mysqli_real_escape_string($conn, $data['isi_aspirasi']);

    // Query disesuaikan dengan struktur tabel: kategori & isi_aspirasi
    $sql = "UPDATE aspirasi 
            SET kategori = '$kategori', 
                isi_aspirasi = '$isi_aspirasi' 
            WHERE id_aspirasi = $id AND status = 'menunggu'";

    mysqli_query($conn, $sql);
    return mysqli_affected_rows($conn);
}

/**
 * Fungsi Update Aspirasi Umum (Admin/Petugas)
 */
function ubah_aspirasi($data)
{
    global $conn;

    $id = (int)$data['id_aspirasi'];
    $kategori = mysqli_real_escape_string($conn, $data['kategori']);
    $isi_aspirasi = mysqli_real_escape_string($conn, $data['isi_aspirasi']);
    $status = mysqli_real_escape_string($conn, $data['status']);

    $sql = "UPDATE aspirasi 
            SET kategori = '$kategori', 
                isi_aspirasi = '$isi_aspirasi',
                status = '$status'
            WHERE id_aspirasi = $id";

    mysqli_query($conn, $sql);
    return mysqli_affected_rows($conn);
}

/**
 * Fungsi Hapus Aspirasi
 */
function hapus_aspirasi($id)
{
    global $conn;
    $id = (int)$id;
    mysqli_query($conn, "DELETE FROM aspirasi WHERE id_aspirasi = $id");
    return mysqli_affected_rows($conn);
}

/**
 * Fungsi Tambah Laporan/Aspirasi oleh Siswa
 */
function tambah_aspirasi_siswa($data)
{
    global $conn;

    $nisn = mysqli_real_escape_string($conn, $data['nisn']);
    $kategori = mysqli_real_escape_string($conn, $data['kategori']);
    $lokasi = mysqli_real_escape_string($conn, trim((string)($data['lokasi'] ?? '')));
    $isi = mysqli_real_escape_string($conn, $data['isi_aspirasi']);
    $tgl = date('Y-m-d');

    $allowedKategori = ['fasilitas', 'kurikulum', 'kebersihan', 'keamanan', 'lainnya'];
    if (!in_array($kategori, $allowedKategori, true)) {
        return -1;
    }

    $fotoSqlValue = "NULL";

    if (isset($data['foto']) && is_array($data['foto']) && ($data['foto']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $upload = upload_foto_laporan($data['foto']);
        if (strpos($upload, 'ERROR:') === 0) {
            return $upload;
        }

        $fotoSqlValue = "'" . mysqli_real_escape_string($conn, $upload) . "'";
    }

    $hasLokasiColumn = false;
    $checkColumn = mysqli_query($conn, "SHOW COLUMNS FROM aspirasi LIKE 'lokasi'");
    if ($checkColumn) {
        $hasLokasiColumn = mysqli_num_rows($checkColumn) > 0;
        mysqli_free_result($checkColumn);
    }

    if ($hasLokasiColumn) {
        $sql = "INSERT INTO aspirasi (tgl_aspirasi, nisn, kategori, lokasi, isi_aspirasi, foto, status)
                VALUES ('$tgl', '$nisn', '$kategori', '$lokasi', '$isi', $fotoSqlValue, 'menunggu')";
    } else {
        $sql = "INSERT INTO aspirasi (tgl_aspirasi, nisn, kategori, isi_aspirasi, foto, status)
                VALUES ('$tgl', '$nisn', '$kategori', '$isi', $fotoSqlValue, 'menunggu')";
    }

    mysqli_query($conn, $sql);
    return mysqli_affected_rows($conn);
}

/**
 * Upload foto laporan siswa (opsional)
 */
function upload_foto_laporan($file)
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return 'ERROR:Gagal upload foto.';
    }

    $maxSize = 2 * 1024 * 1024; // 2MB
    if (($file['size'] ?? 0) > $maxSize) {
        return 'ERROR:Ukuran foto maksimal 2MB.';
    }

    $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
    $originalName = $file['name'] ?? '';
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

    if (!in_array($ext, $allowedExt, true)) {
        return 'ERROR:Format foto harus JPG, JPEG, PNG, atau WEBP.';
    }

    $uploadDir = __DIR__ . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR;
    if (!is_dir($uploadDir)) {
        return 'ERROR:Folder upload tidak ditemukan.';
    }

    $newName = uniqid('laporan_', true) . '.' . $ext;
    $targetPath = $uploadDir . $newName;

    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        return 'ERROR:Foto gagal disimpan.';
    }

    return $newName;
}