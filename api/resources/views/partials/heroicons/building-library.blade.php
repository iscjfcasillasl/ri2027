@props(['solid' => false])
@if($solid)
<svg class="w-5 h-5 shrink-0" fill="currentColor" viewBox="0 0 24 24">
    <path fill-rule="evenodd" d="M11.584 2.376a.75.75 0 01.832 0l9 6a.75.75 0 11-.832 1.248L12 3.901 3.416 9.624a.75.75 0 01-.832-1.248l9-6z" clip-rule="evenodd" />
    <path fill-rule="evenodd" d="M20.25 10.332v9.918H21a.75.75 0 010 1.5H3a.75.75 0 010-1.5h.75v-9.918a.75.75 0 011.5 0v9.918h3v-9.918a.75.75 0 011.5 0v9.918h4.5v-9.918a.75.75 0 011.5 0v9.918h3v-9.918a.75.75 0 011.5 0z" clip-rule="evenodd" />
</svg>
@else
<svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
    <path stroke-linecap="round" stroke-linejoin="round" d="M12 21v-8.25M15.75 21v-8.25M8.25 21v-8.25M3 9l9-6 9 6m-1.5 12V10.332A48.36 48.36 0 0012 9.75c-2.551 0-5.056.2-7.5.582V21M3 21h18M12 6.75h.008v.008H12V6.75z" />
</svg>
@endif
