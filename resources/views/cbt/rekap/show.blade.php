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
                @if($selectedRombel !== '')
                    · Rombel: <span class="font-bold text-indigo-700">{{ $selectedRombel }}</span>
                @endif
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('cbt.manage.rekap.index') }}" class="neo-btn bg-white text-black text-xs px-3 py-2">
                &larr; Kembali
            </a>
            <a href="{{ route('cbt.manage.rekap.export', array_filter(['recap' => $recap->id, 'rombel' => $selectedRombel !== '' ? $selectedRombel : null])) }}"
               class="neo-btn bg-emerald-300 text-black text-xs px-3 py-2">
                Ekspor Excel {{ $selectedRombel !== '' ? "({$selectedRombel})" : '(Semua)' }}
            </a>
        </div>
    </div>

    {{-- Tab / Pill Pemilih Rombel --}}
    @if($rombelTabs->isNotEmpty())
        <div class="bg-white border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] p-3 flex flex-wrap items-center gap-2">
            <span class="text-[11px] font-black uppercase text-slate-600 mr-1">Filter Rombel:</span>
            <a href="{{ route('cbt.manage.rekap.show', $recap) }}"
               class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-black border-2 border-black rounded-lg transition-all {{ $selectedRombel === '' ? 'bg-[#FFD43B] text-black shadow-[2px_2px_0px_0px_#000]' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                <span>Semua Rombel</span>
                <span class="px-1.5 py-0.5 text-[10px] bg-white border border-black rounded-full">{{ $totalParticipants }}</span>
            </a>
            @foreach($rombelTabs as $tab)
                <a href="{{ route('cbt.manage.rekap.show', ['recap' => $recap->id, 'rombel' => $tab['name']]) }}"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-black border-2 border-black rounded-lg transition-all {{ $selectedRombel === $tab['name'] ? 'bg-[#FFD43B] text-black shadow-[2px_2px_0px_0px_#000]' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                    <span>{{ $tab['name'] }}</span>
                    <span class="px-1.5 py-0.5 text-[10px] bg-white border border-black rounded-full">{{ $tab['count'] }}</span>
                </a>
            @endforeach
        </div>
    @endif

    {{-- Ringkasan Statistik (Mengikuti Rombel Aktif) --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white border-2 border-black rounded-lg p-4 shadow-[4px_4px_0px_0px_#000]">
            <div class="text-[11px] font-black uppercase text-slate-500">Jumlah Peserta {{ $selectedRombel !== '' ? "({$selectedRombel})" : '' }}</div>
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
        <div class="bg-amber-50 border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] p-4 space-y-3">
            <form method="POST" action="{{ route('cbt.manage.rekap.katrol', $recap) }}" class="flex flex-wrap items-end gap-3">
                @csrf
                <input type="hidden" name="rombel" value="{{ $selectedRombel }}">
                <div>
                    <label for="target_min" class="block text-[11px] font-black uppercase text-slate-700 mb-1">Katrol Min Baru</label>
                    <input id="target_min" type="number" step="0.01" min="0" max="100" name="target_min" value="{{ old('target_min', 75) }}" required class="neo-input w-28 text-xs bg-white">
                </div>
                <div>
                    <label for="target_max" class="block text-[11px] font-black uppercase text-slate-700 mb-1">Katrol Max Baru</label>
                    <input id="target_max" type="number" step="0.01" min="0" max="100" name="target_max" value="{{ old('target_max', 95) }}" required class="neo-input w-28 text-xs bg-white">
                </div>
                <button type="submit" class="neo-btn bg-[#FFD43B] text-black text-xs px-4 py-2">
                    Terapkan Katrol ({{ $selectedRombel !== '' ? $selectedRombel : 'Semua Rombel' }})
                </button>
            </form>

            @include('cbt.partials._katrol_guide', [
                'mode' => 'linear_only',
                'kkm' => $recap->bank_config_snapshot['kkm'] ?? 75,
            ])
        </div>
    @endif

    {{-- Tabel Terpisah per Rombel --}}
    @forelse($displayedGroups as $group)
        @php $groupSummary = $group['summary']; @endphp
        <section class="bg-white border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] overflow-hidden">
            <div class="px-4 py-3 bg-[#E7F5FF] border-b-2 border-black flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="px-2.5 py-0.5 bg-black text-white text-xs font-black rounded">{{ $group['name'] }}</span>
                    <span class="text-xs font-bold text-slate-700">{{ $group['count'] }} Peserta</span>
                </div>
                <div class="flex flex-wrap items-center gap-3 text-xs font-bold text-slate-700">
                    <span>Min: <strong class="text-rose-700">{{ number_format($groupSummary['actual_min'], 2) }}</strong></span>
                    <span>Maks: <strong class="text-emerald-700">{{ number_format($groupSummary['actual_max'], 2) }}</strong></span>
                    <span>Rata-rata: <strong class="text-indigo-700">{{ number_format($groupSummary['avg'], 2) }}</strong></span>
                </div>
            </div>

            <div class="overflow-x-auto">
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
                        @foreach($group['scores'] as $idx => $row)
                            <tr class="hover:bg-amber-50/60">
                                <td class="px-3 py-2.5 border-r border-slate-200">{{ $idx + 1 }}</td>
                                <td class="px-3 py-2.5 border-r border-slate-200 font-mono">{{ $row->participant_number ?: '-' }}</td>
                                <td class="px-3 py-2.5 border-r border-slate-200 font-bold">{{ $row->student_name }}</td>
                                <td class="px-3 py-2.5 border-r border-slate-200 whitespace-nowrap">{{ $row->school_class_name ?: '-' }}</td>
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
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @empty
        <div class="bg-white border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] p-8 text-center text-slate-500 font-bold">
            Tidak ada data peserta pada arsip rekap ini.
        </div>
    @endforelse
</div>
@endsection
