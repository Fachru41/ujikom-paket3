<?php
session_start();
require 'functions.php';

if (!isset($_SESSION['login']) || ($_SESSION['role'] ?? '') !== 'siswa') {
    header('Location: login.php');
    exit;
}

function status_to_progress(string $status): int
{
    return match (strtolower($status)) {
        'menunggu' => 25,
        'proses' => 65,
        'selesai' => 100,
        'ditolak' => 100,
        default => 40,
    };
}

function status_to_label(string $status): string
{
    return match (strtolower($status)) {
        'menunggu' => 'Menunggu Tindak Lanjut',
        'proses' => 'Sedang Diproses',
        'selesai' => 'Selesai Diperbaiki',
        'ditolak' => 'Ditolak',
        default => ucfirst($status),
    };
}

$student_nisn = (string)($_SESSION['id'] ?? '');
$stats = [
    'total_laporan' => 0,
    'proses' => 0,
    'selesai' => 0,
    'ditolak' => 0,
    'recent_laporan' => []
];

if ($student_nisn !== '') {
    try {
        // Total laporan
        if ($stmt = $conn->prepare("SELECT COUNT(*) AS total FROM aspirasi WHERE nisn = ?")) {
            $stmt->bind_param("s", $student_nisn);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result) {
                $stats['total_laporan'] = $result->fetch_assoc()['total'];
            }
            $stmt->close();
        }
        
        // Status breakdown
        if ($stmt = $conn->prepare("SELECT status, COUNT(*) AS count FROM aspirasi WHERE nisn = ? GROUP BY status")) {
            $stmt->bind_param("s", $student_nisn);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $status = strtolower($row['status']);
                    if (isset($stats[$status])) {
                        $stats[$status] = $row['count'];
                    }
                }
            }
            $stmt->close();
        }
        
        // Recent laporan (Query disederhanakan tanpa JOIN ke tabel tanggapan)
        if ($stmt = $conn->prepare("SELECT id_aspirasi, tgl_aspirasi, kategori, isi_aspirasi, foto, status 
                                    FROM aspirasi WHERE nisn = ? 
                                    ORDER BY tgl_aspirasi DESC, id_aspirasi DESC LIMIT 8")) {
            $stmt->bind_param("s", $student_nisn);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $stats['recent_laporan'][] = $row;
                }
            }
            $stmt->close();
        }
    } catch (Exception $e) {}
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Siswa | Smart Report</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8f9fa;
            color: #334155;
        }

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

        .card-custom {
            border: none;
            border-radius: 16px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03);
            background: #fff;
        }

        .stat-card {
            padding: 1.5rem;
            border-radius: 16px;
            height: 100%;
            border: 1px solid #f1f5f9;
            transition: transform 0.2s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .report-item {
            border-bottom: 1px solid #f1f5f9;
            padding: 1.5rem 0;
        }

        .report-item:last-child {
            border-bottom: none;
        }

        .badge-status {
            padding: 0.5rem 1rem;
            border-radius: 30px;
            font-weight: 600;
            font-size: 0.75rem;
            text-transform: uppercase;
        }

        .progress {
            height: 8px;
            border-radius: 10px;
            background-color: #f1f5f9;
        }

        .user-profile-box {
    background: #f8fafc;
    padding: 1rem;
    border-radius: 12px;
    margin-top: 50px;
}
        .main {
            margin-left: 35px;
            padding: 20px;
        }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="brand-logo">
        <div class="bg-dark text-white rounded p-1">
            <i class="bi bi-megaphone-fill"></i>
        </div>
        SmartReport
    </div>

    <div class="nav nav-pills flex-column">
        <a href="siswa.php" class="nav-link active">
            <i class="bi bi-grid-1x2-fill me-2"></i> Dashboard
        </a>

        <a href="buat_laporan.php" class="nav-link">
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

        <div class="main">
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-4 border-bottom">
                <h1 class="h2 fw-bold">Overview Dashboard</h1>
                <div class="text-muted"><?= date('l, d F Y'); ?></div>
            </div>

            <div class="row g-3 mb-4 justify-content-center">
                <div class="col-6 col-lg-3">
                    <div class="card-custom stat-card text-center">
                        <div class="text-muted small fw-medium">Total Laporan</div>
                        <div class="h3 fw-bold mb-0 text-dark"><?= $stats['total_laporan']; ?></div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="card-custom stat-card text-center">
                        <div class="text-info small fw-medium">Dalam Proses</div>
                        <div class="h3 fw-bold mb-0"><?= $stats['proses']; ?></div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="card-custom stat-card text-center">
                        <div class="text-success small fw-medium">Selesai</div>
                        <div class="h3 fw-bold mb-0"><?= $stats['selesai']; ?></div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="card-custom stat-card text-center">
                        <div class="text-danger small fw-medium">Ditolak</div>
                        <div class="h3 fw-bold mb-0"><?= $stats['ditolak']; ?></div>
                    </div>
                </div>
            </div>

            <div class="card card-custom p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="fw-bold mb-0">Aktifitas Aspirasi Terbaru</h5>
                    <a href="edit_aspirasi.php" class="btn btn-sm btn-outline-dark">Lihat Semua</a>
                </div>

                <?php if (!empty($stats['recent_laporan'])): ?>
                    <div class="report-container">
                        <?php foreach ($stats['recent_laporan'] as $laporan): 
                            $status = strtolower((string)($laporan['status'] ?? 'menunggu'));
                            $progress = status_to_progress($status);
                            $statusLabel = status_to_label($status);
                            
                            $badgeClass = match($status) {
                                'menunggu' => 'bg-warning-subtle text-warning',
                                'proses' => 'bg-info-subtle text-info',
                                'selesai' => 'bg-success-subtle text-success',
                                'ditolak' => 'bg-danger-subtle text-danger',
                                default => 'bg-secondary-subtle text-secondary'
                            };
                        ?>
                        <div class="report-item">
                            <div class="row align-items-center">
                                <div class="col-lg-12">
                                    <div class="d-flex align-items-center gap-2 mb-2">
                                        <span class="badge <?= $badgeClass ?> badge-status"><?= $status ?></span>
                                        <small class="text-muted">ID #<?= $laporan['id_aspirasi'] ?> • <?= date('d M Y', strtotime($laporan['tgl_aspirasi'])) ?></small>
                                    </div>
                                    <h6 class="fw-bold text-dark"><?= htmlspecialchars(ucfirst($laporan['kategori'])) ?></h6>
                                    <p class="text-muted small mb-3"><?= nl2br(htmlspecialchars($laporan['isi_aspirasi'])) ?></p>
                                    
                                    <div class="mb-2 d-flex justify-content-between align-items-center">
                                        <span class="small fw-medium text-dark">Progres Penanganan: <?= $progress ?>%</span>
                                        <span class="small text-muted"><?= $statusLabel ?></span>
                                    </div>
                                    <div class="progress shadow-sm">
                                        <div class="progress-bar bg-dark" role="progressbar" style="width: <?= $progress ?>%"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="bi bi-clipboard-x h1 text-muted"></i>
                        <p class="text-muted mt-2">Belum ada aspirasi yang dikirimkan.</p>
                        <a href="buat_laporan.php" class="btn btn-dark">Buat Laporan Sekarang</a>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>