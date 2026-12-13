<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Terlalu Banyak Percobaan - PEMIRA</title>
    <style>
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; background: #f5f7fb; color: #0d1d3e; font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }
        .card { max-width: 440px; margin: 16px; padding: 32px; background: #fff; border-radius: 12px; box-shadow: 0 2px 12px rgba(13, 29, 62, 0.08); text-align: center; }
        h1 { margin: 0 0 12px; font-size: 22px; }
        p { margin: 0 0 20px; line-height: 1.6; color: #475569; }
        a { display: inline-block; padding: 10px 20px; background: #0d1d3e; color: #fff; border-radius: 8px; text-decoration: none; }
    </style>
</head>
<body>
    <div class="card">
        <h1>Terlalu banyak permintaan</h1>
        <p>Terlalu banyak permintaan dalam waktu singkat. Mohon tunggu sekitar satu menit, lalu coba lagi. Pilihan yang sudah tersimpan tidak hilang.</p>
        <a href="{{ route('landing') }}">Kembali ke beranda</a>
    </div>
</body>
</html>
