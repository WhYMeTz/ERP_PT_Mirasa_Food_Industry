<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hak Akses Belum Diatur - ERP PT Mirasa</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Inter, sans-serif;
            background: #f8fafc;
            color: #0f172a;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }
        .na-card {
            width: 100%;
            max-width: 480px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 2.25rem 2rem;
            box-shadow: 0 12px 32px -12px rgba(15, 23, 42, 0.12);
            text-align: center;
        }
        .na-icon {
            width: 52px;
            height: 52px;
            border-radius: 14px;
            background: #0f172a;
            color: #ffffff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1.15rem;
        }
        .na-kicker {
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #64748b;
            margin-bottom: 0.35rem;
        }
        .na-title {
            font-size: 1.25rem;
            font-weight: 800;
            color: #0f172a;
            margin: 0 0 0.65rem 0;
            letter-spacing: -0.015em;
        }
        .na-desc {
            font-size: 0.875rem;
            color: #475569;
            line-height: 1.6;
            margin: 0 0 1.25rem 0;
        }
        .na-role-chip {
            display: inline-block;
            padding: 0.12rem 0.5rem;
            border-radius: 6px;
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            color: #0f172a;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 0.75rem;
            font-weight: 700;
        }
        .na-note {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 0.85rem 1rem;
            font-size: 0.8rem;
            color: #475569;
            line-height: 1.5;
            text-align: left;
            margin-bottom: 1.5rem;
        }
        .na-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.65rem 1.4rem;
            border-radius: 9999px;
            background: #0f172a;
            color: #ffffff;
            border: none;
            font-size: 0.84rem;
            font-weight: 700;
            cursor: pointer;
            transition: background-color 0.15s ease;
        }
        .na-btn:hover { background: #1e293b; }
    </style>
</head>
<body>
    <div class="na-card">
        <div class="na-icon">
            <svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
            </svg>
        </div>
        <div class="na-kicker">ERP PT Mirasa Food Industry</div>
        <h1 class="na-title">Hak Akses Belum Diatur</h1>
        <p class="na-desc">
            Akun <strong>{{ Auth::user()?->name }}</strong> dengan peran
            <span class="na-role-chip">{{ Auth::user()?->role_cd }}</span>
            saat ini belum memiliki izin akses modul apa pun di sistem.
        </p>
        <div class="na-note">
            Silakan hubungi <strong>Super Administrator</strong> untuk mengaktifkan hak akses peran Anda melalui menu <em>Master &amp; Sistem &rarr; Matriks Hak Akses</em>.
        </div>
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="na-btn">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                </svg>
                <span>Keluar dari Sistem</span>
            </button>
        </form>
    </div>
</body>
</html>
