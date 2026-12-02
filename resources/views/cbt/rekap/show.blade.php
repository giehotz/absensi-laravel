@extends('layouts.cbt')
@section('title', 'Detail Arsip Rekap Nilai')
@section('heading', 'Detail Arsip Rekap Nilai')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="font-heading text-2xl sm:text-3xl font-black tracking-tight">{{ $recap->exam_title }}</h1>
            <p class="text-sm font-medium text-slate-600 mt-1">
                Kode Bank: <span class="font-mono font-bold text-slate-900">{{ $recap->bank_code }}</span> ·
                Tanggal: <span class="font-bold text-slate-900">{{ $recap->exam_date?->format('d/m/Y') ?? '-' }}</span>
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('cbt.manage.rekap.index') }}" class="neo-btn bg-white text-black text-xs px-3 py-2">
                &larr; Kembali
            </a>
            <a href="{{ route('cbt.manage.rekap.export', $recap) }}" class="neo-btn bg-emerald-300 text-black text-xs px-3 py-2">
                Ekspor Excel
            </a>
        </div>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white border-2 border-black rounded-lg p-4 shadow-[4px_4px_0px_0px_#000]">
            <div class="text-[11px] font-black uppercase text-slate-500">Jumlah Peserta</div>
            <div class="text-2xl font-black mt-1">{{ $katrolSummary['count'] }}</div>
        </div>
        <div class="bg-white border-2 border-black rounded-lg p-4 shadow-[4px_4px_0px_0px_#000]">
            <div class="text-[11px] font-black uppercase text-slate-500">Nilai Terendah</div>
            <div class="text-2xl font-black mt-1 text-rose-600">{{ number_format($katrolSummary['actual_min'], 2) }}</div>
        </div>
        <div class="bg-white border-2 border-black rounded-lg p-4 shadow-[4px_4px_0px_0px_#000]">
            <div class="text-[11px] font-black uppercase text-slate-500">Nilai Tertinggi</div>
            <div class="text-2xl font-black mt-1 text-emerald-600">{{ number_format($katrolSummary['actual_max'], 2) }}</div>
        </div>
        <div class="bg-white border-2 border-black rounded-lg p-4 shadow-[4px_4px_0px_0px_#000]">
            <div class="text-[11px] font-black uppercase text-slate-500">Rata-Rata</div>
            <div class="text-2xl font-black mt-1 text-indigo-600">{{ number_format($katrolSummary['avg'], 2) }}</div>
        </div>
    </div>

    @if($canWrite)
        <form method="POST" action="{{ route('cbt.manage.rekap.katrol', $recap) }}" class="bg-amber-50 border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] p-4 flex flex-wrap items-end gap-3">
            @csrf
            <div>
                <label for="target_min" class="block text-[11px] font-black uppercase text-slate-700 mb-1">Katrol Min Baru</label>
                <input id="target_min" type="number" step="0.01" min="0" max="100" name="target_min" value="{{ old('target_min', 75) }}" required class="neo-input w-28 text-xs bg-white">
            </div>
            <div>
                <label for="target_max" class="block text-[11px] font-black uppercase text-slate-700 mb-1">Katrol Max Baru</label>
                <input id="target_max" type="number" step="0.01" min="0" max="100" name="target_max" value="{{ old('target_max', 95) }}" required class="neo-input w-28 text-xs bg-white">
            </div>
            <button type="submit" class="neo-btn bg-[#FFD43B] text-black text-xs px-4 py-2">
                Terapkan Katrol ke Rekap
            </button>
        </form>
    @endif

    <div class="bg-white border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-900 text-white uppercase text-[11px] font-black">
                    <th class="px-3 py-3 border-r border-slate-700">No</th>
                    <th class="px-3 py-3 border-r border-slate-700">No. Peserta</th>
                    <th class="px-3 py-3 border-r border-slate-700">Nama Siswa</th>
                    <th class="px-3 py-3 border-r border-slate-700">Kelas</th>
                    <th class="px-3 py-3 border-r border-slate-700 text-center">PG Benar</th>
                    <th class="px-3 py-3 border-r border-slate-700 text-right">PG</th>
                    <th class="px-3 py-3 border-r border-slate-700 text-right">Kompleks</th>
                    <th class="px-3 py-3 border-r border-slate-700 text-right">Jodoh</th>
                    <th class="px-3 py-3 border-r border-slate-700 text-right">Isian</th>
                    <th class="px-3 py-3 border-r border-slate-700 text-right">Esai</th>
                    <th class="px-3 py-3 border-r border-slate-700 text-right">Total</th>
                    <th class="px-3 py-3 text-right">Katrol</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 font-medium">
                @forelse($recap->scores as $idx => $row)
                    <tr class="hover:bg-amber-50/60">
                        <td class="px-3 py-2.5 border-r border-slate-200">{{ $idx + 1 }}</td>
                        <td class="px-3 py-2.5 border-r border-slate-200 font-mono">{{ $row->participant_number ?: '-' }}</td>
                        <td class="px-3 py-2.5 border-r border-slate-200 font-bold">{{ $row->student_name }}</td>
                        <td class="px-3 py-2.5 border-r border-slate-200">{{ $row->school_class_name ?: '-' }}</td>
                        <td class="px-3 py-2.5 border-r border-slate-200 text-center font-bold">{{ $row->pg_correct }}</td>
                        <td class="px-3 py-2.5 border-r border-slate-200 text-right">{{ number_format((float) $row->pg_score, 2) }}</td>
                        <td class="px-3 py-2.5 border-r border-slate-200 text-right">{{ number_format((float) $row->kompleks_score, 2) }}</td>
                        <td class="px-3 py-2.5 border-r border-slate-200 text-right">{{ number_format((float) $row->jodohkan_score, 2) }}</td>
                        <td class="px-3 py-2.5 border-r border-slate-200 text-right">{{ number_format((float) $row->isian_score, 2) }}</td>
                        <td class="px-3 py-2.5 border-r border-slate-200 text-right">{{ number_format((float) $row->esai_score, 2) }}</td>
                        <td class="px-3 py-2.5 border-r border-slate-200 text-right font-black">{{ number_format((float) $row->total_score, 2) }}</td>
                        <td class="px-3 py-2.5 text-right font-black text-indigo-700">
                            {{ $row->katrol_score !== null ? number_format((float) $row->katrol_score, 2) : '-' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="12" class="px-4 py-8 text-center text-slate-500 font-bold">
                            Tidak ada data peserta pada arsip rekap ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
