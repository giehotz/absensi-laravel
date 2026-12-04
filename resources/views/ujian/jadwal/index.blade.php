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
            $curTab = $activeTab ?? request('tab', 'master');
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

        {{-- 2 Tab Terpadu: Jadwal Master & Konfigurasi CBT --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('ujian.jadwal.index', array_merge(request()->query(), ['tab' => 'master'])) }}"
                   class="px-4 py-2 text-xs font-black border-2 border-black rounded-lg transition-all {{ $curTab === 'master' ? 'bg-[#FFD43B] text-black shadow-[3px_3px_0px_0px_#000]' : 'bg-white text-slate-700 hover:bg-slate-100' }}">
                    📅 Tab 1: Jadwal Ujian (Master)
                </a>
                <a href="{{ route('ujian.jadwal.index', array_merge(request()->query(), ['tab' => 'cbt'])) }}"
                   class="px-4 py-2 text-xs font-black border-2 border-black rounded-lg transition-all {{ $curTab === 'cbt' ? 'bg-[#5294FF] text-white shadow-[3px_3px_0px_0px_#000]' : 'bg-white text-slate-700 hover:bg-slate-100' }}">
                    💻 Tab 2: Konfigurasi CBT ({{ ($cbtJadwals ?? collect())->count() }})
                </a>
            </div>
            <a href="{{ route('cbt.manage.jadwal.create') }}" class="px-3 py-2 text-xs font-black bg-white hover:bg-slate-100 text-black border-2 border-black rounded-lg shadow-[2px_2px_0px_0px_#000]">
                + Jadwal CBT Susulan / Mandiri
            </a>
        </div>
    @endif

    @if(($activeTab ?? 'master') === 'cbt')
        <div class="p-5 bg-white border-4 border-black rounded-xl shadow-[4px_4px_0px_0px_#000] overflow-x-auto">
            <h2 class="font-heading text-sm font-black text-black mb-3">Jadwal Ujian Metode CBT (Pewarisan Otomatis dari Jadwal Master)</h2>
            <table class="w-full text-xs text-left border-collapse border-2 border-black">
                <thead class="bg-slate-900 text-white uppercase font-black">
                    <tr>
                        <th class="p-2.5 border-r border-slate-700">Tanggal &amp; Jam</th>
                        <th class="p-2.5 border-r border-slate-700">Mata Pelajaran</th>
                        <th class="p-2.5 border-r border-slate-700">Target Kelas</th>
                        <th class="p-2.5 border-r border-slate-700">Status Bank Soal CBT</th>
                        <th class="p-2.5 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-black font-medium">
                    @forelse(($cbtJadwals ?? collect()) as $cj)
                        <tr class="hover:bg-amber-50/50">
                            <td class="p-2.5 border-r border-black whitespace-nowrap">
                                <div class="font-bold">{{ $cj->tanggal_ujian?->format('d/m/Y') }}</div>
                                <div class="text-[11px] font-mono text-slate-600">{{ substr($cj->jam_mulai, 0, 5) }} - {{ substr($cj->jam_selesai, 0, 5) }} ({{ $cj->durasi_menit }} mnt)</div>
                            </td>
                            <td class="p-2.5 border-r border-black font-bold">{{ $cj->nama_mapel }}</td>
                            <td class="p-2.5 border-r border-black">{{ $cj->target_kelas }}</td>
                            <td class="p-2.5 border-r border-black">
                                @if($cj->cbtSchedule && $cj->cbtSchedule->cbt_question_bank_id)
                                    <span class="px-2 py-0.5 {{ $cj->cbtSchedule->is_active ? 'bg-[#20C997] text-black' : 'bg-slate-200 text-slate-800' }} border border-black rounded font-black text-[10px]">
                                        {{ $cj->cbtSchedule->is_active ? 'Aktif' : 'Siap (Nonaktif)' }}: {{ $cj->cbtSchedule->questionBank?->bank_code ?? '-' }}
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 bg-[#FFF3BF] text-amber-950 border border-black rounded font-black text-[10px]">
                                        Menunggu Bank Soal
                                    </span>
                                @endif
                            </td>
                            <td class="p-2.5 text-center whitespace-nowrap">
                                @if($cj->cbtSchedule)
                                    <a href="{{ route('cbt.manage.jadwal.edit', $cj->cbtSchedule) }}" class="px-2.5 py-1 bg-[#FFD43B] border border-black rounded font-black text-[10px]">
                                        {{ $cj->cbtSchedule->cbt_question_bank_id ? 'Edit CBT' : 'Pilih Bank Soal' }}
                                    </a>
                                    @if($cj->cbtSchedule->cbt_question_bank_id)
                                        <a href="{{ route('cbt.manage.monitoring.index', ['cbt_schedule_id' => $cj->cbtSchedule->id]) }}" class="px-2.5 py-1 bg-[#20C997] border border-black rounded font-black text-[10px]">Monitoring</a>
                                        <a href="{{ route('cbt.manage.nilai.index', ['cbt_schedule_id' => $cj->cbtSchedule->id]) }}" class="px-2.5 py-1 bg-white border border-black rounded font-black text-[10px]">Nilai</a>
                                    @endif
                                @else
                                    <a href="{{ route('cbt.manage.jadwal.create', ['ujian_jadwal_id' => $cj->id]) }}" class="px-3 py-1 bg-[#5294FF] text-white border border-black rounded font-black text-[10px]">
                                        Pilih Bank Soal &amp; Aktifkan
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="p-6 text-center text-slate-500 font-bold">
                                Belum ada jadwal ujian dengan metode CBT pada periode ini. Atur aturan metode di atas atau ubah metode jadwal menjadi CBT.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @else
        {{-- Tabel Jadwal Ujian & Filter Tingkat --}}
        @include('ujian.jadwal.partials._table')

        {{-- Peta Kesiapan Slot per Rombel/Tingkat --}}
        @include('ujian.jadwal.partials._kelola-slot')
    @endif
</div>

{{-- Modals Popup --}}
@include('ujian.jadwal.partials._modals')

{{-- Scripts Logika Interaktif --}}
@include('ujian.jadwal.partials._scripts')
@endsection
