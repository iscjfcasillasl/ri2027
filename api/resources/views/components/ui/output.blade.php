@props([
    'id' => null,
    'label' => null,
    'icon' => 'document-text',
    'value' => '',
    'span' => null,
])

@php
    $spanClass = match ($span) {
        'xs' => 'sm:col-span-3 lg:col-span-2',
        'sm' => 'sm:col-span-4 lg:col-span-3',
        'md' => 'sm:col-span-6 lg:col-span-4',
        'lg' => 'sm:col-span-12 lg:col-span-6',
        'full' => 'sm:col-span-12',
        default => '',
    };
@endphp

<div class="ri-field-group {{ $spanClass }}">
    @if($label)
        <span class="ri-label text-xs font-bold mb-1.5 block">{{ $label }}</span>
    @endif
    <div class="ri-input-icon-wrap">
        <span class="ri-input-icon-slot" aria-hidden="true">
            <x-ui.heroicon :name="$icon" class="w-4 h-4" />
        </span>
        <output @if($id) id="{{ $id }}" @endif {{ $attributes->merge(['class' => 'ri-input ri-input-with-icon w-full block bg-slate-50 dark:bg-slate-800/60 font-semibold']) }}>
            {{ $slot->isNotEmpty() ? $slot : $value }}
        </output>
    </div>
</div>
