<?php
/** @var mysqli $conn */
session_start();
require 'functions.php';

if (!isset($_SESSION['login'])) {
    header('Location: login.php');
    exit;
}

// 2. AMBIL DATA - Tetap sesuai logic awal
$laporan = query("SELECT aspirasi.*, siswa.nama
                  FROM aspirasi
                  JOIN siswa ON aspirasi.nisn = siswa.nisn
                  ORDER BY aspirasi.tgl_aspirasi DESC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Rekapitulasi - SuaraLapor</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    
    <style>
        body { 
            background-color: #f4f7f6; 
            font-family: 'Inter', sans-serif; 
        }
        
        /* Simulasi Kertas A4 */
        .sheet {
            background: white;
            width: 210mm;
            min-height: 297mm;
            margin: 30px auto;
            padding: 20mm;
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
            position: relative;
        }

        .kop-surat {
            border-bottom: 4px double #212529;
            padding-bottom: 15px;
            margin-bottom: 25px;
        }

        .logo-box {
            width: 70px;
            height: 70px;
            background-color: #0d6efd;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            border-radius: 10px;
            font-size: 24px;
        }

        .table thead th {
            background-color: #f8f9fa;
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.5px;
            border-bottom: 2px solid #dee2e6;
        }

        .table td {
            font-size: 0.85rem;
            vertical-align: middle;
        }

        /* Floating Buttons agar tidak tercetak */
        .no-print-area {
            position: fixed;
            bottom: 30px;
            right: 30px;
            z-index: 1000;
        }

        @media print {
            body { background: white; }
            .sheet { 
                margin: 0; 
                box-shadow: none; 
                width: 100%; 
                padding: 10mm; 
            }
            .no-print-area { display: none; }
            .btn-print { display: none; }
        }
    </style>
</head>
<body>

    <div class="no-print-area d-flex gap-2">
        <a href="admin.php" class="btn btn-dark rounded-pill px-4 shadow">
            <i class="fas fa-arrow-left me-2"></i> Dashboard
        </a>
        <button onclick="window.print()" class="btn btn-primary rounded-pill px-4 shadow">
            <i class="fas fa-print me-2"></i> Cetak Laporan
        </button>
    </div>

    <div class="sheet">
        <div class="kop-surat d-flex align-items-center">
            <div class="logo-box me-4">SL</div>
            <div>
                <h4 class="fw-bold mb-0">SMK NEGERI REKAYASA PERANGKAT LUNAK</h4>
                <p class="mb-0 text-muted small">Pusat Keunggulan Teknologi Informasi & Komunikasi</p>
                <p class="mb-0 text-muted small">Jl. Pendidikan No. 123, Techno City | Telp: (021) 889977</p>
            </div>
        </div>

        <div class="row mb-4">
            <div class="col-7 border-start border-primary border-4 ps-3">
                <h5 class="fw-bold mb-0">REKAPITULASI ASPIRASI SISWA</h5>
                <p class="text-muted small mb-0">Kode: SL/ADM/<?= date('Y/m'); ?></p>
            </div>
            <div class="col-5 text-end">
                <p class="mb-0 text-muted small">Tanggal Cetak:</p>
                <p class="fw-bold mb-0"><?= date('d F Y'); ?></p>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr class="text-center">
                        <th width="5%">No</th>
                        <th width="15%">Tanggal</th>
                        <th width="20%">Nama Siswa</th>
                        <th width="15%">Kategori</th>
                        <th>Detail Aspirasi</th>
                        <th width="10%">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $i = 1; foreach($laporan as $row) : ?>
                    <tr>
                        <td class="text-center fw-bold text-muted"><?= $i++; ?></td>
                        <td class="text-center"><?= date('d/m/Y', strtotime($row['tgl_aspirasi'])); ?></td>
                        <td><span class="fw-semibold text-dark"><?= htmlspecialchars($row['nama']); ?></span></td>
                        <td class="text-center">
                            <span class="text-primary fw-bold small"><?= htmlspecialchars(ucfirst($row['kategori'])); ?></span>
                        </td>
                        <td><small><?= htmlspecialchars($row['isi_aspirasi']); ?></small></td>
                        <td class="text-center">
                            <?php 
                                // Mapping warna badge bootstrap
                                $status = strtolower($row['status']);
                                $bg = 'bg-secondary';
                                if($status == 'selesai') $bg = 'bg-success';
                                if($status == 'proses') $bg = 'bg-warning text-dark';
                                if($status == 'menunggu' || $status == 'ditolak') $bg = 'bg-danger';
                            ?>
                            <span class="badge <?= $bg ?> px-2 py-1 shadow-sm" style="font-size: 10px;">
                                <?= strtoupper($row['status']); ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    
                    <?php if(empty($laporan)) : ?>
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            <i class="fas fa-folder-open d-block mb-2 fs-3"></i>
                            Data laporan tidak ditemukan.
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="row mt-5">
            <div class="col-7"></div>
            <div class="col-5 text-center">
                <p class="mb-0">Bogor, <?= date('d F Y'); ?></p>
                <p class="mb-5">Kepala Bagian Kesiswaan,</p>
                <br>
                <p class="mb-0 fw-bold text-decoration-underline">DR. REKAYASA DIGITAL, M.KOM</p>
                <p class="small text-muted">NIP. 19900101 202301 1 001</p>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>