@props(['variant' => 'primary', 'size' => 'md', 'href' => null, 'type' => 'button'])

@php
    $base = 'inline-flex items-center justify-center rounded-lg font-medium transition ';
    $ukuran = match ($size) {
        'sm' => 'px-2.5 py-1 text-xs',
        default => 'px-3.5 py-2 text-sm',
    };
    $warna = match ($variant) {
        'primary' => 'bg-blue-950 text-white hover:bg-blue-900',
        'danger' => 'bg-white text-red-600 ring-1 ring-red-200 hover:bg-red-50',
        default => 'bg-white text-slate-700 ring-1 ring-slate-300 hover:bg-slate-50',
    };
    $class = $base.$ukuran.' '.$warna;
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $class]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $class]) }}>{{ $slot }}</button>
@endif
