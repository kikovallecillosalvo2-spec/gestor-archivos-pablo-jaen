<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · Mi Nube</title>
    <style>
        :root {
            --bg: #f4f6fb; --card: #ffffff; --text: #1f2937; --muted: #6b7280;
            --primary: #2563eb; --primary-dark: #1d4ed8; --danger: #dc2626;
            --border: #e5e7eb; --ok-bg: #ecfdf5; --ok: #047857; --err-bg: #fef2f2; --err: #b91c1c;
        }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; background: var(--bg); color: var(--text); }
        header { background: #111827; color: #fff; }
        .bar { max-width: 1100px; margin: 0 auto; padding: 14px 20px; display: flex; align-items: center; gap: 24px; }
        .brand { font-weight: 700; font-size: 1.15rem; }
        nav { display: flex; gap: 8px; }
        nav a { color: #d1d5db; text-decoration: none; padding: 8px 14px; border-radius: 8px; }
        nav a:hover { background: #1f2937; color: #fff; }
        nav a.active { background: var(--primary); color: #fff; }
        main { max-width: 1100px; margin: 0 auto; padding: 24px 20px 48px; }
        h1 { margin: 0 0 4px; font-size: 1.6rem; }
        .subtitle { margin: 0 0 20px; color: var(--muted); }
        .alert { padding: 12px 16px; border-radius: 10px; margin-bottom: 16px; border: 1px solid; }
        .alert-success { background: var(--ok-bg); color: var(--ok); border-color: #a7f3d0; }
        .alert-error { background: var(--err-bg); color: var(--err); border-color: #fecaca; }
        .alert ul { margin: 6px 0 0; padding-left: 20px; }
        .card { background: var(--card); border: 1px solid var(--border); border-radius: 12px; padding: 16px; }
        .upload { display: flex; flex-wrap: wrap; gap: 12px; align-items: flex-end; margin-bottom: 28px; }
        .field { display: flex; flex-direction: column; gap: 4px; flex: 1 1 220px; }
        label { font-size: .85rem; font-weight: 600; }
        input[type=text], input[type=file] { padding: 8px 10px; border: 1px solid var(--border); border-radius: 8px; font: inherit; background: #fff; width: 100%; }
        .hint { font-size: .78rem; color: var(--muted); }
        .error-text { font-size: .8rem; color: var(--err); }
        .btn { border: 0; border-radius: 8px; padding: 9px 16px; font: inherit; font-weight: 600; cursor: pointer; text-decoration: none; display: inline-block; }
        .btn-primary { background: var(--primary); color: #fff; }
        .btn-primary:hover { background: var(--primary-dark); }
        .btn-danger { background: #fff; color: var(--danger); border: 1px solid #fecaca; }
        .btn-danger:hover { background: var(--err-bg); }
        .btn-light { background: #f3f4f6; color: var(--text); }
        .empty { text-align: center; color: var(--muted); padding: 40px; }
        details summary { cursor: pointer; color: var(--primary); font-weight: 600; font-size: .9rem; margin-top: 8px; }
        details form { display: flex; flex-direction: column; gap: 8px; margin-top: 10px; }
        .actions { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
        footer { text-align: center; color: var(--muted); font-size: .8rem; padding-bottom: 24px; }
    </style>
    @stack('styles')
</head>
<body>
    <header>
        <div class="bar">
            <span class="brand">☁ Mi Nube</span>
            <nav>
                <a href="{{ route('photos.index') }}" class="{{ request()->routeIs('photos.*') ? 'active' : '' }}">Galería de imágenes</a>
                <a href="{{ route('docs.index') }}" class="{{ request()->routeIs('docs.*') ? 'active' : '' }}">Documentos PDF</a>
            </nav>
        </div>
    </header>

    <main>
        @if (session('success'))
            <div class="alert alert-success" role="status">{{ session('success') }}</div>
        @endif

        @if (session('error'))
            <div class="alert alert-error" role="alert">{{ session('error') }}</div>
        @endif

        @yield('content')
    </main>

    <footer>Gestor de archivos en la nube · Laravel {{ app()->version() }}</footer>
</body>
</html>
