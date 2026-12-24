@props(['name'])

@php
    $path = match ($name) {
        'dashboard' => 'M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z',
        'ekskul' => 'M12 3l9 5-9 5-9-5zM7 11v5c3 3 7 3 10 0v-5',
        'kalender' => 'M4 6h16v14H4zM4 10h16M8 3v4M16 3v4',
        'siswa' => 'M12 12a4 4 0 100-8 4 4 0 000 8zM5 20c1-4 4-5 7-5s6 1 7 5',
        'pengguna' => 'M9 11a3 3 0 100-6 3 3 0 000 6zM3 20c0-4 3-6 6-6s6 2 6 6M16 5a3 3 0 010 6M17 14c2 1 4 3 4 6',
        'kunci' => 'M6 11h12v9H6zM9 11V8a3 3 0 016 0v3',
        'keluar' => 'M10 5H5v14h5M14 8l4 4-4 4M9 12h9',
        'menu' => 'M4 6h16M4 12h16M4 18h16',
        default => 'M5 12h14',
    };
@endphp

<svg {{ $attributes->merge(['class' => 'h-5 w-5 shrink-0']) }} viewBox="0 0 24 24" fill="none"
     stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <path d="{{ $path }}" />
</svg>
