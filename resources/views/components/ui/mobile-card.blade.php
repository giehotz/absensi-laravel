@props([
    'header' => null,
    'meta' => null,
    'actions' => null,
])

<article {{ $attributes->merge(['class' => 'bg-white border-2 border-black rounded-xl shadow-[3px_3px_0px_0px_#000] p-3.5']) }}>
    @if ($header)
        <div>
            {{ $header }}
        </div>
    @endif

    @if ($meta)
        <div class="grid grid-cols-2 gap-2.5 bg-slate-50 border border-slate-200 rounded-lg p-2.5 mt-3">
            {{ $meta }}
        </div>
    @endif

    @if (trim($slot) !== '')
        <div class="mt-2.5">
            {{ $slot }}
        </div>
    @endif

    @if ($actions)
        <div class="mt-3 pt-2.5 border-t border-slate-200">
            {{ $actions }}
        </div>
    @endif
</article>
