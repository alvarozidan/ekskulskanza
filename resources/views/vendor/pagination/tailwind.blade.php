@if ($paginator->hasPages())
    @php
        $sekarang = $paginator->currentPage();
        $akhir = $paginator->lastPage();

        // Cukup tampilkan: halaman pertama, sekitar halaman sekarang, dan terakhir.
        $nomor = collect([1, $sekarang - 1, $sekarang, $sekarang + 1, $akhir])
            ->filter(fn ($n) => $n >= 1 && $n <= $akhir)
            ->unique()->sort()->values();

        $tombol = 'inline-flex h-9 min-w-9 items-center justify-center rounded-lg px-3 text-sm';
        $biasa = $tombol.' border border-slate-200 bg-white text-slate-700 hover:bg-canvas';
        $mati = $tombol.' border border-slate-100 bg-white text-slate-300';
    @endphp

    <nav aria-label="Navigasi halaman" class="grid items-center justify-items-center gap-3 sm:grid-cols-[1fr_auto_1fr]">
        <p class="text-sm text-slate-500 sm:justify-self-start">
            Total {{ $paginator->total() }} data
        </p>

        <div class="flex flex-wrap items-center gap-1">
            @if ($paginator->onFirstPage())
                <span class="{{ $mati }}" aria-hidden="true">‹</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="{{ $biasa }}" aria-label="Halaman sebelumnya">‹</a>
            @endif

            @foreach ($nomor as $i => $n)
                @if ($i > 0 && $n - $nomor[$i - 1] > 1)
                    <span class="px-1 text-slate-400">…</span>
                @endif

                @if ($n === $sekarang)
                    <span class="{{ $tombol }} bg-royal font-semibold text-white" aria-current="page">{{ $n }}</span>
                @else
                    <a href="{{ $paginator->url($n) }}" class="{{ $biasa }}">{{ $n }}</a>
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="{{ $biasa }}" aria-label="Halaman berikutnya">›</a>
            @else
                <span class="{{ $mati }}" aria-hidden="true">›</span>
            @endif
        </div>
    </nav>
@endif
