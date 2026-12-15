@php
    $fechaStr = "";
    if ($schedule) {
        $carbon = \Carbon\Carbon::parse($schedule->start_at);
        $dia = $carbon->day;
        $meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
        $mes = $meses[$carbon->month - 1];
        $anio = $carbon->year;
        $fechaStr = "$dia de $mes de $anio";
    } else {
        $fechaStr = "20 de mayo de 2026";
    }

    $categoriasStr = $user->categories->pluck('name')->map(function($c) {
        return mb_strtoupper($c, 'UTF-8');
    })->implode(', ');

    $eventoNombre = $schedule?->title ? mb_strtoupper($schedule->title, 'UTF-8') : 'CONCURSO DE CIENCIAS BÁSICAS';
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verificación de Reconocimiento Oficial - ITNN</title>
    <!-- Google Fonts & FontAwesome Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700;800&family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: 'Montserrat', sans-serif;
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            color: #f1f5f9;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .verification-container {
            width: 100%;
            max-width: 580px;
            background: rgba(30, 41, 59, 0.7);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(179, 142, 93, 0.35);
            border-radius: 20px;
            padding: 40px 30px;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.4);
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        /* Decorative Background Ornaments */
        .verification-container::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(179, 142, 93, 0.08) 0%, transparent 60%);
            pointer-events: none;
            z-index: 1;
        }

        .header-logo {
            margin-bottom: 25px;
            position: relative;
            z-index: 10;
        }
        .header-logo img {
            max-height: 70px;
            object-fit: contain;
        }

        /* Verification Badge & Pulse */
        .badge-container {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            position: relative;
            margin-bottom: 20px;
            z-index: 10;
        }
        .success-circle {
            width: 90px;
            height: 90px;
            background: radial-gradient(circle, #10b981 0%, #047857 100%);
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 40px;
            color: #ffffff;
            box-shadow: 0 0 25px rgba(16, 185, 129, 0.4);
            position: relative;
            animation: pulse-glow 2s infinite;
        }
        .success-circle i {
            animation: check-pop 0.5s ease-out;
        }

        @keyframes pulse-glow {
            0% { box-shadow: 0 0 20px rgba(16, 185, 129, 0.4); }
            50% { box-shadow: 0 0 35px rgba(16, 185, 129, 0.7); }
            100% { box-shadow: 0 0 20px rgba(16, 185, 129, 0.4); }
        }

        @keyframes check-pop {
            0% { transform: scale(0); opacity: 0; }
            80% { transform: scale(1.2); }
            100% { transform: scale(1); opacity: 1; }
        }

        .status-title {
            font-size: 20px;
            font-weight: 800;
            color: #10b981;
            letter-spacing: 2px;
            text-transform: uppercase;
            margin-bottom: 5px;
            z-index: 10;
            position: relative;
        }
        .status-subtitle {
            font-size: 11px;
            font-weight: 500;
            color: #94a3b8;
            letter-spacing: 1px;
            text-transform: uppercase;
            margin-bottom: 30px;
            z-index: 10;
            position: relative;
        }

        /* Certificate Details Card */
        .info-card {
            background: rgba(15, 23, 42, 0.6);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 14px;
            padding: 24px;
            margin-bottom: 30px;
            text-align: left;
            position: relative;
            z-index: 10;
        }
        .info-row {
            display: flex;
            flex-direction: column;
            margin-bottom: 16px;
        }
        .info-row:last-child {
            margin-bottom: 0;
        }
        .info-label {
            font-size: 10px;
            font-weight: 600;
            color: #b38e5d;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 4px;
        }
        .info-value {
            font-size: 14px;
            font-weight: 500;
            color: #f8fafc;
            line-height: 1.4;
        }
        .info-value.highlight {
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 20px;
            font-weight: 700;
            color: #ffffff;
            letter-spacing: 0.5px;
        }

        /* Actions/Footer */
        .verification-footer {
            z-index: 10;
            position: relative;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            padding-top: 25px;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 15px;
        }
        .footer-text {
            font-size: 10px;
            color: #64748b;
            line-height: 1.5;
        }
        .footer-text strong {
            color: #94a3b8;
        }
    </style>
</head>
<body>

    <div class="verification-container">
        <!-- Logo -->
        <div class="header-logo">
            <img src="{{ asset('docs/head_center.png') }}" alt="EDUCACIÓN TECNM">
        </div>

        <!-- Success Badge -->
        <div class="badge-container">
            <div class="success-circle">
                <i class="fas fa-certificate"></i>
            </div>
        </div>

        <!-- Status -->
        <h1 class="status-title">Reconocimiento Verificado</h1>
        <p class="status-subtitle">Sello Digital de Autenticidad Validado</p>

        <!-- Information Card -->
        <div class="info-card">
            <div class="info-row">
                <span class="info-label">Participante / Alumno</span>
                <span class="info-value highlight">{{ mb_strtoupper($user->name, 'UTF-8') }}</span>
            </div>
            
            <div class="info-row">
                <span class="info-label">CURP</span>
                <span class="info-value" style="font-family: monospace; letter-spacing: 0.5px;">{{ $user->curp ?? 'NO DISPONIBLE' }}</span>
            </div>

            <div class="info-row">
                <span class="info-label">Evento / Certamen</span>
                <span class="info-value">{{ $eventoNombre }}</span>
            </div>

            @if($categoriasStr)
            <div class="info-row">
                <span class="info-label">Disciplina(s)</span>
                <span class="info-value">{{ $categoriasStr }}</span>
            </div>
            @endif

            <div class="info-row">
                <span class="info-label">Institución Emisora</span>
                <span class="info-value">Instituto Tecnológico del Norte de Nayarit</span>
            </div>

            <div class="info-row">
                <span class="info-label">Fecha de Emisión</span>
                <span class="info-value">Ruiz, Nayarit, a {{ $fechaStr }}</span>
            </div>

            <div class="info-row" style="margin-bottom: 0;">
                <span class="info-label">Autoridad Firmante</span>
                <span class="info-value">ING. EDGAR RAUL OLAGUE CRESPO - Director del Plantel</span>
            </div>
        </div>

        <!-- Footer Actions -->
        <div class="verification-footer">
            <p class="footer-text">
                Este sello digital certifica de manera irrevocable la participación, labor y resultados en el {{ $eventoNombre }}. <br>
                <strong>Tecnológico Nacional de México - Campus ITNN</strong>
            </p>
        </div>
    </div>

</body>
</html>
