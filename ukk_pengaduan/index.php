<?php
session_start();

if (!isset($_SESSION['login'])) {
    header('Location: login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | UKK Pengaduan</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { 
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        @keyframes floatBlob {
            0%, 100% { transform: translateY(0) translateX(0) scale(1); }
            50% { transform: translateY(-40px) translateX(20px) scale(1.15); }
        }

        @keyframes fadeSlide {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(15px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes gradientShift {
            0%, 100% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
        }

        body {
            margin: 0;
            font-family: "Outfit", sans-serif;
            min-height: 100vh;
            background: 
                radial-gradient(circle at 15% 25%, rgba(0, 240, 255, 0.3), transparent 40%),
                radial-gradient(circle at 85% 75%, rgba(255, 0, 110, 0.25), transparent 45%),
                linear-gradient(135deg, #0a0e27 0%, #1a0e3d 25%, #0f2942 50%, #1a3a3a 75%, #0a2a2a 100%);
            background-size: 200% 200%;
            animation: gradientShift 8s ease infinite;
            color: #f8fafc;
            display: grid;
            place-items: center;
            padding: 28px;
            position: relative;
            overflow: hidden;
        }

        body::before,
        body::after {
            content: "";
            position: fixed;
            z-index: 0;
            border-radius: 999px;
            pointer-events: none;
            filter: blur(40px);
        }

        body::before {
            width: 500px;
            height: 500px;
            top: -150px;
            left: -150px;
            background: radial-gradient(circle, rgba(0, 240, 255, 0.5), rgba(0, 240, 255, 0.05));
            animation: floatBlob 12s ease-in-out infinite;
        }

        body::after {
            width: 600px;
            height: 600px;
            right: -200px;
            bottom: -200px;
            background: radial-gradient(circle, rgba(255, 0, 110, 0.4), rgba(255, 0, 110, 0.05));
            animation: floatBlob 15s ease-in-out infinite -3s;
        }

        .card {
            width: min(720px, 100%);
            background: linear-gradient(160deg, rgba(15, 23, 42, 0.92), rgba(10, 25, 47, 0.88));
            border: 1.5px solid rgba(0, 240, 255, 0.25);
            border-radius: 28px;
            padding: 42px;
            box-shadow: 0 30px 80px rgba(0, 0, 0, 0.4), inset 0 1px 0 rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(16px);
            position: relative;
            z-index: 10;
            overflow: hidden;
            animation: fadeSlide 700ms ease-out;
        }

        .card::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, rgba(0, 240, 255, 0.08) 0%, transparent 50%, rgba(255, 0, 110, 0.05) 100%);
            pointer-events: none;
        }

        .card > * {
            position: relative;
            z-index: 1;
        }

        h1 {
            margin: 0 0 12px;
            font-size: 36px;
            font-weight: 800;
            background: linear-gradient(135deg, #00f0ff 0%, #ff006e 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            letter-spacing: -0.5px;
            animation: slideUp 600ms ease-out;
        }

        p { 
            color: #cbd5e1; 
            line-height: 1.7;
            margin: 0 0 24px;
            font-size: 15px;
            animation: slideUp 650ms ease-out 80ms both;
        }

        .links {
            display: flex;
            flex-wrap: wrap;
            gap: 14px;
            margin-top: 28px;
            animation: slideUp 650ms ease-out 120ms both;
        }

        .btn {
            text-decoration: none;
            color: white;
            border: none;
            background: linear-gradient(135deg, #00f0ff 0%, #ff006e 100%);
            background-size: 200% 100%;
            padding: 13px 22px;
            border-radius: 12px;
            font-weight: 700;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            cursor: pointer;
            transition: all 300ms cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 15px 40px rgba(0, 240, 255, 0.3);
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn:hover {
            background-position: 100% 0;
            box-shadow: 0 20px 50px rgba(0, 240, 255, 0.45);
            transform: translateY(-2px);
            filter: brightness(1.05);
        }

        .btn:active {
            transform: translateY(0);
        }

        .btn-secondary {
            background: transparent;
            border: 2px solid rgba(0, 240, 255, 0.5);
            color: #00f0ff;
            box-shadow: none;
        }

        .btn-secondary:hover {
            background: rgba(0, 240, 255, 0.1);
            border-color: #00f0ff;
            box-shadow: 0 15px 35px rgba(0, 240, 255, 0.25);
        }

        @media (max-width: 900px) {
            body { padding: 20px; }
            
            .card {
                padding: 32px;
            }

            h1 {
                font-size: 32px;
            }
        }

        @media (max-width: 640px) {
            body { padding: 16px; }

            .card {
                padding: 24px;
                border-radius: 24px;
            }

            h1 {
                font-size: 26px;
                margin-bottom: 10px;
            }

            p {
                font-size: 14px;
                margin-bottom: 18px;
            }

            .links {
                flex-direction: column;
                gap: 10px;
                margin-top: 20px;
            }

            .btn {
                width: 100%;
                justify-content: center;
                padding: 12px 16px;
                font-size: 12px;
            }
        }
    </style>
</head>
<body>
    <main class="card">
        <h1>🎓 Selamat Datang</h1>
        <p>Anda sudah login ke sistem pengaduan sekolah. Silahkan pilih dashboard sesuai dengan role Anda untuk melanjutkan.</p>

        <div class="links">
            <a class="btn" href="siswa.php">📚 Dashboard Siswa</a>
            <a class="btn" href="admin.php">⚙️ Dashboard Admin</a>
            <a class="btn btn-secondary" href="logout.php">🚪 Logout</a>
        </div>
    </main>
</body>
</html>
