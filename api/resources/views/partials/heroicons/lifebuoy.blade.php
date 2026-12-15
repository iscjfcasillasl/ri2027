@props(['solid' => false])
@if($solid)
<svg class="w-5 h-5 shrink-0" fill="currentColor" viewBox="0 0 24 24">
    <path fill-rule="evenodd" d="M12 2.25c-5.385 0-9.75 4.365-9.75 9.75s4.365 9.75 9.75 9.75 9.75-4.365 9.75-9.75S17.385 2.25 12 2.25zM6.262 6.072a8.25 8.25 0 0110.597-.887l-2.428 2.428a4.875 4.875 0 00-5.741.887L6.262 6.072zm-1.074 1.839l2.428 2.428a4.875 4.875 0 00-.887 5.741l-2.428 2.428a8.25 8.25 0 01.887-10.597zm12.55 10.017a8.25 8.25 0 01-10.597.887l2.428-2.428a4.875 4.875 0 005.741-.887l2.428 2.428zm1.074-1.839l-2.428-2.428a4.875 4.875 0 00.887-5.741l2.428-2.428a8.25 8.25 0 01-.887 10.597zM12 14.25a2.25 2.25 0 100-4.5 2.25 2.25 0 000 4.5z" clip-rule="evenodd" />
</svg>
@else
<svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
</svg>
@endif
