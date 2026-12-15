@props([
    'icon' => 'pencil-square',
    'label' => 'Acción',
    'variant' => 'neutral',
    'type' => 'button',
])

@php
    $variantClass = match ($variant) {
        'primary' => 'border-[var(--ri-primary)] text-[var(--ri-primary)] hover:bg-[var(--ri-primary)] hover:text-white',
        'accent'  => 'border-teal-600 text-teal-700 dark:text-teal-300 hover:bg-teal-600 hover:text-white',
        'danger'  => 'border-red-200 dark:border-red-800 text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-950/40',
        'success' => 'border-emerald-300 dark:border-emerald-700 text-emerald-700 dark:text-emerald-300 hover:bg-emerald-50 dark:hover:bg-emerald-950/40',
        default   => 'border-slate-300 dark:border-slate-600 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700',
    };
@endphp

<button
    type="{{ $type }}"
    title="{{ $label }}"
    aria-label="{{ $label }}"
    {{ $attributes->merge(['class' => "inline-flex items-center justify-center w-8 h-8 rounded-lg border transition cursor-pointer {$variantClass}"]) }}
>
    <x-ui.heroicon :name="$icon" class="w-4 h-4" />
</button>
