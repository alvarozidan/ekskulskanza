@props(['variant' => 'primary', 'size' => 'md', 'href' => null, 'type' => 'button'])

@php
    $base = 'inline-flex items-center justify-center whitespace-nowrap rounded-lg font-medium transition-colors ';
    $ukuran = match ($size) {
        'sm' => 'min-h-9 px-3 text-xs lg:min-h-8',
        default => 'min-h-10 px-4 text-sm',
    };
    $warna = match ($variant) {
        'primary' => 'bg-royal text-white hover:bg-royal-dark',
        'danger' => 'bg-red-600 text-white hover:bg-red-700',
        default => 'border border-slate-200 bg-white text-tinta hover:bg-permukaan',
    };
    $class = $base.$ukuran.' '.$warna;
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $class]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $class]) }}>{{ $slot }}</button>
@endif
