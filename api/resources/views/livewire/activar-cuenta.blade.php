{{-- Activación de cuenta y enrolamiento MFA · PLA-041
     Se renderiza dentro de `layouts.app` (shell sobrio); todo el módulo vive en
     tarjetas del tema para que funcione en claro y oscuro. Conserva props,
     eventos Livewire y textos institucionales. --}}
<div class="ri-page w-full max-w-2xl mx-auto space-y-6 ri-text">

    <!-- ENCABEZADO INSTITUCIONAL -->
    <div class="ri-card p-6 text-center">
        <span class="inline-flex items-center justify-center w-14 h-14 rounded-2xl mx-auto mb-3 text-2xl"
              style="background: linear-gradient(135deg, var(--ri-accent) 0%, var(--ri-primary) 100%); color: var(--ri-gold); box-shadow: var(--shadow-natural);"
              aria-hidden="true">🦎</span>
        <span class="ri-badge ri-badge-accent">TecNM Campus Norte de Nayarit • Seguridad Institucional</span>
        <h1 class="ri-page-title mt-2" style="color: var(--ri-text);">
            Activación de Cuenta y Seguridad <span class="ri-text-gold">MFA</span>
        </h1>
        <p class="text-xs sm:text-sm ri-text-muted mt-1">
            Plataforma Oficial Reto Iguana • Protocolo de Contraseña Fuerte y Autenticación de Dos Factores
        </p>
    </div>

    <!-- CASO 1: TOKEN INVÁLIDO O EXPIRADO -->
    @if (!$token_valido && !$activacion_completada)
        <div class="ri-card p-8 text-center space-y-4">
            <span class="inline-flex items-center justify-center w-12 h-12 rounded-full mx-auto text-2xl border"
                  style="background-color: var(--ri-naranja-50); color: var(--ri-danger); border-color: var(--ri-naranja-200);"
                  aria-hidden="true">⚠️</span>
            <h2 class="ri-section-title">Enlace de Activación Inválido o Expirado</h2>
            <p class="text-sm ri-text-muted">
                El token de confirmación proporcionado no existe o ha superado el tiempo límite de validez reglamentario (3 días naturales).
            </p>
            <div class="pt-2">
                <a href="{{ url('/') }}" class="ri-btn ri-btn-secondary">
                    <span aria-hidden="true">←</span> Regresar al Inicio de Sesión
                </a>
            </div>
        </div>

    <!-- CASO 2: ACTIVACIÓN COMPLETADA CON ÉXITO -->
    @elseif ($activacion_completada)
        <div class="ri-card p-8 text-center space-y-5">
            <span class="inline-flex items-center justify-center w-16 h-16 rounded-full mx-auto text-3xl"
                  style="background-color: var(--ri-accent-soft); color: var(--ri-accent); border: 1px solid var(--ri-iguana-200); box-shadow: var(--shadow-natural);"
                  aria-hidden="true">✓</span>
            <div>
                <span class="ri-badge ri-badge-accent">Cuenta Verificada y Activa</span>
                <h2 class="ri-section-title mt-2">¡Activación Exitosa!</h2>
                <p class="text-sm ri-text-muted mt-1">
                    Tu contraseña segura ha sido establecida y la autenticación multifactor (MFA) se encuentra formalmente vinculada.
                </p>
            </div>

            <!-- Tarjeta de Código de Recuperación -->
            <div class="rounded-xl p-5 text-left space-y-2"
                 style="background-color: var(--ri-amber-soft); border: 1px solid var(--ri-oro-300);">
                <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider ri-text-gold">
                    <span aria-hidden="true">⚠️</span> Código de Recuperación de Emergencia
                </div>
                <p class="text-[11px] ri-text-muted">
                    Conserva este código en un lugar seguro. Te permitirá recuperar el acceso a tu cuenta institucional en caso de extraviar tu aplicación de autenticación:
                </p>
                <div class="p-3 rounded-lg border text-center font-mono text-lg font-black tracking-widest select-all ri-text"
                     style="background-color: var(--ri-surface); border-color: var(--ri-oro-300);">
                    {{ $codigo_recuperacion }}
                </div>
            </div>

            <div class="pt-2">
                <a href="{{ $url_destino }}" class="ri-btn ri-btn-primary w-full">
                    <span aria-hidden="true">🚀</span> Ingresar a mi Panel Institucional
                </a>
            </div>
        </div>

    <!-- CASO 3: FORMULARIO DE ACTIVACIÓN (PASO 1 CONTRASEÑA + PASO 2 MFA) -->
    @else
        <form wire:submit="activarCuenta" class="ri-card p-6 sm:p-8 space-y-6">

            <!-- Datos del Usuario a Confirmar -->
            <div class="rounded-xl p-4 flex items-center justify-between gap-3 text-xs"
                 style="background-color: var(--ri-surface-muted); border: 1px solid var(--ri-border);">
                <div class="min-w-0">
                    <span class="block uppercase tracking-wider text-[10px] ri-text-soft">Usuario:</span>
                    <strong class="block truncate ri-text">{{ $usuario->persona?->nombre_completo ?? $usuario->correo_acceso }}</strong>
                    <span class="block text-[11px] font-mono ri-text-accent">{{ $usuario->correo_acceso }}</span>
                </div>
                <span class="ri-badge ri-badge-muted font-mono uppercase shrink-0">
                    Rol: {{ $usuario->codigo_rol }}
                </span>
            </div>

            <!-- SECCIÓN 1: CREACIÓN DE CONTRASEÑA SEGURA (8 A 14 CARACTERES) -->
            <div class="space-y-3">
                <h3 class="ri-section-kicker flex items-center gap-1.5">
                    <span>1.</span> Establece tu Contraseña Segura
                </h3>
                <p class="text-[11px] ri-text-muted">
                    Por disposición institucional, la contraseña debe contener estrictamente entre <strong>8 y 14 caracteres</strong> alfanuméricos y símbolos especiales.
                </p>

                <div class="ri-field" x-data="{ mostrar: false }">
                    <label class="ri-label" for="activar_contrasena">Nueva Contraseña:</label>
                    <div class="relative w-full">
                        <input :type="mostrar ? 'text' : 'password'"
                               type="password"
                               id="activar_contrasena"
                               wire:model.live="contrasena"
                               placeholder="Ej. Iguana#2026*"
                               maxlength="14"
                               class="ri-input font-mono pr-10 w-full">
                        <button type="button" @click="mostrar = !mostrar"
                                class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 transition cursor-pointer"
                                aria-label="Alternar visibilidad de contraseña">
                            <i class="fas text-xs" :class="mostrar ? 'fa-eye-slash' : 'fa-eye'"></i>
                        </button>
                    </div>
                    @error('contrasena')
                        <span class="ri-error block">{{ $message }}</span>
                    @enderror
                </div>

                <div class="ri-field" x-data="{ mostrarConf: false }">
                    <label class="ri-label" for="activar_contrasena_confirmacion">Confirmar Contraseña:</label>
                    <div class="relative w-full">
                        <input :type="mostrarConf ? 'text' : 'password'"
                               type="password"
                               id="activar_contrasena_confirmacion"
                               wire:model.live="contrasena_confirmation"
                               placeholder="Repite la contraseña"
                               maxlength="14"
                               class="ri-input font-mono pr-10 w-full">
                        <button type="button" @click="mostrarConf = !mostrarConf"
                                class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 transition cursor-pointer"
                                aria-label="Alternar visibilidad de contraseña">
                            <i class="fas text-xs" :class="mostrarConf ? 'fa-eye-slash' : 'fa-eye'"></i>
                        </button>
                    </div>
                    @error('contrasena_confirmation')
                        <span class="ri-error block">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Checklist de Validación de Reglas en Tiempo Real -->
                <div class="rounded-xl p-3 text-[11px] space-y-1.5 font-mono"
                     style="background-color: var(--ri-surface-muted); border: 1px solid var(--ri-border);">
                    @php
                        $len = strlen($contrasena);
                        $tieneLen = ($len >= 8 && $len <= 14);
                        $tieneMayus = (bool) preg_match('/[A-Z]/', $contrasena);
                        $tieneMinus = (bool) preg_match('/[a-z]/', $contrasena);
                        $tieneNum = (bool) preg_match('/[0-9]/', $contrasena);
                        $tieneEsp = (bool) preg_match('/[@$!%*?&#^._-]/', $contrasena);
                        $coinciden = (!empty($contrasena) && $contrasena === $contrasena_confirmation);
                        $ok = 'font-semibold ri-text-accent';
                        $pendiente = 'ri-text-soft';
                    @endphp

                    <div class="flex items-center gap-2 {{ $tieneLen ? $ok : $pendiente }}">
                        <span aria-hidden="true">{{ $tieneLen ? '✓' : '○' }}</span>
                        <span>Longitud entre 8 y 14 caracteres (actual: {{ $len }})</span>
                    </div>
                    <div class="flex items-center gap-2 {{ $tieneMayus ? $ok : $pendiente }}">
                        <span aria-hidden="true">{{ $tieneMayus ? '✓' : '○' }}</span>
                        <span>Al menos una letra mayúscula (A-Z)</span>
                    </div>
                    <div class="flex items-center gap-2 {{ $tieneMinus ? $ok : $pendiente }}">
                        <span aria-hidden="true">{{ $tieneMinus ? '✓' : '○' }}</span>
                        <span>Al menos una letra minúscula (a-z)</span>
                    </div>
                    <div class="flex items-center gap-2 {{ $tieneNum ? $ok : $pendiente }}">
                        <span aria-hidden="true">{{ $tieneNum ? '✓' : '○' }}</span>
                        <span>Al menos un número (0-9)</span>
                    </div>
                    <div class="flex items-center gap-2 {{ $tieneEsp ? $ok : $pendiente }}">
                        <span aria-hidden="true">{{ $tieneEsp ? '✓' : '○' }}</span>
                        <span>Al menos un símbolo especial (@ $ ! % * ? & # ^ . _ -)</span>
                    </div>
                    <div class="flex items-center gap-2 {{ $coinciden ? $ok : $pendiente }}">
                        <span aria-hidden="true">{{ $coinciden ? '✓' : '○' }}</span>
                        <span>Las contraseñas coinciden</span>
                    </div>
                </div>
            </div>

            <!-- SECCIÓN 2: VINCULACIÓN Y VERIFICACIÓN MFA (TOTP RFC 6238) -->
            <div class="pt-4 space-y-3" style="border-top: 1px solid var(--ri-border);">
                <h3 class="ri-section-kicker flex items-center gap-1.5">
                    <span>2.</span> Enrolamiento Obligatorio de MFA (Doble Factor)
                </h3>
                <p class="text-[11px] ri-text-muted">
                    Añade esta cuenta a tu aplicación de autenticación (Google Authenticator, Microsoft Authenticator o compatible) ingresando la clave Base32:
                </p>

                <!-- Clave Secreta Base32 -->
                <div class="p-3 rounded-xl text-center"
                     style="background-color: var(--ri-surface-muted); border: 1px solid var(--ri-border);">
                    <span class="text-[10px] uppercase tracking-widest block font-bold mb-1 ri-text-soft">Clave de Configuración Manual (Base32)</span>
                    <code class="text-sm sm:text-base font-mono font-bold tracking-wider select-all ri-text-accent">
                        {{ $secreto_totp }}
                    </code>
                </div>

                <!-- Código de Verificación Actual de 6 Dígitos -->
                <div class="ri-field">
                    <label class="ri-label" for="activar_codigo_totp">
                        Ingresa el Código de 6 Dígitos de tu Aplicación MFA:
                    </label>
                    <input type="text"
                           id="activar_codigo_totp"
                           wire:model="codigo_totp"
                           placeholder="Ej. 123456"
                           maxlength="6"
                           class="ri-input text-center tracking-widest text-2xl font-mono font-black">
                    @error('codigo_totp')
                        <span class="ri-error block text-center">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <!-- BOTÓN PRINCIPAL DE ACTIVACIÓN -->
            <div class="pt-2">
                <button type="submit" class="ri-btn ri-btn-primary w-full">
                    <span aria-hidden="true">🛡️</span> Activar Cuenta y Confirmar Seguridad MFA
                </button>
            </div>

        </form>
    @endif

</div>
