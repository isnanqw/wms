<?php
session_start();
$nama = $_SESSION['nama'] ?? $_SESSION['username'] ?? '';
$_SESSION = [];
if (ini_get("session.use_cookies")) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="refresh" content="2.2;url=login.php">
    <link rel="icon" href="kampus-pagi.jpg">
    <title>Sampai jumpa - My-Kantin</title>
    <style>
        body { margin: 0; min-height: 100dvh; display: grid; place-items: center; text-align: center; font-family: system-ui, Arial, sans-serif; color: #f2efe6;
               background: radial-gradient(700px 400px at 50% 30%, rgba(194, 65, 12,.35), transparent 70%), #0e1a15; }
        .kotak { animation: naik .7s cubic-bezier(.2,.9,.3,1.2) both; padding: 24px; }
        svg { width: 96px; height: 96px; }
        circle { fill: none; stroke: #f4b942; stroke-width: 4; stroke-dasharray: 289; stroke-dashoffset: 289; animation: gambar .8s .2s ease-out forwards; }
        path { fill: none; stroke: #f4b942; stroke-width: 5; stroke-linecap: round; stroke-linejoin: round; stroke-dasharray: 60; stroke-dashoffset: 60; animation: gambar .5s .85s ease-out forwards; }
        h1 { font-family: Georgia, serif; font-size: 1.9rem; margin: 18px 0 6px; }
        p { margin: 0; color: #a9b5ad; }
        a { color: #f4b942; }
        .bar { width: 160px; height: 4px; margin: 22px auto 0; border-radius: 4px; background: rgba(255,255,255,.15); overflow: hidden; }
        .bar i { display: block; height: 100%; background: #f4b942; animation: isi 2.2s linear forwards; }
        @keyframes gambar { to { stroke-dashoffset: 0; } }
        @keyframes naik { from { opacity: 0; transform: translateY(30px) scale(.94); } }
        @keyframes isi { from { width: 0; } to { width: 100%; } }
        @media (prefers-reduced-motion: reduce) { * { animation-duration: .01s !important; animation-delay: 0s !important; } }
    </style>
</head>
<body>
    <div class="kotak">
        <svg viewBox="0 0 100 100" aria-hidden="true"><circle cx="50" cy="50" r="46"/><path d="M30 52 L44 66 L72 36"/></svg>
        <h1>Sampai jumpa<?= $nama !== '' ? ', ' . htmlspecialchars($nama) : '' ?>!</h1>
        <p>Kamu sudah keluar. Mengarahkan ke halaman login...</p>
        <div class="bar"><i></i></div>
        <p style="margin-top:14px"><a href="login.php">Langsung ke login</a></p>
    </div>
</body>
</html>
