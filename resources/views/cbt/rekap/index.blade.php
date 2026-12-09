@extends('layouts.cbt')
@section('title', 'Arsip Rekap Nilai CBT')
@section('heading', 'Arsip Rekap Nilai CBT')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="font-heading text-2xl sm:text-3xl font-black tracking-tight">Arsip Rekap Nilai CBT</h1>
            <p class="text-sm font-medium text-slate-600 mt-1">Simpan snapshot permanen hasil ujian, pantau kesiapan rekap, atau buka leger nilai lintas mapel.</p>
        </div>
        <a href="{{ route('cbt.manage.rekap.leger') }}" class="neo-btn bg-[#74C0FC] text-black text-xs px-4 py-2.5 font-black shrink-0">
            Leger Nilai Lintas Mapel &rarr;
        </a>
    </div>

    @if(isset($readinessRows) && $readinessRows->isNotEmpty())
        <div class="bg-white border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] overflow-x-auto p-4 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-sm font-black uppercase text-black">Matriks Kesiapan Rekap ({{ $activePeriode?->nama_periode ?? 'Periode Aktif' }})</h2>
                <form method="GET" action="{{ route('cbt.manage.rekap.index') }}" class="flex items-center gap-2">
                    <select name="periode_id" onchange="this.form.submit()" class="neo-input text-xs bg-white">
                        @foreach($periodes as $per)
                            <option value="{{ $per->id }}" @selected($activePeriode && (int) $activePeriode->id === (int) $per->id)>{{ $per->nama_periode }}</option>
                        @endforeach
                    </select>
                </form>
            </div>
            <table class="w-full text-left border-collapse text-xs border border-black">
                <thead class="bg-slate-100 font-black">
                    <tr>
                        <th class="px-3 py-2 border border-black">Mata Pelajaran</th>
                        <th class="px-3 py-2 border border-black text-center">Selesai</th>
                        <th class="px-3 py-2 border border-black text-center">Sedang Ujian</th>
                        <th class="px-3 py-2 border border-black text-center">Esai Belum Dikoreksi</th>
                        <th class="px-3 py-2 border border-black text-center">Status Kesiapan</th>
                        @if($canLock)
                            <th class="px-3 py-2 border border-black text-center">Kunci Rekap</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @foreach($readinessRows as $rr)
                        @php $sch = $rr['schedule']; @endphp
                        <tr>
                            <td class="px-3 py-2 border border-black font-bold">
                                {{ $sch->questionBank?->subject?->name ?? 'Mapel' }}
                                <span class="text-[10px] font-normal text-slate-500">({{ $sch->questionBank?->bank_code ?? '-' }})</span>
                            </td>
                            <td class="px-3 py-2 border border-black text-center font-bold">{{ $rr['finished_count'] }}</td>
                            <td class="px-3 py-2 border border-black text-center font-bold {{ $rr['in_progress_count'] > 0 ? 'text-sky-700' : '' }}">{{ $rr['in_progress_count'] }}</td>
                            <td class="px-3 py-2 border border-black text-center font-bold {{ $rr['ungraded_manual_count'] > 0 ? 'text-amber-700' : '' }}">{{ $rr['ungraded_manual_count'] }}</td>
                            <td class="px-3 py-2 border border-black text-center">
                                <span class="px-2 py-0.5 border border-black rounded text-[10px] font-black {{ $rr['badge_class'] }}">
                                    {{ $rr['status_label'] }}
                                </span>
                            </td>
                            @if($canLock)
                                <td class="px-3 py-2 border border-black text-center whitespace-nowrap">
                                    @if($sch->is_recapped)
                                        <form method="POST" action="{{ route('cbt.manage.rekap.unlock', $sch) }}" class="inline-flex items-center gap-1">
                                            @csrf
                                            <input type="text" name="reason" required minlength="3" maxlength="255" placeholder="Alasan (min. 3 karakter)..." aria-label="Alasan buka kunci" class="neo-input text-[11px] bg-white w-44 py-1">
                                            <button type="submit" class="px-2.5 py-1 bg-rose-200 border border-black rounded text-[10px] font-black cursor-pointer">Buka Kunci</button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('cbt.manage.rekap.lock', $sch) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1 bg-indigo-600 text-white border border-black rounded text-[10px] font-black cursor-pointer">Kunci Final</button>
                                        </form>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @if($canCreate)
        <form method="POST" action="{{ route('cbt.manage.rekap.store') }}" class="bg-amber-50 border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] p-4 flex flex-col sm:flex-row sm:items-end gap-3">
            @csrf
            <div class="flex-1">
                <label for="cbt_schedule_id" class="block text-[11px] font-black uppercase text-slate-700 mb-1">Buat Snapshot dari Jadwal CBT</label>
                <select id="cbt_schedule_id" name="cbt_schedule_id" required class="neo-input w-full text-xs bg-white">
                    <option value="">-- Pilih Jadwal CBT --</option>
                    @foreach($schedules as $sch)
                        <option value="{{ $sch->id }}">
                            {{ $sch->questionBank?->subject?->name ?? 'Mapel' }} ({{ $sch->ujianJenis?->kode_jenis ?? '-' }}) — {{ $sch->start_date?->format('d/m/Y H:i') }}
                        </option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="neo-btn bg-[#FFD43B] text-black text-xs px-5 py-2.5 font-black shrink-0">
                + Buat Snapshot Rekap
            </button>
        </form>
    @endif

    <form method="GET" action="{{ route('cbt.manage.rekap.index') }}" class="bg-white border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] p-4 flex flex-col sm:flex-row sm:items-end gap-3">
        @if($selectedPeriodeId)
            <input type="hidden" name="periode_id" value="{{ $selectedPeriodeId }}">
        @endif
        <div class="flex-1">
            <label for="filter_subject_id" class="block text-[11px] font-black uppercase text-slate-700 mb-1">Filter Mata Pelajaran</label>
            <select id="filter_subject_id" name="subject_id" class="neo-input w-full text-xs bg-white">
                <option value="">Semua Mapel</option>
                @foreach($subjects as $subj)
                    <option value="{{ $subj->id }}" @selected((int) $selectedSubjectId === (int) $subj->id)>{{ $subj->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex-1">
            <label for="filter_school_class_id" class="block text-[11px] font-black uppercase text-slate-700 mb-1">Filter Rombel / Kelas</label>
            <select id="filter_school_class_id" name="school_class_id" class="neo-input w-full text-xs bg-white">
                <option value="">Semua Rombel</option>
                @foreach($classes as $cls)
                    <option value="{{ $cls->id }}" @selected((int) $selectedClassId === (int) $cls->id)>{{ $cls->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <button type="submit" class="neo-btn bg-[#74C0FC] text-black text-xs px-4 py-2.5 font-black">
                Filter
            </button>
            @if($selectedSubjectId || $selectedClassId)
                <a href="{{ route('cbt.manage.rekap.index', array_filter(['periode_id' => $selectedPeriodeId])) }}" class="neo-btn bg-slate-100 text-black text-xs px-3 py-2.5 font-bold">
                    Reset Filter
                </a>
            @endif
        </div>
    </form>

    <div class="bg-white border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-900 text-white uppercase text-[11px] font-black">
                    <th class="px-3 py-3 border-r border-slate-700">Kode Bank</th>
                    <th class="px-3 py-3 border-r border-slate-700">Mata Pelajaran</th>
                    <th class="px-3 py-3 border-r border-slate-700">Rombel</th>
                    <th class="px-3 py-3 border-r border-slate-700">Jenis Ujian</th>
                    <th class="px-3 py-3 border-r border-slate-700">Tanggal Ujian</th>
                    <th class="px-3 py-3 border-r border-slate-700 text-center">Peserta</th>
                    <th class="px-3 py-3 border-r border-slate-700">Direkap Oleh</th>
                    <th class="px-3 py-3 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 font-medium">
                @php
                    $currentUser = auth()->user();
                    $isScopedGuru = $currentUser && $currentUser->isGuru() && ! $currentUser->isAdmin() && ! $currentUser->isPanitiaUjian() && ! $currentUser->isKepala();
                @endphp
                @forelse($recaps as $recap)
                    @php
                        $meta = $visibilityMeta[$recap->id] ?? ['count' => 0, 'classes' => []];
                        $isSharedBank = $isScopedGuru && (int) $recap->teacher_id !== (int) $currentUser->teacher?->id;
                    @endphp
                    <tr class="hover:bg-amber-50/60">
                        <td class="px-3 py-2.5 border-r border-slate-200 font-mono font-bold">{{ $recap->bank_code }}</td>
                        <td class="px-3 py-2.5 border-r border-slate-200 font-bold">
                            <div>{{ $recap->subject?->name ?? '-' }}</div>
                            @if($isSharedBank)
                                <span class="inline-block mt-1 px-2 py-0.5 bg-[#E7F5FF] border border-black rounded text-[10px] font-black text-indigo-950">
                                    Bank Bersama · Pembuat: {{ $recap->teacher?->user?->name ?? '-' }}
                                </span>
                            @endif
                        </td>
                        <td class="px-3 py-2.5 border-r border-slate-200">
                            <div class="flex flex-wrap gap-1">
                                @forelse($meta['classes'] as $rombelName)
                                    <span class="px-2 py-0.5 bg-slate-100 border border-black rounded text-[10px] font-black">{{ $rombelName }}</span>
                                @empty
                                    <span class="text-slate-400">-</span>
                                @endforelse
                            </div>
                        </td>
                        <td class="px-3 py-2.5 border-r border-slate-200">{{ $recap->ujianJenis?->kode_jenis ?? '-' }}</td>
                        <td class="px-3 py-2.5 border-r border-slate-200">{{ $recap->exam_date?->format('d/m/Y') ?? '-' }}</td>
                        <td class="px-3 py-2.5 border-r border-slate-200 text-center font-black">{{ $meta['count'] }}</td>
                        <td class="px-3 py-2.5 border-r border-slate-200">{{ $recap->recappedBy?->name ?? '-' }}</td>
                        <td class="px-3 py-2.5 text-center whitespace-nowrap space-x-1">
                            <a href="{{ route('cbt.manage.rekap.show', $recap) }}" class="inline-block px-2.5 py-1 bg-[#FFD43B] border border-black rounded font-bold text-[11px]">
                                Detail
                            </a>
                            <a href="{{ route('cbt.manage.rekap.export', $recap) }}" class="inline-block px-2.5 py-1 bg-emerald-300 border border-black rounded font-bold text-[11px]">
                                Excel
                            </a>
                            @can('delete', $recap)
                                <form method="POST" action="{{ route('cbt.manage.rekap.destroy', $recap) }}" class="inline" data-confirm="Hapus arsip rekap nilai ini?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1 bg-rose-200 border border-black rounded font-bold text-[11px]">
                                        Hapus
                                    </button>
                                </form>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-4 py-8 text-center text-slate-500 font-bold">
                            Belum ada arsip rekap nilai yang tersimpan.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $recaps->links() }}
</div>
@endsection
