{{-- Parcial: Avatar institucional (foto personal / Tekí / género / monograma de siglas) · PLA-130
     Respeta preferencias_usuario.codigo_estilo_avatar y usa tokens --ri-*. --}}
@php
    $curp = $curp ?? ($user->curp ?? null);
    $name = $name ?? ($user->name ?? 'Usuario');
    $gender = $gender ?? ($user->gender ?? null);
    $tipoAvatar = $user?->tipo_avatar_efectivo ?? null;
    $avatarEfectivo = $user?->avatar_efectivo ?? null;
    $avatarStyle = $user?->avatar_style ?? 'auto';
    $avatarUrl = $avatarEfectivo ?? ($avatarUrl ?? null);
    $size = $size ?? 'md';
    $sinMarco = $sinMarco ?? false;
    $id = $id ?? 'avatar-' . ($curp ? substr($curp, 0, 8) : uniqid());

    $sizeClasses = match($size) {
        'xs' => 'w-7 h-7 text-xs',
        'sm' => 'w-8 h-8 text-xs',
        'md' => 'w-10 h-10 text-sm',
        'lg' => 'w-12 h-12 text-base',
        'xl' => 'w-16 h-16 text-xl',
        '2xl' => 'w-20 h-20 text-2xl',
        '3xl' => 'w-28 h-28 text-3xl',
        default => 'w-10 h-10 text-sm',
    };

    $initials = \App\Models\User::getUserInitials($name);
    $genderUpper = $gender ? strtoupper(trim($gender)) : null;
    $isMale = in_array($genderUpper, ['M', 'MALE', 'H', 'HOMBRE', 'MASCULINO'], true);
    $isFemale = in_array($genderUpper, ['F', 'FEMALE', 'MUJER', 'FEMENINO'], true);

    if ($tipoAvatar === 'iniciales') {
        $avatarUrl = null;
        $isMale = false;
        $isFemale = false;
    } elseif ($tipoAvatar === 'genero_masculino' || $tipoAvatar === 'genero_femenino' || $avatarStyle === 'genero') {
        $avatarUrl = null;
    } elseif ($tipoAvatar === 'teki') {
        $avatarUrl = asset('images/optimized/teki-oficial.webp');
    }

    $ariaLabel = "Avatar de usuario: " . e($name);

    $trazoMasculino = 'var(--ri-accent-hover)';
    $trazoFemenino = 'var(--ri-amber)';
    $relloBase = 'var(--ri-accent)';
    $relloPiel = 'var(--ri-surface)';
    $relloCabello = 'var(--ri-marino-950)';
@endphp

<div class="user-avatar-wrapper relative inline-flex items-center justify-center select-none"
     id="{{ $id }}"
     data-avatar-size="{{ $size }}"
     data-avatar-style="{{ $avatarStyle }}"
     data-user-initials="{{ $initials }}"
     data-user-gender="{{ $genderUpper ?? '' }}">
    @if(!empty($avatarUrl))
        <img
            src="{{ $avatarUrl }}"
            alt="{{ $ariaLabel }}"
            referrerpolicy="no-referrer"
            data-ri-avatar-img="1"
            class="{{ $sizeClasses }} {{ $sinMarco ? 'rounded-2xl object-cover shadow-sm bg-white' : 'rounded-full object-cover border-2 shadow-xs bg-white' }}"
            style="{{ $sinMarco ? '' : 'border-color: var(--ri-accent-hover);' }}"
        />
        <div
            data-ri-avatar-fallback="1"
            class="hidden {{ $sizeClasses }} {{ $sinMarco ? 'rounded-2xl' : 'rounded-full' }} font-extrabold items-center justify-center border-2 shadow-xs shrink-0 tracking-wider"
            style="background: linear-gradient(135deg, var(--ri-accent) 0%, var(--ri-primary) 100%); color: var(--ri-gold); border-color: var(--ri-accent-hover);"
            role="img"
            aria-label="{{ $ariaLabel }}"
            title="{{ $name }}"
        >
            {{ $initials }}
        </div>
    @elseif($isMale)
        {{-- Avatar Vectorial Masculino --}}
        <svg class="{{ $sizeClasses }} rounded-full shadow-xs shrink-0" viewBox="0 0 48 48" fill="none" role="img" aria-label="{{ $ariaLabel }}">
            <circle cx="24" cy="24" r="23" fill="{{ $relloBase }}" stroke="{{ $trazoMasculino }}" stroke-width="2"/>
            <circle cx="24" cy="18" r="9" fill="{{ $relloPiel }}"/>
            <path d="M12 40C12 32.5 17.5 28 24 28C30.5 28 36 32.5 36 40C33 43.5 28.5 45.5 24 45.5C19.5 45.5 15 43.5 12 40Z" fill="{{ $relloPiel }}"/>
            <path d="M16 16C16 11 19 9 24 9C29 9 32 11 32 16C32 17 31 18 31 18C29 15 26 14 24 14C22 14 19 15 17 18C17 18 16 17 16 16Z" fill="{{ $relloCabello }}"/>
        </svg>
    @elseif($isFemale)
        {{-- Avatar Vectorial Femenino --}}
        <svg class="{{ $sizeClasses }} rounded-full shadow-xs shrink-0" viewBox="0 0 48 48" fill="none" role="img" aria-label="{{ $ariaLabel }}">
            <circle cx="24" cy="24" r="23" fill="{{ $relloBase }}" stroke="{{ $trazoFemenino }}" stroke-width="2"/>
            <circle cx="24" cy="18" r="8.5" fill="{{ $relloPiel }}"/>
            <path d="M11.5 41C11.5 33 17 28.5 24 28.5C31 28.5 36.5 33 36.5 41C33.5 44 29 45.5 24 45.5C19 45.5 14.5 44 11.5 41Z" fill="{{ $relloPiel }}"/>
            <path d="M14 17C14 10 18.5 8 24 8C29.5 8 34 10 34 17C34 22 31 24 31 24C31 20 28 15 24 15C20 15 17 20 17 24C17 24 14 22 14 17Z" fill="{{ $relloCabello }}"/>
        </svg>
    @else
        {{-- Monograma de Iniciales / Siglas --}}
        <div
            class="{{ $sizeClasses }} rounded-full font-extrabold flex items-center justify-center border-2 shadow-xs shrink-0 tracking-wider"
            style="background: linear-gradient(135deg, var(--ri-accent) 0%, var(--ri-primary) 100%); color: var(--ri-gold); border-color: var(--ri-accent-hover);"
            role="img"
            aria-label="{{ $ariaLabel }}"
            title="{{ $name }}"
        >
            {{ $initials }}
        </div>
    @endif
</div>
