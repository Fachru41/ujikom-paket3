<?php
session_start();
require 'functions.php';

if (isset($_SESSION['login'])) {
    if (($_SESSION['role'] ?? '') === 'siswa') {
        header('Location: siswa.php');
    } else {
        header('Location: admin.php');
    }
    exit;
}

$error = '';

if (isset($_POST['login'])) {
    $identifier = trim($_POST['identifier'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($identifier === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $user = null;

        $stmt = mysqli_prepare($conn, "SELECT id_admin AS id_user, nama_admin AS nama, username, password, 'admin' AS role, 'admin' AS jenis_user FROM admin WHERE username = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, 's', $identifier);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        if (!$user) {
            $stmt = mysqli_prepare($conn, "SELECT id_petugas AS id_user, nama_petugas AS nama, username, password, level AS role, 'petugas' AS jenis_user FROM petugas WHERE username = ? AND level IN ('admin', 'petugas') LIMIT 1");
            mysqli_stmt_bind_param($stmt, 's', $identifier);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $user = mysqli_fetch_assoc($result);
            mysqli_stmt_close($stmt);
        }

        if (!$user) {
            $stmt = mysqli_prepare($conn, "SELECT nisn AS id_user, nama, username, password, 'siswa' AS role, 'siswa' AS jenis_user FROM siswa WHERE username = ? LIMIT 1");
            mysqli_stmt_bind_param($stmt, 's', $identifier);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $user = mysqli_fetch_assoc($result);
            mysqli_stmt_close($stmt);
        }

        $passwordIsValid = false;
        if ($user) {
            $storedPassword = (string)$user['password'];
            $passwordIsValid = password_verify($password, $storedPassword) || hash_equals($storedPassword, $password);
        }

        if ($user && $passwordIsValid) {
            $_SESSION['login'] = true;
            $_SESSION['id'] = $user['id_user'];
            $_SESSION['nama'] = $user['nama'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['jenis_user'] = $user['jenis_user'];

            header('Location: ' . ($user['role'] === 'siswa' ? 'siswa.php' : 'admin.php'));
            exit;
        }

        $error = 'Username atau password salah.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | UKK Pengaduan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8fafc;
            min-height: 100vh;
            display: flex;
            align-items: center;
        }
        .login-card {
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
            padding: 0.75rem 1rem;
            border-radius: 0.75rem;
            border: 1px solid #e2e8f0;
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
            <div class="card login-card">
                <div class="row g-0">
                    <div class="col-md-5 hero-section">
                        <span class="badge bg-white text-primary mb-3 align-self-start py-2 px-3 rounded-pill" style="font-weight: 700;">PORTAL PENGADUAN</span>
                        <h2 class="fw-bold mb-3">Layanan Aspirasi Siswa Online</h2>
                        <p class="mb-4 opacity-75">Sampaikan keluhan dan saran Anda secara langsung kepada pihak sekolah dengan aman dan transparan.</p>
                        
                        <ul class="feature-list">
                            <li>Pemantauan status laporan real-time</li>
                            <li>Kerahasiaan data pelapor terjamin</li>
                            <li>Tanggapan langsung dari petugas</li>
                        </ul>
                    </div>

                    <div class="col-md-7 form-section">
                        <div class="mb-4">
                            <h3 class="fw-bold text-dark">Selamat Datang</h3>
                            <p class="text-muted">Silakan masuk ke akun Anda</p>
                        </div>

                        <?php if ($error !== '') : ?>
                            <div class="alert alert-danger border-0 rounded-4 mb-4" role="alert">
                                <small><strong>Gagal:</strong> <?= htmlspecialchars($error); ?></small>
                            </div>
                        <?php endif; ?>

                        <form action="" method="post">
                            <div class="mb-3">
                                <label for="identifier" class="form-label small fw-semibold text-secondary">USERNAME</label>
                                <input type="text" class="form-control" id="identifier" name="identifier" 
                                       placeholder="Masukkan username Anda" autocomplete="username" required>
                            </div>

                            <div class="mb-4">
                                <label for="password" class="form-label small fw-semibold text-secondary">PASSWORD</label>
                                <input type="password" class="form-control" id="password" name="password" 
                                       placeholder="••••••••" autocomplete="current-password" required>
                            </div>

                            <button type="submit" name="login" class="btn btn-primary w-100 mb-3 shadow-sm">
                                Masuk ke Akun
                            </button>
                        </form>

                        <div class="text-center mt-4">
                            <p class="text-muted small">
                                Belum punya akun? <a href="register.php" class="text-primary fw-bold text-decoration-none">Daftar sebagai Siswa</a>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
            
            <p class="text-center text-muted mt-4 small">
                &copy; 2026 UKK Pengaduan Sekolah. All rights reserved.
            </p>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>