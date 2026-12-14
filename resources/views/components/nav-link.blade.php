@props(['href', 'active' => false])

<a href="{{ $href }}"
   @class([
       'flex items-center rounded-lg px-3 py-2 text-sm transition',
       'bg-blue-900 font-medium text-white' => $active,
       'text-blue-200 hover:bg-blue-900/60 hover:text-white' => ! $active,
   ])>
    {{ $slot }}
</a>
