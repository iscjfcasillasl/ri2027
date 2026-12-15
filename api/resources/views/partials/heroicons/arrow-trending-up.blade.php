@props(['solid' => false])
@if($solid)
<svg class="w-4 h-4 shrink-0" fill="currentColor" viewBox="0 0 24 24">
    <path fill-rule="evenodd" d="M15.22 6.22a.75.75 0 011.06 0l4.25 4.25a.75.75 0 010 1.06l-4.25 4.25a.75.75 0 01-1.06-1.06L17.94 12l-2.72-2.72a.75.75 0 010-1.06z" clip-rule="evenodd" />
    <path fill-rule="evenodd" d="M3.75 12a.75.75 0 01.75-.75h14.69a.75.75 0 010 1.5H4.5a.75.75 0 01-.75-.75z" clip-rule="evenodd" />
</svg>
@else
<svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18L9 11.25l4.306 4.307a11.95 11.95 0 015.814-5.519l2.74-1.22m0 0l-5.94-2.28m5.94 2.28l-2.28 5.941" />
</svg>
@endif
