@props(['title', 'subtitle' => null])

<div class="mb-5 flex flex-wrap items-start justify-between gap-3">
    <div>
        <h1 class="text-lg font-semibold text-blue-950">{{ $title }}</h1>
        @if ($subtitle)
            <p class="mt-1 text-sm text-slate-500">{{ $subtitle }}</p>
        @endif
    </div>
    <div class="flex gap-2">{{ $slot }}</div>
</div>
