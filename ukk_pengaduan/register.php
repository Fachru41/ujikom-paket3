<?php
session_start();
require 'functions.php';

if (isset($_SESSION['login'])) {
    header('Location: index.php');
    exit;
}

$error = '';
$success = '';

if (isset($_POST['register'])) {
    $nisn = trim($_POST['nisn'] ?? '');
    $nama = trim($_POST['nama'] ?? '');
    $kelas = trim($_POST['kelas'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';

    if ($nisn === '' || $nama === '' || $kelas === '' || $username === '' || $password === '') {
        $error = 'Semua field wajib diisi.';
    } elseif (strlen($nisn) !== 10 || !is_numeric($nisn)) {
        $error = 'NISN harus tepat 10 digit angka.';
    } elseif (strlen($username) < 5) {
        $error = 'Username minimal 5 karakter.';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } elseif ($password !== $password_confirm) {
        $error = 'Password dan konfirmasi password tidak cocok.';
    } else {
        $stmt = mysqli_prepare($conn, "SELECT nisn FROM siswa WHERE nisn = ? OR username = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, 'ss', $nisn, $username);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $existing = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        if ($existing) {
            $error = 'NISN atau username sudah terdaftar.';
        } else {
            $telp = ''; 
            $stmt = mysqli_prepare($conn, "INSERT INTO siswa (nisn, nama, kelas, username, password, telp) VALUES (?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, 'ssssss', $nisn, $nama, $kelas, $username, $password, $telp);
            
            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                $success = 'Registrasi berhasil! Silakan login dengan akun Anda.';
            } else {
                mysqli_stmt_close($stmt);
                $error = 'Terjadi kesalahan saat registrasi. Coba lagi nanti.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar | UKK Pengaduan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8fafc;
            min-height: 100vh;
            display: flex;
            align-items: center;
            padding: 40px 0;
        }
        .register-card {
            border: none;
            border-radius: 1.25rem;
            box-shadow: 0 10px 25px rgba(0,0,0,0.05);
            overflow: hidden;
        }
        .hero-section {
            background: linear-gradient(135deg, #0d6efd 0%, #0a58ca 100%);
            color: white;
            padding: 3rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .form-section {
            padding: 3rem;
            background: white;
        }
        .form-control {
            padding: 0.65rem 1rem;
            border-radius: 0.75rem;
            border: 1px solid #e2e8f0;
            font-size: 0.95rem;
        }
        .form-control:focus {
            box-shadow: 0 0 0 4px rgba(13, 110, 253, 0.1);
            border-color: #0d6efd;
        }
        .btn-primary {
            padding: 0.75rem;
            border-radius: 0.75rem;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .btn-outline-primary {
            padding: 0.75rem;
            border-radius: 0.75rem;
            font-weight: 600;
        }
        .feature-list {
            list-style: none;
            padding: 0;
        }
        .feature-list li {
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            font-size: 0.95rem;
            opacity: 0.9;
        }
        .feature-list li::before {
            content: "✓";
            margin-right: 12px;
            font-weight: bold;
            background: rgba(255,255,255,0.2);
            width: 24px;
            height: 24px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            font-size: 12px;
        }
        @media (max-width: 768px) {
            .hero-section { display: none; }
            .form-section { padding: 2rem; }
        }
    </style>
</head>
<body>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="card register-card">
                <div class="row g-0">
                    <div class="col-md-5 hero-section">
                        <span class="badge bg-white text-primary mb-3 align-self-start py-2 px-3 rounded-pill" style="font-weight: 700;">REGISTRASI SISWA</span>
                        <h2 class="fw-bold mb-3">Bergabung dengan Portal Kami</h2>
                        <p class="mb-4 opacity-75">Buat akun Anda untuk mulai melaporkan aspirasi dan membantu sekolah menjadi lebih baik.</p>
                        
                        <ul class="feature-list">
                            <li>Proses pendaftaran instan</li>
                            <li>Akses penuh ke dasbor siswa</li>
                            <li>Riwayat laporan yang terorganisir</li>
                        </ul>
                    </div>

                    <div class="col-md-7 form-section">
                        <div class="mb-4">
                            <h3 class="fw-bold text-dark">Daftar Akun</h3>
                            <p class="text-muted">Lengkapi data diri untuk membuat akun baru</p>
                        </div>

                        <?php if ($error !== '') : ?>
                            <div class="alert alert-danger border-0 rounded-4 mb-4" role="alert">
                                <small><strong>Gagal:</strong> <?= htmlspecialchars($error); ?></small>
                            </div>
                        <?php endif; ?>

                        <?php if ($success !== '') : ?>
                            <div class="alert alert-success border-0 rounded-4 mb-4 text-center" role="alert">
                                <p class="mb-3"><strong>Berhasil!</strong><br><?= htmlspecialchars($success); ?></p>
                                <a href="login.php" class="btn btn-success btn-sm px-4 rounded-pill text-decoration-none">Ke Halaman Login</a>
                            </div>
                        <?php else : ?>
                            <form action="" method="post">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="nisn" class="form-label small fw-semibold text-secondary">NISN (10 DIGIT)</label>
                                        <input type="text" class="form-control" id="nisn" name="nisn" maxlength="10" 
                                               placeholder="1234567890" inputmode="numeric" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="kelas" class="form-label small fw-semibold text-secondary">KELAS</label>
                                        <input type="text" class="form-control" id="kelas" name="kelas" 
                                               placeholder="Contoh: 12-RPL-1" required>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="nama" class="form-label small fw-semibold text-secondary">NAMA LENGKAP</label>
                                    <input type="text" class="form-control" id="nama" name="nama" 
                                           placeholder="Masukkan nama lengkap Anda" required>
                                </div>

                                <div class="mb-3">
                                    <label for="username" class="form-label small fw-semibold text-secondary">USERNAME</label>
                                    <input type="text" class="form-control" id="username" name="username" 
                                           placeholder="Minimal 5 karakter" required>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="password" class="form-label small fw-semibold text-secondary">PASSWORD</label>
                                        <input type="password" class="form-control" id="password" name="password" 
                                               placeholder="••••••••" required>
                                    </div>
                                    <div class="col-md-6 mb-4">
                                        <label for="password_confirm" class="form-label small fw-semibold text-secondary">KONFIRMASI</label>
                                        <input type="password" class="form-control" id="password_confirm" name="password_confirm" 
                                               placeholder="••••••••" required>
                                    </div>
                                </div>

                                <button type="submit" name="register" class="btn btn-primary w-100 mb-3 shadow-sm">
                                    Daftar Sekarang
                                </button>
                                <a href="login.php" class="btn btn-outline-primary w-100 border-2">
                                    Sudah Punya Akun? Login
                                </a>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <p class="text-center text-muted mt-4 small">
                &copy; 2026 UKK Pengaduan Sekolah. <a href="login.php" class="text-decoration-none">Halaman Utama</a>
            </p>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>