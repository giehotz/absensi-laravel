@extends('layouts.cbt')
@section('title', 'Leger Nilai Lintas Mapel CBT')
@section('heading', 'Leger Nilai Lintas Mapel CBT')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="font-heading text-2xl sm:text-3xl font-black tracking-tight">Leger Nilai Terpadu per Rombel</h1>
            <p class="text-sm font-medium text-slate-600 mt-1">Matriks nilai lintas mata pelajaran CBT lengkap dengan jumlah, rata-rata, peringkat, dan ekspor DKN.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('cbt.manage.rekap.index') }}" class="neo-btn bg-white text-black text-xs px-3 py-2">
                &larr; Kembali ke Rekap
            </a>
            @if($activePeriode && $selectedClass)
                <a href="{{ route('cbt.manage.rekap.leger.export', ['ujian_periode_id' => $activePeriode->id, 'school_class_id' => $selectedClass->id, 'source' => $source]) }}"
                   class="neo-btn bg-emerald-300 text-black text-xs px-3 py-2">
                    Ekspor Excel Leger
                </a>
                <a href="{{ route('cbt.manage.cetak.dkn', ['schoolClass' => $selectedClass->id, 'ujian_periode_id' => $activePeriode->id, 'source' => $source]) }}"
                   target="_blank"
                   class="neo-btn bg-[#FFD43B] text-black text-xs px-3 py-2">
                    Cetak DKN PDF
                </a>
            @endif
        </div>
    </div>

    <form method="GET" action="{{ route('cbt.manage.rekap.leger') }}" class="bg-white border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] p-4 grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div>
            <label for="periode_id" class="block text-[11px] font-black uppercase text-slate-600 mb-1">Periode Ujian</label>
            <select id="periode_id" name="periode_id" onchange="this.form.submit()" class="neo-input w-full text-xs bg-white">
                @foreach($periodes as $per)
                    <option value="{{ $per->id }}" @selected($activePeriode && (int) $activePeriode->id === (int) $per->id)>{{ $per->nama_periode }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="school_class_id" class="block text-[11px] font-black uppercase text-slate-600 mb-1">Rombel / Kelas</label>
            <select id="school_class_id" name="school_class_id" onchange="this.form.submit()" class="neo-input w-full text-xs bg-white">
                @foreach($classes as $cls)
                    <option value="{{ $cls->id }}" @selected($selectedClass && (int) $selectedClass->id === (int) $cls->id)>{{ $cls->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="source" class="block text-[11px] font-black uppercase text-slate-600 mb-1">Sumber Nilai</label>
            <select id="source" name="source" onchange="this.form.submit()" class="neo-input w-full text-xs bg-white">
                <option value="final" @selected($source === 'final')>Nilai Akhir (Setelah Katrol)</option>
                <option value="raw" @selected($source === 'raw')>Nilai Murni (Asli)</option>
            </select>
        </div>
    </form>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white border-2 border-black rounded-lg p-4 shadow-[4px_4px_0px_0px_#000]">
            <div class="text-[11px] font-black uppercase text-slate-500">Jumlah Siswa</div>
            <div class="text-2xl font-black mt-1">{{ $leger['summary']['student_count'] }}</div>
        </div>
        <div class="bg-white border-2 border-black rounded-lg p-4 shadow-[4px_4px_0px_0px_#000]">
            <div class="text-[11px] font-black uppercase text-slate-500">Rata-rata Kelas</div>
            <div class="text-2xl font-black mt-1 text-indigo-700">{{ number_format((float) $leger['summary']['class_avg'], 2) }}</div>
        </div>
        <div class="bg-[#D3F9D8] border-2 border-black rounded-lg p-4 shadow-[4px_4px_0px_0px_#000]">
            <div class="text-[11px] font-black uppercase text-emerald-900">Tuntas Semua Mapel</div>
            <div class="text-2xl font-black mt-1 text-emerald-950">{{ $leger['summary']['pass_count'] }} siswa</div>
        </div>
    </div>

    <div class="bg-white border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs table-matrix">
            <thead>
                <tr class="bg-slate-900 text-white uppercase text-[11px] font-black">
                    <th class="px-3 py-3 border-r border-slate-700">No</th>
                    <th class="px-3 py-3 border-r border-slate-700">Nama Siswa</th>
                    @foreach($leger['subjects'] as $subj)
                        <th class="px-3 py-3 border-r border-slate-700 text-right whitespace-nowrap">{{ $subj['code'] ?: $subj['name'] }}</th>
                    @endforeach
                    <th class="px-3 py-3 border-r border-slate-700 text-right">Jumlah</th>
                    <th class="px-3 py-3 border-r border-slate-700 text-right">Rata-rata</th>
                    <th class="px-3 py-3 border-r border-slate-700 text-center">Rank</th>
                    <th class="px-3 py-3 text-center">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 font-medium">
                @forelse($leger['rows'] as $idx => $row)
                    <tr class="hover:bg-amber-50/60">
                        <td class="px-3 py-2.5 border-r border-slate-200">{{ $idx + 1 }}</td>
                        <td class="px-3 py-2.5 border-r border-slate-200">
                            <div class="font-bold text-slate-900">{{ $row['name'] }}</div>
                            <div class="text-[10px] text-slate-500">NISN: {{ $row['nisn'] ?? '-' }}</div>
                        </td>
                        @foreach($leger['subjects'] as $subj)
                            @php $val = $row['scores'][$subj['schedule_id']] ?? null; @endphp
                            <td class="px-3 py-2.5 border-r border-slate-200 text-right font-mono {{ $val !== null && $val < $subj['kkm'] ? 'text-rose-700 font-bold bg-rose-50' : '' }}">
                                {{ $val !== null ? number_format((float) $val, 2) : '-' }}
                            </td>
                        @endforeach
                        <td class="px-3 py-2.5 border-r border-slate-200 text-right font-black">{{ number_format((float) $row['total'], 2) }}</td>
                        <td class="px-3 py-2.5 border-r border-slate-200 text-right font-black text-indigo-700">{{ number_format((float) $row['average'], 2) }}</td>
                        <td class="px-3 py-2.5 border-r border-slate-200 text-center font-black">{{ $row['rank'] }}</td>
                        <td class="px-3 py-2.5 text-center">
                            @if($row['is_passed'])
                                <span class="px-2 py-0.5 bg-emerald-100 border border-emerald-700 text-emerald-900 rounded font-bold text-[10px]">Tuntas</span>
                            @else
                                <span class="px-2 py-0.5 bg-rose-100 border border-rose-700 text-rose-900 rounded font-bold text-[10px]">Remedial</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ 6 + count($leger['subjects']) }}" class="px-4 py-8 text-center text-slate-500 font-bold">
                            Belum ada data nilai CBT pada rombel dan periode ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
