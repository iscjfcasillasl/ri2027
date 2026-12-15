@props([
    'id' => 'riDropzone_' . uniqid(),
    'inputId' => null,
    'name' => 'imagen',
    'label' => 'Cargar imagen',
    'categoria' => 'logo_institucional',
    'previewUrl' => null,
    'help' => null,
    'accept' => null,
    'maxMb' => null,
    'minWidth' => null,
    'minHeight' => null,
    'maxWidth' => null,
    'maxHeight' => null,
    'checkered' => true,
])

@php
    $perfilesUi = [
        'firma_sello' => ['accept' => 'image/png', 'maxMb' => 2, 'minW' => 100, 'minH' => 40, 'maxW' => 6000, 'maxH' => 6000, 'hint' => 'PNG con fondo transparente · Máx. 2 MB'],
        'logo_institucional' => ['accept' => 'image/png,image/webp,image/jpeg', 'maxMb' => 3, 'minW' => 64, 'minH' => 64, 'maxW' => 6000, 'maxH' => 6000, 'hint' => 'PNG, WebP o JPG · Máx. 3 MB'],
        'avatar_usuario' => ['accept' => 'image/jpeg,image/png,image/webp', 'maxMb' => 2, 'minW' => 200, 'minH' => 200, 'maxW' => 4096, 'maxH' => 4096, 'hint' => 'JPG, PNG o WebP · Mín. 200×200 px · Máx. 2 MB'],
        'fondo_plantilla' => ['accept' => 'image/png,image/jpeg,image/webp', 'maxMb' => 8, 'minW' => 600, 'minH' => 400, 'maxW' => 10000, 'maxH' => 10000, 'hint' => 'PNG, JPG o WebP · Alta resolución · Máx. 8 MB'],
        'evidencia_noticia' => ['accept' => 'image/png,image/jpeg,image/webp', 'maxMb' => 5, 'minW' => 100, 'minH' => 100, 'maxW' => 8000, 'maxH' => 8000, 'hint' => 'PNG, JPG o WebP · Máx. 5 MB'],
    ];
    $cfg = $perfilesUi[$categoria] ?? $perfilesUi['logo_institucional'];
    $fieldId = $inputId ?? ($id . '_input');
    $acceptAttr = $accept ?? $cfg['accept'];
    $maxMbVal = $maxMb ?? $cfg['maxMb'];
    $minWVal = $minWidth ?? $cfg['minW'];
    $minHVal = $minHeight ?? $cfg['minH'];
    $maxWVal = $maxWidth ?? $cfg['maxW'];
    $maxHVal = $maxHeight ?? $cfg['maxH'];
    $hintText = $help ?? $cfg['hint'];
@endphp

<div
    id="{{ $id }}"
    class="ri-dropzone-shell"
    data-ri-dropzone="1"
    data-categoria="{{ $categoria }}"
    data-accept="{{ $acceptAttr }}"
    data-max-mb="{{ $maxMbVal }}"
    data-min-w="{{ $minWVal }}"
    data-min-h="{{ $minHVal }}"
    data-max-w="{{ $maxWVal }}"
    data-max-h="{{ $maxHVal }}"
>
    @if($label)
        <label for="{{ $fieldId }}" class="ri-label text-xs font-bold mb-1.5 block">{{ $label }}</label>
    @endif

    <div
        class="ri-dropzone-area"
        data-ri-dropzone-area
        role="button"
        tabindex="0"
        aria-label="{{ $label }} — Arrastra una imagen o presiona para explorar"
    >
        <input
            type="file"
            id="{{ $fieldId }}"
            name="{{ $name }}"
            accept="{{ $acceptAttr }}"
            class="sr-only"
            data-ri-dropzone-input
        >

        <div class="ri-dropzone-preview-wrap {{ $checkered ? 'ri-checkered-bg' : '' }} {{ $previewUrl ? '' : 'hidden' }}" data-ri-dropzone-preview-wrap>
            <img
                src="{{ $previewUrl ?: '' }}"
                alt="Vista previa de imagen seleccionada"
                class="ri-dropzone-preview-img"
                data-ri-dropzone-preview-img
            >
        </div>

        <div class="ri-dropzone-empty {{ $previewUrl ? 'hidden' : '' }}" data-ri-dropzone-empty>
            <span class="ri-dropzone-icon-badge" aria-hidden="true">
                <x-ui.heroicon name="cloud-arrow-up" class="w-6 h-6" />
            </span>
            <p class="ri-dropzone-title">Arrastra y suelta tu imagen aquí</p>
            <p class="ri-dropzone-subtitle">o haz clic para explorar desde tu dispositivo</p>
            <p class="ri-dropzone-hint">{{ $hintText }}</p>
        </div>
    </div>

    <div class="ri-dropzone-actions" data-ri-dropzone-actions>
        <span class="ri-dropzone-meta" data-ri-dropzone-meta>{{ $previewUrl ? 'Imagen cargada' : $hintText }}</span>
        <div class="flex items-center gap-2">
            <button type="button" class="ri-btn ri-btn-outline text-xs py-1.5 px-3 inline-flex items-center gap-1.5" data-ri-dropzone-browse>
                <x-ui.heroicon name="photo" class="w-4 h-4" />
                <span>Reemplazar / Explorar</span>
            </button>
            <button type="button" class="ri-btn ri-btn-danger-outline text-xs py-1.5 px-3 inline-flex items-center gap-1.5 {{ $previewUrl ? '' : 'hidden' }}" data-ri-dropzone-clear>
                <x-ui.heroicon name="trash" class="w-4 h-4" />
                <span>Quitar</span>
            </button>
        </div>
    </div>

    <p class="ri-field-error hidden mt-1.5 text-xs font-semibold" role="alert" data-ri-dropzone-error></p>
</div>
