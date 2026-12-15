@props(['solid' => false])
@if($solid)
<svg class="w-5 h-5 shrink-0" fill="currentColor" viewBox="0 0 24 24">
    <path fill-rule="evenodd" d="M7.502 6h7.128A3.375 3.375 0 0118 9.375v9.375a3 3 0 01-3 3H6a3 3 0 01-3-3V9.375m4.502-3.375A3.375 3.375 0 0010.875 3h2.25a3.375 3.375 0 003.375 3m-9 0h9m-9 6.75h9m-9 3.75h5.25" clip-rule="evenodd" />
</svg>
@else
<svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A48.667 48.667 0 007.5 4.125C6.368 4.218 5.523 5.18 5.523 6.317V19.5a2.25 2.25 0 002.25 2.25h1.5" />
</svg>
@endif
