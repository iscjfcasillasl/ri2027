<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aviso Institucional — Reto Iguana ITNN</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&family=Montserrat:wght@700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/theme-default.css') }}">
    <style>
        /* Página de aviso institucional: siempre sobre lienzo azul marino TecNM.
           Colores exclusivamente por tokens del sistema de diseño (PLA-041). */
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: var(--ri-font-sans); }
        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: radial-gradient(circle at 50% 20%, var(--ri-marino-800) 0%, var(--ri-marino-950) 100%);
            color: var(--ri-text-inverse);
            padding: 20px;
        }
        .card {
            max-width: 520px;
            width: 100%;
            background: var(--ri-marino-900);
            border: 1px solid var(--ri-accent);
            border-radius: var(--radius-2xl);
            padding: 36px 30px;
            text-align: center;
            box-shadow: var(--shadow-floating);
        }
        .icon-box {
            width: 56px;
            height: 56px;
            border-radius: var(--radius-lg);
            background: var(--ri-amber-soft);
            color: var(--ri-amber);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin: 0 auto 16px auto;
            border: 1px solid var(--ri-amber);
        }
        .badge {
            display: inline-block;
            background: var(--ri-accent);
            color: var(--ri-text-inverse);
            padding: 4px 14px;
            border-radius: var(--radius-full);
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 12px;
        }
        h1 {
            font-family: var(--ri-font-heading);
            font-size: 22px;
            font-weight: 900;
            margin-bottom: 12px;
            color: var(--ri-text-inverse);
            letter-spacing: -0.5px;
        }
        p {
            font-size: 13.5px;
            color: var(--ri-marino-100);
            line-height: 1.6;
            margin-bottom: 24px;
        }
        .btn-group { display: flex; gap: 10px; justify-content: center; flex-wrap: wrap; }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: var(--ri-accent);
            color: var(--ri-text-inverse);
            text-decoration: none;
            padding: 10px 22px;
            border-radius: var(--radius-button);
            font-size: 13px;
            font-weight: 700;
            transition: all 0.2s;
        }
        .btn:hover { background: var(--ri-accent-hover); transform: translateY(-1px); }
        .btn-outline {
            background: transparent;
            border: 1px solid var(--ri-marino-300);
            color: var(--ri-marino-100);
        }
        .btn-outline:hover { background: rgba(255, 255, 255, 0.08); color: var(--ri-text-inverse); }
    </style>
</head>
<body>
    <div class="card">
        <div class="icon-box">
            <i class="fas fa-shield-alt"></i>
        </div>
        <span class="badge">Aviso de Seguridad y Servicio</span>
        <h1>Atención al Usuario</h1>
        <p>{{ $mensaje ?? 'Ocurrió un inconveniente temporal al procesar su solicitud. Por favor verifique sus datos o intente nuevamente más tarde.' }}</p>
        <div class="btn-group">
            <a href="{{ url('/') }}" class="btn btn-outline">
                <i class="fas fa-home"></i> Volver al Inicio
            </a>
            <a href="{{ route('login') }}" class="btn">
                <i class="fas fa-key"></i> Iniciar Sesión
            </a>
        </div>
    </div>
</body>
</html>
