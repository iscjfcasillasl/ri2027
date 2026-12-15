@props(['solid' => false])
@if($solid)
<svg class="w-4 h-4 shrink-0" fill="currentColor" viewBox="0 0 24 24">
    <path fill-rule="evenodd" d="M15.75 1.5a6.75 6.75 0 00-6.651 7.906c-.067.39-.239.75-.506 1.017A4.5 4.5 0 007.5 13.5v.75H6a.75.75 0 00-.75.75v1.5H3.75A.75.75 0 003 17.25v2.25c0 .414.336.75.75.75h2.25a.75.75 0 00.75-.75v-1.5h1.5a.75.75 0 00.75-.75v-1.5h.75a4.5 4.5 0 003.077-1.093c.267-.267.627-.439 1.017-.506A6.75 6.75 0 1015.75 1.5zm0 3a1.5 1.5 0 100 3 1.5 1.5 0 000-3z" clip-rule="evenodd" />
</svg>
@else
<svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 013 3m3 0a6 6 0 01-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1121.75 8.25z" />
</svg>
@endif
