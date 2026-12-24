@props(['href', 'active' => false, 'icon' => 'dashboard'])

<a href="{{ $href }}" @if ($active) aria-current="page" @endif
   @class([
       'flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm transition',
       'bg-white font-semibold text-navy' => $active,
       'text-blue-100 hover:bg-white/10 hover:text-white' => ! $active,
   ])>
    <x-icon :name="$icon" />
    {{ $slot }}
</a>
