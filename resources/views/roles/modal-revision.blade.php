<dialog open data-revision-rol aria-labelledby="titulo-revision-rol"
    class="max-h-[90dvh] w-[calc(100%-2rem)] max-w-3xl overflow-y-auto rounded-2xl p-0 shadow-xl ring-1 ring-slate-200 backdrop:bg-slate-900/55 [&:not(:modal)]:static">
    <div class="bg-white">
        <header class="border-b border-slate-200 px-5 py-4 sm:px-7">
            <h2 id="titulo-revision-rol" tabindex="-1" class="text-2xl font-semibold text-slate-900">{{ $tituloModal }}</h2>
        </header>
        <div class="space-y-4 bg-slate-50 px-5 py-5 sm:px-7">
            {{ $slot }}
        </div>
        <footer class="border-t border-slate-200 px-5 py-4 sm:px-7">
            <p class="text-sm text-slate-700">La revisión vence a los 15 minutos y se vuelve a validar al confirmar.</p>
            <div class="mt-3 flex flex-col gap-3 sm:flex-row sm:justify-end">
                <form method="dialog">
                    <button type="submit" data-volver-rol class="w-full rounded-lg border border-slate-300 px-4 py-2.5 font-semibold">Volver a la propuesta</button>
                </form>
                <form method="POST" action="{{ $destinoConfirmacion }}">
                    @csrf
                    @if ($metodoConfirmacion !== 'POST')
                        @method($metodoConfirmacion)
                    @endif
                    <input type="hidden" name="contexto" value="{{ $contextoConfirmacion }}">
                    <button type="submit" class="w-full rounded-lg px-4 py-2.5 font-semibold text-white {{ $metodoConfirmacion === 'DELETE' ? 'bg-red-700 hover:bg-red-800' : 'bg-indigo-700 hover:bg-indigo-800' }}">
                        {{ $accionConfirmacion }}
                    </button>
                </form>
            </div>
        </footer>
    </div>
</dialog>
