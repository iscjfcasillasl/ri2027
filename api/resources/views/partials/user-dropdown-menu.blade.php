{{-- Parcial: Menú desplegable de usuario del shell institucional · PLA-041
     Superficies, bordes y acentos desde tokens --ri-*; ids y JS conservados. --}}
@php
    $user = $user ?? (auth('web')->user() ?? auth('api')->user());
    $curp = $user?->curp ?? '';
    $name = $user?->name ?? 'Usuario';
    $email = $user?->email ?? '';
    $roleLabel = $user?->rol_etiqueta ?? 'Perfil Institucional';
    $gender = $user?->gender ?? null;
    $avatarUrl = $user?->avatar_efectivo ?? ($user?->avatar_url ?? null);
    $rbacDropdownService = app(\App\Services\Rbac\RbacAutorizacionService::class);
    $esSuperAdmin = $rbacDropdownService->esUsuarioRealSuperAdmin($user) || in_array($rbacDropdownService->obtenerRolEfectivo($user), ['SUPER_ADMIN', 'ADM'], true);
@endphp

<div class="user-dropdown-container relative" id="userDropdownContainer">
    {{-- Botón de Activación con Avatar e Identidad Nítida --}}
    <button
        type="button"
        id="userMenuButton"
        onclick="toggleUserMenu()"
        aria-haspopup="true"
        aria-expanded="false"
        aria-label="Abrir menú de usuario para {{ $name }}"
        class="header-icon-btn flex items-center gap-2.5 px-2.5 py-1.5 rounded-xl transition-all duration-150 focus:outline-none cursor-pointer select-none group"
    >
        <span class="rounded-full inline-flex transition-all duration-200" style="box-shadow: 0 0 0 2px var(--ri-accent-hover);">
            @include('partials.user-avatar', [
                'user' => $user,
                'name' => $name,
                'gender' => $gender,
                'avatarUrl' => $avatarUrl,
                'size' => 'sm'
            ])
        </span>
        <span class="hidden md:flex flex-col text-left">
            <span class="text-xs font-black truncate max-w-[170px] leading-tight header-text-main" id="topbarUserName">
                {{ $name }}
            </span>
            <span class="text-[10px] font-bold uppercase tracking-wider truncate max-w-[170px] leading-tight mt-0.5 ri-text-accent" id="topbarUserRole">
                {{ $roleLabel }}
            </span>
        </span>
        <svg class="w-4 h-4 hidden md:block transition-transform duration-200 group-hover:translate-y-0.5 header-icon-btn" id="userMenuChevron" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
        </svg>
    </button>

    {{-- Menú Desplegable Popover Estilizado y Minimalista --}}
    <div
        id="userDropdownMenu"
        class="hidden absolute right-0 mt-3 w-80 sm:w-88 ri-card z-60 origin-top-right transition-all transform duration-150 p-2 overflow-hidden ri-text shadow-2xl"
        style="z-index: 100;"
        role="menu"
        aria-orientation="vertical"
        aria-labelledby="userMenuButton"
    >
        {{-- Encabezado con datos del usuario en tarjeta suave --}}
        <div class="rounded-xl p-3.5 mb-2" style="background-color: var(--ri-surface-muted); border: 1px solid var(--ri-border-subtle);">
            <div class="flex items-center gap-3">
                <span class="shrink-0 rounded-full inline-flex" style="box-shadow: 0 0 0 2px var(--ri-accent);">
                    @include('partials.user-avatar', [
                        'user' => $user,
                        'name' => $name,
                        'gender' => $gender,
                        'avatarUrl' => $avatarUrl,
                        'size' => 'md'
                    ])
                </span>
                <div class="overflow-hidden flex-1 min-w-0">
                    <p class="text-sm font-extrabold truncate ri-text" id="menuUserName">{{ $name }}</p>
                    <p class="text-xs truncate mt-0.5 ri-text-soft" id="menuUserEmail">{{ $email }}</p>
                    <div class="mt-1.5 flex items-center gap-1.5">
                        <span class="ri-badge ri-badge-accent">
                            <span class="w-1.5 h-1.5 rounded-full animate-pulse" style="background-color: var(--ri-accent);"></span>
                            {{ $roleLabel }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Opciones del Menú con Curvas Suaves y Contraste Nítido --}}
        <div class="space-y-1 py-1">
            <a
                href="#perfil"
                onclick="cargarModuloAsincrono('perfil'); closeUserMenu(); return false;"
                class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-bold ri-text hover:bg-[var(--ri-surface-muted)] hover:text-[var(--ri-accent)] transition group"
                role="menuitem"
            >
                <span class="w-8 h-8 rounded-lg flex items-center justify-center transition shrink-0" style="background-color: var(--ri-surface-subtle); color: var(--ri-icon-muted);">
                    <i class="fas fa-user-circle text-sm" aria-hidden="true"></i>
                </span>
                <span class="flex-1">
                    <span class="block">Mi Perfil Institucional</span>
                    <span class="text-[10px] font-medium block ri-text-soft">Datos de plantel e identidad</span>
                </span>
            </a>

            @if(str_starts_with(strtoupper((string) $curp), 'DEMO'))
            <a
                href="{{ route('sandbox.acceso') }}"
                class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-bold ri-text hover:bg-[var(--ri-surface-muted)] hover:text-[var(--ri-accent)] transition group"
                role="menuitem"
            >
                <span class="w-8 h-8 rounded-lg flex items-center justify-center transition shrink-0" style="background-color: var(--ri-surface-subtle); color: var(--ri-accent-ink);">
                    <i class="fas fa-repeat text-sm" aria-hidden="true"></i>
                </span>
                <span class="flex-1">
                    <span class="block">Cambiar perfil de prueba</span>
                    <span class="text-[10px] font-medium block ri-text-soft">Seleccionar otro alumno o rol</span>
                </span>
            </a>
            @endif

            @if($esSuperAdmin)
            <a
                href="#tipos-usuario"
                onclick="cargarModuloAsincrono('tipos-usuario'); closeUserMenu(); return false;"
                class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-bold ri-text hover:bg-[var(--ri-surface-muted)] hover:text-[var(--ri-accent)] transition group"
                role="menuitem"
            >
                <span class="w-8 h-8 rounded-lg flex items-center justify-center transition shrink-0" style="background-color: var(--ri-accent-soft); color: var(--ri-accent-ink);">
                    <i class="fas fa-users-cog text-sm" aria-hidden="true"></i>
                </span>
                <span class="flex-1">
                    <span class="block">Tipos de Usuario y Roles</span>
                    <span class="text-[10px] font-medium block ri-text-soft">Matriz de permisos y funciones</span>
                </span>
            </a>
            @endif

            @if($esSuperAdmin)
            <a
                href="#perfil-institucional"
                onclick="cargarModuloAsincrono('perfil-institucional'); closeUserMenu(); return false;"
                class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-bold ri-text hover:bg-[var(--ri-surface-muted)] hover:text-[var(--ri-accent)] transition group"
                role="menuitem"
            >
                <span class="w-8 h-8 rounded-lg flex items-center justify-center transition shrink-0" style="background-color: var(--ri-surface-subtle); color: var(--ri-icon-muted);">
                    <i class="fas fa-building-columns text-sm" aria-hidden="true"></i>
                </span>
                <span class="flex-1">
                    <span class="block">Perfil Institucional ITNN</span>
                    <span class="text-[10px] font-medium block ri-text-soft">Sede anfitriona y convocatoria</span>
                </span>
            </a>
            @endif

            {{-- Selector de Modo de Tema Integrado y Elegante --}}
            <div class="p-2.5 my-1.5 rounded-xl" style="background-color: var(--ri-surface-muted); border: 1px solid var(--ri-border-subtle);">
                <span class="text-[10px] font-black uppercase tracking-wider block mb-2 px-1 ri-text-soft">
                    Tema de Interfaz
                </span>
                <div class="grid grid-cols-3 gap-1.5 p-1 rounded-xl border text-center" style="background-color: var(--ri-surface); border-color: var(--ri-border);">
                    <button
                        type="button"
                        onclick="setPlatformTheme('light')"
                        id="themeBtnLight"
                        class="px-2 py-1.5 text-[11px] font-extrabold rounded-lg transition ri-text hover:bg-[var(--ri-accent-soft)] hover:text-[var(--ri-accent)] flex items-center justify-center gap-1 cursor-pointer"
                        title="Modo Claro"
                    >
                        <span aria-hidden="true">☀️</span> <span>Claro</span>
                    </button>
                    <button
                        type="button"
                        onclick="setPlatformTheme('dark')"
                        id="themeBtnDark"
                        class="px-2 py-1.5 text-[11px] font-extrabold rounded-lg transition ri-text hover:bg-[var(--ri-accent-soft)] hover:text-[var(--ri-accent)] flex items-center justify-center gap-1 cursor-pointer"
                        title="Modo Oscuro"
                    >
                        <span aria-hidden="true">🌙</span> <span>Oscuro</span>
                    </button>
                    <button
                        type="button"
                        onclick="setPlatformTheme('system')"
                        id="themeBtnSystem"
                        class="px-2 py-1.5 text-[11px] font-extrabold rounded-lg transition ri-text hover:bg-[var(--ri-accent-soft)] hover:text-[var(--ri-accent)] flex items-center justify-center gap-1 cursor-pointer"
                        title="Seguir Sistema"
                    >
                        <span aria-hidden="true">💻</span> <span>Auto</span>
                    </button>
                </div>
            </div>

            <a
                href="#soporte"
                onclick="cargarModuloAsincrono('soporte'); closeUserMenu(); return false;"
                class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-bold ri-text hover:bg-[var(--ri-surface-muted)] hover:text-[var(--ri-accent)] transition group"
                role="menuitem"
            >
                <span class="w-8 h-8 rounded-lg flex items-center justify-center transition shrink-0" style="background-color: var(--ri-amber-soft); color: var(--ri-amber);">
                    <i class="fas fa-headset text-sm" aria-hidden="true"></i>
                </span>
                <span class="flex-1">
                    <span class="block">Mesa de Ayuda / Soporte</span>
                    <span class="text-[10px] font-medium block ri-text-soft">Canales oficiales y asistencia</span>
                </span>
            </a>
        </div>

        {{-- Cerrar Sesión con botón destacado y seguro --}}
        <div class="pt-2 mt-1" style="border-top: 1px solid var(--ri-border-subtle);">
            <button
                type="button"
                onclick="cerrarSesionPlataforma()"
                class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-black transition text-left cursor-pointer group ri-text hover:bg-[var(--ri-danger-soft)] hover:text-[var(--ri-danger-ink)]"
                role="menuitem"
            >
                <span class="w-8 h-8 rounded-lg flex items-center justify-center transition shrink-0" style="background-color: var(--ri-danger-soft); color: var(--ri-danger-ink);">
                    <i class="fas fa-sign-out-alt text-sm" aria-hidden="true"></i>
                </span>
                <span class="flex-1">
                    <span class="block">Cerrar Sesión Segura</span>
                    <span class="text-[10px] font-medium block" style="color: var(--ri-danger-ink); opacity: .9;">Finalizar sesión en este dispositivo</span>
                </span>
            </button>
        </div>
    </div>
</div>
