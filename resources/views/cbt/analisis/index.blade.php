@extends('layouts.cbt')
@section('title', 'Analisis Butir Soal')
@section('heading', 'Analisis Butir Soal')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="font-heading text-2xl sm:text-3xl font-black tracking-tight">Analisis Butir Soal (PG)</h1>
            <p class="text-sm font-medium text-slate-600 mt-1">Tingkat Kesukaran (P), Daya Pembeda (D), dan Validitas Pearson (r) secara otomatis.</p>
        </div>

        @if($selectedSchedule)
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('cbt.manage.analisis.export', $selectedSchedule) }}" class="neo-btn bg-emerald-300 text-black text-xs px-3 py-2">
                    Ekspor Excel
                </a>
                <a href="{{ route('cbt.manage.cetak.analisis', $selectedSchedule) }}" target="_blank" class="neo-btn bg-[#FFD43B] text-black text-xs px-3 py-2">
                    Cetak Analisis Butir
                </a>
            </div>
        @endif
    </div>

    <form method="GET" action="{{ route('cbt.manage.analisis.index') }}" class="bg-white border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] p-4">
        <label for="cbt_schedule_id" class="block text-[11px] font-black uppercase text-slate-600 mb-1">Pilih Jadwal CBT</label>
        <select id="cbt_schedule_id" name="cbt_schedule_id" onchange="this.form.submit()" class="neo-input w-full md:w-1/2 text-xs bg-white">
            @forelse($schedules as $sch)
                <option value="{{ $sch->id }}" @selected($selectedSchedule && (int) $selectedSchedule->id === (int) $sch->id)>
                    {{ $sch->questionBank?->subject?->name ?? 'Mapel' }} ({{ $sch->ujianJenis?->kode_jenis ?? '-' }}) — {{ $sch->start_date?->format('d/m/Y H:i') }}
                </option>
            @empty
                <option value="">Belum ada jadwal CBT</option>
            @endforelse
        </select>
    </form>

    @if($selectedSchedule && $analysis)
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white border-2 border-black rounded-lg p-4 shadow-[4px_4px_0px_0px_#000]">
                <div class="text-[11px] font-black uppercase text-slate-500">Jumlah Responden</div>
                <div class="text-2xl font-black mt-1">{{ $analysis['respondent_count'] }}</div>
            </div>
            <div class="bg-white border-2 border-black rounded-lg p-4 shadow-[4px_4px_0px_0px_#000]">
                <div class="text-[11px] font-black uppercase text-slate-500">Kelompok Atas / Bawah</div>
                <div class="text-2xl font-black mt-1">{{ $analysis['bagi_daya'] }} siswa</div>
            </div>
            <div class="bg-white border-2 border-black rounded-lg p-4 shadow-[4px_4px_0px_0px_#000]">
                <div class="text-[11px] font-black uppercase text-slate-500">r Tabel (df = {{ max(0, $analysis['respondent_count'] - 2) }}, &alpha; = 0.05)</div>
                <div class="text-2xl font-black mt-1">{{ number_format((float) $analysis['r_table'], 3) }}</div>
            </div>
        </div>

        <div class="bg-white border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] overflow-x-auto">
            @php
                $typeLabels = [1 => 'PG', 2 => 'Kompleks', 3 => 'Jodoh', 4 => 'Isian', 5 => 'Esai'];
            @endphp
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-900 text-white uppercase text-[11px] font-black">
                        <th class="px-3 py-3 border-r border-slate-700 text-center">Tipe</th>
                        <th class="px-3 py-3 border-r border-slate-700 text-center">No. Soal</th>
                        <th class="px-3 py-3 border-r border-slate-700">Cuplikan Soal</th>
                        <th class="px-3 py-3 border-r border-slate-700 text-right">Indeks P</th>
                        <th class="px-3 py-3 border-r border-slate-700">Kesukaran</th>
                        <th class="px-3 py-3 border-r border-slate-700 text-right">Daya Pembeda (D)</th>
                        <th class="px-3 py-3 border-r border-slate-700">Kualitas D</th>
                        <th class="px-3 py-3 border-r border-slate-700 text-right">Pearson r</th>
                        <th class="px-3 py-3 text-center">Validitas</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 font-medium">
                    @forelse($analysis['items'] as $item)
                        <tr class="hover:bg-amber-50/60">
                            <td class="px-3 py-2.5 border-r border-slate-200 text-center font-bold">{{ $typeLabels[$item['question_type']] ?? '-' }}</td>
                            <td class="px-3 py-2.5 border-r border-slate-200 text-center font-black">{{ $item['question_number'] }}</td>
                            <td class="px-3 py-2.5 border-r border-slate-200 text-slate-700">{{ $item['question_excerpt'] ?: '-' }}</td>
                            <td class="px-3 py-2.5 border-r border-slate-200 text-right font-mono">{{ number_format((float) $item['p_value'], 3) }}</td>
                            <td class="px-3 py-2.5 border-r border-slate-200">{{ $item['p_label'] }}</td>
                            <td class="px-3 py-2.5 border-r border-slate-200 text-right font-mono">{{ number_format((float) $item['d_value'], 3) }}</td>
                            <td class="px-3 py-2.5 border-r border-slate-200">{{ $item['d_label'] }}</td>
                            <td class="px-3 py-2.5 border-r border-slate-200 text-right font-mono">{{ number_format((float) $item['r_value'], 3) }}</td>
                            <td class="px-3 py-2.5 text-center">
                                @if($item['is_valid'])
                                    <span class="px-2 py-0.5 bg-emerald-100 border border-emerald-700 text-emerald-900 rounded font-bold text-[11px]">Valid</span>
                                @else
                                    <span class="px-2 py-0.5 bg-rose-100 border border-rose-700 text-rose-900 rounded font-bold text-[11px]">Tidak Valid</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-4 py-8 text-center text-slate-500 font-bold">
                                Belum ada data soal yang dikerjakan pada jadwal ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @else
        <div class="bg-white border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] p-8 text-center text-slate-500 font-bold">
            Belum ada jadwal CBT yang tersedia.
        </div>
    @endif
</div>
@endsection
