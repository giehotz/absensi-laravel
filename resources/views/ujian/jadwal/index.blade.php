@extends('layouts.ujian')

@section('title', 'Jadwal Ujian - ' . ($activePeriode->nama_periode ?? ''))

@section('content')
<div class="space-y-6">
    {{-- Header Card Neo-Brutalism Terpadu --}}
    @include('ujian.jadwal.partials._header')

    @if(! $activePeriode)
        <div class="p-4 bg-[#FFF3BF] border-3 border-black rounded-xl shadow-[3px_3px_0px_0px_#000] text-amber-950 font-bold text-xs flex items-center gap-2">
            <span>ℹ️</span>
            <span>
                @if($periodes->isEmpty())
                    Belum ada periode ujian. Buat periode terlebih dahulu di
                    <a href="{{ route('ujian.jenis.index', ['tab' => 'periode']) }}" class="font-black underline">tab Periode Pelaksanaan</a>
                    sebelum menyusun jadwal.
                @else
                    Periode ujian yang dipilih tidak ditemukan. Pilih periode lain pada menu di atas.
                @endif
            </span>
        </div>
    @endif

    {{-- Flash Alerts --}}
    @if(session('success'))
        <div class="p-4 bg-[#D3F9D8] border-3 border-black rounded-xl shadow-[3px_3px_0px_0px_#000] text-emerald-950 font-bold text-xs flex items-center justify-between">
            <div class="flex items-center gap-2"><span>✅</span><span>{{ session('success') }}</span></div>
            <button type="button" onclick="this.parentElement.remove()" class="text-xs font-black">✕</button>
        </div>
    @endif
    @if(session('error'))
        <div class="p-4 bg-[#FFE3E3] border-3 border-black rounded-xl shadow-[3px_3px_0px_0px_#000] text-rose-950 font-bold text-xs flex items-center justify-between">
            <div class="flex items-center gap-2"><span>⚠️</span><span>{{ session('error') }}</span></div>
            <button type="button" onclick="this.parentElement.remove()" class="text-xs font-black">✕</button>
        </div>
    @endif

    {{-- Panel Aturan Metode Ujian per Tingkat (Tertulis vs CBT) --}}
    @if($activePeriode)
        @php
            $rulesByLevel = $activePeriode->metode_ujian_rules['by_level'] ?? [];
        @endphp
        <details class="bg-white border-4 border-black rounded-xl shadow-[4px_4px_0px_0px_#000] p-4" @if(empty($rulesByLevel)) open @endif>
            <summary class="cursor-pointer font-heading text-xs sm:text-sm font-black text-black flex items-center justify-between">
                <span>⚙️ Aturan Metode Ujian Otomatis per Tingkat (Tertulis vs CBT)</span>
                <span class="text-[11px] font-bold text-slate-600">Klik untuk atur default kelas 1–6</span>
            </summary>
            <form method="POST" action="{{ route('ujian.periode.metode-rules', $activePeriode) }}" class="mt-4 pt-3 border-t-2 border-black space-y-3">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5">
                    @for($lvl = 1; $lvl <= 6; $lvl++)
                        @php $curVal = $rulesByLevel[(string) $lvl] ?? ($lvl >= 4 ? 'cbt' : 'tertulis'); @endphp
                        <div class="p-2.5 bg-slate-50 border-2 border-black rounded-lg">
                            <div class="text-xs font-black text-black mb-1.5">Kelas {{ $lvl }}</div>
                            <select name="by_level[{{ $lvl }}]" class="w-full px-2 py-1 text-xs font-bold border border-black rounded bg-white">
                                <option value="tertulis" @selected($curVal === 'tertulis')>📝 Tertulis</option>
                                <option value="cbt" @selected($curVal === 'cbt')>💻 CBT</option>
                            </select>
                        </div>
                    @endfor
                </div>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-800 cursor-pointer">
                        <input type="checkbox" name="apply_to_existing" value="1" class="rounded border-black accent-black">
                        <span>Terapkan aturan ini ke jadwal yang sudah ada di periode ini</span>
                    </label>
                    <button type="submit" class="px-4 py-2 bg-[#FFD43B] hover:bg-yellow-400 text-black border-2 border-black rounded-lg text-xs font-black shadow-[2px_2px_0px_0px_#000] cursor-pointer">
                        Simpan Aturan Metode
                    </button>
                </div>
            </form>
        </details>

        {{-- Segmented Mode Switcher Persisten (Ujian Tertulis | Ujian CBT) --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <x-ujian.mode-switcher
                :active-mode="$activeMode"
                :tertulis-count="$tertulisCount"
                :cbt-count="$cbtCount"
                route-name="ujian.jadwal.index"
                :query="request()->query()"
            />
            @if($activeMode === 'cbt')
                <a href="{{ route('cbt.manage.jadwal.create') }}" class="min-h-[44px] inline-flex items-center px-3.5 py-2 text-xs font-black bg-white hover:bg-slate-100 text-black border-2 border-black rounded-xl shadow-[2px_2px_0px_0px_#000]">
                    + Jadwal CBT Susulan / Mandiri
                </a>
            @endif
        </div>
    @endif

    {{-- Tabel Jadwal Ujian (Terisolasi sesuai $activeMode) --}}
    @include('ujian.jadwal.partials._table')

    @if(($activeMode ?? 'tertulis') === 'cbt' && ($standaloneCbtSchedules ?? collect())->isNotEmpty())
        <div class="p-5 bg-[#E7F5FF] border-4 border-black rounded-xl shadow-[4px_4px_0px_0px_#000] space-y-3">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h2 class="font-heading text-sm font-black text-black">💻 Jadwal CBT Mandiri / Susulan ({{ $standaloneCbtSchedules->count() }})</h2>
                    <p class="text-[11px] font-semibold text-slate-700">Jadwal CBT yang dibuat langsung tanpa tautan jadwal master ruang.</p>
                </div>
            </div>
            <div class="overflow-x-auto bg-white border-2 border-black rounded-lg">
                <table class="w-full text-xs text-left border-collapse">
                    <thead class="bg-slate-900 text-white uppercase font-black">
                        <tr>
                            <th class="p-2.5 border-r border-slate-700">Waktu</th>
                            <th class="p-2.5 border-r border-slate-700">Mata Pelajaran</th>
                            <th class="p-2.5 border-r border-slate-700">Bank Soal</th>
                            <th class="p-2.5 border-r border-slate-700 text-center">Status</th>
                            <th class="p-2.5 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-black font-medium">
                        @foreach($standaloneCbtSchedules as $sc)
                            <tr class="hover:bg-amber-50/50">
                                <td class="p-2.5 border-r border-black whitespace-nowrap">
                                    <div class="font-bold">{{ $sc->start_date?->format('d/m/Y H:i') ?? '-' }}</div>
                                    <div class="text-[11px] font-mono text-slate-600">{{ $sc->duration_minutes }} mnt</div>
                                </td>
                                <td class="p-2.5 border-r border-black font-bold">{{ $sc->questionBank?->subject?->name ?? '-' }}</td>
                                <td class="p-2.5 border-r border-black font-mono">{{ $sc->questionBank?->bank_code ?? '-' }}</td>
                                <td class="p-2.5 border-r border-black text-center">
                                    <span class="px-2 py-0.5 rounded border border-black font-black text-[10px] {{ $sc->is_active ? 'bg-[#20C997] text-black' : 'bg-slate-200 text-slate-800' }}">
                                        {{ $sc->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="p-2.5 text-center whitespace-nowrap">
                                    <a href="{{ route('cbt.manage.jadwal.edit', $sc) }}" class="px-2.5 py-1 bg-[#FFD43B] border border-black rounded font-black text-[10px]">Edit CBT</a>
                                    <a href="{{ route('cbt.manage.monitoring.index', ['cbt_schedule_id' => $sc->id]) }}" class="px-2.5 py-1 bg-[#20C997] border border-black rounded font-black text-[10px]">Monitoring</a>
                                    <a href="{{ route('cbt.manage.nilai.index', ['cbt_schedule_id' => $sc->id]) }}" class="px-2.5 py-1 bg-white border border-black rounded font-black text-[10px]">Nilai</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- Peta Kesiapan Slot per Rombel/Tingkat --}}
    @include('ujian.jadwal.partials._kelola-slot')
</div>

{{-- Modals Popup --}}
@include('ujian.jadwal.partials._modals')

{{-- Scripts Logika Interaktif --}}
@include('ujian.jadwal.partials._scripts')
@endsection
