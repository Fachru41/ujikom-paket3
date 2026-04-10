<?php
session_start();

if (!isset($_SESSION['login']) || !in_array($_SESSION['role'] ?? '', ['siswa', 'admin', 'petugas'], true)) {
    header('Location: login.php');
    exit;
}

$file = basename($_GET['file'] ?? '');
$path = __DIR__ . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR . $file;

if ($file === '' || !is_file($path)) {
    http_response_code(404);
    $error = 'Foto tidak ditemukan.';
}

// Determine back URL based on role and from parameter
$user_role = $_SESSION['role'] ?? 'siswa';
$back_url = ($user_role === 'siswa') ? 'siswa.php' : 'admin.php';

if (isset($_GET['from'])) {
    $from = $_GET['from'];
    if ($from === 'edit_aspirasi') {
        $back_url = 'edit_aspirasi.php';
    } elseif ($from === 'admin') {
        $back_url = 'admin.php';
    }
} elseif (!empty($_SERVER['HTTP_REFERER'])) {
    // Fallback to HTTP_REFERER
    if (strpos($_SERVER['HTTP_REFERER'], 'admin.php') !== false) {
        $back_url = 'admin.php';
    } elseif (strpos($_SERVER['HTTP_REFERER'], 'edit_aspirasi') !== false) {
        $back_url = 'edit_aspirasi.php';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lihat Foto Laporan</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }

        @keyframes floatBlob {
            0%, 100% { transform: translateY(0) translateX(0) scale(1); }
            50% { transform: translateY(-30px) translateX(15px) scale(1.1); }
        }

        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes gradientShift {
            0%, 100% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
        }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: "Outfit", "Segoe UI", Tahoma, sans-serif;
            background: 
                radial-gradient(circle at 12% 18%, rgba(255, 233, 121, 0.32), transparent 42%),
                radial-gradient(circle at 85% 82%, rgba(99, 102, 241, 0.38), transparent 40%),
                linear-gradient(140deg, #082f49, #0b5e77 46%, #0f766e 100%);
            color: #f8fafc;
            padding: 28px;
            overflow-x: hidden;
            position: relative;
            display: grid;
            place-items: center;
        }

        body::before,
        body::after {
            content: "";
            position: fixed;
            border-radius: 999px;
            filter: blur(40px);
            z-index: 0;
            pointer-events: none;
        }

        body::before {
            width: 500px;
            height: 500px;
            top: -150px;
            left: -150px;
            background: radial-gradient(circle, rgba(34, 211, 238, 0.5), rgba(34, 211, 238, 0.05));
            animation: floatBlob 12s ease-in-out infinite;
        }

        body::after {
            width: 600px;
            height: 600px;
            right: -200px;
            bottom: -200px;
            background: radial-gradient(circle, rgba(245, 158, 11, 0.4), rgba(245, 158, 11, 0.05));
            animation: floatBlob 15s ease-in-out infinite -3s;
        }

        main {
            position: relative;
            z-index: 10;
        }

        .card {
            width: min(920px, 100%);
            background: linear-gradient(160deg, rgba(15, 23, 42, 0.9), rgba(15, 23, 42, 0.72));
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 32px;
            padding: 32px;
            box-shadow: 0 30px 80px rgba(0, 0, 0, 0.4), inset 0 1px 0 rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(16px);
            animation: fadeUp 700ms ease-out;
            position: relative;
            overflow: hidden;
        }

        .card::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, rgba(245, 158, 11, 0.05) 0%, transparent 50%, rgba(34, 211, 238, 0.03) 100%);
            pointer-events: none;
        }

        .topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 24px;
            flex-wrap: wrap;
            position: relative;
            z-index: 2;
        }

        h1 {
            margin: 0;
            font-size: clamp(28px, 5vw, 36px);
            background: linear-gradient(135deg, #f59e0b 0%, #22d3ee 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-weight: 800;
            animation: slideDown 600ms ease-out;
        }

        .img-wrap {
            width: 100%;
            border-radius: 20px;
            overflow: hidden;
            border: 1px solid rgba(186, 230, 253, 0.32);
            background: rgba(15, 23, 42, 0.5);
            text-align: center;
            backdrop-filter: blur(10px);
            animation: fadeUp 700ms ease-out 100ms both;
            position: relative;
            z-index: 2;
        }

        img {
            max-width: 100%;
            max-height: 70vh;
            display: block;
            margin: 0 auto;
        }

        .error {
            margin: 0;
            padding: 16px;
            border-radius: 14px;
            background: rgba(239, 68, 68, 0.15);
            border: 1.5px solid rgba(239, 68, 68, 0.3);
            color: #fca5a5;
            font-weight: 600;
            animation: fadeUp 700ms ease-out 100ms both;
            position: relative;
            z-index: 2;
        }

        .btn {
            text-decoration: none;
            color: #082f49;
            background: linear-gradient(135deg, #f59e0b 0%, #22d3ee 100%);
            border-radius: 14px;
            padding: 12px 24px;
            font-weight: 700;
            font-size: 14px;
            display: inline-block;
            border: none;
            cursor: pointer;
            transition: all 300ms cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 15px 40px rgba(245, 158, 11, 0.3);
            text-transform: uppercase;
            letter-spacing: 0.05em;
            animation: slideDown 600ms ease-out;
            position: relative;
        }

        .btn:hover {
            transform: translateY(-4px);
            box-shadow: 0 25px 50px rgba(245, 158, 11, 0.4);
            filter: brightness(1.08);
        }

        .btn:active {
            transform: translateY(-2px);
        }

        .btn-group {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .action-buttons {
            display: flex;
            gap: 14px;
            margin-top: 28px;
            animation: fadeUp 700ms ease-out 200ms both;
            justify-content: center;
            flex-wrap: wrap;
        }

        .action-buttons .btn {
            min-width: 180px;
            text-align: center;
            padding: 16px 28px;
            font-size: 15px;
        }

        @media (max-width: 768px) {
            body {
                padding: 16px;
            }

            .card {
                padding: 24px;
                border-radius: 24px;
            }

            .topbar {
                flex-direction: column;
                align-items: stretch;
                gap: 12px;
            }

            h1 {
                font-size: 24px;
            }

            .btn {
                width: 100%;
                text-align: center;
            }

            .btn-group {
                display: flex;
                gap: 10px;
                flex-direction: column;
            }

            .action-buttons {
                flex-direction: column;
                gap: 12px;
                margin-top: 24px;
            }

            .action-buttons .btn {
                min-width: auto;
                width: 100%;
                padding: 14px 20px;
                font-size: 14px;
            }

            .img-wrap {
                border-radius: 16px;
            }
        }
    </style>
</head>
<body>
    <main class="card">
        <div class="topbar">
            <h1>Foto Laporan</h1>
        </div>

        <?php if (isset($error)) : ?>
            <p class="error"><?= htmlspecialchars($error); ?></p>
        <?php else : ?>
            <div class="img-wrap">
                <img src="assets/img/<?= htmlspecialchars($file); ?>" alt="Foto Laporan">
            </div>
        <?php endif; ?>

        <div class="action-buttons">
            <a class="btn" href="<?= htmlspecialchars($back_url); ?>">← Kembali ke Dashboard</a>
        </div>

    </main>
</body>
</html>
