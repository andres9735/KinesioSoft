@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Paginación de resultados" class="flex flex-col gap-4 text-base leading-relaxed sm:flex-row sm:items-center sm:justify-between">
        <p class="text-gray-700">
            Mostrando <span class="font-semibold">{{ $paginator->firstItem() ?? 0 }}</span>
            a <span class="font-semibold">{{ $paginator->lastItem() ?? 0 }}</span>
            de <span class="font-semibold">{{ $paginator->total() }}</span> resultados.
            <span class="block">Página {{ $paginator->currentPage() }} de {{ $paginator->lastPage() }}.</span>
        </p>
        <div class="flex flex-wrap items-center gap-3">
            @if ($paginator->onFirstPage())
                <span aria-disabled="true" class="inline-flex min-h-[44px] items-center rounded-lg border border-gray-200 bg-gray-50 px-4 py-2 text-gray-500">Anterior</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Ir a la página anterior" class="inline-flex min-h-[44px] items-center rounded-lg border border-indigo-300 bg-white px-4 py-2 font-semibold text-indigo-700 hover:bg-indigo-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2">Anterior</a>
            @endif
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Ir a la página siguiente" class="inline-flex min-h-[44px] items-center rounded-lg border border-indigo-300 bg-white px-4 py-2 font-semibold text-indigo-700 hover:bg-indigo-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2">Siguiente</a>
            @else
                <span aria-disabled="true" class="inline-flex min-h-[44px] items-center rounded-lg border border-gray-200 bg-gray-50 px-4 py-2 text-gray-500">Siguiente</span>
            @endif
        </div>
    </nav>
@endif
