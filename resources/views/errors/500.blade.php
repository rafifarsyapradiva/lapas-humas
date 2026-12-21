<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#F8F7F4">
    <title>Gangguan Sementara pada Server (500) — {{ config('app.name', 'Portal Dokumentasi Lapas Perempuan Semarang') }}</title>
    <link rel="icon" type="image/png" href="/images/logo-lapas-perempuan.png">
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        html, body {
            margin: 0;
            padding: 0;
            min-height: 100%;
            background-color: #F8F7F4;
            color: #1E293B;
            font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            line-height: 1.65;
            -webkit-font-smoothing: antialiased;
        }
        .page {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .header {
            background-color: #FFFFFF;
            border-bottom: 1px solid #E4E0D8;
        }
        .wrap {
            width: min(100% - 48px, 1280px);
            margin-inline: auto;
        }
        .header-inner {
            height: 72px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .emblem {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            border-radius: 6px;
            background-color: #0F243E;
            border: 1px solid #163252;
            flex-shrink: 0;
        }
        .brand {
            font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            font-size: 17px;
            font-weight: 500;
            color: #0F243E;
            text-decoration: none;
        }
        main {
            flex: 1;
            display: flex;
            align-items: center;
            padding: 64px 0;
        }
        .card {
            max-width: 640px;
        }
        .eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            font-size: 13px;
            font-weight: 500;
            color: #8A6A28;
            margin: 0 0 18px;
        }
        .eyebrow-rule {
            display: inline-block;
            width: 32px;
            height: 1px;
            background-color: #B89146;
        }
        h1 {
            margin: 0 0 16px;
            font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            font-size: clamp(2rem, 3.4vw + 1rem, 3.25rem);
            font-weight: 400;
            line-height: 1.12;
            letter-spacing: -0.02em;
            color: #0F243E;
        }
        p.lead {
            margin: 0 0 28px;
            font-size: 17px;
            color: #334155;
            max-width: 58ch;
        }
        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 46px;
            padding: 10px 22px;
            border-radius: 6px;
            font-size: 15px;
            font-weight: 500;
            text-decoration: none;
            transition: background-color 140ms ease, border-color 140ms ease;
        }
        .btn-primary {
            background-color: #0F243E;
            color: #FFFFFF;
            border: 1px solid #0F243E;
        }
        .btn-primary:hover {
            background-color: #163252;
            border-color: #163252;
        }
        .btn-outline {
            background-color: #FFFFFF;
            color: #0F243E;
            border: 1px solid #C9C3B8;
        }
        .btn-outline:hover {
            background-color: #F3F1EC;
            border-color: #0F243E;
        }
        footer {
            background-color: #0A192B;
            color: rgba(255, 255, 255, 0.72);
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            padding: 20px 0;
            font-size: 13px;
        }
    </style>
</head>
<body>
    <div class="page">
        <header class="header">
            <div class="wrap header-inner">
                <span class="emblem" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke-width="1.6">
                        <rect x="3.75" y="5.75" width="16.5" height="12.5" rx="2" stroke="#C6A15B"/>
                        <circle cx="12" cy="12" r="2.75" stroke="#FFFFFF"/>
                        <path d="M8.5 5.75L9.75 4H14.25L15.5 5.75" stroke="#C6A15B" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </span>
                <a href="/" class="brand">{{ config('app.name', 'Portal Dokumentasi Lapas Perempuan Semarang') }}</a>
            </div>
        </header>

        <main>
            <div class="wrap">
                <div class="card">
                    <p class="eyebrow">
                        <span class="eyebrow-rule" aria-hidden="true"></span>
                        <span>Galat 500</span>
                    </p>
                    <h1>Terjadi gangguan sementara pada server</h1>
                    <p class="lead">
                        Permintaan Anda belum dapat diproses saat ini karena kendala teknis sementara. Silakan muat ulang halaman beberapa saat lagi atau kembali ke halaman beranda.
                    </p>
                    <div class="actions">
                        <a href="" class="btn btn-primary">Muat Ulang Halaman</a>
                        <a href="/" class="btn btn-outline">Kembali ke Beranda</a>
                    </div>
                </div>
            </div>
        </main>

        <footer>
            <div class="wrap">
                {{ config('app.name', 'Portal Dokumentasi Lapas Perempuan Semarang') }}
            </div>
        </footer>
    </div>
</body>
</html>
