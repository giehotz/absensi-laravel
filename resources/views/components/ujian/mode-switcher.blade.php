@props([
    'activeMode' => 'tertulis',
    'tertulisCount' => 0,
    'cbtCount' => 0,
    'routeName',
    'query' => [],
])

@php
    $baseQuery = collect($query)->except(['mode', 'tab', 'page'])->all();
    $tertulisUrl = route($routeName, array_merge($baseQuery, ['mode' => 'tertulis']));
    $cbtUrl = route($routeName, array_merge($baseQuery, ['mode' => 'cbt']));
@endphp

<div role="tablist" aria-label="Pilih mode pelaksanaan ujian"
     class="inline-flex flex-wrap sm:flex-nowrap items-center gap-1.5 p-1.5 bg-slate-100 border-2 border-black rounded-xl shadow-[3px_3px_0px_0px_#000]">
    <a href="{{ $tertulisUrl }}"
       role="tab"
       aria-selected="{{ $activeMode === 'tertulis' ? 'true' : 'false' }}"
       @if($activeMode === 'tertulis') aria-current="page" @endif
       class="min-h-[44px] px-4 py-2 rounded-lg border-2 text-xs font-black transition-all inline-flex items-center justify-center gap-2 {{ $activeMode === 'tertulis' ? 'bg-[#FFD43B] text-black border-black shadow-[2px_2px_0px_0px_#000]' : 'bg-white text-slate-800 border-transparent hover:border-black/40 hover:bg-slate-50' }}">
        <span>📝 Ujian Tertulis</span>
        <span class="px-2 py-0.5 rounded-full text-[10px] font-black border border-black {{ $activeMode === 'tertulis' ? 'bg-white text-black' : 'bg-slate-200 text-slate-900' }}">
            {{ $tertulisCount }}
        </span>
    </a>

    <a href="{{ $cbtUrl }}"
       role="tab"
       aria-selected="{{ $activeMode === 'cbt' ? 'true' : 'false' }}"
       @if($activeMode === 'cbt') aria-current="page" @endif
       class="min-h-[44px] px-4 py-2 rounded-lg border-2 text-xs font-black transition-all inline-flex items-center justify-center gap-2 {{ $activeMode === 'cbt' ? 'bg-[#1D4ED8] text-white border-black shadow-[2px_2px_0px_0px_#000]' : 'bg-white text-slate-800 border-transparent hover:border-black/40 hover:bg-slate-50' }}">
        <span>💻 Ujian CBT</span>
        <span class="px-2 py-0.5 rounded-full text-[10px] font-black border border-black {{ $activeMode === 'cbt' ? 'bg-white text-slate-900' : 'bg-slate-200 text-slate-900' }}">
            {{ $cbtCount }}
        </span>
    </a>
</div>
