<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Pratinjau tidak tersedia</title>
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; font-family: system-ui, sans-serif; background: #fff5fa; color: #2a2550; text-align: center; padding: 20px; box-sizing: border-box; }
        .box { max-width: 380px; }
        h1 { font-size: 18px; margin: 12px 0 6px; }
        p { color: #6b6890; font-size: 14px; margin: 0 0 16px; word-break: break-word; }
        a { display: inline-block; background: linear-gradient(135deg, #ff5fa2, #ff3d8b); color: #fff; padding: 10px 18px; border-radius: 12px; font-weight: 700; text-decoration: none; }
        svg { width: 52px; height: 52px; color: #ff4f97; }
    </style>
</head>
<body>
<div class="box">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h4"/></svg>
    <h1>Pratinjau tidak tersedia</h1>
    <p>Berkas <b>{{ $name }}</b> tidak dapat ditampilkan langsung di browser. Silakan unduh untuk membukanya.</p>
    <a href="{{ $downloadUrl }}" target="_top">Unduh berkas</a>
</div>
</body>
</html>
