@props(['title', 'subtitle' => null])

<div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
    <div class="min-w-0">
        <h1 class="text-2xl font-bold leading-tight text-tinta">{{ $title }}</h1>
        @if ($subtitle)
            <p class="mt-1 text-sm text-slate-500">{{ $subtitle }}</p>
        @endif
    </div>
    <div class="flex flex-wrap gap-2 sm:justify-end">{{ $slot }}</div>
</div>
