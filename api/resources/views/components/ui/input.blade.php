@props([
    'id' => null,
    'name' => null,
    'label' => null,
    'type' => 'text',
    'icon' => 'document-text',
    'value' => null,
    'help' => null,
    'error' => null,
    'required' => false,
    'span' => null,
])

@php
    $inputId = $id ?? ($name ? 'ri_field_' . $name : 'ri_field_' . uniqid());
    $helpId = $help ? $inputId . '_help' : null;
    $errorId = $error ? $inputId . '_error' : null;
    $describedBy = trim(implode(' ', array_filter([$helpId, $errorId])));
    $spanClass = match ($span) {
        'xs' => 'sm:col-span-3 lg:col-span-2',
        'sm' => 'sm:col-span-4 lg:col-span-3',
        'md' => 'sm:col-span-6 lg:col-span-4',
        'lg' => 'sm:col-span-12 lg:col-span-6',
        'full' => 'sm:col-span-12',
        default => '',
    };
@endphp

<div class="ri-field-group {{ $spanClass }} {{ $error ? 'is-invalid' : '' }}">
    @if($label)
        <label for="{{ $inputId }}" class="ri-label text-xs font-bold mb-1.5 block">
            {{ $label }}@if($required) <span class="ri-required-mark" aria-hidden="true">*</span>@endif
        </label>
    @endif

    <div class="ri-input-icon-wrap group">
        <span class="ri-input-icon-slot" aria-hidden="true">
            <x-ui.heroicon :name="$icon" class="w-4 h-4" />
        </span>
        <input
            type="{{ $type }}"
            id="{{ $inputId }}"
            @if($name) name="{{ $name }}" @endif
            @if(!is_null($value)) value="{{ $value }}" @endif
            @if($required) required @endif
            @if($error) aria-invalid="true" @endif
            @if($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
            {{ $attributes->merge(['class' => 'ri-input ri-input-with-icon w-full']) }}
        >
    </div>

    @if($help)
        <p id="{{ $helpId }}" class="ri-help mt-1 text-[11px]">{{ $help }}</p>
    @endif
    @if($error)
        <p id="{{ $errorId }}" class="ri-field-error mt-1 text-[11px] font-semibold" role="alert">{{ $error }}</p>
    @endif
</div>
