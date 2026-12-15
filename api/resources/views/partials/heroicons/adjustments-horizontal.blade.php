@props(['solid' => false])
@if($solid)
<svg class="w-4 h-4 shrink-0" fill="currentColor" viewBox="0 0 24 24">
    <path fill-rule="evenodd" d="M3 6.75A.75.75 0 013.75 6h2.802a3.75 3.75 0 017.396 0h6.302a.75.75 0 010 1.5h-6.302a3.75 3.75 0 01-7.396 0H3.75A.75.75 0 013 6.75zm12 5.25a.75.75 0 000 1.5h5.25a.75.75 0 000-1.5H15zm-3.25 0a3.75 3.75 0 00-7.396 0H3.75a.75.75 0 000 1.5h.604a3.75 3.75 0 007.396 0H11.75zM3 17.25a.75.75 0 01.75-.75h11.802a3.75 3.75 0 017.396 0h.302a.75.75 0 010 1.5h-.302a3.75 3.75 0 01-7.396 0H3.75a.75.75 0 01-.75-.75z" clip-rule="evenodd" />
</svg>
@else
<svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75" />
</svg>
@endif
