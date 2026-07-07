<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Akses Ditolak · SPMI Tazkia</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=lexend-deca:400,500,600,700|instrument-serif:400,400i" rel="stylesheet">
    <style>
        *{box-sizing:border-box;margin:0;padding:0}
        body{font-family:'Lexend Deca',system-ui,sans-serif;background:#FCFBF7;color:#0E1F33;
            min-height:100vh;display:flex;align-items:center;justify-content:center;padding:1.5rem}
        .card{background:#fff;border:1px solid #E4E2DB;border-radius:1rem;max-width:460px;width:100%;
            padding:2.5rem 2.25rem;text-align:center;position:relative;overflow:hidden;
            box-shadow:0 10px 40px -12px rgba(14,31,51,.12)}
        .accent{position:absolute;top:0;left:0;right:0;height:4px;background:linear-gradient(90deg,#1A4F8A,#F47920)}
        .icon{width:68px;height:68px;border-radius:50%;background:#fff4ec;display:flex;align-items:center;
            justify-content:center;margin:0 auto 1.25rem}
        .code{font-size:.72rem;font-weight:700;letter-spacing:.14em;text-transform:uppercase;color:#DD650F}
        h1{font-size:1.55rem;font-weight:600;letter-spacing:-.02em;margin:.4rem 0 .6rem}
        h1 em{font-family:'Instrument Serif',Georgia,serif;font-style:italic;font-weight:400;color:#1A4F8A}
        p{font-size:.9rem;line-height:1.6;color:#5B6B7E;margin-bottom:1.75rem}
        .btns{display:flex;gap:.6rem;justify-content:center;flex-wrap:wrap}
        a.btn{display:inline-flex;align-items:center;gap:.45rem;padding:.65rem 1.2rem;border-radius:.6rem;
            font-size:.85rem;font-weight:600;text-decoration:none;transition:all .15s}
        .btn-primary{background:#1A4F8A;color:#fff}
        .btn-primary:hover{background:#143f6f}
        .btn-ghost{background:#fff;color:#5B6B7E;border:1px solid #E4E2DB}
        .btn-ghost:hover{background:#f8faff;color:#2451a8;border-color:#c7d7f5}
    </style>
</head>
<body>
    <div class="card">
        <span class="accent"></span>
        <div class="icon">
            <svg width="30" height="30" fill="none" stroke="#f07820" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
            </svg>
        </div>
        <div class="code">403 · Akses Ditolak</div>
        <h1>Anda tidak punya <em>akses</em> ke halaman ini</h1>
        <p>{{ $exception->getMessage() ?: 'Halaman ini hanya untuk pengguna dengan peran atau penugasan tertentu. Bila Anda merasa seharusnya memiliki akses, hubungi pengelola LPM.' }}</p>
        <div class="btns">
            <a href="{{ url('/dashboard') }}" class="btn btn-primary">
                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                Kembali ke Beranda
            </a>
            <a href="javascript:history.back()" class="btn btn-ghost">Halaman Sebelumnya</a>
        </div>
    </div>
</body>
</html>
